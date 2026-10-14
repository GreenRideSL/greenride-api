<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Goal> */
class GoalFactory extends Factory
{
    protected $model = Goal::class;

    public function definition(): array
    {
        $type = fake()->randomElement(['distance', 'rides', 'duration']);

        return ['user_id' => User::factory(), 'client_goal_id' => fake()->uuid(), 'request_hash' => hash('sha256', fake()->uuid()), 'type' => $type, 'unit' => $type === 'distance' ? 'meters' : ($type === 'duration' ? 'seconds' : 'rides'), 'target' => $type === 'distance' ? 25000 : ($type === 'duration' ? 7200 : 5), 'period' => 'weekly', 'period_start' => now()->startOfWeek()->toDateString(), 'period_end' => now()->endOfWeek()->toDateString(), 'completed_at' => null];
    }

    public function completed(): static
    {
        return $this->state(['completed_at' => now()->subDay()]);
    }

    public function expired(): static
    {
        return $this->state(['period_start' => now()->subWeeks(2)->toDateString(), 'period_end' => now()->subWeek()->toDateString()]);
    }
}
