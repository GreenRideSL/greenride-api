<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\GoalResource;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ProgressService $progress): JsonResponse
    {
        $u = $request->user();
        $sum = $progress->summary($u);
        $start = Carbon::now(config('greenride.timezone'))->startOfWeek();
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $days[] = ['date' => $date->toDateString(), 'value' => (int) $u->rides()->whereDate('started_at', $date->toDateString())->sum('distance_m')];
        } $today = Carbon::today(config('greenride.timezone'))->toDateString();
        $goal = $u->goals()->where('period_start', '<=', $today)->where('period_end', '>=', $today)->where('type', 'distance')->oldest()->first();

        return response()->json(['success' => true, 'data' => ['user' => ['id' => $u->id, 'name' => $u->name, 'username' => $u->profile?->username, 'avatar_url' => $u->avatarUrl()], 'summary' => $sum, 'green_index' => ['value' => null, 'maximum' => 100, 'label' => null, 'period_start' => $start->toDateString(), 'period_end' => $start->copy()->addDays(6)->toDateString(), 'policy_version' => null, 'status' => 'unconfigured'], 'weekly_goal' => $goal ? new GoalResource($goal) : null, 'achievement_preview' => [], 'activity' => ['metric' => 'distance_m', 'timezone' => config('greenride.timezone'), 'days' => $days], 'comparison' => null]]);
    }
}
