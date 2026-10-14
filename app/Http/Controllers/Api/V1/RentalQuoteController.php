<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rentals\StoreQuoteRequest;
use App\Http\Resources\RentalQuoteResource;
use App\Models\RentalBike;
use App\Services\RentalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class RentalQuoteController extends Controller
{
    public function store(StoreQuoteRequest $request, RentalService $service): JsonResponse
    {
        $bike = RentalBike::where('is_active', true)->findOrFail($request->bike_id);
        $q = $service->quote($request->user(), $bike, Carbon::parse($request->starts_at), Carbon::parse($request->ends_at));

        return response()->json(['success' => true, 'data' => ['quote' => new RentalQuoteResource($q->load('bike'))]], 201);
    }
}
