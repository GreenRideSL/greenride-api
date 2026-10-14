<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['code' => 'first_ride', 'title' => 'First Ride', 'description' => 'Complete a qualifying ride.', 'rule_code' => 'ride_count', 'threshold' => null, 'icon_key' => 'first_ride', 'sort_order' => 1], ['code' => 'distance_10k', 'title' => 'Distance Explorer', 'description' => 'Reach the configured distance threshold.', 'rule_code' => 'distance_m', 'threshold' => null, 'icon_key' => 'distance', 'sort_order' => 2], ['code' => 'week_streak', 'title' => 'Consistent Rider', 'description' => 'Maintain the configured riding streak.', 'rule_code' => 'streak_days', 'threshold' => null, 'icon_key' => 'streak', 'sort_order' => 3]] as $row) {
            DB::table('achievements')->updateOrInsert(['code' => $row['code']], $row + ['enabled' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
