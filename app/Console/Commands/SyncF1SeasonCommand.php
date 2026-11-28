<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\CalculateRacePredictionsJob;
use App\Models\Driver;
use App\Models\Race;
use App\Models\RaceResult;
use App\Services\JolpicaF1Service;
use Illuminate\Console\Command;

class SyncF1SeasonCommand extends Command
{
    /**
     * FR-01.1: Laravel Artisan Command (f1:sync-season).
     */
    protected $signature = 'f1:sync-season
                            {season? : Tahun musim F1 (default: tahun saat ini)}
                            {--results= : Nomor seri (round) untuk sinkronisasi hasil balapan & kalkulasi poin, atau "all"}
                            {--all-results : Sinkronisasikan seluruh seri balapan yang telah selesai}
                            {--dotd= : Kode 3 huruf pembalap peraih Driver of the Day (opsional, misal: NOR)}';

    protected $description = 'Sinkronisasi daftar pembalap, kalender musim F1 (UTC), dan hasil balapan dari Jolpica F1 API';

    public function handle(JolpicaF1Service $jolpicaService): int
    {
        $season = (int) ($this->argument('season') ?? now('UTC')->year);
        $this->info("[ApexGrid] Memulai sinkronisasi musim F1 {$season}...");

        // 1. Sinkronisasi Master Pembalap & Tim
        $drivers = $jolpicaService->fetchDriversForSeason($season);
        foreach ($drivers as $driverData) {
            Driver::updateOrCreate(
                ['driver_ref' => $driverData['driver_ref']],
                [
                    'code' => $driverData['code'],
                    'permanent_number' => $driverData['permanent_number'],
                    'full_name' => $driverData['full_name'],
                    'constructor_name' => $driverData['constructor_name'],
                    'constructor_color' => $driverData['constructor_color'],
                    'career_wins' => $driverData['career_wins'],
                    'is_active' => true,
                ]
            );
        }
        $this->info(sprintf('[ApexGrid] %d pembalap berhasil disinkronisasi.', count($drivers)));

        // 2. Sinkronisasi Kalender Balapan Satu Musim Penuh (Disimpan dalam UTC)
        $calendar = $jolpicaService->fetchSeasonCalendar($season);
        foreach ($calendar as $raceData) {
            $race = Race::updateOrCreate(
                [
                    'season' => $raceData['season'],
                    'round' => $raceData['round'],
                ],
                [
                    'race_name' => $raceData['race_name'],
                    'circuit_name' => $raceData['circuit_name'],
                    'country' => $raceData['country'],
                    'fp1_starts_at' => $raceData['fp1_starts_at'],
                    'quali_starts_at' => $raceData['quali_starts_at'],
                    'sprint_starts_at' => $raceData['sprint_starts_at'],
                    'race_starts_at' => $raceData['race_starts_at'],
                ]
            );

            // Perbarui status otomatis jika sudah melewati batas lockout kualifikasi
            if ($race->status === 'scheduled' && $race->isPredictionLocked()) {
                $race->update(['status' => 'qualifying_locked']);
            }
        }
        $this->info(sprintf('[ApexGrid] %d seri Grand Prix berhasil disinkronisasi.', count($calendar)));

        // 3. Opsional: Sinkronisasi Hasil Balapan & Dispatch CalculateRacePredictionsJob
        if ($this->option('all-results') || $this->option('results') === 'all') {
            $pastRaces = Race::where('season', $season)
                ->where('race_starts_at', '<=', now('UTC'))
                ->orderBy('round')
                ->get();

            $this->info(sprintf('[ApexGrid] Menyinkronkan hasil untuk %d seri balapan yang telah selesai...', $pastRaces->count()));
            foreach ($pastRaces as $pastRace) {
                $this->syncRoundResults($jolpicaService, $season, $pastRace->round, null);
            }
        } elseif ($round = $this->option('results')) {
            $this->syncRoundResults($jolpicaService, $season, (int) $round, $this->option('dotd'));
        }

        return self::SUCCESS;
    }

    private function syncRoundResults(
        JolpicaF1Service $jolpicaService,
        int $season,
        int $round,
        ?string $dotdCode
    ): void {
        $race = Race::where('season', $season)->where('round', $round)->first();

        if (! $race) {
            $this->error("Seri balapan Round {$round} musim {$season} tidak ditemukan.");

            return;
        }

        $results = $jolpicaService->fetchRaceResults($season, $round);
        if (empty($results)) {
            $this->warn("Hasil balapan untuk {$race->race_name} belum tersedia di Jolpica API.");

            return;
        }

        foreach ($results as $row) {
            $driver = Driver::where('driver_ref', $row['driver_ref'])->first();
            if (! $driver) {
                continue;
            }

            $isDotd = $dotdCode !== null && strtoupper($driver->code) === strtoupper($dotdCode);

            RaceResult::updateOrCreate(
                [
                    'race_id' => $race->id,
                    'driver_id' => $driver->id,
                ],
                [
                    'grid_position' => $row['grid_position'],
                    'finish_position' => $row['finish_position'],
                    'position_text' => $row['position_text'],
                    'points' => $row['points'],
                    'has_fastest_lap' => $row['has_fastest_lap'],
                    'is_dotd' => $isDotd,
                ]
            );
        }

        $race->update(['status' => 'completed']);

        CalculateRacePredictionsJob::dispatch($race->id);
        $this->info("[ApexGrid] Hasil {$race->race_name} tersimpan & CalculateRacePredictionsJob dijalankan.");
    }
}
