<?php

namespace Tests\Feature;

use App\Models\RentalBike;
use App\Models\RentalShop;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservationFlowTest extends TestCase
{
    private User $rider;

    private User $owner;

    private RentalBike $bike;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->travelTo(now()->setDate(2026, 10, 21)->setTime(8, 0));
        $this->rider = User::factory()->create();
        $this->owner = User::factory()->provider()->create();
        $shop = RentalShop::factory()->create(['owner_id' => $this->owner->id]);
        $this->bike = RentalBike::factory()->create(['shop_id' => $shop->id, 'stock_quantity' => 1, 'hourly_rate_minor' => 12345]);
        Sanctum::actingAs($this->rider);
    }

    private function schedule(): array
    {
        return ['bike_id' => $this->bike->id, 'starts_at' => now()->addDay()->toIso8601String(), 'ends_at' => now()->addDay()->addHours(3)->toIso8601String()];
    }

    private function quote(): int
    {
        return $this->postJson('/api/v1/rental-quotes', $this->schedule())->assertCreated()->json('data.quote.id');
    }

    private function body(int $quote): array
    {
        return ['quote_id' => $quote, 'client_request_id' => (string) Str::uuid(),
            'rider' => ['name' => 'Test Rider', 'email' => $this->rider->email, 'phone' => '+94771234567']];
    }

    private function book(): Reservation
    {
        $id = $this->postJson('/api/v1/reservations', $this->body($this->quote()))->assertCreated()->json('data.reservation.id');

        return Reservation::findOrFail($id);
    }

    public function test_rider_phone_is_required_and_validated_before_booking(): void
    {
        $body = $this->body($this->quote());
        foreach ([null, '', ' ', 'abc', '0771234567', '+0123456789', '+9477123456789012', ['+94771234567']] as $phone) {
            $body['rider']['phone'] = $phone;
            $this->postJson('/api/v1/reservations', $body)->assertUnprocessable()->assertJsonValidationErrors('rider.phone');
        }
        unset($body['rider']['phone']);
        $this->postJson('/api/v1/reservations', $body)->assertUnprocessable()->assertJsonValidationErrors('rider.phone');
        $this->assertSame(0, Reservation::count());
        $body['rider']['phone'] = '+94771234567';
        $this->postJson('/api/v1/reservations', $body)->assertCreated()->assertJsonPath('data.reservation.rider.phone', '+94771234567');
    }

    public function test_prices_snapshots_and_retries_are_server_owned(): void
    {
        $body = $this->body($this->quote());
        $body['status'] = 'completed';
        $body['paid_at'] = now()->toIso8601String();
        $body['total_minor'] = 1;
        $response = $this->postJson('/api/v1/reservations', $body)->assertCreated()
            ->assertJsonPath('data.reservation.status', 'pending')
            ->assertJsonPath('data.reservation.payment_status', 'unpaid')
            ->assertJsonPath('data.reservation.pricing.total_minor', 37035)
            ->assertJsonPath('data.reservation.pricing.service_fee_minor', 0)
            ->assertJsonPath('data.reservation.bike.name', $this->bike->name);
        $this->travel(20)->minutes();
        $this->postJson('/api/v1/reservations', $body)->assertOk()->assertJsonPath('data.reservation.id', $response->json('data.reservation.id'));
        $body['rider']['name'] = 'Changed rider';
        $this->postJson('/api/v1/reservations', $body)->assertConflict();
        $this->assertSame(1, Reservation::count());
        $this->bike->update(['name' => 'Renamed', 'hourly_rate_minor' => 99000]);
        $this->getJson('/api/v1/reservations/'.$response->json('data.reservation.id'))->assertOk()
            ->assertJsonPath('data.reservation.bike.name', $response->json('data.reservation.bike.name'))
            ->assertJsonPath('data.reservation.pricing.total_minor', 37035);
    }

    public function test_overlapping_booking_rechecks_stock_and_cancellation_releases_it(): void
    {
        $first = $this->body($this->quote());
        $second = $this->body($this->quote());
        $id = $this->postJson('/api/v1/reservations', $first)->assertCreated()->json('data.reservation.id');
        $this->postJson('/api/v1/reservations', $second)->assertConflict();
        $this->postJson('/api/v1/rental-quotes', $this->schedule())->assertConflict();
        $this->postJson('/api/v1/reservations/'.$id.'/cancel')->assertOk()->assertJsonPath('data.reservation.status', 'cancelled');
        $this->postJson('/api/v1/reservations/'.$id.'/cancel')->assertOk();
        $this->postJson('/api/v1/reservations', $second)->assertCreated();
        $this->assertSame(2, Reservation::count());
    }

    public function test_availability_uses_peak_overlap_and_allows_adjacent_times(): void
    {
        $this->bike->update(['stock_quantity' => 2]);
        foreach ([[1, 2], [2, 3]] as [$start, $end]) {
            Reservation::factory()->create(['bike_id' => $this->bike->id, 'starts_at' => now()->addDay()->addHours($start),
                'ends_at' => now()->addDay()->addHours($end), 'status' => 'confirmed']);
        }
        $this->postJson('/api/v1/rental-quotes', array_replace($this->schedule(), ['starts_at' => now()->addDay()->addHour()->toIso8601String()]))
            ->assertCreated()->assertJsonPath('data.quote.available_quantity', 1);
        $this->bike->update(['stock_quantity' => 1]);
        $this->postJson('/api/v1/rental-quotes', array_replace($this->schedule(), ['starts_at' => now()->addDay()->addHours(3)->toIso8601String(),
            'ends_at' => now()->addDay()->addHours(4)->toIso8601String()]))->assertCreated();
    }

    public function test_owner_confirmation_payment_handover_and_return_are_authorized_and_ordered(): void
    {
        $reservation = $this->book();
        $url = '/api/v1/provider/reservations/'.$reservation->id.'/action';
        $this->getJson('/api/v1/provider/reservations')->assertForbidden();
        $this->postJson($url, ['action' => 'confirm'])->assertForbidden();
        Sanctum::actingAs(User::factory()->provider()->create());
        $this->getJson('/api/v1/provider/reservations')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson($url, ['action' => 'confirm'])->assertForbidden();
        $this->getJson('/api/v1/reservations/'.$reservation->id)->assertForbidden();
        Sanctum::actingAs($this->owner);
        $this->getJson('/api/v1/provider/reservations')->assertOk()->assertJsonPath('meta.counts.pending', 1);
        $this->postJson($url, ['action' => 'complete'])->assertConflict();
        $this->postJson($url, ['action' => 'confirm'])->assertOk()->assertJsonPath('data.reservation.status', 'confirmed');
        $this->postJson($url, ['action' => 'collect'])->assertConflict();
        $this->travelTo($reservation->starts_at->copy()->addMinute());
        $paid = $this->postJson($url, ['action' => 'collect'])->assertOk()
            ->assertJsonPath('data.reservation.status', 'active')->assertJsonPath('data.reservation.payment_status', 'paid')->json('data.reservation.paid_at');
        $this->assertNotNull($paid);
        $this->postJson($url, ['action' => 'collect'])->assertOk()->assertJsonPath('data.reservation.paid_at', $paid);
        Sanctum::actingAs($this->rider);
        $this->postJson('/api/v1/reservations/'.$reservation->id.'/cancel')->assertConflict();
        $this->travel(5)->hours();
        $this->getJson('/api/v1/reservations')->assertOk()->assertJsonPath('data.0.status', 'active');
        $this->postJson('/api/v1/rental-quotes', $this->schedule())->assertConflict();
        Sanctum::actingAs($this->owner);
        $this->postJson($url, ['action' => 'complete'])->assertOk()->assertJsonPath('data.reservation.status', 'completed');
        $this->postJson($url, ['action' => 'complete'])->assertOk();
        $this->getJson('/api/v1/provider/reservations?tab=completed')->assertOk()->assertJsonPath('meta.counts.completed', 1);
        Sanctum::actingAs($this->rider);
        $this->getJson('/api/v1/reservations?tab=past')->assertOk()->assertJsonPath('data.0.payment_status', 'paid');
        $this->postJson('/api/v1/rental-quotes', $this->schedule())->assertCreated();
    }

    public function test_quotes_are_private_expire_and_reject_stale_pricing(): void
    {
        $body = $this->body($this->quote());
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/reservations', $body)->assertNotFound();
        Sanctum::actingAs($this->rider);
        $this->bike->increment('pricing_version');
        $this->postJson('/api/v1/reservations', $body)->assertConflict();
        $body = $this->body($this->quote());
        $this->travel(11)->minutes();
        $this->postJson('/api/v1/reservations', $body)->assertConflict();
        $this->bike->update(['hourly_rate_minor' => null]);
        $this->postJson('/api/v1/rental-quotes', $this->schedule())->assertConflict();
    }

    public function test_rescheduling_requotes_excludes_own_stock_and_needs_confirmation_again(): void
    {
        $reservation = $this->book();
        Sanctum::actingAs($this->owner);
        $this->postJson('/api/v1/provider/reservations/'.$reservation->id.'/action', ['action' => 'confirm'])->assertOk();
        Sanctum::actingAs($this->rider);
        $schedule = array_replace($this->schedule(), ['ends_at' => now()->addDay()->addHours(2)->toIso8601String()]);
        $quote = $this->postJson('/api/v1/reservations/'.$reservation->id.'/reschedule-quote', $schedule)->assertCreated()->json('data.quote.id');
        $url = '/api/v1/reservations/'.$reservation->id.'/reschedule';
        $this->postJson($url, ['quote_id' => $quote])->assertOk()
            ->assertJsonPath('data.reservation.status', 'pending')->assertJsonPath('data.reservation.pricing.total_minor', 24690);
        $this->postJson($url, ['quote_id' => $quote])->assertOk();
        $this->assertSame(1, Reservation::count());
        Sanctum::actingAs(User::factory()->create());
        $this->postJson($url, ['quote_id' => $quote])->assertForbidden();
    }

    public function test_missed_pickups_move_to_past_instead_of_remaining_pending_forever(): void
    {
        $reservation = $this->book();
        $this->travelTo($reservation->starts_at->copy()->addMinute());
        $this->getJson('/api/v1/reservations')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/reservations?tab=past')->assertOk()->assertJsonPath('data.0.status', 'expired');
        $this->postJson('/api/v1/reservations/'.$reservation->id.'/cancel')->assertConflict();
    }
}
