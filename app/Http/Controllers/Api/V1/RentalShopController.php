<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RentalShopResource;
use App\Models\RentalShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Requests\Rentals\SaveShopRequest;
use App\Services\RentalCatalogService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RentalShopController extends Controller
{
    public function image(string $image): StreamedResponse
    {
        $disk = Storage::disk('public');
        $path = 'rental-images/'.$image;
        abort_unless($disk->exists($path), 404);
        return $disk->response($path, null, ['Cache-Control' => 'public, max-age=31536000, immutable', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function mine(Request $request): JsonResponse
    {
        Gate::authorize('create', RentalShop::class);
        $shop = $request->user()->rentalShop()->where('is_active', true)
            ->with(['bikes' => fn ($query) => $query->where('is_active', true)->latest()])->first();
        return response()->json(['success' => true, 'data' => ['shop' => $shop ? new RentalShopResource($shop) : null]]);
    }

    public function store(SaveShopRequest $request, RentalCatalogService $catalog): JsonResponse
    {
        Gate::authorize('create', RentalShop::class);
        $shop = $request->user()->rentalShop;
        abort_if($shop?->is_active, 409, 'You already have a shop.');
        $shop ??= new RentalShop(['owner_id' => $request->user()->id, 'seed_key' => 'shop_'.Str::uuid()]);
        $data = $request->validated();
        $data['public_id'] = $shop->public_id ?? 'H-'.Str::upper(Str::random(8));
        $data['location_code'] = $data['location_code'] ?? 'other';
        $data['is_active'] = true;
        $data['is_published'] = false;
        $catalog->save($shop, $data, $request->file('images', []));
        return response()->json(['success' => true, 'data' => ['shop' => new RentalShopResource($shop->fresh()->load('bikes'))]], 201);
    }

    public function update(SaveShopRequest $request, RentalShop $shop, RentalCatalogService $catalog): JsonResponse
    {
        Gate::authorize('update', $shop);
        $data = $request->validated();
        $data['public_id'] = $data['public_id'] ?? $shop->public_id;
        $catalog->save($shop, $data, $request->file('images', []));
        return response()->json(['success' => true, 'data' => ['shop' => new RentalShopResource($shop->fresh()->load('bikes'))]]);
    }

    public function destroy(RentalShop $shop): JsonResponse
    {
        Gate::authorize('delete', $shop);
        \Illuminate\Support\Facades\DB::transaction(function () use ($shop): void {
            $shop->bikes()->update(['is_active' => false]);
            $shop->update(['is_active' => false, 'is_published' => false]);
        });
        return response()->json(['success' => true]);
    }

    public function publish(RentalShop $shop): JsonResponse
    {
        return $this->setPublication($shop, true);
    }

    public function unpublish(RentalShop $shop): JsonResponse
    {
        return $this->setPublication($shop, false);
    }

    private function setPublication(RentalShop $shop, bool $published): JsonResponse
    {
        Gate::authorize('update', $shop);
        abort_unless($shop->is_active, 404);
        $shop->update(['is_published' => $published]);

        return response()->json(['success' => true, 'data' => ['shop' => new RentalShopResource($shop->fresh()->load('bikes'))]]);
    }

    public function index(Request $request): JsonResponse
    {
        $q = RentalShop::where('is_active', true)->where('is_published', true)->with('bikes')->when($request->q, fn ($q, $v) => $q->where(fn ($x) => $x->where('name', 'like', "%$v%")->orWhere('address', 'like', "%$v%")))->when($request->location, fn ($q, $v) => $q->where('location_code', $v));
        $p = $q->paginate(min(50, max(1, (int) $request->input('per_page', 20))));

        return response()->json(['success' => true, 'data' => RentalShopResource::collection($p->items()), 'links' => ['first' => $p->url(1), 'last' => $p->url($p->lastPage()), 'prev' => $p->previousPageUrl(), 'next' => $p->nextPageUrl()], 'meta' => ['current_page' => $p->currentPage(), 'per_page' => $p->perPage(), 'total' => $p->total(), 'last_page' => $p->lastPage()]]);
    }

    public function show(RentalShop $shop): JsonResponse
    {
        abort_unless($shop->is_active && ($shop->is_published || request()->user()?->can('update', $shop)), 404);
        $shop->load('bikes');

        return response()->json(['success' => true, 'data' => ['shop' => new RentalShopResource($shop)]]);
    }
}
