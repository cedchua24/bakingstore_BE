<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->integer('quantity');
            $table->integer('stock')->default(0);
            $table->integer('stock_pc')->nullable();
            $table->decimal('price', 15, 4)->default(0);
            $table->timestamps();
        });
        Schema::create('inventory_movement_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('direction');
            $table->timestamps();
        });
        Schema::create('inventory_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity_pc', 15, 4)->default(0);
            $table->decimal('reserved_quantity_pc', 15, 4)->default(0);
            $table->timestamps();
        });
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('inventory_movement_type_id');
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity_change_pc', 15, 4);
            $table->decimal('quantity_before_pc', 15, 4);
            $table->decimal('quantity_after_pc', 15, 4);
            $table->decimal('unit_cost_pc', 15, 4)->nullable();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedBigInteger('reversal_of_movement_id')->nullable();
            $table->string('idempotency_key')->nullable()->unique();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
        });
        Schema::create('inventory_count_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->string('status');
            $table->timestamps();
        });

        foreach ([
            ['SALE', 'Sale', 'OUT'],
            ['PURCHASE_RECEIPT', 'Purchase receipt', 'IN'],
            ['BALANCE_RECONCILIATION', 'Reconciliation', 'BOTH'],
            ['OPENING_BALANCE', 'Opening balance', 'IN'],
        ] as [$code, $name, $direction]) {
            DB::table('inventory_movement_types')->insert(compact('code', 'name', 'direction'));
        }
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('inventory_count_sessions');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_balances');
        Schema::dropIfExists('inventory_movement_types');
        Schema::dropIfExists('products');
        parent::tearDown();
    }

    public function test_movement_updates_piece_balance_and_derived_legacy_stock(): void
    {
        config(['inventory.default_warehouse_id' => 1]);
        $product = new Product;
        $product->forceFill([
            'product_name' => 'Jersey',
            'quantity' => 12,
            'stock' => 10,
            'stock_pc' => 120,
            'price' => 1200,
        ])->save();
        $product = Product::firstOrFail();

        $service = app(InventoryService::class);
        $movement = $service->applyMovement(
            $product,
            'SALE',
            -24,
            1,
            'SHOP_ORDER',
            99,
            null,
            100,
            null,
            'shop-order-stock-out:99'
        );

        $this->assertSame(-24.0, $movement->quantity_change_pc);
        $this->assertDatabaseHas('inventory_balances', ['product_id' => $product->id, 'quantity_pc' => 96]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_pc' => 96]);
        $this->assertSame(8, $product->fresh()->stock);

        $sameMovement = $service->applyMovement(
            $product->fresh(), 'SALE', -24, 1, 'SHOP_ORDER', 99, null, 100, null, 'shop-order-stock-out:99'
        );
        $this->assertSame($movement->id, $sameMovement->id);
        $this->assertSame(1, DB::table('inventory_movements')->count());
    }

    public function test_piece_quantity_one_uses_piece_balance_as_opening_balance(): void
    {
        $product = new Product;
        $product->forceFill([
            'product_name' => 'Single item',
            'quantity' => 1,
            'stock_pc' => 25,
            'price' => 10,
        ])->save();
        $product = Product::firstOrFail();

        $movement = app(InventoryService::class)->initializeOpeningBalance($product, null);

        $this->assertSame(25.0, $movement->quantity_after_pc);
        $this->assertDatabaseHas('inventory_balances', ['product_id' => $product->id, 'quantity_pc' => 25]);
    }

    public function test_stock_movement_is_blocked_while_warehouse_count_is_open(): void
    {
        $product = new Product;
        $product->forceFill([
            'product_name' => 'Emborg',
            'quantity' => 12,
            'stock' => 10,
            'stock_pc' => 120,
            'price' => 1200,
        ])->save();
        DB::table('inventory_count_sessions')->insert([
            'warehouse_id' => 1,
            'status' => 'COUNTING',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        app(InventoryService::class)->applyMovement($product, 'SALE', -12, 1);
    }
}
