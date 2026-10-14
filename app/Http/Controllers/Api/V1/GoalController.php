<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Goals\StoreGoalRequest;
use App\Http\Resources\GoalResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class GoalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = $request->user()->goals()->latest();
        if ($request->status === 'completed') {
            $q->whereNotNull('completed_at');
        } elseif ($request->status === 'expired') {
            $q->whereNull('completed_at')->where('period_end', '<', now());
        } elseif ($request->status === 'active') {
            $q->whereNull('completed_at')->where('period_end', '>=', now());
        }

return response()->json(['success' => true, 'data' => GoalResource::collection($q->get())]);
    }

    public function store(StoreGoalRequest $request): JsonResponse
    {
        $start = Carbon::now(config('greenride.timezone'))->startOfDay();
        $end = $request->period === 'weekly' ? $start->copy()->endOfWeek() : $start->copy()->endOfMonth();
        $goal = $request->user()->goals()->create(array_merge($request->validated(), ['unit' => $request->type === 'distance' ? 'meters' : ($request->type === 'duration' ? 'seconds' : 'rides'), 'period_start' => $start->toDateString(), 'period_end' => $end->toDateString()]));

        return response()->json(['success' => true, 'data' => ['goal' => new GoalResource($goal)]], 201);
    }
}
