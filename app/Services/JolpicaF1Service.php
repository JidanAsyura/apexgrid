<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class JolpicaF1Service
{
    private const BASE_URL = 'https://api.jolpi.ca/ergast/f1';

    /**
     * Peta warna resmi konstruktor F1 (Hex Code untuk garis grafik telemetri).
     */
    private const CONSTRUCTOR_COLORS = [
        'red_bull' => '#3671C6',
        'mclaren' => '#FF8000',
        'ferrari' => '#E80020',
        'mercedes' => '#27F4D2',
        'aston_martin' => '#229971',
        'alpine' => '#0093CC',
        'williams' => '#64C4FF',
        'rb' => '#6692FF',
        'haas' => '#B6BABD',
        'sauber' => '#52E252',
        'audi' => '#F50537',
        'cadillac' => '#D4AF37',
    ];

    /**
     * Mengambil daftar pembalap dan tim dari klasemen/entry list musim berjalan.
     */
    public function fetchDriversForSeason(int $season): array
    {
        $response = Http::timeout(15)
            ->retry(2, 300)
            ->get(self::BASE_URL."/{$season}/driverStandings.json");

        $standingsLists = $response->json('MRData.StandingsTable.StandingsLists.0.DriverStandings', []);

        if (empty($standingsLists)) {
            $fallback = Http::timeout(15)->get(self::BASE_URL."/{$season}/drivers.json");
            $rawDrivers = $fallback->json('MRData.DriverTable.Drivers', []);

            return array_map(fn (array $d) => [
                'driver_ref' => $d['driverId'],
                'code' => strtoupper($d['code'] ?? substr($d['familyName'], 0, 3)),
                'permanent_number' => (int) ($d['permanentNumber'] ?? 0),
                'full_name' => trim(($d['givenName'] ?? '').' '.($d['familyName'] ?? '')),
                'constructor_name' => 'TBA',
                'constructor_color' => '#E10600',
                'career_wins' => 0,
            ], $rawDrivers);
        }

        $drivers = [];
        foreach ($standingsLists as $entry) {
            $driverData = $entry['Driver'] ?? [];
            $constructor = $entry['Constructors'][0] ?? [];
            $constructorId = $constructor['constructorId'] ?? 'default';

            $drivers[] = [
                'driver_ref' => $driverData['driverId'],
                'code' => strtoupper($driverData['code'] ?? substr($driverData['familyName'] ?? 'DRV', 0, 3)),
                'permanent_number' => (int) ($driverData['permanentNumber'] ?? 0),
                'full_name' => trim(($driverData['givenName'] ?? '').' '.($driverData['familyName'] ?? '')),
                'constructor_name' => $constructor['name'] ?? 'Unknown Team',
                'constructor_color' => self::CONSTRUCTOR_COLORS[$constructorId] ?? '#E10600',
                'career_wins' => (int) ($entry['wins'] ?? 0),
            ];
        }

        return $drivers;
    }

    /**
     * Mengambil jadwal kalender balapan satu musim penuh dalam format UTC.
     */
    public function fetchSeasonCalendar(int $season): array
    {
        $response = Http::timeout(15)
            ->retry(2, 300)
            ->get(self::BASE_URL."/{$season}.json");

        $races = $response->json('MRData.RaceTable.Races', []);
        $normalized = [];

        foreach ($races as $race) {
            $raceStartsAt = $this->parseUtcTimestamp($race['date'] ?? null, $race['time'] ?? '14:00:00Z');
            $qualiStartsAt = isset($race['Qualifying'])
                ? $this->parseUtcTimestamp($race['Qualifying']['date'], $race['Qualifying']['time'] ?? '14:00:00Z')
                : $raceStartsAt->subDay()->setTime(14, 0);

            $fp1StartsAt = isset($race['FirstPractice'])
                ? $this->parseUtcTimestamp($race['FirstPractice']['date'], $race['FirstPractice']['time'] ?? '11:30:00Z')
                : null;

            $sprintStartsAt = isset($race['Sprint'])
                ? $this->parseUtcTimestamp($race['Sprint']['date'], $race['Sprint']['time'] ?? '11:00:00Z')
                : null;

            $normalized[] = [
                'season' => (int) $race['season'],
                'round' => (int) $race['round'],
                'race_name' => $race['raceName'],
                'circuit_name' => $race['Circuit']['circuitName'] ?? 'Unknown Circuit',
                'country' => $race['Circuit']['Location']['country'] ?? 'Unknown',
                'fp1_starts_at' => $fp1StartsAt,
                'quali_starts_at' => $qualiStartsAt,
                'sprint_starts_at' => $sprintStartsAt,
                'race_starts_at' => $raceStartsAt,
            ];
        }

        return $normalized;
    }

    /**
     * Mengambil hasil resmi balapan untuk round tertentu.
     */
    public function fetchRaceResults(int $season, int $round): array
    {
        $response = Http::timeout(15)
            ->retry(2, 300)
            ->get(self::BASE_URL."/{$season}/{$round}/results.json");

        $results = $response->json('MRData.RaceTable.Races.0.Results', []);
        $mapped = [];

        foreach ($results as $row) {
            $positionText = (string) ($row['positionText'] ?? 'R');
            $isClassified = ctype_digit($positionText);

            $mapped[] = [
                'driver_ref' => $row['Driver']['driverId'],
                'grid_position' => (int) ($row['grid'] ?? 0),
                'finish_position' => $isClassified ? (int) $row['position'] : null,
                'position_text' => $positionText,
                'points' => (float) ($row['points'] ?? 0.0),
                'has_fastest_lap' => (($row['FastestLap']['rank'] ?? '') === '1'),
            ];
        }

        return $mapped;
    }

    /**
     * Mengambil klasemen pembalap & konstruktor dengan caching 1 jam.
     */
    public function getCachedStandings(int $season): array
    {
        return Cache::remember("jolpica:standings:{$season}", now()->addHour(), function () use ($season) {
            try {
                $driverRes = Http::timeout(5)->get(self::BASE_URL."/{$season}/driverStandings.json");
                $constructorRes = Http::timeout(5)->get(self::BASE_URL."/{$season}/constructorStandings.json");

                return [
                    'drivers' => $driverRes->json('MRData.StandingsTable.StandingsLists.0.DriverStandings', []),
                    'constructors' => $constructorRes->json('MRData.StandingsTable.StandingsLists.0.ConstructorStandings', []),
                ];
            } catch (\Throwable) {
                return [
                    'drivers' => [],
                    'constructors' => [],
                ];
            }
        });
    }

    private function parseUtcTimestamp(?string $date, string $time): CarbonImmutable
    {
        $cleanTime = rtrim($time, 'Z');

        return CarbonImmutable::createFromFormat('Y-m-d H:i:s', "{$date} {$cleanTime}", 'UTC');
    }
}
