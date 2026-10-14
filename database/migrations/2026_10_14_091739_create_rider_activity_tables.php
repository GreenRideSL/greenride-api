<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('username', 30)->nullable()->unique();
            $table->text('bio')->nullable();
            $table->string('location', 120)->nullable();
            $table->string('preferred_ride_type', 30)->nullable();
            $table->timestamps();
        });
        Schema::create('rides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_ride_id');
            $table->string('request_hash', 64);
            $table->string('purpose', 30);
            $table->string('replaced_transport', 30)->nullable();
            $table->dateTime('started_at');
            $table->dateTime('ended_at');
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedInteger('distance_m')->nullable();
            $table->unsignedInteger('moving_seconds')->nullable();
            $table->unsignedInteger('paused_seconds')->nullable();
            $table->decimal('average_speed_kmh', 8, 2)->nullable();
            $table->unsignedInteger('elevation_gain_m')->nullable();
            $table->unsignedInteger('estimated_co2_g')->nullable();
            $table->unsignedInteger('green_points')->nullable();
            $table->string('impact_status', 30)->default('unconfigured');
            $table->string('quality_status', 30)->default('accepted');
            $table->timestamps();
            $table->unique(['user_id', 'client_ride_id']);
            $table->index(['user_id', 'started_at', 'id']);
            $table->index(['user_id', 'purpose', 'started_at']);
        });
        Schema::create('ride_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('segments');
            $table->timestamps();
        });
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_goal_id')->nullable();
            $table->string('request_hash', 64)->nullable();
            $table->string('type', 30);
            $table->string('unit', 30);
            $table->unsignedInteger('target');
            $table->date('period_start');
            $table->date('period_end');
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'client_goal_id']);
            $table->index(['user_id', 'period_start', 'period_end']);
        });
        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->text('description');
            $table->string('rule_code');
            $table->unsignedInteger('threshold')->nullable();
            $table->boolean('enabled')->default(true);
            $table->string('icon_key')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('achievement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('qualifying_ride_id')->nullable()->constrained('rides')->nullOnDelete();
            $table->dateTime('unlocked_at');
            $table->timestamps();
            $table->unique(['user_id', 'achievement_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['user_achievements', 'achievements', 'goals', 'ride_routes', 'rides', 'user_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
