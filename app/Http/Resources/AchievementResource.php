<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AchievementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'code' => $this->code, 'title' => $this->title, 'description' => $this->description, 'icon_key' => $this->icon_key, 'rule_code' => $this->rule_code, 'threshold' => $this->threshold, 'current' => $this->current, 'unlocked_at' => $this->unlocked_at?->copy()->utc()->toIso8601String(), 'progress' => $this->progress];
    }
}
