<?php

namespace App\Services;

use App\Models\RentalBike;
use App\Models\RentalQuote;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RentalService
{
    public function expire(Builder $query): void
    {
        (clone $query)->where('status', 'pending')->where('starts_at', '<=', now())->update(['status' => 'expired']);
        (clone $query)->where('status', 'confirmed')->where('ends_at', '<=', now())->update(['status' => 'expired']);
    }

    private function assertRentable(RentalBike $bike): void
    {
        abort_unless($bike->is_active && $bike->is_available && $bike->stock_quantity > 0
            && $bike->shop->is_active && $bike->shop->is_published && $bike->shop->accepting_rentals,
            409, 'Bicycle currently unavailable.');
        abort_if($bike->hourly_rate_minor === null, 409, 'The provider has not set a rental price.');
    }

    public function available(RentalBike $bike, Carbon $start, Carbon $end, ?int $except = null): int
    {
        $bookings = Reservation::where('bike_id', $bike->id)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->where(function ($q) use ($start, $end): void {
                // Collected bicycles stay unavailable until returned, even overdue.
                $q->where('status', 'active')->orWhere(function ($q) use ($start, $end): void {
                    $q->whereIn('status', ['pending', 'confirmed'])
                        ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
                        ->where(fn ($q) => $q->where('status', 'confirmed')->orWhere('starts_at', '>', now()));
                });
            })->get(['status', 'starts_at', 'ends_at']);
        $events = [];
        foreach ($bookings as $booking) {
            $events[] = [$booking->status === 'active' ? $start->timestamp : max($start->timestamp, $booking->starts_at->timestamp), 1];
            $events[] = [$booking->status === 'active' ? $end->timestamp : min($end->timestamp, $booking->ends_at->timestamp), -1];
        }
        // End events sort first so adjacent bookings may share a bicycle.
        usort($events, fn ($a, $b) => ($a[0] <=> $b[0]) ?: ($a[1] <=> $b[1]));
        $occupied = $peak = 0;
        foreach ($events as [, $delta]) {
            $occupied += $delta;
            $peak = max($peak, $occupied);
        }

        return max(0, $bike->stock_quantity - $peak);
    }

    public function quote(User $user, RentalBike $bike, Carbon $start, Carbon $end, ?int $except = null): RentalQuote
    {
        $this->assertRentable($bike);
        $start = $start->copy()->utc();
        $end = $end->copy()->utc();
        $seconds = $start->diffInSeconds($end, false);
        abort_unless($start->isFuture() && $seconds > 0 && $seconds <= config('greenride.rental.max_hours') * 3600,
            422, 'Choose a future pickup and a rental duration of up to '.config('greenride.rental.max_hours').' hours.');
        $quantity = $this->available($bike, $start, $end, $except);
        abort_if($quantity < 1, 409, 'No bicycles are available for the selected times.');
        $hours = (int) ceil($seconds / 3600);
        $rate = $bike->hourly_rate_minor;
        $fee = config('greenride.rental.service_fee_minor') ?? 0;

        return $user->quotes()->create(['bike_id' => $bike->id, 'starts_at' => $start, 'ends_at' => $end, 'duration_seconds' => $seconds, 'billable_hours' => $hours, 'currency' => $bike->currency, 'hourly_rate_minor' => $rate, 'subtotal_minor' => $rate * $hours, 'service_fee_minor' => $fee, 'total_minor' => $rate * $hours + $fee, 'available_quantity' => $quantity, 'expires_at' => now()->addMinutes(config('greenride.rental.quote_ttl_minutes')), 'pricing_version' => $bike->pricing_version]);
    }

    public function reserve(User $user, array $data): Reservation
    {
        $hash = hash('sha256', json_encode([
            'quote_id' => (int) $data['quote_id'],
            'rider' => [$data['rider']['name'], $data['rider']['email'], $data['rider']['phone']],
        ], JSON_THROW_ON_ERROR));
        try {
            return DB::transaction(function () use ($user, $data, $hash) {
                $quote = RentalQuote::where('id', $data['quote_id'])->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
                $bike = RentalBike::with('shop')->whereKey($quote->bike_id)->lockForUpdate()->firstOrFail();
                // Retry lookup precedes quote usage and expiry checks.
                $old = $user->reservations()->where('client_request_id', $data['client_request_id'])->first();
                if ($old) {
                    abort_unless(hash_equals($old->request_hash, $hash), 409, 'This request ID was already used for another reservation.');
                    $old->wasRecentlyCreated = false;

                    return $old;
                }
                abort_if($quote->used, 409, 'This quote has already been used. Request a new quote.');
                abort_if($quote->expires_at->isPast() || ! $quote->starts_at->isFuture(), 409, 'This quote has expired. Request a new quote.');
                $this->assertRentable($bike);
                abort_unless((int) $quote->pricing_version === (int) $bike->pricing_version, 409, 'Pricing changed. Request a new quote.');
                abort_if($this->available($bike, $quote->starts_at, $quote->ends_at) < 1, 409, 'No bicycles are available for the selected times.');
                $r = Reservation::create([
                    'user_id' => $user->id, 'bike_id' => $bike->id, 'quote_id' => $quote->id,
                    'client_request_id' => $data['client_request_id'], 'request_hash' => $hash,
                    'starts_at' => $quote->starts_at, 'ends_at' => $quote->ends_at, 'status' => 'pending',
                    'rider_name' => $data['rider']['name'], 'rider_email' => $data['rider']['email'], 'rider_phone' => $data['rider']['phone'],
                    'bike_snapshot' => array_merge($bike->only(['id', 'shop_id', 'name', 'type', 'image_urls', 'rating_average', 'rating_count']),
                        ['hourly_rate_minor' => $quote->hourly_rate_minor, 'currency' => $quote->currency]),
                    'shop_snapshot' => $bike->shop->only(['id', 'name', 'address', 'phone', 'latitude', 'longitude', 'timezone']),
                    'pricing_snapshot' => $quote->only(['currency', 'hourly_rate_minor', 'billable_hours', 'subtotal_minor', 'service_fee_minor', 'total_minor']),
                ]);
                $quote->update(['used' => true]);

                return $r;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $old = $user->reservations()->where('client_request_id', $data['client_request_id'])->first();
            if (! $old) {
                throw $exception;
            }
            abort_unless(hash_equals($old->request_hash, $hash), 409, 'This request ID was already used for another reservation.');

            return $old;
        }
    }

    public function reschedule(User $user, Reservation $reservation, int $quoteId): Reservation
    {
        return DB::transaction(function () use ($user, $reservation, $quoteId) {
            $quote = RentalQuote::whereKey($quoteId)->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $bike = RentalBike::with('shop')->whereKey($reservation->bike_id)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ((int) $reservation->quote_id === (int) $quote->id) {
                return $reservation;
            }
            abort_unless($reservation->canCancel(), 409, 'This reservation can no longer be rescheduled.');
            abort_unless((int) $quote->bike_id === (int) $bike->id && ! $quote->used && $quote->expires_at->isFuture()
                && $quote->starts_at->isFuture(), 409, 'This quote is unavailable. Request a new quote.');
            $this->assertRentable($bike);
            abort_unless((int) $quote->pricing_version === (int) $bike->pricing_version, 409, 'Pricing changed. Request a new quote.');
            abort_if($this->available($bike, $quote->starts_at, $quote->ends_at, $reservation->id) < 1,
                409, 'No bicycles are available for the selected times.');
            $reservation->update(['quote_id' => $quote->id, 'starts_at' => $quote->starts_at, 'ends_at' => $quote->ends_at,
                'status' => 'pending', 'pricing_snapshot' => $quote->only(['currency', 'hourly_rate_minor', 'billable_hours', 'subtotal_minor', 'service_fee_minor', 'total_minor'])]);
            $quote->update(['used' => true]);

            return $reservation;
        }, 3);
    }

    public function transition(Reservation $reservation, string $action, bool $rider = false): Reservation
    {
        return DB::transaction(function () use ($reservation, $action, $rider) {
            $bike = RentalBike::with('shop')->whereKey($reservation->bike_id)->lockForUpdate()->firstOrFail();
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            $target = ['confirm' => 'confirmed', 'reject' => 'rejected', 'collect' => 'active', 'complete' => 'completed', 'cancel' => 'cancelled'][$action];
            if ($reservation->status === $target) {
                return $reservation;
            }
            $allowed = $rider ? ($action === 'cancel' && $reservation->canCancel())
                : in_array($action, $reservation->providerActions(), true);
            abort_unless($allowed, 409, 'This reservation can no longer be updated that way. Refresh and try again.');
            if (in_array($action, ['confirm', 'collect'], true)) {
                abort_unless($bike->is_active && $bike->shop->is_active, 409, 'This bicycle or shop is no longer active.');
                abort_if($this->available($bike, $reservation->starts_at, $reservation->ends_at, $reservation->id) < 1,
                    409, 'There is no bicycle available for this reservation.');
            }
            $reservation->status = $target;
            if ($action === 'collect') {
                abort_if(! is_numeric($reservation->pricing_snapshot['total_minor'] ?? null), 409, 'This reservation has no confirmed price.');
                $reservation->paid_at = $reservation->collected_at = now();
            } elseif ($action === 'complete') {
                $reservation->completed_at = now();
            } elseif ($action === 'cancel') {
                $reservation->cancelled_at = now();
            }
            $reservation->save();

            return $reservation;
        }, 3);
    }
}
