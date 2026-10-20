<?php

namespace Database\Factories;

use App\Models\RentalShop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RentalShop> */
class RentalShopFactory extends Factory
{
    protected $model = RentalShop::class;

    public function definition(): array
    {
        return ['owner_id' => User::factory()->provider(), 'public_id' => 'H-'.strtoupper(fake()->unique()->bothify('??######')), 'image_urls' => [], 'accepting_rentals' => true, 'currency' => 'LKR', 'rating_average' => null, 'rating_count' => 0, 'seed_key' => 'demo_shop_'.fake()->unique()->numberBetween(1000, 999999), 'name' => fake()->company().' Bike Hire', 'description' => fake()->sentence(), 'badge' => fake()->randomElement(['Popular', 'Verified', 'Eco Pick']), 'address' => fake()->streetAddress().', Colombo', 'location_code' => fake()->randomElement(['colombo_centre', 'colombo_north', 'colombo_south']), 'latitude' => fake()->randomFloat(7, 6.85, 7.05), 'longitude' => fake()->randomFloat(7, 79.80, 79.95), 'timezone' => 'Asia/Colombo', 'phone' => '+94770000000', 'hours' => ['monday' => [['open' => '08:00', 'close' => '18:00']], 'tuesday' => [['open' => '08:00', 'close' => '18:00']], 'wednesday' => [['open' => '08:00', 'close' => '18:00']], 'thursday' => [['open' => '08:00', 'close' => '18:00']], 'friday' => [['open' => '08:00', 'close' => '18:00']], 'saturday' => [['open' => '09:00', 'close' => '17:00']], 'sunday' => [['open' => '09:00', 'close' => '14:00']]], 'facilities' => ['Free Helmets', 'Locks Included', 'Repair Stand'], 'is_active' => true];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
