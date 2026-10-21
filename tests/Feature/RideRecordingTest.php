<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\RideRoute;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RideRecordingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Never run these persistence tests against the user's application DB.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->travelTo(now()->setDate(2026, 10, 21)->setTime(12, 0));
        Sanctum::actingAs(User::factory()->create());
    }

    private function recording(): array
    {
        return [
            'client_ride_id' => '12345678-1234-4234-8234-123456789012',
            'purpose' => 'replaced_trip',
            'replaced_transport' => 'car',
            'started_at' => '2026-10-16T10:00:00Z',
            'ended_at' => '2026-10-16T10:03:45Z',
            'distance_m' => 1000,
            'moving_seconds' => 200,
            'paused_seconds' => 25,
            'route' => [
                [[79.8612, 6.9271], [79.8612, 6.9271 + 500 / 111195]],
                [[80.8612, 7.9271], [80.8612, 7.9271 + 500 / 111195]],
            ],
        ];
    }

    public function test_a_segmented_ride_saves_server_rewards_once_and_updates_totals(): void
    {
        $body = $this->recording();
        $body['green_points'] = 99999;
        $body['estimated_co2_g'] = 99999;
        $saved = $this->postJson('/api/v1/rides', $body)
            ->assertCreated()
            ->assertJsonPath('data.ride.distance_m', 1000)
            ->assertJsonPath('data.ride.green_points', 7)
            ->assertJsonPath('data.ride.estimated_co2_g', 249)
            ->assertJsonPath('data.ride.average_speed_kmh', 18)
            ->assertJsonPath('data.ride.impact_status', 'calculated');
        $this->assertEquals($body['route'], RideRoute::firstOrFail()->segments);
        $this->postJson('/api/v1/rides', $body)->assertOk()->assertJsonPath('data.ride.green_points', 7);
        $this->assertSame(1, Ride::count());
        $this->assertSame(1, RideRoute::count());
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.summary.green_points', 7);
        $id = $saved->json('data.ride.id');
        $this->getJson("/api/v1/rides/{$id}/route")->assertOk()->assertJsonCount(2, 'data.features');
        $body['distance_m'] = 999;
        $this->postJson('/api/v1/rides', $body)->assertStatus(409);
    }

    public function test_non_replacement_rides_earn_no_points_even_with_a_supplied_transport(): void
    {
        foreach (['fitness', 'leisure', 'commute', 'nature_tour'] as $purpose) {
            $body = $this->recording();
            $body['client_ride_id'] = (string) Str::uuid();
            $body['purpose'] = $purpose;
            $body['ended_at'] = '2026-10-16T10:20:25Z';
            $body['moving_seconds'] = 1200;
            $this->postJson('/api/v1/rides', $body)->assertCreated()
                ->assertJsonPath('data.ride.green_points', 0)
                ->assertJsonPath('data.ride.estimated_co2_g', 0)
                ->assertJsonPath('data.ride.replaced_transport', null)
                ->assertJsonPath('data.ride.average_speed_kmh', 3);
        }
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.summary.green_points', 0);
    }

    public function test_short_slow_rides_use_whole_points_without_a_five_kmh_cutoff(): void
    {
        $body = $this->recording();
        $body['distance_m'] = 250;
        $body['moving_seconds'] = 600;
        $body['ended_at'] = '2026-10-16T10:10:25Z';
        $body['route'] = [[[79.8612, 6.9271], [79.8612, 6.9271 + 250 / 111195]]];
        $this->postJson('/api/v1/rides', $body)->assertCreated()
            ->assertJsonPath('data.ride.green_points', 0)
            ->assertJsonPath('data.ride.estimated_co2_g', 62)
            ->assertJsonPath('data.ride.average_speed_kmh', 1.5);
    }

    public function test_missing_gps_is_saved_without_points_or_carbon_credit(): void
    {
        $body = $this->recording();
        unset($body['route']);
        $this->postJson('/api/v1/rides', $body)->assertCreated()
            ->assertJsonPath('data.ride.green_points', 0)
            ->assertJsonPath('data.ride.estimated_co2_g', 0)
            ->assertJsonPath('data.ride.quality_status', 'insufficient_gps');
    }

    public function test_rewards_cannot_exceed_route_distance_and_do_not_assume_a_car(): void
    {
        $body = $this->recording();
        $body['distance_m'] = 2000;
        $body['replaced_transport'] = null;
        $this->postJson('/api/v1/rides', $body)->assertCreated()
            ->assertJsonPath('data.ride.distance_m', 1000)
            ->assertJsonPath('data.ride.green_points', 0)
            ->assertJsonPath('data.ride.estimated_co2_g', 0);
    }

    public function test_replaced_trip_filter_and_backfill_preserve_valid_rewards(): void
    {
        $user = User::firstOrFail();
        $leisure = Ride::factory()->for($user)->create(['purpose' => 'leisure', 'green_points' => 22]);
        $unconfirmed = Ride::factory()->for($user)->create(['purpose' => 'replaced_trip', 'replaced_transport' => null, 'green_points' => 10]);
        $replaced = Ride::factory()->for($user)->create(['purpose' => 'replaced_trip', 'replaced_transport' => 'car', 'green_points' => 60]);

        $migration = require database_path('migrations/2026_10_21_140000_remove_non_replacement_green_points.php');
        $migration->up();
        $migration->up();

        $this->assertSame(0, $leisure->fresh()->green_points);
        $this->assertSame(0, $unconfirmed->fresh()->green_points);
        $this->assertSame(60, $replaced->fresh()->green_points);
        $this->assertSame($leisure->distance_m, $leisure->fresh()->distance_m);
        $this->getJson('/api/v1/rides?purpose=replaced_trip')->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('meta.summary.green_points', 60);
    }

    public function test_bad_coordinates_and_inconsistent_or_impossible_measurements_are_rejected(): void
    {
        $body = $this->recording();
        $body['route'][0][0] = [181, 91];
        $this->postJson('/api/v1/rides', $body)->assertUnprocessable();
        $body = $this->recording();
        $body['moving_seconds'] = 1000;
        $this->postJson('/api/v1/rides', $body)->assertUnprocessable();
        $body['moving_seconds'] = 1;
        $this->postJson('/api/v1/rides', $body)->assertUnprocessable();
        $this->assertSame(0, Ride::count());
    }

    public function test_policy_is_shared_with_app_and_unconfigured_transport_is_not_invented(): void
    {
        $this->getJson('/api/v1/rides/policy')->assertOk()
            ->assertJsonPath('data.points_per_kg_co2', 10)
            ->assertJsonPath('data.co2_g_per_km.car', 249);
        $body = $this->recording();
        $body['replaced_transport'] = 'bus';
        $this->postJson('/api/v1/rides', $body)->assertCreated()
            ->assertJsonPath('data.ride.green_points', 0)
            ->assertJsonPath('data.ride.estimated_co2_g', null)
            ->assertJsonPath('data.ride.impact_status', 'unsupported_transport');
    }
}
