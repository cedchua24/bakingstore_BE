<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('inventory_count_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->string('status', 20)->default('DRAFT');
            $table->unsignedBigInteger('started_by')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('inventory_posted_at')->nullable();
            $table->dateTime('inventory_reversed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_count_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('inventory_count_session_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('expected_quantity_pc', 15, 4);
            $table->decimal('counted_quantity_pc', 15, 4)->nullable();
            $table->decimal('variance_quantity_pc', 15, 4)->nullable();
            $table->decimal('unit_cost_pc', 15, 4)->default(0);
            $table->unsignedBigInteger('counted_by')->nullable();
            $table->dateTime('counted_at')->nullable();
            $table->timestamps();

            $table->foreign('inventory_count_session_id')->references('id')->on('inventory_count_sessions')->cascadeOnDelete();
            $table->unique(['inventory_count_session_id', 'product_id'], 'inventory_count_session_product_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('inventory_count_items');
        Schema::dropIfExists('inventory_count_sessions');
    }
};
