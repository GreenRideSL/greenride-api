<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\User;
use App\Services\GoalProgressService;
use Database\Seeders\IndependentDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IndependentDemoSeederTest extends TestCase
{
    public function test_it_seeds_standalone_accounts_with_earned_goals_and_can_be_rerun(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->travelTo(now()->setDate(2026, 10, 21)->startOfDay());

        $this->seed(IndependentDemoSeeder::class);

        $expected = [
            'greenride.rentals@example.com' => ['GreenRide Rentals', User::ROLE_PROVIDER],
            'ecowheel.rentals@example.com' => ['EcoWheel Rentals', User::ROLE_PROVIDER],
            'citycycle.rentals@example.com' => ['CityCycle Rentals', User::ROLE_PROVIDER],
            'admin@example.com' => ['System Admin', User::ROLE_ADMIN],
            'rider.one@example.com' => ['Demo Rider One', User::ROLE_RIDER],
            'rider.two@example.com' => ['Demo Rider Two', User::ROLE_RIDER],
        ];
        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseCount('user_profiles', 6);
        $this->assertDatabaseCount('rides', 12);
        $this->assertDatabaseCount('ride_routes', 12);
        $this->assertDatabaseCount('goals', 6);

        foreach (User::all() as $user) {
            $this->assertSame($expected[$user->email], [$user->name, $user->role]);
            $this->assertTrue(Hash::check('Strong!Pass1234', $user->password));
            $this->assertNotNull($user->email_verified_at);
            $this->assertSame(2, $user->rides()->where('quality_status', 'accepted')->count());
            $this->assertTrue($user->rides()->where('estimated_co2_g', '>', 0)->exists());
        }
        foreach (Goal::all() as $goal) {
            $snapshot = app(GoalProgressService::class)->snapshot($goal);
            // Verify the actual rides earned completion, independently of completed_at.
            $this->assertGreaterThanOrEqual($goal->target, $snapshot['current']);
            $this->assertSame('completed', $snapshot['status']);
            $this->assertNotNull($goal->completed_at);
        }

        $before = [];
        foreach (['users', 'user_profiles', 'rides', 'ride_routes', 'goals'] as $table) {
            $before[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $admin->update(['password' => 'Changed!Pass5678']);
        $before['users'] = DB::table('users')->orderBy('id')->get()->toJson();

        $this->travel(2)->weeks();
        $this->seed(IndependentDemoSeeder::class);

        foreach ($before as $table => $rows) {
            $this->assertSame($rows, DB::table($table)->orderBy('id')->get()->toJson(), $table);
        }
        foreach (['rental_shops', 'rental_bikes', 'rental_quotes', 'reservations', 'favorite_shops', 'favorite_bikes'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->travelBack();
    }
}
