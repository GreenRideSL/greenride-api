<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rides\StoreRideRequest;
use App\Http\Resources\RideResource;
use App\Models\Ride;
use App\Services\ProgressService;
use App\Services\RideService;
use App\Services\GoalProgressService;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RideController extends Controller
{
    public function index(Request $request, ProgressService $progress): JsonResponse
    {
        Gate::forUser($request->user())->authorize('viewAny', Ride::class);
        $q = $request->user()->rides()->with('route')->when($request->purpose, fn ($q, $v) => $q->where('purpose', $v))->orderByDesc('started_at')->orderByDesc('id');
        $p = $q->paginate(min(50, max(1, (int) $request->input('per_page', 20))));

        return response()->json(['success' => true, 'data' => RideResource::collection($p->items()), 'links' => ['first' => $p->url(1), 'last' => $p->url($p->lastPage()), 'prev' => $p->previousPageUrl(), 'next' => $p->nextPageUrl()], 'meta' => ['current_page' => $p->currentPage(), 'per_page' => $p->perPage(), 'total' => $p->total(), 'last_page' => $p->lastPage(), 'summary' => $progress->summary($request->user())]]);
    }

    public function policy(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => [
            'points_per_kg_co2' => (float) config('greenride.ride.points_per_kg_co2', 10),
            'daily_bonus_points' => (int) config('greenride.ride.daily_bonus_points', 5),
            'daily_bonus_min_distance_m' => (int) config('greenride.ride.daily_bonus_min_distance_m', 1000),
            'green_points_policy_version' => config('greenride.ride.green_points_policy_version', 'carbon-daily-v1'),
            'co2_g_per_km' => config('greenride.ride.co2_g_per_km'),
            'co2_source_url' => config('greenride.ride.co2_source_url'),
        ]]);
    }

    public function store(StoreRideRequest $request, RideService $service, GoalProgressService $goals): JsonResponse
    {
        Gate::forUser($request->user())->authorize('create', Ride::class);
        $ride = $service->store($request->user(), $request->validated());
        // Also cover delayed/offline uploads recorded in an earlier week.
        $goals->ensureWeeklyGoals($request->user(), Carbon::parse($ride->started_at));
        $goals->syncForUser($request->user());

        return response()->json(['success' => true, 'data' => ['ride' => new RideResource($ride)]], $ride->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Ride $ride): JsonResponse
    {
        Gate::forUser(request()->user())->authorize('view', $ride);

        return response()->json(['success' => true, 'data' => ['ride' => new RideResource($ride)]]);
    }

    public function route(Ride $ride): JsonResponse
    {
        Gate::forUser(request()->user())->authorize('view', $ride);

        return response()->json(['success' => true, 'data' => ['ride_id' => $ride->id, 'type' => 'FeatureCollection', 'features' => collect($ride->route?->segments ?? [])->map(fn ($segment) => ['type' => 'Feature', 'geometry' => ['type' => 'LineString', 'coordinates' => $segment]])->values()]]);
    }
}
