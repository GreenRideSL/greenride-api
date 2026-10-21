<?php

return ['timezone' => 'Asia/Colombo', 'pagination' => ['default' => 20, 'max' => 50], 'ride' => [
    'points_per_kg_co2' => 10,
    'daily_bonus_points' => 5,
    'daily_bonus_min_distance_m' => 1000,
    'green_index_scale' => 20,
    'green_points_policy_version' => 'carbon-daily-v1',
    // Approximate US passenger-vehicle tailpipe baseline: 400 g/mile ~= 249 g/km.
    // An estimate, not a Sri Lanka-specific factor or a carbon-credit claim.
    // https://www.epa.gov/greenvehicles/greenhouse-gas-emissions-typical-passenger-vehicle
    'co2_g_per_km' => ['car' => 249],
    'co2_source_url' => 'https://www.epa.gov/greenvehicles/greenhouse-gas-emissions-typical-passenger-vehicle',
    // Basic measurement sanity limit, not a cycling/walking classifier.
    'max_average_speed_kmh' => 108,
], 'rental' => ['quote_ttl_minutes' => 10, 'max_hours' => 8, 'service_fee_minor' => null, 'currency' => 'LKR']];
