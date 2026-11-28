<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StorePredictionRequest;
use App\Jobs\CalculateRacePredictionsJob;
use App\Models\Driver;
use App\Models\League;
use App\Models\Prediction;
use App\Models\Race;
use App\Models\RaceResult;
use App\Services\JolpicaF1Service;
use App\Services\OpenF1TelemetryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApexGridController extends Controller
{
    /**
     * Menampilkan halaman utama Race Hub, Podium Predictor, Leaderboard & Telemetry.
     */
    public function index(Request $request, JolpicaF1Service $jolpicaService): View
    {
        $timezone = $request->user()?->timezone ?? 'Asia/Jakarta';
        $season = (int) $request->query('season', now('UTC')->year);

        $races = Race::where('season', $season)->orderBy('round')->get();
        $nextRace = $races->first(fn (Race $r) => $r->race_starts_at->isFuture()) ?? $races->last();
        $drivers = Driver::active()->get();

        $userPrediction = null;
        $userLeagues = collect();

        if ($request->user() && $nextRace) {
            $userPrediction = Prediction::where('user_id', $request->user()->id)
                ->where('race_id', $nextRace->id)
                ->first();

            $userLeagues = $request->user()
                ->belongsToMany(League::class, 'league_user')
                ->with('members')
                ->where('season', $season)
                ->get();
        }

        return view('apexgrid.hub', [
            'season' => $season,
            'timezone' => $timezone,
            'races' => $races,
            'nextRace' => $nextRace,
            'drivers' => $drivers,
            'userPrediction' => $userPrediction,
            'userLeagues' => $userLeagues,
            'standings' => $jolpicaService->getCachedStandings($season),
        ]);
    }

    /**
     * FR-02: Menyimpan atau memperbarui prediksi podium Player sebelum lockout.
     */
    public function storePrediction(StorePredictionRequest $request, Race $race): RedirectResponse
    {
        Prediction::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'race_id' => $race->id,
            ],
            $request->validated()
        );

        return back()->with('status', "Prediksi untuk {$race->race_name} berhasil disimpan!");
    }

    /**
     * FR-03.1: Membuat Private League baru dengan kode unik 8 karakter (contoh: F1-9X2A8).
     */
    public function createLeague(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
        ]);

        $season = now('UTC')->year;

        $league = DB::transaction(function () use ($request, $validated, $season) {
            $league = League::create([
                'name' => $validated['name'],
                'invite_code' => League::generateUniqueInviteCode(),
                'owner_id' => $request->user()->id,
                'season' => $season,
            ]);

            $initialPoints = (int) Prediction::where('user_id', $request->user()->id)
                ->whereHas('race', fn ($q) => $q->where('season', $season))
                ->sum('points_earned');

            $league->members()->attach($request->user()->id, [
                'total_points' => $initialPoints,
                'joined_at' => now('UTC'),
            ]);

            return $league;
        });

        return back()->with('status', "Liga '{$league->name}' berhasil dibuat! Kode Invite: {$league->invite_code}");
    }

    /**
     * FR-03.1: Bergabung ke Private League menggunakan kode invite 8 karakter.
     */
    public function joinLeague(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invite_code' => ['required', 'string', 'size:8'],
        ]);

        $code = strtoupper(trim($validated['invite_code']));
        $league = League::where('invite_code', $code)->firstOrFail();

        $seasonPoints = (int) Prediction::where('user_id', $request->user()->id)
            ->whereHas('race', fn ($q) => $q->where('season', $league->season))
            ->sum('points_earned');

        $league->members()->syncWithoutDetaching([
            $request->user()->id => [
                'total_points' => $seasonPoints,
                'joined_at' => now('UTC'),
            ],
        ]);

        return back()->with('status', "Berhasil bergabung ke liga '{$league->name}' ({$league->invite_code})!");
    }

    /**
     * FR-04.1 & FR-04.2: Endpoint JSON komparasi telemetri 2 pembalap (di-cache 24 jam).
     */
    public function telemetryCompare(
        Request $request,
        Race $race,
        OpenF1TelemetryService $telemetryService
    ): JsonResponse {
        $validated = $request->validate([
            'driver_a' => ['required', 'integer', 'exists:drivers,id'],
            'driver_b' => ['required', 'integer', 'exists:drivers,id', 'different:driver_a'],
        ]);

        $driverA = Driver::findOrFail((int) $validated['driver_a']);
        $driverB = Driver::findOrFail((int) $validated['driver_b']);

        $payload = $telemetryService->getHeadToHeadTelemetry($race, $driverA, $driverB);

        return response()->json($payload);
    }

    /**
     * Peran Admin: Set pemenang Driver of the Day (DOTD) & picu manual kalkulasi poin.
     */
    public function triggerPointCalculation(Request $request, Race $race): RedirectResponse
    {
        $validated = $request->validate([
            'dotd_driver_id' => ['nullable', 'integer', 'exists:drivers,id'],
        ]);

        if (! empty($validated['dotd_driver_id'])) {
            RaceResult::where('race_id', $race->id)->update(['is_dotd' => false]);
            RaceResult::where('race_id', $race->id)
                ->where('driver_id', (int) $validated['dotd_driver_id'])
                ->update(['is_dotd' => true]);
        }

        CalculateRacePredictionsJob::dispatchSync($race->id);

        return back()->with('status', "Kalkulasi ulang poin untuk {$race->race_name} selesai dijalankan.");
    }
}
