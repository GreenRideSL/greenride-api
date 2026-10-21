<?php

use App\Services\AchievementService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rental_reviews')) {
            Schema::create('rental_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('bike_id')->nullable()->constrained('rental_bikes')->cascadeOnDelete();
                $table->foreignId('shop_id')->nullable()->constrained('rental_shops')->cascadeOnDelete();
                $table->unsignedTinyInteger('rating');
                $table->text('comment')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'bike_id']);
                $table->unique(['user_id', 'shop_id']);
                $table->index(['bike_id', 'created_at']);
                $table->index(['shop_id', 'created_at']);
            });
        }
        AchievementService::seedCatalog();
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_reviews');
    }
};
