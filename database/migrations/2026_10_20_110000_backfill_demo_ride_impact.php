<?php

use App\Services\ImpactCalculator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $calculator = app(ImpactCalculator::class);
        $demoUsers = DB::table('users')->whereIn('email', array_map(
            fn ($index) => "demo{$index}@greenride.local", range(1, 5),
        ))->select('id');

        DB::table('rides')->whereIn('user_id', $demoUsers)
            ->where('impact_status', 'unconfigured')->where('quality_status', 'accepted')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('ride_routes')
                ->whereColumn('ride_routes.ride_id', 'rides.id'))
            ->orderBy('id')->chunkById(100, function ($rides) use ($calculator): void {
                foreach ($rides as $ride) {
                    $impact = $calculator->calculate(
                        (int) $ride->distance_m,
                        $ride->replaced_transport,
                        $ride->distance_m > 0 && $ride->moving_seconds > 0,
                    );
                    if ($ride->replaced_transport !== null) {
                        $impact['purpose'] = 'replaced_trip';
                    }
                    DB::table('rides')->where('id', $ride->id)->update($impact);
                }
            });
    }

    public function down(): void
    {
        // Calculated impact values do not need to be discarded on rollback.
    }
};
