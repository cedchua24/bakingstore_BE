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
        // Adopt legacy installations where the table exists but this migration
        // is missing from the migrations history.
        if (Schema::hasTable('mode_of_payment_po')) {
            return;
        }

        Schema::create('mode_of_payment_po', function (Blueprint $table) {
            $table->id();
            $table->integer('payment_type_po_id');
            $table->integer('payment_term_id');
            $table->integer('order_supplier_transaction_id');
            $table->double('amount');
            $table->date('date');
            $table->integer('type');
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
         Schema::dropIfExists('mode_of_payment_po');
    }
};
