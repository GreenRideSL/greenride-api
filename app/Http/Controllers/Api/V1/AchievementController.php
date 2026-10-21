<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AchievementResource;
use App\Models\Achievement;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AchievementController extends Controller
{
    public function __invoke(Request $request, ProgressService $progress): JsonResponse
    {
        $items = Achievement::where('enabled', true)->orderBy('sort_order')->get();

        return response()->json(['success' => true, 'data' => ['achievements' => AchievementResource::collection($items), 'green_points' => (int) $request->user()->rides()->sum('green_points'), 'streak_days' => $progress->streak($request->user()), 'next' => null]]);
    }
}
