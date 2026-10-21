<?php

namespace App\Services;

use App\Models\RentalBike;
use App\Models\RentalQuote;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RentalService
{
    public function quote(User $user, RentalBike $bike, Carbon $start, Carbon $end): RentalQuote
    {
        abort_unless($bike->is_active && $bike->is_available && $bike->stock_quantity > 0 && $bike->shop->is_active && $bike->shop->is_published && $bike->shop->accepting_rentals, 409, 'Bicycle currently unavailable.');
        $seconds = $start->diffInSeconds($end);
        if ($seconds > config('greenride.rental.max_hours') * 3600) {
            abort(422, 'Rental duration exceeds the maximum.');
        } $hours = (int) ceil($seconds / 3600);
        $rate = $bike->hourly_rate_minor;
        $fee = config('greenride.rental.service_fee_minor');

        return $user->quotes()->create(['bike_id' => $bike->id, 'starts_at' => $start, 'ends_at' => $end, 'duration_seconds' => $seconds, 'billable_hours' => $hours, 'currency' => $bike->currency, 'hourly_rate_minor' => $rate, 'subtotal_minor' => $rate === null ? null : $rate * $hours, 'service_fee_minor' => $fee, 'total_minor' => $rate === null ? null : $rate * $hours + ($fee ?? 0), 'available_quantity' => $bike->stock_quantity, 'expires_at' => now()->addMinutes(config('greenride.rental.quote_ttl_minutes')), 'pricing_version' => $bike->pricing_version]);
    }

    public function reserve(User $user, array $data): Reservation
    {
        return DB::transaction(function () use ($user, $data) {
            $quote = RentalQuote::with('bike.shop')->where('id', $data['quote_id'])->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            if ($quote->used) {
                abort(409, 'quote_used');
            } if ($quote->expires_at->isPast()) {
                abort(409, 'quote_expired');
            } $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
            $old = $user->reservations()->where('client_request_id', $data['client_request_id'])->first();
            if ($old) {
                if ($old->request_hash !== $hash) {
                    abort(409, 'client_request_id_conflict');
                }

                return $old;
            } $bike = $quote->bike;
            abort_unless($bike->is_active && $bike->is_available && $bike->stock_quantity > 0 && $bike->shop->is_active && $bike->shop->is_published && $bike->shop->accepting_rentals, 409, 'Bicycle currently unavailable.');
            abort_unless($quote->pricing_version === $bike->pricing_version, 409, 'Pricing changed. Request a new quote.');
            $r = Reservation::create(['user_id' => $user->id, 'bike_id' => $bike->id, 'quote_id' => $quote->id, 'client_request_id' => $data['client_request_id'], 'request_hash' => $hash, 'starts_at' => $quote->starts_at, 'ends_at' => $quote->ends_at, 'status' => 'pending', 'rider_name' => $data['rider']['name'], 'rider_email' => $data['rider']['email'], 'rider_phone' => $data['rider']['phone'], 'bike_snapshot' => ['id' => $bike->id, 'name' => $bike->name, 'type' => $bike->type], 'shop_snapshot' => ['id' => $bike->shop->id, 'name' => $bike->shop->name, 'address' => $bike->shop->address], 'pricing_snapshot' => ['currency' => $quote->currency, 'hourly_rate_minor' => $quote->hourly_rate_minor, 'subtotal_minor' => $quote->subtotal_minor, 'service_fee_minor' => $quote->service_fee_minor, 'total_minor' => $quote->total_minor]]);
            $quote->update(['used' => true]);

            return $r;
        });
    }
}
