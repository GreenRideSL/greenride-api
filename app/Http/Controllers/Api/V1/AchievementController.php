<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AchievementResource;
use App\Services\AchievementService;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AchievementController extends Controller
{
    public function __invoke(Request $request, ProgressService $progress, AchievementService $achievements): JsonResponse
    {
        $items = $achievements->forUser($request->user());
        $next = $items->whereNull('unlocked_at')->sortByDesc('progress')->first();

        return response()->json(['success' => true, 'data' => ['achievements' => AchievementResource::collection($items), 'green_points' => (int) $request->user()->rides()->sum('green_points'), 'streak_days' => $progress->streak($request->user()), 'next' => $next ? new AchievementResource($next) : null]]);
    }
}
