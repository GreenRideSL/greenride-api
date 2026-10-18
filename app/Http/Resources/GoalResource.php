<?php

namespace App\Http\Resources;

use App\Services\GoalProgressService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $progress = app(GoalProgressService::class)->snapshot($this->resource);

        return ['id' => $this->id, 'client_goal_id' => $this->client_goal_id, 'type' => $this->type, 'unit' => $this->unit, 'target' => $this->target, 'period' => $this->period, 'period_start' => $this->period_start?->toDateString(), 'period_end' => $this->period_end?->toDateString(), 'current' => $progress['current'], 'progress' => $progress['progress'], 'status' => $progress['status'], 'completed_at' => $progress['completed_at']];
    }
}
