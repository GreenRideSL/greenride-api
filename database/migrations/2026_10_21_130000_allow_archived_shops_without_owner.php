<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->changeOwnership(nullable: true);
    }

    public function down(): void
    {
        if (DB::table('rental_shops')->whereNull('owner_id')->exists()) {
            throw new RuntimeException('Cannot restore required shop ownership while archived shops have no owner.');
        }
        $this->changeOwnership(nullable: false);
    }

    private function changeOwnership(bool $nullable): void
    {
        $foreignKeys = Schema::getForeignKeys('rental_shops');
        Schema::table('rental_shops', function (Blueprint $table) use ($nullable, $foreignKeys) {
            foreach ($foreignKeys as $foreignKey) {
                if ($foreignKey['columns'] === ['owner_id']) {
                    // MySQL names can differ; SQLite identifies foreign keys by columns.
                    $table->dropForeign($foreignKey['name'] ?? $foreignKey['columns']);
                }
            }
            $table->unsignedBigInteger('owner_id')->nullable($nullable)->change();
            $foreign = $table->foreign('owner_id')->references('id')->on('users');
            if ($nullable) {
                $foreign->nullOnDelete();
            } else {
                $foreign->restrictOnDelete();
            }
        });
    }
};
