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

        $pointsPerKm = max(0, (float) config('greenride.ride.points_per_km', 5));
        $factors = config('greenride.ride.co2_g_per_km', []);
        $factor = $replacedTransport === null ? 0 : ($factors[$replacedTransport] ?? null);

        return [
            // Only confirmed replacement trips earn points; no flat ride bonus.
            'green_points' => $replacedTransport === null ? 0 : (int) floor($distanceMeters * $pointsPerKm / 1000),
            'estimated_co2_g' => $factor === null ? null : (int) round($distanceMeters * $factor / 1000),
            'impact_status' => $factor === null ? 'unsupported_transport' : 'calculated',
        ];
    }
}
