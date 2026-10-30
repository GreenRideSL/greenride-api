<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'rating' => $this->rating, 'comment' => $this->comment,
            'reviewer_name' => $this->user?->name ?? 'Former rider',
            'reviewer_avatar_url' => $this->user?->avatarUrl(),
            'is_mine' => $this->user_id === $request->user()?->id,
            'verified_rental' => true, 'created_at' => $this->created_at->utc()->toIso8601String(),
            'updated_at' => $this->updated_at->utc()->toIso8601String()];
    }
}
