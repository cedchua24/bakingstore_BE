<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('out_of_stock_update')) {
            return;
        }

        Schema::create('out_of_stock_update', function (Blueprint $table) {
            $table->id();
            $table->string('product_id');
            $table->string('customer_id');
            $table->integer('status');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
         Schema::dropIfExists('out_of_stock_update');
    } //
};
