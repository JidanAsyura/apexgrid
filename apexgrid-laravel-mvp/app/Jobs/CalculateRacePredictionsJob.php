<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Prediction;
use App\Models\Race;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class CalculateRacePredictionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Matriks Penilaian FR-03 (termasuk Driver of the Day +5 Poin)
    public const POINTS_EXACT_PODIUM = 25;

    public const POINTS_OFF_POSITION_PODIUM = 10;

    public const POINTS_FASTEST_LAP = 5;

    public const POINTS_DOTD = 5;

    public const POINTS_EXACT_DNF = 5;

    public const POINTS_GRAND_SLAM_BONUS = 15;

    public function __construct(public readonly int $raceId) {}

    /**
     * FR-03 & NFR-2: Menghitung poin prediksi secara idempoten di dalam DB::transaction().
     */
    public function handle(): void
    {
        DB::transaction(function () {
            $race = Race::with('results')->lockForUpdate()->findOrFail($this->raceId);

            if ($race->results->isEmpty()) {
                return;
            }

            // Identifikasi pemenang aktual P1, P2, P3, Fastest Lap, DOTD, dan total DNF
            $p1DriverId = $race->results->firstWhere('finish_position', 1)?->driver_id;
            $p2DriverId = $race->results->firstWhere('finish_position', 2)?->driver_id;
            $p3DriverId = $race->results->firstWhere('finish_position', 3)?->driver_id;

            $actualTop3Ids = array_values(array_filter([$p1DriverId, $p2DriverId, $p3DriverId]));

            $flDriverId = $race->results->firstWhere('has_fastest_lap', true)?->driver_id;
            $dotdDriverId = $race->results->firstWhere('is_dotd', true)?->driver_id;

            $actualDnfCount = $race->results
                ->filter(fn ($result) => $result->isDnf())
                ->count();

            $affectedUserIds = [];

            // Proses seluruh prediksi untuk seri balapan ini
            $predictions = Prediction::where('race_id', $race->id)->lockForUpdate()->get();

            foreach ($predictions as $prediction) {
                $breakdown = [
                    'p1' => $this->scorePodiumSlot($prediction->p1_driver_id, $p1DriverId, $actualTop3Ids),
                    'p2' => $this->scorePodiumSlot($prediction->p2_driver_id, $p2DriverId, $actualTop3Ids),
                    'p3' => $this->scorePodiumSlot($prediction->p3_driver_id, $p3DriverId, $actualTop3Ids),
                    'fastest_lap' => ($flDriverId && $prediction->fl_driver_id === $flDriverId)
                        ? self::POINTS_FASTEST_LAP
                        : 0,
                    'dotd' => ($dotdDriverId && $prediction->dotd_driver_id === $dotdDriverId)
                        ? self::POINTS_DOTD
                        : 0,
                    'dnf_count' => ($prediction->predicted_dnf_count === $actualDnfCount)
                        ? self::POINTS_EXACT_DNF
                        : 0,
                    'grand_slam_bonus' => 0,
                ];

                // Grand Slam Bonus (+15 Poin): P1, P2, P3, dan Fastest Lap tepat 100%
                $isExactPodiumAll = $breakdown['p1'] === self::POINTS_EXACT_PODIUM
                    && $breakdown['p2'] === self::POINTS_EXACT_PODIUM
                    && $breakdown['p3'] === self::POINTS_EXACT_PODIUM;

                if ($isExactPodiumAll && $breakdown['fastest_lap'] === self::POINTS_FASTEST_LAP) {
                    $breakdown['grand_slam_bonus'] = self::POINTS_GRAND_SLAM_BONUS;
                }

                $totalPoints = array_sum($breakdown);

                $prediction->update([
                    'points_earned' => $totalPoints,
                    'breakdown_json' => $breakdown,
                    'calculated_at' => now('UTC'),
                ]);

                $affectedUserIds[] = $prediction->user_id;
            }

            // NFR-2 (Idempotency): Hitung ulang total poin musim user dari tabel predictions
            // sehingga eksekusi ulang job pada balapan yang sama tidak pernah menduplikasi poin.
            $uniqueUserIds = array_unique($affectedUserIds);

            foreach ($uniqueUserIds as $userId) {
                $seasonTotalPoints = (int) Prediction::query()
                    ->where('user_id', $userId)
                    ->whereHas('race', fn ($q) => $q->where('season', $race->season))
                    ->sum('points_earned');

                DB::table('league_user')
                    ->join('leagues', 'leagues.id', '=', 'league_user.league_id')
                    ->where('league_user.user_id', $userId)
                    ->where('leagues.season', $race->season)
                    ->update(['league_user.total_points' => $seasonTotalPoints]);
            }
        });
    }

    /**
     * Evaluasi poin podium per posisi (Exact +25, Off-Position +10, Miss 0).
     */
    private function scorePodiumSlot(int $predictedDriverId, ?int $exactActualDriverId, array $actualTop3Ids): int
    {
        if ($exactActualDriverId !== null && $predictedDriverId === $exactActualDriverId) {
            return self::POINTS_EXACT_PODIUM;
        }

        if (in_array($predictedDriverId, $actualTop3Ids, true)) {
            return self::POINTS_OFF_POSITION_PODIUM;
        }

        return 0;
    }
}
