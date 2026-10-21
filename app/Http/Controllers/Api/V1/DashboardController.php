<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\GoalResource;
use App\Services\ProgressService;
use App\Services\GoalProgressService;
use App\Services\GreenPointsService;
use App\Services\AchievementService;
use App\Http\Resources\AchievementResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ProgressService $progress, GoalProgressService $goals, GreenPointsService $rewards, AchievementService $achievements): JsonResponse
    {
        $u = $request->user();
        $goals->ensureWeeklyGoals($u);
        $sum = $progress->summary($u);
        $badges = $achievements->forUser($u)->sortByDesc(fn ($badge) => $badge->unlocked_at !== null)->take(3)->values();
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

        return response()->json(['success' => true, 'data' => ['user' => ['id' => $u->id, 'name' => $u->name, 'username' => $u->profile?->username, 'avatar_url' => $u->avatarUrl()], 'summary' => $sum, 'green_index' => $rewards->weeklyIndex($u), 'weekly_goal' => $goal ? new GoalResource($goal) : null, 'achievement_preview' => AchievementResource::collection($badges), 'activity' => ['metric' => 'distance_m', 'timezone' => config('greenride.timezone'), 'today' => $today, 'days' => $days], 'comparison' => null]]);
    }
}
