<?php

namespace Database\Factories;

use App\Models\Ride;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ride> */
class RideFactory extends Factory
{
    protected $model = Ride::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-30 days', '-2 hours');
        $end = (clone $start);
        $end->modify('+'.fake()->numberBetween(15, 120).' minutes');

        return ['user_id' => User::factory(), 'client_ride_id' => fake()->uuid(), 'request_hash' => hash('sha256', fake()->uuid()), 'purpose' => fake()->randomElement(['replaced_trip', 'commute', 'fitness', 'leisure', 'nature_tour']), 'replaced_transport' => null, 'started_at' => $start, 'ended_at' => $end, 'duration_seconds' => null, 'distance_m' => fake()->numberBetween(1500, 30000), 'moving_seconds' => fake()->numberBetween(600, 6000), 'paused_seconds' => fake()->numberBetween(0, 900), 'average_speed_kmh' => fake()->randomFloat(2, 8, 28), 'elevation_gain_m' => fake()->numberBetween(0, 500), 'estimated_co2_g' => null, 'green_points' => null, 'impact_status' => 'unconfigured', 'quality_status' => 'accepted'];
    }
}
