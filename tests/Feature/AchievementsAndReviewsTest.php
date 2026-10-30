<?php

namespace Tests\Feature;

use App\Models\RentalBike;
use App\Models\RentalQuote;
use App\Models\RentalReview;
use App\Models\Reservation;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AchievementsAndReviewsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'greenride.timezone' => 'Asia/Colombo']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        Carbon::setTestNow(Carbon::parse('2026-10-21 12:00:00', 'Asia/Colombo'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_achievements_use_real_progress_persist_unlocks_and_keep_streak_until_end_of_next_day(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/achievements')->assertOk()->assertJsonCount(7, 'data.achievements')
            ->assertJsonPath('data.next.code', 'first_ride')->assertJsonPath('data.streak_days', 0);
        for ($day = 10; $day >= 1; $day--) {
            $start = now()->subDays($day)->utc();
            $ride = Ride::factory()->create(['user_id' => $user->id, 'purpose' => 'replaced_trip',
                'started_at' => $start, 'ended_at' => $start->copy()->addMinutes(20),
                'distance_m' => 1000, 'moving_seconds' => 1200, 'estimated_co2_g' => 249, 'green_points' => 7]);
            $ride->route()->create(['segments' => [[[79.8, 6.9], [79.81, 6.9]]]]);
        }
        $data = $this->getJson('/api/v1/achievements')->assertOk()->assertJsonPath('data.streak_days', 10)
            ->assertJsonPath('data.green_points', 70)->json('data');
        $badges = collect($data['achievements'])->keyBy('code');
        $this->assertNotNull($badges['first_ride']['unlocked_at']);
        $this->assertNotNull($badges['distance_10k']['unlocked_at']);
        $this->assertNotNull($badges['week_streak']['unlocked_at']);
        $this->assertNotNull($badges['eco_commuter']['unlocked_at']);
        $this->assertEquals(0.1, $badges['century_club']['progress']);
        $this->assertSame(2490, $badges['carbon_saver']['current']);
        $this->assertSame('carbon_saver', $data['next']['code']);
        $this->getJson('/api/v1/achievements')->assertOk();
        $this->assertSame(4, DB::table('user_achievements')->where('user_id', $user->id)->count());
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.achievement_preview.0.code', 'first_ride');
        Carbon::setTestNow(now()->addDays(2));
        $this->getJson('/api/v1/achievements')->assertOk()->assertJsonPath('data.streak_days', 0);
        $this->assertSame(4, DB::table('user_achievements')->where('user_id', $user->id)->count());
        Sanctum::actingAs(User::factory()->create());
        $other = $this->getJson('/api/v1/achievements')->assertOk()->json('data.achievements');
        $this->assertCount(0, collect($other)->whereNotNull('unlocked_at'));
    }

    public function test_unverified_or_future_recordings_do_not_unlock_badges(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        Ride::factory()->create(['user_id' => $user->id, 'distance_m' => 999999, 'green_points' => 0]); // No route.
        foreach (['insufficient_gps', 'accepted'] as $quality) {
            $ride = Ride::factory()->create(['user_id' => $user->id, 'quality_status' => $quality,
                'started_at' => now()->addDay(), 'ended_at' => now()->addDay()->addHour()]);
            $ride->route()->create(['segments' => [[[79.8, 6.9], [79.81, 6.9]]]]);
        }
        $items = $this->getJson('/api/v1/achievements')->assertOk()->assertJsonPath('data.streak_days', 0)->json('data.achievements');
        $this->assertCount(0, collect($items)->whereNotNull('unlocked_at'));
        $this->assertEquals(0, collect($items)->sum('current'));
    }

    public function test_reviews_require_completed_own_rentals_validate_input_and_block_self_reviews(): void
    {
        $bike = RentalBike::factory()->create();
        $bike->shop->update(['is_published' => true]);
        $rider = User::factory()->create();
        Sanctum::actingAs($rider);
        $path = '/api/v1/rental-bikes/'.$bike->id.'/reviews';
        $this->getJson($path)->assertOk()->assertJsonPath('can_review', false);
        $this->putJson($path, ['rating' => 5])->assertForbidden();
        $booking = $this->booking($rider, $bike, 'confirmed');
        $this->putJson($path, ['rating' => 5])->assertForbidden();
        $booking->update(['status' => 'completed', 'completed_at' => now()]);
        $this->putJson($path, ['rating' => 6])->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->putJson($path, ['rating' => 2.5])->assertUnprocessable();
        $this->putJson($path, ['rating' => 5, 'comment' => str_repeat('a', 1001)])->assertUnprocessable();
        $this->putJson($path, ['rating' => 5, 'user_id' => $bike->shop->owner_id, 'comment' => '  Great bicycle  '])->assertOk();
        $this->assertSame($rider->id, RentalReview::firstOrFail()->user_id);
        $this->getJson($path)->assertOk()->assertJsonPath('my_review.comment', 'Great bicycle')
            ->assertJsonPath('data.0.verified_rental', true)->assertJsonMissing(['rider_email' => $rider->email]);
        $otherBike = RentalBike::factory()->create();
        $this->putJson('/api/v1/rental-bikes/'.$otherBike->id.'/reviews', ['rating' => 5])->assertForbidden();
        Sanctum::actingAs($bike->shop->owner);
        $this->booking($bike->shop->owner, $bike);
        $this->putJson($path, ['rating' => 5])->assertForbidden();
        $this->deleteJson($path)->assertNotFound();
        $bike->shop->update(['is_published' => false]);
        Sanctum::actingAs(User::factory()->create());
        $this->getJson($path)->assertNotFound();
        Sanctum::actingAs($rider);
        $this->getJson($path)->assertOk()->assertJsonPath('can_review', true);
    }

    public function test_review_edits_retries_deletion_and_shop_ratings_use_independent_real_aggregates(): void
    {
        $bike = RentalBike::factory()->create();
        $bike->shop->update(['is_published' => true]);
        $first = User::factory()->create(['avatar_path' => 'user-avatars/11111111-1111-4111-8111-111111111111.jpg']);
        $second = User::factory()->create();
        $this->booking($first, $bike);
        $this->booking($second, $bike);
        $path = '/api/v1/rental-bikes/'.$bike->id.'/reviews';
        $shopPath = '/api/v1/rental-shops/'.$bike->shop_id.'/reviews';
        Sanctum::actingAs($first);
        $this->putJson($path, ['rating' => 5])->assertOk();
        $this->putJson($path, ['rating' => 4])->assertOk();
        $this->putJson($path, ['rating' => 4])->assertOk();
        $this->putJson($shopPath, ['rating' => 5])->assertOk();
        Sanctum::actingAs($second);
        $this->putJson($path, ['rating' => 2])->assertOk();
        $this->getJson($path)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('summary.rating_count', 2)
            ->assertJsonPath('summary.rating_average', 3)
            ->assertJsonPath('data.0.reviewer_avatar_url', null)
            ->assertJsonPath('data.1.reviewer_avatar_url', $first->avatarUrl());
        $this->getJson('/api/v1/rental-bikes/'.$bike->id)->assertOk()->assertJsonPath('data.bike.rating_count', 2);
        $this->getJson($shopPath)->assertOk()->assertJsonPath('summary.rating_count', 1)->assertJsonPath('summary.rating_average', 5)
            ->assertJsonPath('data.0.reviewer_avatar_url', $first->avatarUrl());
        $this->deleteJson($path)->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('summary.rating_count', 1)->assertJsonPath('summary.rating_average', 4);
        $this->deleteJson($path)->assertNotFound();
        Sanctum::actingAs($first);
        $this->getJson($shopPath)->assertOk()->assertJsonPath('my_review.reviewer_avatar_url', $first->avatarUrl());
        $this->deleteJson($path)->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('summary.rating_count', 0)->assertJsonPath('summary.rating_average', null);
        // Deleting an account anonymizes its reviews without corrupting aggregates.
        $first->reservations()->delete();
        $first->delete();
        $this->assertNull(RentalReview::whereNotNull('shop_id')->firstOrFail()->user_id);
        Sanctum::actingAs($second);
        $this->getJson($shopPath)->assertOk()->assertJsonPath('data.0.reviewer_avatar_url', null);
    }

    private function booking(User $user, RentalBike $bike, string $status = 'completed'): Reservation
    {
        $quote = RentalQuote::factory()->create(['user_id' => $user->id, 'bike_id' => $bike->id]);

        return Reservation::factory()->create(['user_id' => $user->id, 'bike_id' => $bike->id, 'quote_id' => $quote->id,
            'status' => $status, 'completed_at' => $status === 'completed' ? now() : null]);
    }
}
