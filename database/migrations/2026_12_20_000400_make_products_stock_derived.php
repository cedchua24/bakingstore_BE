<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('products', 'stock_legacy')
            && Schema::hasColumn('products', 'stock')) {
            DB::table('products')
                ->select(['id', 'stock', 'stock_pc', 'quantity'])
                ->where(function ($query) {
                    $query->whereNull('stock_pc')
                        ->orWhere(function ($singleUnit) {
                            $singleUnit->where('stock_pc', 0)
                                ->where('stock', '>', 0);
                        });
                })
                ->orderBy('id')
                ->each(function ($product) {
                    DB::table('products')
                        ->where('id', $product->id)
                        ->update([
                            'stock_pc' => (int) $product->stock * max((int) $product->quantity, 1),
                        ]);
                });

            Schema::table('products', function (Blueprint $table) {
                $table->renameColumn('stock', 'stock_legacy');
            });
        }

    }

    public function down()
    {
        if (Schema::hasColumn('products', 'stock_legacy')) {
            if (Schema::hasColumn('products', 'stock')) {
                Schema::table('products', function (Blueprint $table) {
                    $table->dropColumn('stock');
                });
            }

            Schema::table('products', function (Blueprint $table) {
                $table->renameColumn('stock_legacy', 'stock');
            });
        }
    }
};
