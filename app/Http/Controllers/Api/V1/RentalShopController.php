<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RentalShopResource;
use App\Models\RentalShop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RentalShopController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = RentalShop::where('is_active', true)->with('bikes')->when($request->q, fn ($q, $v) => $q->where(fn ($x) => $x->where('name', 'like', "%$v%")->orWhere('address', 'like', "%$v%")))->when($request->location, fn ($q, $v) => $q->where('location_code', $v));
        $p = $q->paginate(min(50, max(1, (int) $request->input('per_page', 20))));

        return response()->json(['success' => true, 'data' => RentalShopResource::collection($p->items()), 'links' => ['first' => $p->url(1), 'last' => $p->url($p->lastPage()), 'prev' => $p->previousPageUrl(), 'next' => $p->nextPageUrl()], 'meta' => ['current_page' => $p->currentPage(), 'per_page' => $p->perPage(), 'total' => $p->total(), 'last_page' => $p->lastPage()]]);
    }

    public function show(RentalShop $shop): JsonResponse
    {
        abort_unless($shop->is_active, 404);
        $shop->load('bikes');

        return response()->json(['success' => true, 'data' => ['shop' => new RentalShopResource($shop)]]);
    }
}
