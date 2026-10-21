<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArchivedShopOwnershipMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_missing_foreign_key_does_not_block_the_migration(): void
    {
        $this->checkOwnershipMigration(existingForeignKey: false);
    }

    public function test_existing_foreign_key_is_replaced_without_losing_shop_data(): void
    {
        $this->checkOwnershipMigration(existingForeignKey: true);
    }

    private function checkOwnershipMigration(bool $existingForeignKey): void
    {
        Schema::create('users', fn (Blueprint $table) => $table->id());
        Schema::create('rental_shops', function (Blueprint $table) use ($existingForeignKey) {
            $table->id();
            $table->unsignedBigInteger('owner_id')->unique();
            $table->string('name');
            if ($existingForeignKey) {
                $table->foreign('owner_id', 'legacy_shop_owner_fk')->references('id')->on('users')->restrictOnDelete();
            }
        });
        DB::table('users')->insert(['id' => 1]);
        DB::table('rental_shops')->insert(['id' => 1, 'owner_id' => 1, 'name' => 'Archived shop']);

        $migration = require database_path('migrations/2026_10_21_130000_allow_archived_shops_without_owner.php');
        $migration->up();
        $this->assertDatabaseHas('rental_shops', ['id' => 1, 'owner_id' => 1, 'name' => 'Archived shop']);
        DB::table('users')->where('id', 1)->delete();
        $this->assertDatabaseHas('rental_shops', ['id' => 1, 'owner_id' => null, 'name' => 'Archived shop']);
    }
}
