<?php

namespace App\Services;

class ImpactCalculator
{
    public function calculate(?int $distanceMeters, ?string $replacedTransport): array
    {
        return ['estimated_co2_g' => null, 'green_points' => null, 'impact_status' => 'unconfigured'];
    }
}
