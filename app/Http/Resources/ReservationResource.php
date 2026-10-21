<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'client_request_id' => $this->client_request_id, 'bike_id' => $this->bike_id,
            'status' => $this->status, 'starts_at' => $this->starts_at->utc()->toIso8601String(),
            'ends_at' => $this->ends_at->utc()->toIso8601String(), 'created_at' => $this->created_at?->utc()->toIso8601String(),
            'rider' => ['name' => $this->rider_name, 'email' => $this->rider_email, 'phone' => $this->rider_phone],
            'bike' => $this->bike_snapshot, 'shop' => $this->shop_snapshot, 'pricing' => $this->pricing_snapshot,
            'payment_method' => 'pay_at_pickup', 'payment_status' => $this->paid_at === null ? 'unpaid' : 'paid',
            'paid_at' => $this->paid_at?->utc()->toIso8601String(), 'collected_at' => $this->collected_at?->utc()->toIso8601String(),
            'completed_at' => $this->completed_at?->utc()->toIso8601String(),
            'can_cancel' => $this->user_id === $request->user()?->id && $this->canCancel(),
            'available_actions' => $request->user()?->can('manage', $this->resource) ? $this->providerActions() : []];
    }
}
