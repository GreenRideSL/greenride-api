<?php

namespace Database\Factories;

use App\Models\Achievement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Achievement> */
class AchievementFactory extends Factory
{
    protected $model = Achievement::class;

    public function definition(): array
    {
        return ['code' => 'demo_'.fake()->unique()->slug(), 'title' => fake()->words(3, true), 'description' => fake()->sentence(), 'rule_code' => 'demo_rule', 'threshold' => null, 'enabled' => true, 'icon_key' => 'demo_badge', 'sort_order' => fake()->numberBetween(1, 100)];
    }
}
