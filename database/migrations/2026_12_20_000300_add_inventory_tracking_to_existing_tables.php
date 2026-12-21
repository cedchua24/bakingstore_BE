<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('shop_order_transaction', function (Blueprint $table) {
            $table->unsignedBigInteger('source_warehouse_id')->nullable();
            $table->unsignedBigInteger('destination_warehouse_id')->nullable();
            $table->dateTime('inventory_posted_at')->nullable();
            $table->dateTime('inventory_reversed_at')->nullable();
            $table->dateTime('transfer_out_posted_at')->nullable();
            $table->dateTime('transfer_in_posted_at')->nullable();
            $table->dateTime('dispatched_at')->nullable();
            $table->dateTime('received_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedBigInteger('dispatched_by')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
        });

        Schema::table('order_supplier_transaction', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->dateTime('received_at')->nullable();
            $table->dateTime('inventory_posted_at')->nullable();
            $table->dateTime('inventory_reversed_at')->nullable();
        });

        Schema::table('stock_order', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->dateTime('inventory_posted_at')->nullable();
            $table->dateTime('inventory_reversed_at')->nullable();
        });

        Schema::table('spoilage', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->decimal('quantity_pc', 15, 4)->nullable();
            $table->decimal('unit_cost_pc', 15, 4)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('inventory_posted_at')->nullable();
            $table->dateTime('inventory_reversed_at')->nullable();
        });

        $returnToSellerHasSupplierId = Schema::hasColumn('return_to_seller', 'supplier_id');
        $returnToSellerHasUserId = Schema::hasColumn('return_to_seller', 'user_id');
        Schema::table('return_to_seller', function (Blueprint $table) use ($returnToSellerHasSupplierId, $returnToSellerHasUserId) {
            $table->unsignedBigInteger('warehouse_id')->nullable();
            if (!$returnToSellerHasSupplierId) {
                $table->unsignedBigInteger('supplier_id')->nullable();
            }
            $table->unsignedBigInteger('order_supplier_id')->nullable();
            $table->decimal('quantity_pc', 15, 4)->nullable();
            $table->decimal('unit_cost_pc', 15, 4)->nullable();
            if (!$returnToSellerHasUserId) {
                $table->unsignedBigInteger('user_id')->nullable();
            }
            $table->dateTime('inventory_posted_at')->nullable();
            $table->dateTime('inventory_reversed_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('return_to_seller', function (Blueprint $table) {
            $table->dropColumn(['warehouse_id', 'order_supplier_id', 'quantity_pc', 'unit_cost_pc', 'inventory_posted_at', 'inventory_reversed_at']);
        });
        Schema::table('spoilage', function (Blueprint $table) {
            $table->dropColumn(['warehouse_id', 'product_id', 'quantity_pc', 'unit_cost_pc', 'user_id', 'inventory_posted_at', 'inventory_reversed_at']);
        });
        Schema::table('stock_order', function (Blueprint $table) {
            $table->dropColumn(['warehouse_id', 'inventory_posted_at', 'inventory_reversed_at']);
        });
        Schema::table('order_supplier_transaction', function (Blueprint $table) {
            $table->dropColumn(['warehouse_id', 'received_at', 'inventory_posted_at', 'inventory_reversed_at']);
        });
        Schema::table('shop_order_transaction', function (Blueprint $table) {
            $table->dropColumn([
                'source_warehouse_id', 'destination_warehouse_id', 'inventory_posted_at', 'inventory_reversed_at',
                'transfer_out_posted_at', 'transfer_in_posted_at', 'dispatched_at', 'received_at', 'cancelled_at',
                'dispatched_by', 'received_by',
            ]);
        });
    }
};
