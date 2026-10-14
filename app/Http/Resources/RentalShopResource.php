<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalShopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'description' => $this->description, 'badge' => $this->badge, 'address' => $this->address, 'location_code' => $this->location_code, 'latitude' => $this->latitude, 'longitude' => $this->longitude, 'timezone' => $this->timezone, 'phone' => $this->phone, 'facilities' => $this->facilities ?? [], 'hours' => $this->hours ?? [], 'is_open' => null, 'closes_at' => null, 'distance_m' => $this->distance_m ?? null, 'rating_average' => null, 'rating_count' => 0, 'is_favorite' => (bool) ($this->is_favorite ?? false), 'fleet_totals' => $this->whenLoaded('bikes', fn () => $this->bikes->groupBy('type')->map(fn ($b) => $b->sum('stock_quantity')))];
    }
}
