<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RentalBikeResource;
use App\Models\RentalBike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RentalBikeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = RentalBike::where('is_active', true)->with('shop')->when($request->type, fn ($q, $v) => $q->where('type', $v))->when($request->shop_id, fn ($q, $v) => $q->where('shop_id', $v));
        $p = $q->paginate(min(50, max(1, (int) $request->input('per_page', 20))));

        return response()->json(['success' => true, 'data' => RentalBikeResource::collection($p->items()), 'links' => ['first' => $p->url(1), 'last' => $p->url($p->lastPage()), 'prev' => $p->previousPageUrl(), 'next' => $p->nextPageUrl()], 'meta' => ['current_page' => $p->currentPage(), 'per_page' => $p->perPage(), 'total' => $p->total(), 'last_page' => $p->lastPage()]]);
    }

    public function show(RentalBike $bike): JsonResponse
    {
        abort_unless($bike->is_active, 404);

        return response()->json(['success' => true, 'data' => ['bike' => new RentalBikeResource($bike->load('shop'))]]);
    }
}
