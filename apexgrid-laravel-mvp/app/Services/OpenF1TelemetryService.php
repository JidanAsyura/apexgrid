<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Driver;
use App\Models\Race;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OpenF1TelemetryService
{
    private const BASE_URL = 'https://api.openf1.org/v1';

    /**
     * NFR-1: TTL minimal 24 jam (86.400 detik) untuk caching telemetri OpenF1 API.
     */
    private const CACHE_TTL_SECONDS = 86400;

    /**
     * FR-04.1 & FR-04.2: Mengambil data komparasi Lap Time & Tyre Stint antara 2 pembalap.
     */
    public function getHeadToHeadTelemetry(Race $race, Driver $driverA, Driver $driverB): array
    {
        $cacheKey = sprintf(
            'openf1:telemetry:race_%d:drv_%d_vs_%d',
            $race->id,
            $driverA->permanent_number,
            $driverB->permanent_number
        );

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($race, $driverA, $driverB) {
            $sessionKey = $race->openf1_session_key ?? $this->resolveSessionKey($race);

            if (! $sessionKey) {
                return $this->emptyTelemetryPayload($driverA, $driverB);
            }

            $lapsA = $this->fetchDriverLaps($sessionKey, $driverA->permanent_number);
            $lapsB = $this->fetchDriverLaps($sessionKey, $driverB->permanent_number);

            $stintsA = $this->fetchDriverStints($sessionKey, $driverA->permanent_number);
            $stintsB = $this->fetchDriverStints($sessionKey, $driverB->permanent_number);

            $maxLap = max(
                empty($lapsA) ? 0 : max(array_keys($lapsA)),
                empty($lapsB) ? 0 : max(array_keys($lapsB))
            );

            $labels = [];
            $seriesA = [];
            $seriesB = [];

            for ($lap = 1; $lap <= $maxLap; $lap++) {
                $labels[] = "Lap {$lap}";
                $seriesA[] = $lapsA[$lap] ?? null;
                $seriesB[] = $lapsB[$lap] ?? null;
            }

            return [
                'session_key' => $sessionKey,
                'labels' => $labels,
                'drivers' => [
                    'driver_a' => [
                        'id' => $driverA->id,
                        'code' => $driverA->code,
                        'full_name' => $driverA->full_name,
                        'color' => $driverA->constructor_color,
                        'lap_times' => $seriesA,
                        'stints' => $stintsA,
                    ],
                    'driver_b' => [
                        'id' => $driverB->id,
                        'code' => $driverB->code,
                        'full_name' => $driverB->full_name,
                        'color' => $driverB->constructor_color,
                        'lap_times' => $seriesB,
                        'stints' => $stintsB,
                    ],
                ],
            ];
        });
    }

    private function resolveSessionKey(Race $race): ?int
    {
        $response = Http::timeout(10)->get(self::BASE_URL.'/sessions', [
            'year' => $race->season,
            'country_name' => $race->country,
            'session_name' => 'Race',
        ]);

        $sessionKey = $response->json('0.session_key');

        if ($sessionKey) {
            $race->update(['openf1_session_key' => (int) $sessionKey]);

            return (int) $sessionKey;
        }

        return null;
    }

    /**
     * Mengambil waktu putaran (lap_duration dalam detik) dan memfilter pit-out lap ekstrem.
     */
    private function fetchDriverLaps(int $sessionKey, int $driverNumber): array
    {
        $response = Http::timeout(12)->get(self::BASE_URL.'/laps', [
            'session_key' => $sessionKey,
            'driver_number' => $driverNumber,
        ]);

        $rows = $response->json() ?? [];
        $laps = [];

        foreach ($rows as $row) {
            $lapNumber = (int) ($row['lap_number'] ?? 0);
            $duration = $row['lap_duration'] ?? null;
            $isPitOut = (bool) ($row['is_pit_out_lap'] ?? false);

            if ($lapNumber > 0 && is_numeric($duration) && ! $isPitOut && (float) $duration < 200.0) {
                $laps[$lapNumber] = round((float) $duration, 3);
            }
        }

        return $laps;
    }

    /**
     * FR-04.2: Mengambil breakdown kompon ban (SOFT, MEDIUM, HARD, INTERMEDIATE, WET) per stint.
     */
    private function fetchDriverStints(int $sessionKey, int $driverNumber): array
    {
        $response = Http::timeout(12)->get(self::BASE_URL.'/stints', [
            'session_key' => $sessionKey,
            'driver_number' => $driverNumber,
        ]);

        $rows = $response->json() ?? [];
        $stints = [];

        foreach ($rows as $row) {
            $compound = strtoupper((string) ($row['compound'] ?? 'UNKNOWN'));
            $lapStart = (int) ($row['lap_start'] ?? 1);
            $lapEnd = (int) ($row['lap_end'] ?? $lapStart);

            $stints[] = [
                'stint_number' => (int) ($row['stint_number'] ?? 1),
                'compound' => $compound,
                'lap_start' => $lapStart,
                'lap_end' => $lapEnd,
                'total_laps' => max(1, $lapEnd - $lapStart + 1),
                'tyre_age_at_start' => (int) ($row['tyre_age_at_start'] ?? 0),
            ];
        }

        return $stints;
    }

    private function emptyTelemetryPayload(Driver $driverA, Driver $driverB): array
    {
        return [
            'session_key' => null,
            'labels' => [],
            'drivers' => [
                'driver_a' => [
                    'id' => $driverA->id,
                    'code' => $driverA->code,
                    'full_name' => $driverA->full_name,
                    'color' => $driverA->constructor_color,
                    'lap_times' => [],
                    'stints' => [],
                ],
                'driver_b' => [
                    'id' => $driverB->id,
                    'code' => $driverB->code,
                    'full_name' => $driverB->full_name,
                    'color' => $driverB->constructor_color,
                    'lap_times' => [],
                    'stints' => [],
                ],
            ],
        ];
    }
}
