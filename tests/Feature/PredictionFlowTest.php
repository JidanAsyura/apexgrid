<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Prediction;
use App\Models\Race;
use App\Models\RaceResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PredictionFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createDrivers(): array
    {
        $drivers = [];
        $codes = ['VER', 'NOR', 'LEC', 'HAM', 'PIA'];
        foreach ($codes as $idx => $code) {
            $drivers[] = Driver::create([
                'driver_ref' => strtolower($code),
                'code' => $code,
                'permanent_number' => $idx + 1,
                'full_name' => "Driver {$code}",
                'constructor_name' => "Team {$code}",
                'constructor_color' => '#E10600',
                'is_active' => true,
            ]);
        }

        return $drivers;
    }

    private function createFutureRace(): Race
    {
        return Race::create([
            'season' => (int) now()->year,
            'round' => 1,
            'race_name' => 'United States Grand Prix',
            'circuit_name' => 'COTA',
            'country' => 'USA',
            'quali_starts_at' => now()->addDays(2),
            'race_starts_at' => now()->addDays(3),
            'status' => 'scheduled',
        ]);
    }

    public function test_guest_is_redirected_to_login_when_storing_prediction(): void
    {
        $drivers = $this->createDrivers();
        $race = $this->createFutureRace();

        $response = $this->post(route('apexgrid.predictions.store', $race), [
            'p1_driver_id' => $drivers[0]->id,
            'p2_driver_id' => $drivers[1]->id,
            'p3_driver_id' => $drivers[2]->id,
            'fl_driver_id' => $drivers[0]->id,
            'dotd_driver_id' => $drivers[1]->id,
            'predicted_dnf_count' => 2,
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_player_can_store_and_update_prediction(): void
    {
        $drivers = $this->createDrivers();
        $race = $this->createFutureRace();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('apexgrid.predictions.store', $race), [
            'p1_driver_id' => $drivers[0]->id,
            'p2_driver_id' => $drivers[1]->id,
            'p3_driver_id' => $drivers[2]->id,
            'fl_driver_id' => $drivers[3]->id,
            'dotd_driver_id' => $drivers[4]->id,
            'predicted_dnf_count' => 3,
        ]);

        $response->assertSessionHas('status');

        $this->assertDatabaseHas('predictions', [
            'user_id' => $user->id,
            'race_id' => $race->id,
            'p1_driver_id' => $drivers[0]->id,
            'predicted_dnf_count' => 3,
        ]);
    }

    public function test_demo_login_authenticates_user(): void
    {
        $response = $this->post(route('login.demo'));

        $response->assertRedirect(route('apexgrid.hub'));
        $this->assertAuthenticated();
    }

    public function test_race_calendar_displays_winner_and_podium_for_completed_races(): void
    {
        $drivers = $this->createDrivers();

        $completedRace = Race::create([
            'season' => (int) now()->year,
            'round' => 1,
            'race_name' => 'Bahrain Grand Prix',
            'circuit_name' => 'Bahrain International Circuit',
            'country' => 'Bahrain',
            'fp1_starts_at' => now()->subDays(5),
            'quali_starts_at' => now()->subDays(4),
            'race_starts_at' => now()->subDays(3),
            'status' => 'completed',
        ]);

        RaceResult::create([
            'race_id' => $completedRace->id,
            'driver_id' => $drivers[0]->id, // VER
            'grid_position' => 1,
            'finish_position' => 1,
            'position_text' => '1',
            'points' => 25,
            'has_fastest_lap' => false,
            'is_dotd' => false,
        ]);

        RaceResult::create([
            'race_id' => $completedRace->id,
            'driver_id' => $drivers[1]->id, // NOR
            'grid_position' => 2,
            'finish_position' => 2,
            'position_text' => '2',
            'points' => 18,
            'has_fastest_lap' => false,
            'is_dotd' => false,
        ]);

        RaceResult::create([
            'race_id' => $completedRace->id,
            'driver_id' => $drivers[2]->id, // LEC
            'grid_position' => 3,
            'finish_position' => 3,
            'position_text' => '3',
            'points' => 15,
            'has_fastest_lap' => false,
            'is_dotd' => false,
        ]);

        $response = $this->get(route('apexgrid.hub'));

        $response->assertOk();
        $response->assertSee('Juara: VER');
        $response->assertSee('P1 Winner');
        $response->assertSee($drivers[0]->full_name);
        $response->assertSee('P2');
        $response->assertSee('NOR');
        $response->assertSee('P3');
        $response->assertSee('LEC');
    }

    public function test_next_race_displays_circuit_characteristics_and_track_guide(): void
    {
        $this->createDrivers();

        $cotaRace = Race::create([
            'season' => (int) now()->year,
            'round' => 18,
            'race_name' => 'United States Grand Prix',
            'circuit_name' => 'Circuit of the Americas',
            'country' => 'United States',
            'fp1_starts_at' => now()->addDays(8),
            'quali_starts_at' => now()->addDays(9),
            'race_starts_at' => now()->addDays(10),
            'status' => 'scheduled',
        ]);

        $response = $this->get(route('apexgrid.hub'));

        $response->assertOk();
        $response->assertSee('Circuit of the Americas');
        $response->assertSee('5.513 km');
        $response->assertSee('56 Laps');
        $response->assertSee('2 Zona DRS');
        $response->assertSee('Charles Leclerc');
    }

    public function test_user_prediction_history_is_displayed_for_authenticated_player(): void
    {
        $drivers = $this->createDrivers();
        $user = User::factory()->create();

        $pastRace = Race::create([
            'season' => (int) now()->year,
            'round' => 1,
            'race_name' => 'Bahrain Grand Prix',
            'circuit_name' => 'Bahrain International Circuit',
            'country' => 'Bahrain',
            'fp1_starts_at' => now()->subDays(10),
            'quali_starts_at' => now()->subDays(9),
            'race_starts_at' => now()->subDays(8),
            'status' => 'completed',
        ]);

        Prediction::create([
            'user_id' => $user->id,
            'race_id' => $pastRace->id,
            'p1_driver_id' => $drivers[0]->id,
            'p2_driver_id' => $drivers[1]->id,
            'p3_driver_id' => $drivers[2]->id,
            'fl_driver_id' => $drivers[3]->id,
            'dotd_driver_id' => $drivers[4]->id,
            'predicted_dnf_count' => 2,
            'points_earned' => 50,
            'breakdown_json' => [
                'p1' => 25,
                'p2' => 10,
                'p3' => 10,
                'fastest_lap' => 5,
                'dotd' => 0,
                'dnf_count' => 0,
            ],
            'calculated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('apexgrid.hub'));

        $response->assertOk();
        $response->assertSee('Riwayat Prediksi');
        $response->assertSee('+50 PTS Diperoleh');
        $response->assertSee('Bahrain Grand Prix');
    }
}
