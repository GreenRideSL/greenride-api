<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmergencyContactResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'category' => $this->category, 'phone' => $this->phone, 'description' => $this->description, 'verified_at' => $this->verified_at?->utc()->toIso8601String(), 'source_url' => $this->source_url];
    }
}
