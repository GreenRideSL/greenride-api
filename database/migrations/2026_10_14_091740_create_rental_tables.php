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
        Schema::create('rental_shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('public_id', 40)->unique();
            $table->json('image_urls')->nullable();
            $table->boolean('accepting_rentals')->default(true);
            $table->string('currency', 3)->default('LKR');
            $table->decimal('rating_average', 3, 2)->nullable();
            $table->unsignedInteger('rating_count')->default(0);
            $table->string('seed_key')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('badge')->nullable();
            $table->string('address');
            $table->string('location_code')->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('timezone')->default('Asia/Colombo');
            $table->string('phone')->nullable();
            $table->json('hours')->nullable();
            $table->json('facilities')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('rental_bikes', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->boolean('is_available')->default(true);
            $table->decimal('rating_average', 3, 2)->nullable();
            $table->unsignedInteger('rating_count')->default(0);
            $table->foreignId('shop_id')->constrained('rental_shops')->restrictOnDelete();
            $table->string('seed_key')->unique();
            $table->string('name');
            $table->string('type');
            $table->text('description')->nullable();
            $table->json('image_urls')->nullable();
            $table->json('features')->nullable();
            $table->json('specs')->nullable();
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->unsignedBigInteger('hourly_rate_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->unsignedInteger('pricing_version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['shop_id', 'is_active', 'type']);
        });
        Schema::create('rental_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bike_id')->constrained('rental_bikes')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('duration_seconds');
            $table->unsignedInteger('billable_hours');
            $table->string('currency', 3)->nullable();
            $table->unsignedBigInteger('hourly_rate_minor')->nullable();
            $table->unsignedBigInteger('subtotal_minor')->nullable();
            $table->unsignedBigInteger('service_fee_minor')->nullable();
            $table->unsignedBigInteger('total_minor')->nullable();
            $table->unsignedInteger('available_quantity')->nullable();
            $table->dateTime('expires_at');
            $table->unsignedInteger('pricing_version')->default(1);
            $table->boolean('used')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'expires_at']);
        });
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bike_id')->constrained('rental_bikes')->restrictOnDelete();
            $table->foreignId('quote_id')->unique()->constrained('rental_quotes')->restrictOnDelete();
            $table->uuid('client_request_id');
            $table->string('request_hash', 64);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20)->default('pending');
            $table->string('rider_name');
            $table->string('rider_email');
            $table->string('rider_phone');
            $table->json('bike_snapshot');
            $table->json('shop_snapshot');
            $table->json('pricing_snapshot');
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'client_request_id']);
            $table->index(['user_id', 'status', 'starts_at']);
            $table->index(['bike_id', 'status', 'starts_at', 'ends_at']);
        });
        Schema::create('favorite_bikes', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bike_id')->constrained('rental_bikes')->cascadeOnDelete();
            $table->primary(['user_id', 'bike_id']);
        });
        Schema::create('favorite_shops', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained('rental_shops')->cascadeOnDelete();
            $table->primary(['user_id', 'shop_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['favorite_shops', 'favorite_bikes', 'reservations', 'rental_quotes', 'rental_bikes', 'rental_shops'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
