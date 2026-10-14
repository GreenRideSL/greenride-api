<?php

namespace Database\Factories;

use App\Models\Ride;
use App\Models\RideRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RideRoute> */
class RideRouteFactory extends Factory
{
    protected $model = RideRoute::class;

    public function definition(): array
    {
        return ['ride_id' => Ride::factory(), 'segments' => [[[79.8612, 6.9271], [79.8620, 6.9280], [79.8630, 6.9290]]]];
    }
}
