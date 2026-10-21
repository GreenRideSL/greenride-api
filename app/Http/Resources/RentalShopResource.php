<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalShopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $slots = $this->resource->todayHours();
        return ['owner_id' => $this->owner_id, 'public_id' => $this->public_id,
            'can_edit' => $request->user()?->can('update', $this->resource) ?? false,
            'image_urls' => $this->image_urls ?? [], 'currency' => $this->currency,
            'accepting_rentals' => $this->accepting_rentals,
            'is_published' => (bool) $this->is_published,
            'opens_at' => $slots[0]['open'] ?? null,
            'bikes' => $this->whenLoaded('bikes', fn () => RentalBikeResource::collection($this->bikes->where('is_active', true)->values())),
            'id' => $this->id, 'name' => $this->name, 'description' => $this->description, 'badge' => $this->badge, 'address' => $this->address, 'location_code' => $this->location_code, 'latitude' => $this->latitude, 'longitude' => $this->longitude, 'timezone' => $this->timezone, 'phone' => $this->phone, 'facilities' => $this->facilities ?? [], 'hours' => $this->hours ?? [], 'is_open' => $this->resource->isOpen(), 'closes_at' => $slots[0]['close'] ?? null, 'distance_m' => $this->distance_m ?? null, 'rating_average' => $this->rating_average, 'rating_count' => $this->rating_count, 'is_favorite' => $request->user() ? \Illuminate\Support\Facades\DB::table('favorite_shops')->where('user_id', $request->user()->id)->where('shop_id', $this->id)->exists() : false, 'fleet_totals' => $this->whenLoaded('bikes', fn () => (object) $this->bikes->where('is_active', true)->where('is_available', true)->groupBy('type')->map(fn ($b) => $b->sum('stock_quantity'))->all())];
    }
}
