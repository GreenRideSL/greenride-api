<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalBikeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['public_id' => $this->public_id, 'is_available' => $this->is_available, 'can_edit' => $request->user()?->can('update', $this->resource) ?? false, 'id' => $this->id, 'shop_id' => $this->shop_id, 'name' => $this->name, 'type' => $this->type, 'description' => $this->description, 'image_urls' => $this->image_urls ?? [], 'features' => $this->features ?? [], 'specs' => $this->specs ?? [], 'stock_quantity' => $this->stock_quantity, 'hourly_rate_minor' => $this->hourly_rate_minor, 'currency' => $this->currency, 'rating_average' => $this->rating_average, 'rating_count' => $this->rating_count, 'is_favorite' => $request->user() ? \Illuminate\Support\Facades\DB::table('favorite_bikes')->where('user_id', $request->user()->id)->where('bike_id', $this->id)->exists() : false, 'is_active' => (bool) $this->is_active, 'shop' => $this->whenLoaded('shop', fn () => new RentalShopResource($this->shop))];
    }
}
