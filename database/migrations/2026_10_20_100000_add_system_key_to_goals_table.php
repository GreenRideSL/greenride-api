<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goals', function (Blueprint $table): void {
            $table->string('system_key', 30)->nullable();
            $table->unique(['user_id', 'system_key', 'period_start'], 'goals_user_system_week_unique');
        });
    }

    public function down(): void
    {
        Schema::table('goals', function (Blueprint $table): void {
            $table->dropUnique('goals_user_system_week_unique');
            $table->dropColumn('system_key');
        });
    }
};
