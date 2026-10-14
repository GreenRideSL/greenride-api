<?php

namespace Database\Factories;

use App\Models\RentalBike;
use App\Models\RentalQuote;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Reservation> */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        $bike = RentalBike::factory();
        $start = now()->addDays(2)->setTime(9, 0);
        $end = $start->copy()->addHours(3);

        return ['user_id' => User::factory(), 'bike_id' => $bike, 'quote_id' => RentalQuote::factory(), 'client_request_id' => fake()->uuid(), 'request_hash' => hash('sha256', fake()->uuid()), 'starts_at' => $start, 'ends_at' => $end, 'status' => 'pending', 'rider_name' => fake()->name(), 'rider_email' => fake()->safeEmail(), 'rider_phone' => '+94770000000', 'bike_snapshot' => ['name' => 'Demo Bike'], 'shop_snapshot' => ['name' => 'Demo Shop'], 'pricing_snapshot' => ['currency' => 'LKR', 'total_minor' => 4500], 'cancelled_at' => null];
    }

    public function confirmed(): static
    {
        return $this->state(['status' => 'confirmed']);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => 'cancelled', 'cancelled_at' => now()]);
    }
}
