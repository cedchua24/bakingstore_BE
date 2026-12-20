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
        if (Schema::hasTable('vip_customer_note')) {
            return;
        }

        Schema::create('vip_customer_note', function (Blueprint $table) {
            $table->id();
            $table->integer('vip_customer_transaction_id');
            $table->integer('user_id');
            $table->string('comment')->nullable();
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
        Schema::dropIfExists('vip_customer_note');
    }
};
