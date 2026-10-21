<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\RideService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Run with: php artisan db:seed --class=IndependentDemoSeeder
 * New accounts use the local demo password: Strong!Pass1234
 */
class IndependentDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $accounts = [
                ['GreenRide Rentals', 'greenride.rentals@example.com', User::ROLE_PROVIDER, 'greenride_rentals'],
                ['EcoWheel Rentals', 'ecowheel.rentals@example.com', User::ROLE_PROVIDER, 'ecowheel_rentals'],
                ['CityCycle Rentals', 'citycycle.rentals@example.com', User::ROLE_PROVIDER, 'citycycle_rentals'],
                ['System Admin', 'admin@example.com', User::ROLE_ADMIN, 'system_admin'],
                ['Demo Rider One', 'rider.one@example.com', User::ROLE_RIDER, 'demo_rider_one'],
                ['Demo Rider Two', 'rider.two@example.com', User::ROLE_RIDER, 'demo_rider_two'],
            ];

            foreach ($accounts as [$name, $email, $role, $username]) {
                $user = User::firstOrCreate(['email' => $email], [
                    'name' => $name,
                    'role' => $role,
                    'password' => 'Strong!Pass1234',
                    'email_verified_at' => now(),
                ]);
                $user->profile()->firstOrCreate([], [
                    'username' => $username,
                    'bio' => 'GreenRide demo account',
                    'location' => 'Colombo',
                    'preferred_ride_type' => 'leisure',
                ]);

                $this->seedActivity($user);
            }
        });
    }

    private function seedActivity(User $user): void
    {
        $timezone = config('greenride.timezone', 'Asia/Colombo');
        $start = now($timezone)->subWeek()->startOfWeek()->setTime(7, 0);
        $service = app(RideService::class);
        $route = [[79.8612, 6.9271], [79.8612, 6.9371], [79.8812, 6.9371], [79.8812, 6.9271]];
        $rides = [];

        // Stable, user-scoped IDs keep these records separate from other seeds.
        foreach ([
            '796fdc8a-9da2-4b27-9eaf-000000000001',
            '796fdc8a-9da2-4b27-9eaf-000000000002',
        ] as $index => $clientRideId) {
            $ride = $user->rides()->where('client_ride_id', $clientRideId)->first();
            if (! $ride) {
                $started = $start->copy()->addDays($index * 2);
                $ride = $service->store($user, [
                    'client_ride_id' => $clientRideId,
                    'purpose' => $index === 0 ? 'leisure' : 'replaced_trip',
                    'replaced_transport' => $index === 0 ? null : 'car',
                    'started_at' => $started->copy()->utc()->toIso8601String(),
                    'ended_at' => $started->copy()->addMinutes(22)->utc()->toIso8601String(),
                    'moving_seconds' => 1200,
                    'paused_seconds' => 120,
                    'route' => [$index === 0 ? $route : array_reverse($route)],
                ]);
            }
            $rides[] = $ride;
        }

        // Both rides exceed 5 km together; keep the goal tied to their original week.
        $periodStart = $rides[0]->started_at->copy()->setTimezone($timezone)->startOfWeek();
        $goal = [
            'type' => 'distance',
            'unit' => 'meters',
            'target' => 5000,
            'period' => 'weekly',
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodStart->copy()->endOfWeek()->toDateString(),
        ];
        $user->goals()->firstOrCreate([
            'client_goal_id' => 'e846e6f0-e612-4d10-a527-000000000001',
        ], $goal + [
            'request_hash' => hash('sha256', json_encode($goal, JSON_THROW_ON_ERROR)),
            'completed_at' => $rides[1]->ended_at,
        ]);
    }
}
