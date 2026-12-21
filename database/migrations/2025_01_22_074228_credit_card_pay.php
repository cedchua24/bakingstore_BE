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
        if (Schema::hasTable('credit_card_pay')) {
            return;
        }

        Schema::create('credit_card_pay', function (Blueprint $table) {
            $table->id();
            $table->integer('credit_card_due_id');
            $table->integer('payment_type_po_id');
            $table->double('amount');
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
         Schema::dropIfExists('credit_card_pay');
    }
};
