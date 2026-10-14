<?php

namespace Database\Factories;

use App\Models\RentalBike;
use App\Models\RentalQuote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RentalQuote> */
class RentalQuoteFactory extends Factory
{
    protected $model = RentalQuote::class;

    public function definition(): array
    {
        $start = now()->addDays(2)->setTime(9, 0);
        $end = $start->copy()->addHours(3);
        $rate = 1500;

        return ['user_id' => User::factory(), 'bike_id' => RentalBike::factory(), 'starts_at' => $start, 'ends_at' => $end, 'duration_seconds' => 10800, 'billable_hours' => 3, 'currency' => 'LKR', 'hourly_rate_minor' => $rate, 'subtotal_minor' => $rate * 3, 'service_fee_minor' => 0, 'total_minor' => $rate * 3, 'available_quantity' => 5, 'expires_at' => now()->addMinutes(10), 'pricing_version' => 1, 'used' => false];
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }
}
