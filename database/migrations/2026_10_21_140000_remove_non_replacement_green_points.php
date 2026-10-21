<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('rides')
            ->where(fn ($query) => $query->where('purpose', '!=', 'replaced_trip')
                ->orWhereNull('replaced_transport'))
            ->where('green_points', '!=', 0)
            ->update(['green_points' => 0]);
    }

    public function down(): void
    {
        // Incorrectly awarded points should not be restored on rollback.
    }
};
