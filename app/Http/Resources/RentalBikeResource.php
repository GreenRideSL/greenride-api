<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalBikeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'shop_id' => $this->shop_id, 'name' => $this->name, 'type' => $this->type, 'description' => $this->description, 'image_urls' => $this->image_urls ?? [], 'features' => $this->features ?? [], 'specs' => $this->specs ?? [], 'stock_quantity' => $this->stock_quantity, 'hourly_rate_minor' => $this->hourly_rate_minor, 'currency' => $this->currency, 'rating_average' => null, 'rating_count' => 0, 'is_favorite' => (bool) ($this->is_favorite ?? false), 'is_active' => (bool) $this->is_active, 'shop' => $this->whenLoaded('shop', fn () => ['id' => $this->shop->id, 'name' => $this->shop->name, 'address' => $this->shop->address])];
    }
}
