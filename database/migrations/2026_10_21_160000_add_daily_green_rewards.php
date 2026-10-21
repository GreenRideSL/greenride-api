<?php

use App\Models\User;
use App\Services\GreenPointsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A failed backfill can safely be retried after MySQL commits the DDL.
        if (! Schema::hasTable('ride_daily_rewards')) {
            Schema::create('ride_daily_rewards', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->date('reward_date');
                $table->foreignId('ride_id')->nullable()->constrained('rides')->nullOnDelete();
                $table->unsignedInteger('bonus_points')->default(0);
                $table->string('policy_version', 40);
                $table->timestamps();
                $table->unique(['user_id', 'reward_date']);
            });
        }
        $rewards = app(GreenPointsService::class);
        User::whereHas('rides')->chunkById(100, function ($users) use ($rewards): void {
            foreach ($users as $user) {
                $rewards->rebuild($user);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_daily_rewards');
        // Rewards under the discarded distance policy are not restored.
    }
};
