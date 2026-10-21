<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rentals\StoreReservationRequest;
use App\Http\Resources\RentalQuoteResource;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Services\RentalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function index(Request $request, RentalService $service): JsonResponse
    {
        Gate::forUser($request->user())->authorize('viewAny', Reservation::class);
        $request->validate(['tab' => ['sometimes', Rule::in(['upcoming', 'past', 'cancelled'])]]);
        $service->expire(Reservation::where('user_id', $request->user()->id));
        $counts = $request->user()->reservations()->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $q = $request->user()->reservations()->with('bike.shop')->latest('starts_at')->orderByDesc('id');
        if ($request->tab === 'cancelled') {
            $q->where('status', 'cancelled');
        } elseif ($request->tab === 'past') {
            $q->where(function ($x): void {
                $x->whereIn('status', ['expired', 'rejected', 'completed']);
            });
        } else {
            $q->whereIn('status', ['pending', 'confirmed', 'active']);
        }$p = $q->paginate(min(50, max(1, (int) $request->input('per_page', 20))));

        return response()->json(['success' => true, 'data' => ReservationResource::collection($p->items()), 'links' => ['first' => $p->url(1), 'last' => $p->url($p->lastPage()), 'prev' => $p->previousPageUrl(), 'next' => $p->nextPageUrl()], 'meta' => ['current_page' => $p->currentPage(), 'per_page' => $p->perPage(), 'total' => $p->total(), 'last_page' => $p->lastPage(),
            'counts' => ['upcoming' => (int) ($counts['pending'] ?? 0) + (int) ($counts['confirmed'] ?? 0) + (int) ($counts['active'] ?? 0),
                'past' => (int) ($counts['completed'] ?? 0) + (int) ($counts['rejected'] ?? 0) + (int) ($counts['expired'] ?? 0),
                'cancelled' => (int) ($counts['cancelled'] ?? 0)]]]);
    }

    public function managed(Request $request, RentalService $service): JsonResponse
    {
        $request->validate(['tab' => ['sometimes', Rule::in(['pending', 'confirmed', 'completed'])]]);
        $q = Reservation::with('bike.shop')->when(! $request->user()->isAdmin(),
            fn ($q) => $q->whereHas('bike.shop', fn ($q) => $q->where('owner_id', $request->user()->id)));
        $service->expire(clone $q);
        $counts = (clone $q)->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $statuses = match ($request->input('tab', 'pending')) {
            'confirmed' => ['confirmed', 'active'],
            'completed' => ['completed'],
            default => ['pending'],
        };
        $p = $q->whereIn('status', $statuses)->orderBy('starts_at')->orderBy('id')
            ->paginate(min(50, max(1, (int) $request->input('per_page', 20))));

        return response()->json(['success' => true, 'data' => ReservationResource::collection($p->items()),
            'meta' => ['current_page' => $p->currentPage(), 'last_page' => $p->lastPage(), 'total' => $p->total(),
                'counts' => ['pending' => (int) ($counts['pending'] ?? 0),
                    'confirmed' => (int) ($counts['confirmed'] ?? 0) + (int) ($counts['active'] ?? 0),
                    'completed' => (int) ($counts['completed'] ?? 0)]]]);
    }

    public function action(Request $request, Reservation $reservation, RentalService $service): JsonResponse
    {
        Gate::forUser($request->user())->authorize('manage', $reservation);
        $data = $request->validate(['action' => ['required', Rule::in(['confirm', 'reject', 'collect', 'complete', 'cancel'])]]);
        $reservation = $service->transition($reservation, $data['action']);

        return response()->json(['success' => true, 'data' => ['reservation' => new ReservationResource($reservation->load('bike.shop'))]]);
    }

    public function store(StoreReservationRequest $request, RentalService $service): JsonResponse
    {
        Gate::forUser($request->user())->authorize('create', Reservation::class);
        $r = $service->reserve($request->user(), $request->validated());

        return response()->json(['success' => true, 'data' => ['reservation' => new ReservationResource($r)]], $r->wasRecentlyCreated ? 201 : 200);
    }

    public function rescheduleQuote(Request $request, Reservation $reservation, RentalService $service): JsonResponse
    {
        Gate::forUser($request->user())->authorize('update', $reservation);
        abort_unless($reservation->canCancel(), 409, 'This reservation can no longer be rescheduled.');
        $data = $request->validate(['starts_at' => ['required', 'date', 'after:now'], 'ends_at' => ['required', 'date', 'after:starts_at']]);
        $quote = $service->quote($request->user(), $reservation->bike, Carbon::parse($data['starts_at']), Carbon::parse($data['ends_at']), $reservation->id);

        return response()->json(['success' => true, 'data' => ['quote' => new RentalQuoteResource($quote->load('bike'))]], 201);
    }

    public function reschedule(Request $request, Reservation $reservation, RentalService $service): JsonResponse
    {
        Gate::forUser($request->user())->authorize('update', $reservation);
        $data = $request->validate(['quote_id' => ['required', 'integer', 'exists:rental_quotes,id']]);
        $reservation = $service->reschedule($request->user(), $reservation, $data['quote_id']);

        return response()->json(['success' => true, 'data' => ['reservation' => new ReservationResource($reservation->load('bike.shop'))]]);
    }

    public function show(Reservation $reservation, RentalService $service): JsonResponse
    {
        Gate::forUser(request()->user())->authorize('view', $reservation);
        $service->expire(Reservation::whereKey($reservation->id));

        return response()->json(['success' => true, 'data' => ['reservation' => new ReservationResource($reservation->refresh()->load('bike.shop'))]]);
    }

    public function cancel(Reservation $reservation, RentalService $service): JsonResponse
    {
        Gate::forUser(request()->user())->authorize('update', $reservation);
        $reservation = $service->transition($reservation, 'cancel', true);

        return response()->json(['success' => true, 'data' => ['reservation' => new ReservationResource($reservation->fresh())]]);
    }
}
