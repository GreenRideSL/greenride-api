<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalQuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'bike_id' => $this->bike_id, 'shop_id' => $this->bike?->shop_id, 'starts_at' => $this->starts_at->utc()->toIso8601String(), 'ends_at' => $this->ends_at->utc()->toIso8601String(), 'duration_seconds' => $this->duration_seconds, 'billable_hours' => $this->billable_hours, 'currency' => $this->currency, 'hourly_rate_minor' => $this->hourly_rate_minor, 'subtotal_minor' => $this->subtotal_minor, 'service_fee_minor' => $this->service_fee_minor, 'total_minor' => $this->total_minor, 'available_quantity' => $this->available_quantity, 'expires_at' => $this->expires_at->utc()->toIso8601String(), 'pricing_version' => $this->pricing_version];
    }
}
