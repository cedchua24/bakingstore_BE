<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('inventory_movement_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('direction', 10);
            $table->timestamps();
        });

        $now = now();
        DB::table('inventory_movement_types')->insert([
            ['code' => 'OPENING_BALANCE', 'name' => 'Opening Balance', 'direction' => 'IN', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'SALE', 'name' => 'Customer Sale', 'direction' => 'OUT', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'PURCHASE_RECEIPT', 'name' => 'Purchase Receipt', 'direction' => 'IN', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'TRANSFER_OUT', 'name' => 'Inter-branch Transfer Out', 'direction' => 'OUT', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'TRANSFER_IN', 'name' => 'Inter-branch Transfer In', 'direction' => 'IN', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'INVENTORY_SHORTAGE', 'name' => 'Inventory Shortage', 'direction' => 'OUT', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'INVENTORY_OVERAGE', 'name' => 'Inventory Overage', 'direction' => 'IN', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'SPOILAGE', 'name' => 'Spoilage', 'direction' => 'OUT', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'REPACK_OUT', 'name' => 'Repack Out', 'direction' => 'OUT', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'REPACK_IN', 'name' => 'Repack In', 'direction' => 'IN', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'REPACK_LOSS', 'name' => 'Repack Loss', 'direction' => 'OUT', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'RETURN_TO_SUPPLIER', 'name' => 'Return to Supplier', 'direction' => 'OUT', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'MANUAL_ADJUSTMENT', 'name' => 'Manual Adjustment', 'direction' => 'BOTH', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'BALANCE_RECONCILIATION', 'name' => 'Legacy Balance Reconciliation', 'direction' => 'BOTH', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'REVERSAL', 'name' => 'Movement Reversal', 'direction' => 'BOTH', 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::create('inventory_balances', function (Blueprint $table) {
            $table->id();
            // Nullable during the legacy migration. New operations should always provide a warehouse.
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->decimal('quantity_pc', 15, 4)->default(0);
            $table->decimal('reserved_quantity_pc', 15, 4)->default(0);
            $table->timestamps();

            $table->unique(['warehouse_id', 'product_id'], 'inventory_balance_location_product_unique');
            $table->index(['product_id', 'warehouse_id']);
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
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedBigInteger('reversal_of_movement_id')->nullable();
            $table->string('idempotency_key', 191)->nullable()->unique();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();

            $table->foreign('inventory_movement_type_id')->references('id')->on('inventory_movement_types');
            $table->foreign('reversal_of_movement_id')->references('id')->on('inventory_movements');
            $table->index(['product_id', 'occurred_at']);
            $table->index(['warehouse_id', 'product_id']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_balances');
        Schema::dropIfExists('inventory_movement_types');
    }
};
