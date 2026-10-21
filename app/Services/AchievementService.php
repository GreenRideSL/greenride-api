<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AchievementService
{
    public const CATALOG = [
        ['first_ride', 'First Ride', 'Complete your first recorded ride.', 'ride_count', 1, 'first_ride'],
        ['distance_10k', 'Distance Explorer', 'Ride a total of 10 km.', 'distance_m', 10000, 'distance'],
        ['eco_commuter', 'Eco Commuter', 'Complete 10 recorded rides.', 'ride_count', 10, 'eco'],
        ['week_streak', '7-Day Streak', 'Ride on 7 consecutive days.', 'streak_days', 7, 'streak'],
        ['century_club', 'Century Club', 'Ride a total of 100 km.', 'distance_m', 100000, 'distance'],
        ['carbon_saver', 'Carbon Saver', 'Avoid an estimated 10 kg of CO₂ through replacement trips.', 'estimated_co2_g', 10000, 'eco'],
        ['eco_champion', 'Eco Champion', 'Complete 50 recorded rides.', 'ride_count', 50, 'eco'],
    ];

    public static function seedCatalog(): void
    {
        foreach (self::CATALOG as $order => [$code, $title, $description, $rule, $threshold, $icon]) {
            Achievement::updateOrCreate(['code' => $code], ['title' => $title, 'description' => $description,
                'rule_code' => $rule, 'threshold' => $threshold, 'icon_key' => $icon, 'enabled' => true, 'sort_order' => $order + 1]);
        }
    }

    /** Evaluate trusted recordings only; unlocks persist and never award extra points. */
    public function forUser(User $user): Collection
    {
        $items = Achievement::where('enabled', true)->where('threshold', '>', 0)->orderBy('sort_order')->get();
        $metrics = ['ride_count' => 0, 'distance_m' => 0, 'estimated_co2_g' => 0, 'streak_days' => 0];
        $previous = null;
        $streak = 0;
        $unlocks = [];
        $rides = $user->rides()->where('quality_status', 'accepted')->whereHas('route')
            ->where('distance_m', '>', 0)->where('moving_seconds', '>', 0)->where('ended_at', '<=', now())
            ->orderBy('started_at')->orderBy('id')->get(['id', 'started_at', 'ended_at', 'distance_m', 'estimated_co2_g', 'purpose']);
        foreach ($rides as $ride) {
            $day = $ride->started_at->copy()->setTimezone(config('greenride.timezone'))->startOfDay();
            if ($previous === null || ! $day->equalTo($previous)) {
                $streak = $previous && $previous->copy()->addDay()->equalTo($day) ? $streak + 1 : 1;
                $previous = $day;
            }
            $metrics['ride_count']++;
            $metrics['distance_m'] += $ride->distance_m;
            $metrics['estimated_co2_g'] += $ride->purpose === 'replaced_trip' ? max(0, $ride->estimated_co2_g ?? 0) : 0;
            $metrics['streak_days'] = max($metrics['streak_days'], $streak);
            foreach ($items as $item) {
                if (! isset($unlocks[$item->id]) && ($metrics[$item->rule_code] ?? 0) >= $item->threshold) {
                    $unlocks[$item->id] = ['user_id' => $user->id, 'achievement_id' => $item->id,
                        'qualifying_ride_id' => $ride->id, 'unlocked_at' => $ride->ended_at,
                        'created_at' => now(), 'updated_at' => now()];
                }
            }
        }
        if ($unlocks) {
            DB::table('user_achievements')->insertOrIgnore(array_values($unlocks));
        }
        $earned = UserAchievement::where('user_id', $user->id)->get()->keyBy('achievement_id');

        return $items->each(function ($item) use ($metrics, $earned) {
            $item->current = $metrics[$item->rule_code] ?? 0;
            $item->progress = min(1, $item->current / $item->threshold);
            $item->unlocked_at = $earned->get($item->id)?->unlocked_at;
        });
    }
}
