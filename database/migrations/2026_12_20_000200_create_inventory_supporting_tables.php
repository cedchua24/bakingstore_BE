<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('purchase_receipts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_supplier_transaction_id');
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->string('status', 20)->default('DRAFT');
            $table->unsignedBigInteger('received_by')->nullable();
            $table->dateTime('received_at')->nullable();
            $table->dateTime('inventory_posted_at')->nullable();
            $table->dateTime('inventory_reversed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_receipt_id');
            $table->unsignedBigInteger('order_supplier_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('received_quantity_pc', 15, 4);
            $table->decimal('unit_cost_pc', 15, 4)->nullable();
            $table->date('expiration')->nullable();
            $table->timestamps();

            $table->foreign('purchase_receipt_id')->references('id')->on('purchase_receipts')->cascadeOnDelete();
        });

        Schema::create('repack_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->string('status', 20)->default('DRAFT');
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('inventory_posted_at')->nullable();
            $table->dateTime('inventory_reversed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('repack_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('repack_transaction_id');
            $table->unsignedBigInteger('product_id');
            $table->string('direction', 10);
            $table->decimal('quantity_pc', 15, 4);
            $table->decimal('unit_cost_pc', 15, 4)->nullable();
            $table->timestamps();

            $table->foreign('repack_transaction_id')->references('id')->on('repack_transactions')->cascadeOnDelete();
        });
    }

    public function down()
    {
        Schema::dropIfExists('repack_items');
        Schema::dropIfExists('repack_transactions');
        Schema::dropIfExists('purchase_receipt_items');
        Schema::dropIfExists('purchase_receipts');
    }
};
