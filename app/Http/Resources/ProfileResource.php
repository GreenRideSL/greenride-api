<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'username' => $this->profile?->username, 'email' => $this->email, 'role' => $this->role, 'bio' => $this->profile?->bio, 'location' => $this->profile?->location, 'preferred_ride_type' => $this->profile?->preferred_ride_type, 'avatar_url' => $this->avatarUrl(), 'joined_at' => $this->created_at?->utc()->toIso8601String(), 'timezone' => config('greenride.timezone')];
    }
}
