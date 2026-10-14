<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserProfile> */
class UserProfileFactory extends Factory
{
    protected $model = UserProfile::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'username' => fake()->unique()->userName(), 'bio' => fake()->sentence(), 'location' => fake()->city(), 'preferred_ride_type' => fake()->randomElement(['commute', 'leisure', 'fitness', 'nature_tour'])];
    }
}
