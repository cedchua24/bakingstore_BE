<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('shop_order')) {
            Schema::table('shop_order', function (Blueprint $table) {
                if (!Schema::hasColumn('shop_order', 'status')) {
                    $table->string('status', 20)->default('ACTIVE')->index();
                }
                if (!Schema::hasColumn('shop_order', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable();
                }
                if (!Schema::hasColumn('shop_order', 'cancelled_by')) {
                    $table->unsignedBigInteger('cancelled_by')->nullable()->index();
                }
                if (!Schema::hasColumn('shop_order', 'cancellation_reason')) {
                    $table->string('cancellation_reason')->nullable();
                }
            });
        }

        if (Schema::hasTable('reduced_stock') && !Schema::hasColumn('reduced_stock', 'status')) {
            Schema::table('reduced_stock', function (Blueprint $table) {
                $table->string('status', 20)->default('ACTIVE')->index();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('reduced_stock') && Schema::hasColumn('reduced_stock', 'status')) {
            Schema::table('reduced_stock', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (Schema::hasTable('shop_order')) {
            $columns = array_values(array_filter([
                'status', 'cancelled_at', 'cancelled_by', 'cancellation_reason',
            ], fn ($column) => Schema::hasColumn('shop_order', $column)));

            if ($columns) {
                Schema::table('shop_order', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
