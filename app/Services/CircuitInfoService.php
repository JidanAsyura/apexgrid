<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Race;

class CircuitInfoService
{
    /**
     * Mengembalikan informasi karakteristik dan spesifikasi sirkuit berdasarkan data balapan.
     *
     * @return array{
     *     circuit_name: string,
     *     location: string,
     *     length_km: string,
     *     laps: int,
     *     race_distance_km: string,
     *     drs_zones: int,
     *     corners: string,
     *     lap_record: string,
     *     circuit_type: string,
     *     direction: string,
     *     elevation_change: string,
     *     key_feature: string,
     *     tyre_degradation: string,
     *     overtaking_difficulty: string
     * }
     */
    public function getCircuitInfo(Race $race): array
    {
        $name = strtolower($race->circuit_name.' '.$race->race_name);

        if (str_contains($name, 'americas') || str_contains($name, 'united states') || str_contains($name, 'cota')) {
            return [
                'circuit_name' => 'Circuit of the Americas (COTA)',
                'location' => 'Austin, Texas, Amerika Serikat',
                'length_km' => '5.513 km',
                'laps' => 56,
                'race_distance_km' => '308.405 km',
                'drs_zones' => 2,
                'corners' => '20 (11 Kiri, 9 Kanan)',
                'lap_record' => '1:36.169 — Charles Leclerc (2019)',
                'circuit_type' => 'Permanent Road Course',
                'direction' => 'Anti-clockwise (Berlawanan arah jarum jam)',
                'elevation_change' => '40.9 m (Tanjakan curam Turn 1)',
                'key_feature' => 'Sektor 1 berkecepatan tinggi terinspirasi Maggotts/Becketts Silverstone, tanjakan buta 41m di Turn 1.',
                'tyre_degradation' => 'Tinggi (High Thermal Degradation)',
                'overtaking_difficulty' => 'Sedang (Titik salip utama di T1 & T12 setelah DRS)',
            ];
        }

        if (str_contains($name, 'mexico') || str_contains($name, 'rodriguez')) {
            return [
                'circuit_name' => 'Autódromo Hermanos Rodríguez',
                'location' => 'Mexico City, Meksiko',
                'length_km' => '4.304 km',
                'laps' => 71,
                'race_distance_km' => '305.354 km',
                'drs_zones' => 3,
                'corners' => '17 (10 Kanan, 7 Kiri)',
                'lap_record' => '1:17.774 — Valtteri Bottas (2021)',
                'circuit_type' => 'Semi-permanent',
                'direction' => 'Clockwise (Searah jarum jam)',
                'elevation_change' => '2.285 m di atas permukaan laut (Udara tipis)',
                'key_feature' => 'Ketinggian 2.200m membuat udara tipis, pendinginan rem krusial, dan atmosfer stadion Foro Sol yang megah.',
                'tyre_degradation' => 'Rendah - Sedang',
                'overtaking_difficulty' => 'Mudah di trek lurus utama 1.2 km menuju Turn 1',
            ];
        }

        if (str_contains($name, 'brazil') || str_contains($name, 'interlagos') || str_contains($name, 'pace')) {
            return [
                'circuit_name' => 'Autódromo José Carlos Pace (Interlagos)',
                'location' => 'São Paulo, Brasil',
                'length_km' => '4.309 km',
                'laps' => 71,
                'race_distance_km' => '305.879 km',
                'drs_zones' => 2,
                'corners' => '15 (9 Kiri, 6 Kanan)',
                'lap_record' => '1:10.540 — Valtteri Bottas (2018)',
                'circuit_type' => 'Permanent Road Course',
                'direction' => 'Anti-clockwise (Berlawanan arah jarum jam)',
                'elevation_change' => '43 m (Kontur bukit alami Senna S)',
                'key_feature' => 'Kombinasi Senna S ikonik, cuaca São Paulo yang sulit ditebak, dan atmosfer balapan klasik legendaris.',
                'tyre_degradation' => 'Tinggi',
                'overtaking_difficulty' => 'Sangat Ramah Salip (Senna S & Reta Oposta)',
            ];
        }

        if (str_contains($name, 'vegas') || str_contains($name, 'strip')) {
            return [
                'circuit_name' => 'Las Vegas Strip Circuit',
                'location' => 'Las Vegas, Nevada, USA',
                'length_km' => '6.201 km',
                'laps' => 50,
                'race_distance_km' => '309.958 km',
                'drs_zones' => 2,
                'corners' => '17 (11 Kiri, 6 Kanan)',
                'lap_record' => '1:35.490 — Oscar Piastri (2023)',
                'circuit_type' => 'Street Circuit',
                'direction' => 'Anti-clockwise (Berlawanan arah jarum jam)',
                'elevation_change' => 'Datar (Suhu aspal dingin malam hari)',
                'key_feature' => 'Trek lurus Las Vegas Strip sepanjang 1.9km dengan kecepatan puncak mencapai 350+ km/jam.',
                'tyre_degradation' => 'Rendah (Graining karena suhu malam dingin)',
                'overtaking_difficulty' => 'Mudah di Strip Straight menuju T14',
            ];
        }

        if (str_contains($name, 'qatar') || str_contains($name, 'lusail')) {
            return [
                'circuit_name' => 'Lusail International Circuit',
                'location' => 'Lusail, Qatar',
                'length_km' => '5.419 km',
                'laps' => 57,
                'race_distance_km' => '308.611 km',
                'drs_zones' => 1,
                'corners' => '16 (10 Kanan, 6 Kiri)',
                'lap_record' => '1:24.319 — Max Verstappen (2023)',
                'circuit_type' => 'Permanent Road Course',
                'direction' => 'Clockwise (Searah jarum jam)',
                'elevation_change' => 'Rendah',
                'key_feature' => 'Tikungan berkecepatan medium-tinggi konstan yang memberikan beban lateral ekstrim pada ban dan fisik pembalap.',
                'tyre_degradation' => 'Sangat Tinggi (Beban lateral ekstrim)',
                'overtaking_difficulty' => 'Sedang (Trek lurus start/finish utama)',
            ];
        }

        if (str_contains($name, 'abu dhabi') || str_contains($name, 'yas marina')) {
            return [
                'circuit_name' => 'Yas Marina Circuit',
                'location' => 'Abu Dhabi, Uni Emirat Arab',
                'length_km' => '5.281 km',
                'laps' => 58,
                'race_distance_km' => '306.183 km',
                'drs_zones' => 2,
                'corners' => '16 (9 Kanan, 7 Kiri)',
                'lap_record' => '1:26.103 — Max Verstappen (2021)',
                'circuit_type' => 'Permanent Island Circuit',
                'direction' => 'Anti-clockwise (Berlawanan arah jarum jam)',
                'elevation_change' => '10.7 m (Pintu keluar pitlane melintasi terowongan bawah tanah)',
                'key_feature' => 'Balapan senja (twilight) spektakuler di bawah gemerlap lampu sorot dengan hotel ikonik di tengah sirkuit.',
                'tyre_degradation' => 'Sedang (Suhu trek turun drastis seiring malam)',
                'overtaking_difficulty' => 'Sedang (Chicane T5 & Hairpin T9)',
            ];
        }

        if (str_contains($name, 'singapore') || str_contains($name, 'marina bay')) {
            return [
                'circuit_name' => 'Marina Bay Street Circuit',
                'location' => 'Marina Bay, Singapura',
                'length_km' => '4.940 km',
                'laps' => 62,
                'race_distance_km' => '306.143 km',
                'drs_zones' => 4,
                'corners' => '19 (11 Kiri, 8 Kanan)',
                'lap_record' => '1:34.486 — Daniel Ricciardo (2024)',
                'circuit_type' => 'Street Circuit',
                'direction' => 'Anti-clockwise (Berlawanan arah jarum jam)',
                'elevation_change' => 'Datar (Kelembaban tropis ~80%)',
                'key_feature' => 'Balapan malam paling menuntut fisik di kalender F1, peluang Safety Car hampir 100%.',
                'tyre_degradation' => 'Tinggi (Traction & Braking)',
                'overtaking_difficulty' => 'Sangat Sulit (Street circuit sempit)',
            ];
        }

        if (str_contains($name, 'silverstone')) {
            return [
                'circuit_name' => 'Silverstone Circuit',
                'location' => 'Northamptonshire, Inggris Raya',
                'length_km' => '5.891 km',
                'laps' => 52,
                'race_distance_km' => '306.198 km',
                'drs_zones' => 2,
                'corners' => '18 (10 Kanan, 8 Kiri)',
                'lap_record' => '1:27.097 — Max Verstappen (2020)',
                'circuit_type' => 'Permanent Road Course',
                'direction' => 'Clockwise (Searah jarum jam)',
                'elevation_change' => '11.3 m',
                'key_feature' => 'Kompleks Maggotts-Becketts-Chapel legendaris berkecepatan 290+ km/jam.',
                'tyre_degradation' => 'Tinggi',
                'overtaking_difficulty' => 'Sedang - Ramah Salip di Hangar Straight & Stowe',
            ];
        }

        if (str_contains($name, 'spa') || str_contains($name, 'belgian')) {
            return [
                'circuit_name' => 'Circuit de Spa-Francorchamps',
                'location' => 'Stavelot, Belgia',
                'length_km' => '7.004 km',
                'laps' => 44,
                'race_distance_km' => '308.052 km',
                'drs_zones' => 2,
                'corners' => '19 (10 Kiri, 9 Kanan)',
                'lap_record' => '1:44.701 — Sergio Perez (2024)',
                'circuit_type' => 'Permanent Natural Circuit',
                'direction' => 'Clockwise (Searah jarum jam)',
                'elevation_change' => '102.2 m (Eau Rouge / Raidillon roller coaster)',
                'key_feature' => 'Sirkuit terpanjang di F1 di tengah hutan Ardennes dengan cuaca mikro yang dapat hujan di separuh trek saja.',
                'tyre_degradation' => 'Sedang - Tinggi',
                'overtaking_difficulty' => 'Sangat Mudah di Kemmel Straight',
            ];
        }

        if (str_contains($name, 'monza') || str_contains($name, 'italian')) {
            return [
                'circuit_name' => 'Autodromo Nazionale Monza',
                'location' => 'Monza, Italia',
                'length_km' => '5.793 km',
                'laps' => 53,
                'race_distance_km' => '306.720 km',
                'drs_zones' => 2,
                'corners' => '11 (7 Kanan, 4 Kiri)',
                'lap_record' => '1:21.046 — Rubens Barrichello (2004)',
                'circuit_type' => 'The Temple of Speed',
                'direction' => 'Clockwise (Searah jarum jam)',
                'elevation_change' => '12.8 m',
                'key_feature' => 'Downforce paling rendah di kalender dengan kecepatan puncak mencapai 360 km/jam di Rettifilo.',
                'tyre_degradation' => 'Rendah (Beban pengereman tinggi)',
                'overtaking_difficulty' => 'Mudah di Prima Variante & Variante della Roggia',
            ];
        }

        if (str_contains($name, 'monaco')) {
            return [
                'circuit_name' => 'Circuit de Monaco',
                'location' => 'Monte Carlo, Monako',
                'length_km' => '3.337 km',
                'laps' => 78,
                'race_distance_km' => '260.286 km',
                'drs_zones' => 1,
                'corners' => '19 (10 Kanan, 9 Kiri)',
                'lap_record' => '1:12.909 — Lewis Hamilton (2021)',
                'circuit_type' => 'Historic Street Circuit',
                'direction' => 'Clockwise (Searah jarum jam)',
                'elevation_change' => '42 m (Tanjakan Beau Rivage ke Casino)',
                'key_feature' => 'Sirkuit terpendek dan paling prestisius, Hairpin Fairmont (45 km/jam), posisi kualifikasi menentukan 95% kemenangan.',
                'tyre_degradation' => 'Paling Rendah di Kalender',
                'overtaking_difficulty' => 'Hampir Mustahil (Kecuali kesalahan lawan)',
            ];
        }

        // Karakteristik umum / Fallback dinamis
        return [
            'circuit_name' => $race->circuit_name,
            'location' => $race->country,
            'length_km' => '5.200 km',
            'laps' => 57,
            'race_distance_km' => '305.000 km',
            'drs_zones' => 2,
            'corners' => '16 Tikungan',
            'lap_record' => 'FIA F1 Official Record',
            'circuit_type' => 'FIA Grade 1 Circuit',
            'direction' => 'Clockwise (Searah jarum jam)',
            'elevation_change' => 'Variatif',
            'key_feature' => "Trek seri ke-{$race->round} Kejuaraan Dunia Formula 1 2026 di {$race->country}.",
            'tyre_degradation' => 'Sedang (Pirelli P-Zero)',
            'overtaking_difficulty' => 'Standar FIA DRS Regulations',
        ];
    }
}
