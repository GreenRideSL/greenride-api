<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;

class ProgressService
{
    public function summary(User $user): array
    {
        $q = $user->rides();

        return ['total_rides' => (clone $q)->count(), 'distance_m' => (int) ((clone $q)->sum('distance_m')), 'estimated_co2_g' => (int) ((clone $q)->sum('estimated_co2_g')), 'green_points' => (int) ((clone $q)->sum('green_points')), 'current_streak_days' => $this->streak($user)];
    }

    public function streak(User $user): int
    {
        $dates = $user->rides()->where('quality_status', 'accepted')->whereHas('route')
            ->where('distance_m', '>', 0)->where('moving_seconds', '>', 0)->where('ended_at', '<=', now())
            ->orderByDesc('started_at')->pluck('started_at')->map(fn ($d) => Carbon::parse($d)->setTimezone(config('greenride.timezone'))->toDateString())->unique()->values();
        $streak = 0;
        $day = Carbon::today(config('greenride.timezone'));
        if ($dates->first() === $day->copy()->subDay()->toDateString()) {
            $day->subDay();
        }
        foreach ($dates as $date) {
            if ($date !== $day->toDateString()) {
                break;
            } $streak++;
            $day->subDay();
        }

        return $streak;
    }
}
