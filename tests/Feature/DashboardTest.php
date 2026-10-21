<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\User;
use App\Services\GoalProgressService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'greenride.timezone' => 'Asia/Colombo']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        Carbon::setTestNow(Carbon::parse('2026-10-21 12:00:00', 'Asia/Colombo'));
        Sanctum::actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_home_initializes_the_same_automatic_weekly_goals_as_the_goals_screen(): void
    {
        $data = $this->getJson('/api/v1/dashboard')->assertOk()->json('data');
        $this->assertSame(0, $data['summary']['total_rides']);
        $this->assertSame(0, $data['summary']['green_points']);
        $this->assertSame(0, $data['summary']['distance_m']);
        $this->assertSame('weekly_rides', $data['weekly_goal']['system_key']);
        $this->assertSame(0, $data['weekly_goal']['current']);
        $this->assertSame(5, $data['weekly_goal']['target']);
        $this->getJson('/api/v1/goals')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.weekly_goal.id', $data['weekly_goal']['id']);
        $this->assertSame(2, User::firstOrFail()->goals()->count());
        $this->assertSame(array_fill(0, 7, 0), array_column($data['activity']['days'], 'value'));
        $this->assertSame('calculated', $data['green_index']['status']);
        $this->assertSame(0, $data['green_index']['value']);
        $this->assertSame(0, $data['green_index']['weekly_green_points']);
        $this->assertCount(3, $data['achievement_preview']);
        $this->assertNull($data['achievement_preview'][0]['unlocked_at']);
    }

    public function test_activity_uses_local_week_boundaries_and_only_the_users_accepted_rides(): void
    {
        $user = User::firstOrFail();
        foreach ([
            ['2026-10-18T20:00:00Z', 3000, 'accepted'], // Monday in Colombo.
            ['2026-10-21T01:00:00Z', 2000, 'accepted'],
            ['2026-10-18T18:00:00Z', 7000, 'accepted'], // Previous local week.
            ['2026-10-25T18:30:00Z', 9000, 'accepted'], // Next local week.
            ['2026-10-21T02:00:00Z', 8000, 'rejected'],
        ] as [$date, $distance, $quality]) {
            Ride::factory()->create(['user_id' => $user->id, 'started_at' => $date, 'ended_at' => Carbon::parse($date)->addHour(), 'distance_m' => $distance, 'quality_status' => $quality]);
        }
        Ride::factory()->create(['started_at' => '2026-10-21T01:00:00Z', 'distance_m' => 50000]);

        $response = $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.activity.today', '2026-10-21');
        $this->assertSame([3000, 0, 2000, 0, 0, 0, 0], array_column($response->json('data.activity.days'), 'value'));
    }

    public function test_goal_preview_prioritizes_personal_goals_and_includes_monthly_targets(): void
    {
        $user = User::firstOrFail();
        Ride::factory()->count(2)->create(['user_id' => $user->id, 'started_at' => '2026-10-21T01:00:00Z', 'distance_m' => 2500]);
        $this->postJson('/api/v1/goals', ['client_goal_id' => (string) Str::uuid(), 'type' => 'distance', 'target' => 25000, 'period' => 'weekly'])->assertCreated();
        $goal = $this->postJson('/api/v1/goals', ['client_goal_id' => (string) Str::uuid(), 'type' => 'rides', 'target' => 5, 'period' => 'weekly'])->assertCreated()->json('data.goal');
        app(GoalProgressService::class)->ensureWeeklyGoals($user);

        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.weekly_goal.id', $goal['id'])
            ->assertJsonPath('data.weekly_goal.unit', 'rides')
            ->assertJsonPath('data.weekly_goal.current', 2)
            ->assertJsonPath('data.weekly_goal.progress', 0.4);
        $monthly = $this->postJson('/api/v1/goals', ['client_goal_id' => (string) Str::uuid(), 'type' => 'distance', 'target' => 100000, 'period' => 'monthly'])->assertCreated()->json('data.goal');
        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.weekly_goal.id', $monthly['id'])
            ->assertJsonPath('data.weekly_goal.period', 'monthly')
            ->assertJsonPath('data.weekly_goal.current', 5000);
    }
}
