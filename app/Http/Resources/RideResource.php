<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RideResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'client_ride_id' => $this->client_ride_id, 'purpose' => $this->purpose, 'replaced_transport' => $this->replaced_transport, 'started_at' => $this->started_at?->utc()->toIso8601String(), 'ended_at' => $this->ended_at?->utc()->toIso8601String(), 'duration_seconds' => $this->duration_seconds, 'distance_m' => $this->distance_m, 'moving_seconds' => $this->moving_seconds, 'paused_seconds' => $this->paused_seconds, 'average_speed_kmh' => $this->average_speed_kmh, 'elevation_gain_m' => $this->elevation_gain_m, 'estimated_co2_g' => $this->estimated_co2_g, 'green_points' => $this->green_points, 'impact_status' => $this->impact_status, 'quality_status' => $this->quality_status, 'route' => $this->whenLoaded('route', fn () => $this->route?->segments ?? [])];
    }
}
