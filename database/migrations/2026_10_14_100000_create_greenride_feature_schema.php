<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_profiles')) {
            Schema::create('user_profiles', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $t->string('username', 30)->nullable()->unique();
                $t->text('bio')->nullable();
                $t->string('location', 120)->nullable();
                $t->string('preferred_ride_type', 30)->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('rides')) {
            Schema::create('rides', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->uuid('client_ride_id');
                $t->string('request_hash', 64);
                $t->string('purpose', 30);
                $t->string('replaced_transport', 30)->nullable();
                $t->dateTime('started_at');
                $t->dateTime('ended_at');
                $t->unsignedInteger('duration_seconds')->nullable();
                $t->unsignedInteger('distance_m')->nullable();
                $t->unsignedInteger('moving_seconds')->nullable();
                $t->unsignedInteger('paused_seconds')->nullable();
                $t->decimal('average_speed_kmh', 8, 2)->nullable();
                $t->unsignedInteger('elevation_gain_m')->nullable();
                $t->unsignedInteger('estimated_co2_g')->nullable();
                $t->unsignedInteger('green_points')->nullable();
                $t->string('impact_status', 30)->default('unconfigured');
                $t->string('quality_status', 30)->default('accepted');
                $t->timestamps();
                $t->unique(['user_id', 'client_ride_id']);
                $t->index(['user_id', 'started_at', 'id']);
            });
        }
        if (! Schema::hasTable('ride_routes')) {
            Schema::create('ride_routes', function (Blueprint $t) {
                $t->id();
                $t->foreignId('ride_id')->unique()->constrained()->cascadeOnDelete();
                $t->json('segments');
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('goals')) {
            Schema::create('goals', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->uuid('client_goal_id')->nullable();
                $t->string('request_hash', 64)->nullable();
                $t->string('type', 30);
                $t->string('unit', 30);
                $t->unsignedInteger('target');
                $t->date('period_start');
                $t->date('period_end');
                $t->dateTime('completed_at')->nullable();
                $t->timestamps();
                $t->unique(['user_id', 'client_goal_id']);
            });
        }
        if (! Schema::hasTable('achievements')) {
            Schema::create('achievements', function (Blueprint $t) {
                $t->id();
                $t->string('code')->unique();
                $t->string('title');
                $t->text('description');
                $t->string('rule_code');
                $t->unsignedInteger('threshold')->nullable();
                $t->boolean('enabled')->default(true);
                $t->string('icon_key')->nullable();
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('user_achievements')) {
            Schema::create('user_achievements', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->foreignId('achievement_id')->constrained()->cascadeOnDelete();
                $t->foreignId('qualifying_ride_id')->nullable()->constrained('rides')->nullOnDelete();
                $t->dateTime('unlocked_at');
                $t->timestamps();
                $t->unique(['user_id', 'achievement_id']);
            });
        }
        if (! Schema::hasTable('rental_shops')) {
            Schema::create('rental_shops', function (Blueprint $t) {
                $t->id();
                $t->foreignId('owner_id')->unique()->constrained('users')->restrictOnDelete();
                $t->string('public_id', 40)->unique();
                $t->json('image_urls')->nullable();
                $t->boolean('accepting_rentals')->default(true);
                $t->string('currency', 3)->default('LKR');
                $t->decimal('rating_average', 3, 2)->nullable();
                $t->unsignedInteger('rating_count')->default(0);
                $t->string('seed_key')->unique();
                $t->string('name');
                $t->text('description')->nullable();
                $t->string('badge')->nullable();
                $t->string('address');
                $t->string('location_code')->index();
                $t->decimal('latitude', 10, 7)->nullable();
                $t->decimal('longitude', 10, 7)->nullable();
                $t->string('timezone')->default('Asia/Colombo');
                $t->string('phone')->nullable();
                $t->json('hours')->nullable();
                $t->json('facilities')->nullable();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('rental_bikes')) {
            Schema::create('rental_bikes', function (Blueprint $t) {
                $t->id();
                $t->string('public_id', 40)->unique();
                $t->boolean('is_available')->default(true);
                $t->decimal('rating_average', 3, 2)->nullable();
                $t->unsignedInteger('rating_count')->default(0);
                $t->foreignId('shop_id')->constrained('rental_shops')->restrictOnDelete();
                $t->string('seed_key')->unique();
                $t->string('name');
                $t->string('type');
                $t->text('description')->nullable();
                $t->json('image_urls')->nullable();
                $t->json('features')->nullable();
                $t->json('specs')->nullable();
                $t->unsignedInteger('stock_quantity')->default(0);
                $t->unsignedBigInteger('hourly_rate_minor')->nullable();
                $t->string('currency', 3)->nullable();
                $t->unsignedInteger('pricing_version')->default(1);
                $t->boolean('is_active')->default(true);
                $t->timestamps();
                $t->index(['shop_id', 'is_active', 'type']);
            });
        }
        if (! Schema::hasTable('rental_quotes')) {
            Schema::create('rental_quotes', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->foreignId('bike_id')->constrained('rental_bikes')->restrictOnDelete();
                $t->dateTime('starts_at');
                $t->dateTime('ends_at');
                $t->unsignedInteger('duration_seconds');
                $t->unsignedInteger('billable_hours');
                $t->string('currency', 3)->nullable();
                $t->unsignedBigInteger('hourly_rate_minor')->nullable();
                $t->unsignedBigInteger('subtotal_minor')->nullable();
                $t->unsignedBigInteger('service_fee_minor')->nullable();
                $t->unsignedBigInteger('total_minor')->nullable();
                $t->unsignedInteger('available_quantity')->nullable();
                $t->dateTime('expires_at');
                $t->unsignedInteger('pricing_version')->default(1);
                $t->boolean('used')->default(false);
                $t->timestamps();
                $t->index(['user_id', 'expires_at']);
            });
        }
        if (! Schema::hasTable('reservations')) {
            Schema::create('reservations', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->foreignId('bike_id')->constrained('rental_bikes')->restrictOnDelete();
                $t->foreignId('quote_id')->unique()->constrained('rental_quotes')->restrictOnDelete();
                $t->uuid('client_request_id');
                $t->string('request_hash', 64);
                $t->dateTime('starts_at');
                $t->dateTime('ends_at');
                $t->string('status', 20)->default('pending');
                $t->string('rider_name');
                $t->string('rider_email');
                $t->string('rider_phone');
                $t->json('bike_snapshot');
                $t->json('shop_snapshot');
                $t->json('pricing_snapshot');
                $t->dateTime('cancelled_at')->nullable();
                $t->timestamps();
                $t->unique(['user_id', 'client_request_id']);
            });
        }
        foreach (['favorite_bikes' => ['bike_id', 'rental_bikes'], 'favorite_shops' => ['shop_id', 'rental_shops']] as $table => $ref) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, function (Blueprint $t) use ($ref) {
                    $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                    $t->foreignId($ref[0])->constrained($ref[1])->cascadeOnDelete();
                    $t->primary(['user_id', $ref[0]]);
                });
            }
        }
        foreach (['name' => ['string', 'name'], 'category' => ['string', 'category'], 'phone' => ['string', 'phone'], 'description' => ['text', 'description'], 'sort_order' => ['unsignedInteger', 'sort_order'], 'is_active' => ['boolean', 'is_active'], 'verified_at' => ['dateTime', 'verified_at'], 'source_url' => ['string', 'source_url']] as $column => $def) {
            if (! Schema::hasColumn('emergency_contacts', $column)) {
                Schema::table('emergency_contacts', function (Blueprint $t) use ($def) {
                    $col = $t->{$def[0]}($def[1]);
                    if (in_array($def[0], ['text', 'string'], true)) {
                        $col->nullable();
                    } if ($def[0] === 'boolean') {
                        $col->default(false);
                    } if ($def[0] === 'unsignedInteger') {
                        $col->default(0);
                    }
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['favorite_shops', 'favorite_bikes', 'reservations', 'rental_quotes', 'rental_bikes', 'rental_shops', 'user_achievements', 'achievements', 'goals', 'ride_routes', 'rides', 'user_profiles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
