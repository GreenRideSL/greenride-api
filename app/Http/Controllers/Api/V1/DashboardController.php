<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\GoalResource;
use App\Services\ProgressService;
use App\Services\GoalProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ProgressService $progress, GoalProgressService $goals): JsonResponse
    {
        $u = $request->user();
        $goals->ensureWeeklyGoals($u);
        $sum = $progress->summary($u);
        $start = Carbon::now(config('greenride.timezone'))->startOfWeek();
        $ridesByDay = $u->rides()->where('quality_status', 'accepted')
            ->where('started_at', '>=', $start->copy()->utc())
            ->where('started_at', '<', $start->copy()->addWeek()->utc())
            ->get(['started_at', 'distance_m'])
            ->groupBy(fn ($ride) => $ride->started_at->setTimezone(config('greenride.timezone'))->toDateString());
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $days[] = ['date' => $date->toDateString(), 'value' => (int) ($ridesByDay->get($date->toDateString())?->sum('distance_m') ?? 0)];
        } $today = Carbon::today(config('greenride.timezone'))->toDateString();
        $goal = $u->goals()->whereDate('period_start', '<=', $today)->whereDate('period_end', '>=', $today)
            ->orderByRaw("CASE WHEN system_key IS NULL THEN 0 WHEN system_key = 'weekly_rides' THEN 1 ELSE 2 END")->latest('id')->first();

        return response()->json(['success' => true, 'data' => ['user' => ['id' => $u->id, 'name' => $u->name, 'username' => $u->profile?->username, 'avatar_url' => $u->avatarUrl()], 'summary' => $sum, 'green_index' => ['value' => null, 'maximum' => 100, 'label' => null, 'period_start' => $start->toDateString(), 'period_end' => $start->copy()->addDays(6)->toDateString(), 'policy_version' => null, 'status' => 'unconfigured'], 'weekly_goal' => $goal ? new GoalResource($goal) : null, 'achievement_preview' => [], 'activity' => ['metric' => 'distance_m', 'timezone' => config('greenride.timezone'), 'today' => $today, 'days' => $days], 'comparison' => null]]);
    }
}
