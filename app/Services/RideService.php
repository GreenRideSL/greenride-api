<?php

namespace App\Services;

use App\Models\Ride;
use App\Models\RideRoute;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RideService
{
    public function __construct(private ImpactCalculator $impact) {}

    public function store(User $user, array $data): Ride
    {
        $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        $existing = $user->rides()->where('client_ride_id', $data['client_ride_id'])->first();
        if ($existing) {
            if ($existing->request_hash !== $hash) {
                abort(409, 'client_ride_id was already used with different data.');
            }

return $existing;
        }

return DB::transaction(function () use ($user, $data, $hash) {
            $duration = max(0, strtotime($data['ended_at']) - strtotime($data['started_at']));
            $impact = $this->impact->calculate($data['distance_m'] ?? null, $data['replaced_transport'] ?? null);
            $ride = $user->rides()->create(array_merge($data, ['request_hash' => $hash, 'duration_seconds' => $duration], $impact));
            if (! empty($data['route'])) {
                RideRoute::create(['ride_id' => $ride->id, 'segments' => $data['route']]);
            }

return $ride;
        });
    }
}
