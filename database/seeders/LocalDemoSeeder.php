<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\EmergencyContact;
use App\Models\RentalBike;
use App\Models\RentalQuote;
use App\Models\RentalShop;
use App\Models\Reservation;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\ImpactCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AchievementSeeder::class);
        $users = [];
        for ($i = 1; $i <= 5; $i++) {
            $role = $i === 5 ? User::ROLE_ADMIN : ($i === 4 ? User::ROLE_PROVIDER : User::ROLE_RIDER);
            $name = $role === User::ROLE_ADMIN ? 'Admin' : ($role === User::ROLE_PROVIDER ? 'Rental Provider' : "Rider {$i}");
            $user = User::updateOrCreate(['email' => "demo{$i}@greenride.local"], ['name' => $name, 'role' => $role, 'password' => 'Strong!Pass1234', 'email_verified_at' => now()]);
            $user->profile()->updateOrCreate(['user_id' => $user->id], ['username' => "demo_rider_{$i}", 'bio' => 'Local GreenRide demo account', 'location' => 'Colombo', 'preferred_ride_type' => ['commute', 'leisure', 'fitness', 'nature_tour'][$i % 4]]);
            $users[] = $user;
            $this->seedRides($user);
            $this->seedGoals($user);
        }
        $this->seedAchievements($users);
        $shops = $this->seedCatalog();
        $this->seedRentalFlows($users, $shops);
        $this->seedContacts();
    }

    private function seedRides(User $user): void
    {
        $calculator = app(ImpactCalculator::class);
        $needed = max(0, 12 - $user->rides()->count());
        for ($i = 0; $i < $needed; $i++) {
            $started = now()->subDays($i + 1)->setTime(7 + $i % 3, 0);
            $ended = $started->copy()->addMinutes(25 + $i * 4);
            $transport = $i % 3 === 0 ? 'car' : null;
            $distance = 3500 + $i * 750;
            $ride = $user->rides()->create(array_merge(['client_ride_id' => (string) Str::uuid(), 'request_hash' => hash('sha256', Str::uuid()->toString()), 'purpose' => $transport !== null ? 'replaced_trip' : ['commute', 'fitness', 'leisure', 'nature_tour'][$i % 4], 'replaced_transport' => $transport, 'started_at' => $started, 'ended_at' => $ended, 'duration_seconds' => abs($ended->diffInSeconds($started)), 'distance_m' => $distance, 'moving_seconds' => (abs($ended->diffInSeconds($started))) - 180, 'paused_seconds' => 180, 'average_speed_kmh' => (12 + ($i % 8)), 'elevation_gain_m' => 20 + $i * 7, 'quality_status' => 'accepted'], $calculator->calculate($distance, $transport)));
            $ride->route()->create(['segments' => [[[79.8612 + $i / 10000, 6.9271 + $i / 10000], [79.8620 + $i / 10000, 6.9280 + $i / 10000], [79.8630 + $i / 10000, 6.9290 + $i / 10000]]]]);
        }
        app(\App\Services\GreenPointsService::class)->rebuild($user);
    }

    private function seedGoals(User $user): void
    {
        if ($user->goals()->count() >= 4) {
            return;
        }
        $start = now()->startOfWeek();
        $goals = [['type' => 'distance', 'unit' => 'meters', 'target' => 25000, 'period' => 'weekly', 'period_start' => $start->toDateString(), 'period_end' => $start->copy()->endOfWeek()->toDateString()], ['type' => 'rides', 'unit' => 'rides', 'target' => 5, 'period' => 'weekly', 'period_start' => $start->toDateString(), 'period_end' => $start->copy()->endOfWeek()->toDateString()], ['type' => 'duration', 'unit' => 'seconds', 'target' => 7200, 'period' => 'monthly', 'period_start' => now()->startOfMonth()->toDateString(), 'period_end' => now()->endOfMonth()->toDateString()], ['type' => 'distance', 'unit' => 'meters', 'target' => 10000, 'period' => 'weekly', 'period_start' => now()->subWeeks(2)->startOfWeek()->toDateString(), 'period_end' => now()->subWeeks(2)->endOfWeek()->toDateString(), 'completed_at' => now()->subWeeks(2)]];
        foreach ($goals as $goal) {
            $user->goals()->create($goal + ['client_goal_id' => (string) Str::uuid(), 'request_hash' => hash('sha256', Str::uuid()->toString())]);
        }
    }

    private function seedAchievements(array $users): void
    {
        $achievements = Achievement::where('enabled', true)->orderBy('sort_order')->get();
        foreach ($users as $user) {
            foreach ($achievements->take(2) as $achievement) {
                UserAchievement::firstOrCreate(['user_id' => $user->id, 'achievement_id' => $achievement->id], ['qualifying_ride_id' => $user->rides()->first()?->id, 'unlocked_at' => now()->subDays(2)]);
            }
        }
    }

    private function seedCatalog(): array
    {
        $shops = [];
        $hours = ['monday' => [['open' => '08:00', 'close' => '18:00']], 'tuesday' => [['open' => '08:00', 'close' => '18:00']], 'wednesday' => [['open' => '08:00', 'close' => '18:00']], 'thursday' => [['open' => '08:00', 'close' => '18:00']], 'friday' => [['open' => '08:00', 'close' => '18:00']], 'saturday' => [['open' => '09:00', 'close' => '17:00']], 'sunday' => [['open' => '09:00', 'close' => '14:00']]];
        for ($i = 1; $i <= 8; $i++) {
            $owner = $i === 1 ? User::where('email', 'demo4@greenride.local')->first()
                : ($i === 2 ? User::where('email', 'demo5@greenride.local')->first()
                : User::firstOrCreate(['email' => "provider{$i}@greenride.local"], ['name' => "Rental Provider {$i}", 'role' => User::ROLE_PROVIDER, 'password' => 'Strong!Pass1234', 'email_verified_at' => now()]));
            $shop = RentalShop::firstOrCreate(['seed_key' => "demo_shop_{$i}"], ['owner_id' => $owner->id, 'public_id' => "H-DEMO{$i}", 'image_urls' => [], 'accepting_rentals' => true, 'currency' => 'LKR', 'name' => "GreenRide Demo Shop {$i}", 'description' => 'Local-only demo rental shop.', 'badge' => $i % 2 === 0 ? 'Popular' : 'Eco Pick', 'address' => "Demo Street {$i}, Colombo", 'location_code' => ['colombo_centre', 'colombo_north', 'colombo_south'][$i % 3], 'latitude' => 6.90 + ($i / 1000), 'longitude' => 79.86 + ($i / 1000), 'timezone' => 'Asia/Colombo', 'phone' => '+94770000'.str_pad((string) $i, 3, '0', STR_PAD_LEFT), 'hours' => $hours, 'facilities' => ['Free Helmets', 'Locks Included', 'Repair Stand'], 'is_active' => true]);
            $shops[] = $shop;
            for ($j = 1; $j <= 6; $j++) {
                if (! RentalBike::where('seed_key', "demo_bike_{$i}_{$j}")->exists()) {
                    $type = ['Electric', 'Road', 'Mountain'][($j - 1) % 3];
                    RentalBike::create(['public_id' => "B-DEMO{$i}-{$j}", 'is_available' => true, 'shop_id' => $shop->id, 'seed_key' => "demo_bike_{$i}_{$j}", 'name' => "Demo {$type} Bike {$i}-{$j}", 'type' => $type, 'description' => 'Local-only demo rental bike.', 'image_urls' => [], 'features' => ['Helmet Included', 'Adjustable Seat'], 'specs' => [['key' => 'frame', 'label' => 'Frame', 'value' => 'Aluminium'], ['key' => 'gears', 'label' => 'Gears', 'value' => (string) (7 + $j)]], 'stock_quantity' => 4 + ($j % 5), 'hourly_rate_minor' => 1200 + ($j * 100), 'currency' => 'LKR', 'pricing_version' => 1, 'is_active' => true]);
                }
            }
        }

        return $shops;
    }

    private function seedRentalFlows(array $users, array $shops): void
    {
        $bike = RentalBike::where('is_active', true)->first();
        if (! $bike) {
            return;
        }
        $start = now()->addDays(2)->setTime(9, 0);
        $end = $start->copy()->addHours(3);
        $rate = $bike->hourly_rate_minor ?? 1500;
        foreach (array_slice($users, 0, 3) as $user) {
            $quote = RentalQuote::firstOrCreate(['user_id' => $user->id, 'bike_id' => $bike->id, 'starts_at' => $start], ['ends_at' => $end, 'duration_seconds' => 10800, 'billable_hours' => 3, 'currency' => $bike->currency ?? 'LKR', 'hourly_rate_minor' => $rate, 'subtotal_minor' => $rate * 3, 'service_fee_minor' => 0, 'total_minor' => $rate * 3, 'available_quantity' => $bike->stock_quantity, 'expires_at' => now()->addMinutes(10), 'pricing_version' => $bike->pricing_version, 'used' => false]);
            if (! Reservation::where('quote_id', $quote->id)->exists()) {
                Reservation::create(['user_id' => $user->id, 'bike_id' => $bike->id, 'quote_id' => $quote->id, 'client_request_id' => (string) Str::uuid(), 'request_hash' => hash('sha256', Str::uuid()->toString()), 'starts_at' => $start, 'ends_at' => $end, 'status' => 'pending', 'rider_name' => $user->name, 'rider_email' => $user->email, 'rider_phone' => '+94770000000', 'bike_snapshot' => ['id' => $bike->id, 'name' => $bike->name, 'type' => $bike->type], 'shop_snapshot' => ['id' => $bike->shop->id, 'name' => $bike->shop->name, 'address' => $bike->shop->address], 'pricing_snapshot' => ['currency' => $quote->currency, 'hourly_rate_minor' => $quote->hourly_rate_minor, 'subtotal_minor' => $quote->subtotal_minor, 'service_fee_minor' => 0, 'total_minor' => $quote->total_minor]]);
                $quote->update(['used' => true]);
            }
        }
        foreach ($users as $user) {
            DB::table('favorite_bikes')->insertOrIgnore(['user_id' => $user->id, 'bike_id' => $bike->id]);
            DB::table('favorite_shops')->insertOrIgnore(['user_id' => $user->id, 'shop_id' => $bike->shop_id]);
        }
    }

    private function seedContacts(): void
    {
        foreach ([['name' => 'Demo Emergency Service', 'category' => 'emergency', 'phone' => '+94770000000'], ['name' => 'Demo Medical Support', 'category' => 'medical', 'phone' => '+94770000001'], ['name' => 'Demo Roadside Assistance', 'category' => 'roadside', 'phone' => '+94770000002']] as $i => $contact) {
            EmergencyContact::updateOrCreate(['name' => $contact['name']], $contact + ['description' => 'Local-only demo contact; replace before production.', 'sort_order' => $i + 1, 'is_active' => true, 'verified_at' => now(), 'source_url' => null]);
        }
    }
}
