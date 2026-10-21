<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GreenPointsTest extends TestCase
{
    private User $rider;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->travelTo(Carbon::parse('2026-10-21T12:00:00Z'));
        $this->rider = User::factory()->create();
        Sanctum::actingAs($this->rider);
    }

    private function recording(string $start, int $meters = 1000): array
    {
        return ['client_ride_id' => (string) Str::uuid(), 'purpose' => 'replaced_trip', 'replaced_transport' => 'car',
            'started_at' => $start, 'ended_at' => Carbon::parse($start)->addMinutes(5)->toIso8601String(),
            'moving_seconds' => 300, 'distance_m' => $meters,
            'route' => [[[79.8612, 6.9271], [79.8612, 6.9271 + $meters / 111195]]]];
    }

    public function test_daily_bonus_is_once_per_user_with_safe_retries_late_uploads_and_overlap_rejection(): void
    {
        $first = $this->recording('2026-10-20T10:10:00Z', 600);
        $this->postJson('/api/v1/rides', $first)->assertCreated()->assertJsonPath('data.ride.green_points', 1);
        $second = $this->recording('2026-10-20T10:20:00Z', 400);
        $this->postJson('/api/v1/rides', $second)->assertCreated()->assertJsonPath('data.ride.green_points', 6);
        $this->postJson('/api/v1/rides', $second)->assertOk()->assertJsonPath('data.ride.green_points', 6);
        $this->assertSame(7, (int) $this->rider->rides()->sum('green_points'));
        $this->assertSame(1, DB::table('ride_daily_rewards')->where('bonus_points', 5)->count());
        $this->postJson('/api/v1/rides', $this->recording('2026-10-20T10:00:00Z', 300))->assertCreated();
        $this->assertSame(8, (int) $this->rider->rides()->sum('green_points'));
        $this->assertSame(1, DB::table('ride_daily_rewards')->where('bonus_points', 5)->count());
        $this->postJson('/api/v1/rides', $this->recording('2026-10-20T10:20:00Z', 400))->assertUnprocessable();
        $this->postJson('/api/v1/rides', $this->recording('2026-10-22T10:00:00Z'))->assertUnprocessable();
        $this->postJson('/api/v1/rides', $this->recording('2026-10-21T10:00:00Z'))->assertCreated()->assertJsonPath('data.ride.green_points', 7);
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.green_index.weekly_green_points', 15)
            ->assertJsonPath('data.green_index.value', 42.86)->assertJsonPath('data.summary.green_points', 15);
        $this->getJson('/api/v1/achievements')->assertOk()->assertJsonPath('data.green_points', 15);
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/rides', $first)->assertCreated()->assertJsonPath('data.ride.green_points', 1);
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.green_index.weekly_green_points', 1);
    }

    public function test_local_week_boundaries_exclude_previous_week_points_and_unqualified_rides(): void
    {
        $this->postJson('/api/v1/rides', $this->recording('2026-10-18T18:20:00Z'))->assertCreated(); // Sunday 23:50.
        $this->postJson('/api/v1/rides', $this->recording('2026-10-18T18:40:00Z'))->assertCreated(); // Monday 00:10.
        foreach (['leisure', 'unsupported', 'no_gps'] as $kind) {
            $body = $this->recording('2026-10-20T08:00:00Z');
            if ($kind === 'leisure') {
                $body['purpose'] = 'leisure';
            }
            if ($kind === 'unsupported') {
                $body['replaced_transport'] = 'bus';
            }
            if ($kind === 'no_gps') {
                unset($body['route']);
            }
            $this->postJson('/api/v1/rides', $body)->assertCreated()->assertJsonPath('data.ride.green_points', 0);
        }
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.green_index.period_start', '2026-10-19')
            ->assertJsonPath('data.green_index.period_end', '2026-10-25')
            ->assertJsonPath('data.green_index.weekly_green_points', 7)->assertJsonPath('data.green_index.value', 25.93)
            ->assertJsonPath('data.summary.green_points', 14)->assertJsonPath('data.green_index.policy_version', 'carbon-daily-v1');
    }

    public function test_reward_backfill_is_repeatable_and_removes_obsolete_points(): void
    {
        $body = $this->recording('2026-10-20T08:00:00Z');
        $id = $this->postJson('/api/v1/rides', $body)->assertCreated()->json('data.ride.id');
        Ride::whereKey($id)->update(['green_points' => 999]);
        $legacy = Ride::factory()->create(['user_id' => $this->rider->id, 'purpose' => 'leisure', 'green_points' => 999]);
        $migration = require database_path('migrations/2026_10_21_160000_add_daily_green_rewards.php');
        $migration->up();
        $migration->up();
        $this->assertSame(7, Ride::findOrFail($id)->green_points);
        $this->assertSame(0, $legacy->fresh()->green_points);
        $this->assertSame(1, DB::table('ride_daily_rewards')->where('user_id', $this->rider->id)->where('bonus_points', 5)->count());
        $this->postJson('/api/v1/rides', $body)->assertOk()->assertJsonPath('data.ride.green_points', 7);
    }
}
