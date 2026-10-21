<?php

namespace Tests\Feature;

use App\Models\RentalShop;
use App\Models\RentalBike;
use App\Models\RentalQuote;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopPublishingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
    }

    public function test_generated_ids_and_draft_shop_are_visible_only_after_owner_publishes(): void
    {
        $owner = User::factory()->provider()->create();
        Sanctum::actingAs($owner);
        $shopFields = ['name' => 'Green Wheels', 'address' => 'Colombo', 'hours' => ['monday' => [['open' => '08:00', 'close' => '18:00']]], 'accepting_rentals' => true];
        $shop = $this->postJson('/api/v1/my-shop', $shopFields + ['is_published' => true])
            ->assertCreated()->assertJsonPath('data.shop.is_published', false)
            ->assertJsonPath('data.shop.public_id', 'GR001')->json('data.shop');
        Sanctum::actingAs($owner->fresh());
        $bikeFields = ['name' => 'Eco Cruiser', 'type' => 'Electric', 'stock_quantity' => 1, 'hourly_rate_minor' => 1000, 'is_available' => true];
        $bike = $this->postJson('/api/v1/my-shop/bikes', $bikeFields)
            ->assertCreated()->assertJsonPath('data.bike.public_id', 'EC001')->json('data.bike');
        $this->postJson('/api/v1/my-shop/bikes', $bikeFields)
            ->assertCreated()->assertJsonPath('data.bike.public_id', 'EC002');
        $this->patchJson('/api/v1/rental-shops/'.$shop['id'], array_replace($shopFields, ['name' => 'Renamed Shop', 'is_published' => true]))
            ->assertOk()->assertJsonPath('data.shop.public_id', 'GR001')->assertJsonPath('data.shop.is_published', false);
        $this->patchJson('/api/v1/rental-bikes/'.$bike['id'], array_replace($bikeFields, ['name' => 'Renamed Bike']))
            ->assertOk()->assertJsonPath('data.bike.public_id', 'EC001');
        $this->getJson('/api/v1/my-shop')->assertOk()->assertJsonPath('data.shop.id', $shop['id']);
        $this->getJson('/api/v1/rental-shops/'.$shop['id'])->assertOk();
        $this->getJson('/api/v1/rental-bikes/'.$bike['id'])->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/rental-shops')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/rental-bikes')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/rental-shops/'.$shop['id'])->assertNotFound();
        $this->getJson('/api/v1/rental-bikes/'.$bike['id'])->assertNotFound();
        $this->postJson('/api/v1/rental-shops/'.$shop['id'].'/publish')->assertForbidden();
        $this->postJson('/api/v1/rental-quotes', [
            'bike_id' => $bike['id'], 'starts_at' => now()->addHour()->toIso8601String(), 'ends_at' => now()->addHours(2)->toIso8601String(),
        ])->assertStatus(409);

        Sanctum::actingAs(User::factory()->provider()->create());
        $this->postJson('/api/v1/rental-shops/'.$shop['id'].'/publish')->assertForbidden();
        Sanctum::actingAs($owner->fresh());
        $this->postJson('/api/v1/rental-shops/'.$shop['id'].'/publish')->assertOk()->assertJsonPath('data.shop.is_published', true);
        $this->postJson('/api/v1/rental-shops/'.$shop['id'].'/publish')->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/rental-shops')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/rental-bikes')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/rental-shops/'.$shop['id'])->assertOk();
        $this->getJson('/api/v1/rental-bikes/'.$bike['id'])->assertOk();
        $this->postJson('/api/v1/rental-quotes', [
            'bike_id' => $bike['id'], 'starts_at' => now()->addHour()->toIso8601String(), 'ends_at' => now()->addHours(2)->toIso8601String(),
        ])->assertCreated();
    }

    public function test_existing_shop_defaults_remain_published_and_deleted_shops_cannot_publish(): void
    {
        $owner = User::factory()->provider()->create();
        $shop = RentalShop::factory()->create(['owner_id' => $owner->id]);
        $this->assertTrue($shop->fresh()->is_published);
        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/rental-shops')->assertOk()->assertJsonCount(1, 'data');
        $shop->update(['is_active' => false, 'is_published' => false]);
        $this->postJson('/api/v1/rental-shops/'.$shop->id.'/publish')->assertNotFound();
        $this->assertFalse($shop->fresh()->is_published);
    }

    public function test_unpublishing_hides_the_fleet_and_allows_republishing_without_deleting_it(): void
    {
        $owner = User::factory()->provider()->create();
        $shop = RentalShop::factory()->create(['owner_id' => $owner->id]);
        $bike = RentalBike::factory()->create(['shop_id' => $shop->id]);
        Sanctum::actingAs(User::factory()->provider()->create());
        $this->postJson('/api/v1/rental-shops/'.$shop->id.'/unpublish')->assertForbidden();
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/rental-shops/'.$shop->id.'/unpublish')->assertOk()->assertJsonPath('data.shop.is_published', false);
        $this->getJson('/api/v1/my-shop')->assertOk()->assertJsonPath('data.shop.id', $shop->id);
        $this->assertTrue($bike->fresh()->is_active);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/rental-shops')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/rental-bikes')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/rental-shops/'.$shop->id)->assertNotFound();
        $this->getJson('/api/v1/rental-bikes/'.$bike->id)->assertNotFound();
        $this->postJson('/api/v1/rental-quotes', ['bike_id' => $bike->id, 'starts_at' => now()->addHour()->toIso8601String(), 'ends_at' => now()->addHours(2)->toIso8601String()])->assertStatus(409);
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/rental-shops/'.$shop->id.'/publish')->assertOk();
        $this->getJson('/api/v1/rental-bikes')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_owner_can_delete_individual_bikes_or_the_whole_shop_while_preserving_reservations(): void
    {
        $owner = User::factory()->provider()->create();
        $shop = RentalShop::factory()->create(['owner_id' => $owner->id]);
        $bike = RentalBike::factory()->create(['shop_id' => $shop->id]);
        $second = RentalBike::factory()->create(['shop_id' => $shop->id]);
        $otherBike = RentalBike::factory()->create();
        $rider = User::factory()->create();
        $quote = RentalQuote::factory()->create(['bike_id' => $bike->id, 'user_id' => $rider->id]);
        $reservation = Reservation::factory()->create(['bike_id' => $bike->id, 'quote_id' => $quote->id, 'user_id' => $rider->id]);
        Sanctum::actingAs(User::factory()->provider()->create());
        $this->deleteJson('/api/v1/rental-shops/'.$shop->id)->assertForbidden();
        $this->deleteJson('/api/v1/rental-bikes/'.$bike->id)->assertForbidden();
        Sanctum::actingAs($owner);
        $this->deleteJson('/api/v1/rental-bikes/'.$bike->id)->assertOk();
        $this->assertFalse($bike->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
        $this->deleteJson('/api/v1/rental-shops/'.$shop->id)->assertOk();
        $this->assertFalse($shop->fresh()->is_active);
        $this->assertFalse($shop->fresh()->is_published);
        $this->assertFalse($second->fresh()->is_active);
        $this->assertTrue($otherBike->fresh()->is_active);
        $this->getJson('/api/v1/my-shop')->assertOk()->assertJsonPath('data.shop', null);
        Sanctum::actingAs($rider);
        $this->getJson('/api/v1/reservations/'.$reservation->id)->assertOk()->assertJsonPath('data.reservation.id', $reservation->id);
        $this->assertSame('pending', $reservation->fresh()->status);
    }
}
