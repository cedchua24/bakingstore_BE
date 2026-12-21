<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductStockMigrationTest extends TestCase
{
    protected function tearDown(): void
    {
        Schema::dropIfExists('products');
        parent::tearDown();
    }

    public function test_legacy_stock_is_moved_to_stock_pc_and_stock_column_is_removed(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->integer('stock')->default(0);
            $table->integer('stock_pc')->nullable()->default(0);
            $table->integer('quantity')->nullable()->default(1);
        });

        DB::table('products')->insert([
            ['id' => 1, 'stock' => 25, 'stock_pc' => 0, 'quantity' => 1],
            ['id' => 2, 'stock' => 10, 'stock_pc' => 0, 'quantity' => 12],
            ['id' => 3, 'stock' => 10, 'stock_pc' => 125, 'quantity' => 12],
        ]);

        (require database_path('migrations/2026_12_20_000400_make_products_stock_derived.php'))->up();
        (require database_path('migrations/2026_12_20_000700_restore_single_unit_stock_from_legacy.php'))->up();
        (require database_path('migrations/2026_12_20_000800_drop_products_stock_compatibility_column.php'))->up();

        $this->assertFalse(Schema::hasColumn('products', 'stock'));
        $this->assertTrue(Schema::hasColumn('products', 'stock_legacy'));
        $this->assertDatabaseHas('products', ['id' => 1, 'stock_legacy' => 25, 'stock_pc' => 25]);
        $this->assertDatabaseHas('products', ['id' => 2, 'stock_legacy' => 10, 'stock_pc' => 120]);
        $this->assertDatabaseHas('products', ['id' => 3, 'stock_legacy' => 10, 'stock_pc' => 125]);
    }
}
