<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rentals\StoreReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Services\RentalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::forUser($request->user())->authorize('viewAny', Reservation::class);
        $q = $request->user()->reservations()->latest('starts_at');
        if ($request->tab === 'cancelled') {
            $q->where('status', 'cancelled');
        } elseif ($request->tab === 'past') {
            $q->where(function ($x): void {
                $x->whereIn('status', ['expired', 'rejected', 'completed'])->orWhere(fn ($y) => $y->where('status', 'confirmed')->where('ends_at', '<=', now()));
            });
        } else {
            $q->whereIn('status', ['pending', 'confirmed'])->where('ends_at', '>', now());
        }$p = $q->paginate(min(50, max(1, (int) $request->input('per_page', 20))));

        return response()->json(['success' => true, 'data' => ReservationResource::collection($p->items()), 'links' => ['first' => $p->url(1), 'last' => $p->url($p->lastPage()), 'prev' => $p->previousPageUrl(), 'next' => $p->nextPageUrl()], 'meta' => ['current_page' => $p->currentPage(), 'per_page' => $p->perPage(), 'total' => $p->total(), 'last_page' => $p->lastPage()]]);
    }

    public function store(StoreReservationRequest $request, RentalService $service): JsonResponse
    {
        Gate::forUser($request->user())->authorize('create', Reservation::class);
        $r = $service->reserve($request->user(), $request->validated());

        return response()->json(['success' => true, 'data' => ['reservation' => new ReservationResource($r)]], $r->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Reservation $reservation): JsonResponse
    {
        Gate::forUser(request()->user())->authorize('view', $reservation);

        return response()->json(['success' => true, 'data' => ['reservation' => new ReservationResource($reservation)]]);
    }

    public function cancel(Reservation $reservation): JsonResponse
    {
        Gate::forUser(request()->user())->authorize('update', $reservation);
        if (in_array($reservation->status, ['pending', 'confirmed'], true) && now()->lt($reservation->starts_at)) {
            $reservation->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        } elseif ($reservation->status !== 'cancelled') {
            abort(409, 'reservation_not_cancellable');
        }

        return response()->json(['success' => true, 'data' => ['reservation' => new ReservationResource($reservation->fresh())]]);
    }
}
