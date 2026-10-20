<?php

namespace App\Http\Resources;

use App\Services\GoalProgressService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class GoalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $progress = app(GoalProgressService::class)->snapshot($this->resource);

        $today = Carbon::today(config('greenride.timezone', 'UTC'))->toDateString();

        return ['id' => $this->id, 'client_goal_id' => $this->client_goal_id, 'system_key' => $this->system_key, 'is_current_period' => $this->period_start?->toDateString() <= $today && $this->period_end?->toDateString() >= $today, 'type' => $this->type, 'unit' => $this->unit, 'target' => $this->target, 'period' => $this->period, 'period_start' => $this->period_start?->toDateString(), 'period_end' => $this->period_end?->toDateString(), 'current' => $progress['current'], 'progress' => $progress['progress'], 'status' => $progress['status'], 'completed_at' => $progress['completed_at']];
    }
}
