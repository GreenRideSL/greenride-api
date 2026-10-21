<?php

namespace App\Services;

use App\Models\Ride;
use App\Models\RideRoute;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RideService
{
    public function __construct(private ImpactCalculator $impact, private GreenPointsService $rewards, private AchievementService $achievements) {}

    public function store(User $user, array $data): Ride
    {
        $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        $existing = $user->rides()->where('client_ride_id', $data['client_ride_id'])->first();
        if ($existing) {
            return $this->existingRide($existing, $hash);
        }

        try {
            return DB::transaction(function () use ($user, $data, $hash) {
                // Serialize reward allocation for this rider, including uploads
                // from multiple devices and retries racing each other.
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                if ($old = $user->rides()->where('client_ride_id', $data['client_ride_id'])->first()) {
                    return $this->existingRide($old, $hash);
                }
                if (Carbon::parse($data['ended_at'])->gt(now()->addMinutes(5))) {
                    throw ValidationException::withMessages(['ended_at' => 'A ride cannot finish in the future.']);
                }
                $duration = max(0, strtotime($data['ended_at']) - strtotime($data['started_at']));
                $paused = $data['paused_seconds'] ?? 0;
                $active = $data['moving_seconds'] ?? max(0, $duration - $paused);
                if ($duration > 604800 || $active + $paused > $duration + 1) {
                    throw ValidationException::withMessages(['moving_seconds' => 'Ride times must fit within the recorded session.']);
                }

                $segments = $data['route'] ?? [];
                unset($data['route']);
                $routeDistance = $this->routeDistance($segments);
                $distance = $data['distance_m'] ?? (int) round($routeDistance);
                // Never reward more distance than the submitted route supports.
                if ($segments !== []) {
                    $distance = min($distance, (int) round($routeDistance));
                }
                $speed = $active > 0 ? $distance / $active * 3.6 : 0;
                if (($distance > 0 && $active === 0) || $speed > config('greenride.ride.max_average_speed_kmh', 108)) {
                    throw ValidationException::withMessages(['distance_m' => 'Distance and active time do not form a plausible recording.']);
                }
                $eligible = $routeDistance > 0 && $distance > 0 && $active > 0;
                $transport = $data['purpose'] === 'replaced_trip' ? ($data['replaced_transport'] ?? null) : null;
                $impact = $this->impact->calculate($distance, $transport, $eligible);
                if (($impact['estimated_co2_g'] ?? 0) > 0 && $user->rides()
                    ->where('quality_status', 'accepted')->where('purpose', 'replaced_trip')
                    ->where('estimated_co2_g', '>', 0)
                    ->where('started_at', '<', Carbon::parse($data['ended_at'])->utc())
                    ->where('ended_at', '>', Carbon::parse($data['started_at'])->utc())->exists()) {
                    throw ValidationException::withMessages(['started_at' => 'A rewarded ride already covers these times.']);
                }
                $ride = $user->rides()->create(array_merge($data, [
                    'request_hash' => $hash,
                    'duration_seconds' => $duration,
                    'moving_seconds' => $active,
                    'paused_seconds' => $paused,
                    'distance_m' => $distance,
                    'average_speed_kmh' => round($speed, 2),
                    'replaced_transport' => $transport,
                    'quality_status' => $eligible ? 'accepted' : 'insufficient_gps',
                ], $impact));
                if ($segments !== []) {
                    RideRoute::create(['ride_id' => $ride->id, 'segments' => $segments]);
                }
                $this->rewards->syncDay($user, $ride->started_at);
                $this->achievements->forUser($user);

                return $ride->refresh();
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            // A simultaneous retry may win the unique user/client_ride_id insert.
            $existing = $user->rides()->where('client_ride_id', $data['client_ride_id'])->first();
            if (! $existing) {
                throw $exception;
            }

            return $this->existingRide($existing, $hash);
        }
    }

    private function existingRide(Ride $ride, string $hash): Ride
    {
        abort_unless(hash_equals($ride->request_hash, $hash), 409, 'client_ride_id was already used with different data.');

        return $ride;
    }

    private function routeDistance(array $segments): float
    {
        $distance = 0.0;
        foreach ($segments as $segment) {
            for ($i = 1, $count = count($segment); $i < $count; $i++) {
                [$lon1, $lat1] = $segment[$i - 1];
                [$lon2, $lat2] = $segment[$i];
                $latDelta = deg2rad($lat2 - $lat1);
                $lonDelta = deg2rad($lon2 - $lon1);
                $a = sin($latDelta / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;
                $distance += 6371000 * 2 * asin(sqrt(min(1, max(0, $a))));
            }
        }

        return $distance;
    }
}
