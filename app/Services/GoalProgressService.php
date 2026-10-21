<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Support\Carbon;

class GoalProgressService
{
    public function ensureWeeklyGoals(User $user, ?Carbon $date = null): void
    {
        $start = ($date ?? Carbon::now(config('greenride.timezone', 'UTC')))
            ->copy()->setTimezone(config('greenride.timezone', 'UTC'))->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->addDays(6);

        foreach ([
            ['key' => 'weekly_rides', 'type' => 'rides', 'unit' => 'rides', 'target' => 5],
            ['key' => 'weekly_co2', 'type' => 'co2', 'unit' => 'grams', 'target' => 2000],
        ] as $definition) {
            // The database constraint also protects concurrent page loads/uploads.
            $user->goals()->whereDate('period_start', $start->toDateString())->firstOrCreate([
                'system_key' => $definition['key'],
            ], [
                'period_start' => $start->toDateString(),
                'type' => $definition['type'],
                'unit' => $definition['unit'],
                'target' => $definition['target'],
                'period' => 'weekly',
                'period_end' => $end->toDateString(),
            ]);
        }
    }

    /**
     * Calculate a goal's current value from the user's accepted rides.
     * Period dates are interpreted in GreenRide's reporting timezone.
     */
    public function snapshot(Goal $goal): array
    {
        $rides = $this->ridesFor($goal);
        $current = match ($goal->type) {
            'distance' => (int) $rides->sum('distance_m'),
            'rides' => (int) $rides->count(),
            'duration' => (int) $rides->sum('moving_seconds'),
            'active_days' => $this->activeDays($rides),
            'co2' => (int) $rides->sum('estimated_co2_g'),
            default => 0,
        };
        $target = max(1, (int) $goal->target);
        $status = $goal->completed_at !== null || $current >= $target
            ? 'completed'
            : ($this->isExpired($goal) ? 'expired' : 'active');

        return [
            'current' => $current,
            'progress' => min(1, $current / $target),
            'status' => $status,
            'completed_at' => $goal->completed_at?->utc()->toIso8601String(),
        ];
    }

    public function sync(Goal $goal): array
    {
        $snapshot = $this->snapshot($goal);
        if ($snapshot['status'] === 'completed' && $goal->completed_at === null) {
            $goal->forceFill(['completed_at' => now()])->save();
            $snapshot['completed_at'] = $goal->completed_at?->utc()->toIso8601String();
        }

        return $snapshot;
    }

    public function syncForUser(User $user): void
    {
        $this->ensureWeeklyGoals($user);
        $user->goals()->get()->each(fn (Goal $goal) => $this->sync($goal));
    }

    private function ridesFor(Goal $goal)
    {
        $timezone = config('greenride.timezone', 'UTC');
        $start = Carbon::parse($goal->period_start->toDateString(), $timezone)
            ->startOfDay()
            ->utc();
        $end = Carbon::parse($goal->period_end->toDateString(), $timezone)
            ->endOfDay()
            ->utc();

        return $goal->user->rides()
            ->where('quality_status', 'accepted')
            ->whereBetween('started_at', [$start, $end]);
    }

    private function activeDays($rides): int
    {
        $timezone = config('greenride.timezone', 'UTC');

        return $rides->get(['started_at'])
            ->map(fn ($ride) => Carbon::parse($ride->started_at)
                ->setTimezone($timezone)
                ->toDateString())
            ->unique()
            ->count();
    }

    private function isExpired(Goal $goal): bool
    {
        return $goal->period_end->lt(Carbon::today(config('greenride.timezone', 'UTC')));
    }
}
