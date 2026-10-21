<?php

namespace App\Services;

class ImpactCalculator
{
    public function calculate(?int $distanceMeters, ?string $replacedTransport, bool $eligible = true): array
    {
        $distanceMeters = max(0, $distanceMeters ?? 0);
        if (! $eligible || $distanceMeters === 0) {
            return ['estimated_co2_g' => 0, 'green_points' => 0, 'impact_status' => 'insufficient_gps'];
        }

        $factors = config('greenride.ride.co2_g_per_km', []);
        $factor = $replacedTransport === null ? 0 : ($factors[$replacedTransport] ?? null);
        $co2 = $factor === null ? null : (int) round($distanceMeters * $factor / 1000);

        return [
            // The daily reward service adds the single qualifying-day bonus.
            'green_points' => $this->carbonPoints($co2),
            'estimated_co2_g' => $co2,
            'impact_status' => $factor === null ? 'unsupported_transport' : 'calculated',
        ];
    }

    public function carbonPoints(?int $grams): int
    {
        return (int) floor(max(0, $grams ?? 0) * max(0, (float) config('greenride.ride.points_per_kg_co2', 10)) / 1000);
    }
}
