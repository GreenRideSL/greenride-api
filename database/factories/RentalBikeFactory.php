<?php

namespace Database\Factories;

use App\Models\RentalBike;
use App\Models\RentalShop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RentalBike> */
class RentalBikeFactory extends Factory
{
    protected $model = RentalBike::class;

    public function definition(): array
    {
        $type = fake()->randomElement(['Electric', 'Road', 'Mountain']);

        return ['public_id' => 'B-'.strtoupper(fake()->unique()->bothify('??######')), 'is_available' => true, 'rating_average' => null, 'rating_count' => 0, 'shop_id' => RentalShop::factory(), 'seed_key' => 'demo_bike_'.fake()->unique()->numberBetween(1000, 999999), 'name' => $type.' Explorer '.fake()->numberBetween(1, 99), 'type' => $type, 'description' => fake()->sentence(12), 'image_urls' => [], 'features' => ['Helmet Included', 'Adjustable Seat'], 'specs' => [['key' => 'frame', 'label' => 'Frame', 'value' => 'Aluminium'], ['key' => 'gears', 'label' => 'Gears', 'value' => (string) fake()->numberBetween(7, 21)]], 'stock_quantity' => fake()->numberBetween(2, 12), 'hourly_rate_minor' => fake()->numberBetween(800, 2500), 'currency' => 'LKR', 'pricing_version' => 1, 'is_active' => true];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
