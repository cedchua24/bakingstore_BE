<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('payment_type_po', 'is_supplier')) {
            Schema::table('payment_type_po', function (Blueprint $table) {
                $table->integer('is_supplier')->default(0)->after('status');
            });
        }
        if (!Schema::hasColumn('payment_type_po', 'is_customer')) {
            Schema::table('payment_type_po', function (Blueprint $table) {
                $table->integer('is_customer')->default(0)->after('is_supplier');
            });
        }
    }

    public function down()
    {
        Schema::table('payment_type_po', function (Blueprint $table) {
            $table->dropColumn(['is_supplier', 'is_customer']);
        });
    }
};
