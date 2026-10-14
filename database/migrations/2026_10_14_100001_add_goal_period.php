<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('goals') && ! Schema::hasColumn('goals', 'period')) {
            Schema::table('goals', function (Blueprint $t) {
                $t->string('period', 20)->default('weekly')->after('unit');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('goals') && Schema::hasColumn('goals', 'period')) {
            Schema::table('goals', fn (Blueprint $t) => $t->dropColumn('period'));
        }
    }
};
