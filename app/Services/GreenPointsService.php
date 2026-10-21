<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GreenPointsService
{
    public function __construct(private ImpactCalculator $impact) {}

    // Caller holds the user's row lock. Rebuild from source rides rather than
    // incrementing rewards, making retries and backdated uploads safe.
    public function syncDay(User $user, Carbon $date): void
    {
        $day = $date->copy()->setTimezone(config('greenride.timezone'))->startOfDay();
        $rides = $user->rides()->withExists('route')
            ->where('started_at', '>=', $day->copy()->utc())
            ->where('started_at', '<', $day->copy()->addDay()->utc())
            ->orderBy('started_at')->orderBy('id')->get();
        $grams = $distance = $carbonPoints = 0;
        $bonusRide = null;
        $bonus = max(0, (int) config('greenride.ride.daily_bonus_points', 5));
        $minimum = max(1, (int) config('greenride.ride.daily_bonus_min_distance_m', 1000));
        foreach ($rides as $ride) {
            $eligible = $ride->quality_status === 'accepted' && $ride->route_exists
                && $ride->moving_seconds > 0 && $ride->ended_at->lte(now()->addMinutes(5));
            $transport = $ride->purpose === 'replaced_trip' ? $ride->replaced_transport : null;
            $impact = $this->impact->calculate($ride->distance_m, $transport, $eligible);
            $points = 0;
            if (($impact['estimated_co2_g'] ?? 0) > 0) {
                $grams += $impact['estimated_co2_g'];
                $distance += $ride->distance_m;
                // Round once per day, so splitting rides cannot change the
                // carbon-point total through repeated integer rounding.
                $total = $this->impact->carbonPoints($grams);
                $points = $total - $carbonPoints;
                $carbonPoints = $total;
                if ($bonusRide === null && $distance >= $minimum) {
                    $bonusRide = $ride->id;
                    $points += $bonus;
                }
            }
            $changes = ['green_points' => $points,
                'estimated_co2_g' => $impact['estimated_co2_g'], 'impact_status' => $impact['impact_status']];
            $ride->fill($changes);
            if ($ride->isDirty()) {
                $ride->save();
            }
        }
        DB::table('ride_daily_rewards')->upsert([[
            'user_id' => $user->id, 'reward_date' => $day->toDateString(), 'ride_id' => $bonusRide,
            'bonus_points' => $bonusRide === null ? 0 : $bonus,
            'policy_version' => config('greenride.ride.green_points_policy_version', 'carbon-daily-v1'),
            'created_at' => now(), 'updated_at' => now(),
        ]], ['user_id', 'reward_date'], ['ride_id', 'bonus_points', 'policy_version', 'updated_at']);
    }

    public function rebuild(User $user): void
    {
        DB::transaction(function () use ($user): void {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            DB::table('ride_daily_rewards')->where('user_id', $user->id)->delete();
            $days = $user->rides()->get(['started_at'])->map(fn ($ride) => $ride->started_at->setTimezone(config('greenride.timezone'))->toDateString())->unique();
            foreach ($days as $day) {
                $this->syncDay($user, Carbon::parse($day, config('greenride.timezone')));
            }
        }, 3);
    }

    public function weeklyIndex(User $user): array
    {
        $start = Carbon::now(config('greenride.timezone'))->startOfWeek(Carbon::MONDAY);
        $points = (int) $user->rides()->where('quality_status', 'accepted')
            ->where('started_at', '>=', $start->copy()->utc())
            ->where('started_at', '<', $start->copy()->addWeek()->utc())->sum('green_points');
        $scale = max(1, (float) config('greenride.ride.green_index_scale', 20));
        $value = round(100 * $points / ($points + $scale), 2);

        return ['value' => $value, 'maximum' => 100, 'weekly_green_points' => $points,
            'label' => match (true) {
                $value >= 80 => 'Excellent', $value >= 60 => 'Good',
                $value >= 30 => 'Improving', $value > 0 => 'Getting Started', default => 'Start Riding',
            },
            'period_start' => $start->toDateString(), 'period_end' => $start->copy()->addDays(6)->toDateString(),
            'policy_version' => config('greenride.ride.green_points_policy_version', 'carbon-daily-v1'), 'status' => 'calculated'];
    }
}
