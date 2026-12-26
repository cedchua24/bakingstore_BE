<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('shop_order', function (Blueprint $table) {
            $table->index(['product_id', 'status', 'shop_transaction_id'], 'shop_order_pending_product_index');
        });

        Schema::table('mode_of_payment', function (Blueprint $table) {
            $table->index('shop_order_transaction_id', 'mode_of_payment_shop_transaction_index');
        });
    }

    public function down()
    {
        Schema::table('mode_of_payment', function (Blueprint $table) {
            $table->dropIndex('mode_of_payment_shop_transaction_index');
        });

        Schema::table('shop_order', function (Blueprint $table) {
            $table->dropIndex('shop_order_pending_product_index');
        });
    }
};
