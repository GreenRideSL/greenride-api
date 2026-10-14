<?php

namespace Database\Factories;

use App\Models\EmergencyContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmergencyContact> */
class EmergencyContactFactory extends Factory
{
    protected $model = EmergencyContact::class;

    public function definition(): array
    {
        return ['name' => 'Demo Emergency Service', 'category' => 'emergency', 'phone' => '+94770000000', 'description' => fake()->sentence(), 'sort_order' => fake()->numberBetween(1, 20), 'is_active' => true, 'verified_at' => now(), 'source_url' => null];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
