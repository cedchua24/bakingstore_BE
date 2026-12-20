<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('products', 'stock_legacy')) {
            DB::statement(
                'UPDATE products SET stock_pc = stock * GREATEST(quantity, 1) '
                .'WHERE stock_pc IS NULL'
            );
            DB::statement('ALTER TABLE products CHANGE COLUMN stock stock_legacy INT NOT NULL');
        }

        if (!Schema::hasColumn('products', 'stock')) {
            DB::statement(
                'ALTER TABLE products ADD COLUMN stock INT GENERATED ALWAYS AS '
                .'(FLOOR(COALESCE(stock_pc, 0) / GREATEST(quantity, 1))) STORED AFTER sale_price'
            );
        }
    }

    public function down()
    {
        if (Schema::hasColumn('products', 'stock')) {
            DB::statement('ALTER TABLE products DROP COLUMN stock');
        }
        if (Schema::hasColumn('products', 'stock_legacy')) {
            DB::statement('ALTER TABLE products CHANGE COLUMN stock_legacy stock INT NOT NULL');
        }
    }
};
