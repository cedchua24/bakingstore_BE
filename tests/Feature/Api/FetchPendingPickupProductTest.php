<?php

namespace Tests\Feature\Api;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FetchPendingPickupProductTest extends TestCase
{
    public function test_it_combines_customer_and_ibo_pending_pickup_products(): void
    {
        $this->createTables();

        DB::table('products')->insert([
            ['id' => 1, 'product_name' => 'Flour', 'quantity' => 1],
            ['id' => 2, 'product_name' => 'Sugar', 'quantity' => 1],
        ]);

        DB::table('shop')->insert([
            ['id' => 1, 'shop_type_id' => 1],
            ['id' => 2, 'shop_type_id' => 3],
        ]);

        DB::table('shop_order_transaction')->insert([
            ['id' => 1, 'shop_id' => 1, 'status' => 0, 'type' => 1, 'is_pickup' => 0, 'date' => '2026-12-01'],
            ['id' => 2, 'shop_id' => 2, 'status' => 0, 'type' => 1, 'is_pickup' => 0, 'date' => '2026-12-01'],
            ['id' => 3, 'shop_id' => 1, 'status' => 0, 'type' => 0, 'is_pickup' => 0, 'date' => '2026-12-01'],
            ['id' => 4, 'shop_id' => 1, 'status' => 0, 'type' => 1, 'is_pickup' => 1, 'date' => '2026-12-01'],
            ['id' => 5, 'shop_id' => 2, 'status' => 3, 'type' => 1, 'is_pickup' => 0, 'date' => '2026-12-01'],
        ]);

        DB::table('shop_order')->insert([
            ['product_id' => 1, 'shop_transaction_id' => 1, 'mark_up_product_id' => null, 'shop_order_quantity' => 2],
            ['product_id' => 1, 'shop_transaction_id' => 2, 'mark_up_product_id' => null, 'shop_order_quantity' => 3],
            ['product_id' => 2, 'shop_transaction_id' => 3, 'mark_up_product_id' => null, 'shop_order_quantity' => 7],
            ['product_id' => 2, 'shop_transaction_id' => 4, 'mark_up_product_id' => null, 'shop_order_quantity' => 11],
            ['product_id' => 1, 'shop_transaction_id' => 5, 'mark_up_product_id' => null, 'shop_order_quantity' => 19],
        ]);

        DB::table('shop_order')->insert([
            'product_id' => 1, 'shop_transaction_id' => 2, 'shop_order_quantity' => 60, 'status' => 'CANCELLED',
        ]);

        $response = $this->postJson('/api/products/fetchCombinedPendingPickupProduct');

        $response->assertOk()
            ->assertJsonPath('code', 200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', 1)
            ->assertJsonPath('data.0.total_quantity', 5)
            ->assertJsonPath('data.1.id', 2)
            ->assertJsonPath('data.1.total_quantity', 7);

        $this->postJson('/api/products/fetchPendingPickupProduct')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.total_quantity', 5);

        $this->postJson('/api/products/fetchPendingProduct')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.total_quantity', 3);
    }

    private function createTables(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->integer('quantity');
            $table->integer('stock_pc')->default(0);
        });

        Schema::create('shop', function (Blueprint $table) {
            $table->id();
            $table->integer('shop_type_id');
        });

        Schema::create('shop_order_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->integer('status');
            $table->integer('type');
            $table->integer('is_pickup');
            $table->date('date');
        });

        Schema::create('mark_up_product', function (Blueprint $table) {
            $table->id();
            $table->string('business_type')->nullable();
        });

        Schema::create('shop_order', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('shop_transaction_id');
            $table->unsignedBigInteger('mark_up_product_id')->nullable();
            $table->integer('shop_order_quantity');
            $table->string('status')->default('ACTIVE');
        });
    }
}
