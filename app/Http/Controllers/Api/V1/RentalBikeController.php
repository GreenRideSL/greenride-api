<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RentalBikeResource;
use App\Models\RentalBike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\RentalShop;
use App\Http\Requests\Rentals\SaveBikeRequest;
use App\Services\RentalCatalogService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class RentalBikeController extends Controller
{
    public function store(SaveBikeRequest $request, RentalCatalogService $catalog): JsonResponse
    {
        $shop = $request->user()->rentalShop;
        abort_unless($shop, 409, 'Create your shop first.');
        Gate::authorize('create', [RentalBike::class, $shop]);
        $bike = new RentalBike(['shop_id' => $shop->id, 'seed_key' => 'bike_'.Str::uuid()]);
        $data = $request->validated();
        $data['public_id'] = 'B-'.Str::upper(Str::random(8));
        $data['currency'] = $data['currency'] ?? config('greenride.rental.currency') ?? 'LKR';
        $catalog->save($bike, $data, $request->file('images', []));
        return response()->json(['success' => true, 'data' => ['bike' => new RentalBikeResource($bike->fresh()->load('shop'))]], 201);
    }

    public function update(SaveBikeRequest $request, RentalBike $bike, RentalCatalogService $catalog): JsonResponse
    {
        Gate::authorize('update', $bike);
        abort_unless($bike->is_active, 404);
        $data = $request->validated();
        $data['public_id'] = $data['public_id'] ?? $bike->public_id;
        if (isset($data['hourly_rate_minor']) && $data['hourly_rate_minor'] != $bike->hourly_rate_minor || isset($data['currency']) && $data['currency'] !== $bike->currency) {
            $data['pricing_version'] = $bike->pricing_version + 1;
        }
        $catalog->save($bike, $data, $request->file('images', []));
        return response()->json(['success' => true, 'data' => ['bike' => new RentalBikeResource($bike->fresh()->load('shop'))]]);
    }

    public function destroy(RentalBike $bike): JsonResponse
    {
        Gate::authorize('delete', $bike);
        $bike->update(['is_active' => false]);
        return response()->json(['success' => true]);
    }

    public function index(Request $request): JsonResponse
    {
        $q = RentalBike::where('is_active', true)->whereHas('shop', fn ($query) => $query->where('is_active', true)->where('is_published', true))->with('shop')->when($request->type, fn ($q, $v) => $q->where('type', $v))->when($request->shop_id, fn ($q, $v) => $q->where('shop_id', $v));
        $p = $q->paginate(min(50, max(1, (int) $request->input('per_page', 20))));

        return response()->json(['success' => true, 'data' => RentalBikeResource::collection($p->items()), 'links' => ['first' => $p->url(1), 'last' => $p->url($p->lastPage()), 'prev' => $p->previousPageUrl(), 'next' => $p->nextPageUrl()], 'meta' => ['current_page' => $p->currentPage(), 'per_page' => $p->perPage(), 'total' => $p->total(), 'last_page' => $p->lastPage()]]);
    }

    public function show(RentalBike $bike): JsonResponse
    {
        abort_unless($bike->is_active && $bike->shop->is_active && ($bike->shop->is_published || request()->user()?->can('update', $bike)), 404);

        return response()->json(['success' => true, 'data' => ['bike' => new RentalBikeResource($bike->load('shop'))]]);
    }
}
