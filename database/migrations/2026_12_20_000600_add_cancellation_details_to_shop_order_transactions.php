<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('shop_order_transaction')) {
            return;
        }

        Schema::table('shop_order_transaction', function (Blueprint $table) {
            if (!Schema::hasColumn('shop_order_transaction', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable();
            }
            if (!Schema::hasColumn('shop_order_transaction', 'cancelled_by')) {
                $table->unsignedBigInteger('cancelled_by')->nullable()->index();
            }
            if (!Schema::hasColumn('shop_order_transaction', 'cancellation_reason')) {
                $table->string('cancellation_reason')->nullable();
            }
        });
    }

    public function down()
    {
        if (!Schema::hasTable('shop_order_transaction')) {
            return;
        }

        $columns = array_values(array_filter([
            'cancelled_by', 'cancellation_reason',
        ], fn ($column) => Schema::hasColumn('shop_order_transaction', $column)));

        if ($columns) {
            Schema::table('shop_order_transaction', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
