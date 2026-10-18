<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Goals\StoreGoalRequest;
use App\Http\Resources\GoalResource;
use App\Services\GoalProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class GoalController extends Controller
{
    public function index(Request $request, GoalProgressService $progress): JsonResponse
    {
        $progress->syncForUser($request->user());
        $goals = $request->user()->goals()->latest()->get();
        if ($request->status !== null) {
            $goals = $goals->filter(
                fn ($goal) => $progress->snapshot($goal)['status'] === $request->status,
            )->values();
        }

        return response()->json(['success' => true, 'data' => GoalResource::collection($goals)]);
    }

    public function store(StoreGoalRequest $request): JsonResponse
    {
        $start = Carbon::now(config('greenride.timezone'))->startOfDay();
        $end = $request->period === 'weekly' ? $start->copy()->endOfWeek() : $start->copy()->endOfMonth();
        $unit = match ($request->type) {
            'distance' => 'meters',
            'duration' => 'seconds',
            'active_days' => 'days',
            'co2' => 'grams',
            default => 'rides',
        };
        $goal = $request->user()->goals()->create(array_merge($request->validated(), ['unit' => $unit, 'period_start' => $start->toDateString(), 'period_end' => $end->toDateString()]));

        return response()->json(['success' => true, 'data' => ['goal' => new GoalResource($goal)]], 201);
    }
}
