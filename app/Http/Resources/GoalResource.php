<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'client_goal_id' => $this->client_goal_id, 'type' => $this->type, 'unit' => $this->unit, 'target' => $this->target, 'period' => $this->period, 'period_start' => $this->period_start?->toDateString(), 'period_end' => $this->period_end?->toDateString(), 'current' => 0, 'progress' => 0, 'status' => $this->completed_at ? 'completed' : ($this->period_end && $this->period_end->isPast() ? 'expired' : 'active'), 'completed_at' => $this->completed_at?->utc()->toIso8601String()];
    }
}
