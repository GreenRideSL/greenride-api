<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_shops', function (Blueprint $table) {
            // Preserve existing listings; the create endpoint starts new shops as drafts.
            $table->boolean('is_published')->default(true)->index();
        });
    }

    public function down(): void
    {
        Schema::table('rental_shops', function (Blueprint $table) {
            $table->dropColumn('is_published');
        });
    }
};
