<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('products')
            || !Schema::hasColumn('products', 'stock_legacy')
            || !Schema::hasColumn('products', 'stock_pc')) {
            return;
        }

        // Earlier deployments only copied stock when stock_pc was NULL. Some
        // legacy products stored their balance in stock while stock_pc was zero.
        $products = DB::table('products')
            ->select(['id', 'stock_legacy'])
            ->where('stock_pc', 0)
            ->where('stock_legacy', '>', 0)
            ->get();

        foreach ($products as $product) {
            $pieces = (int) $product->stock_legacy;
            $warehouseId = config('inventory.default_warehouse_id');

            // Do not guess after real inventory activity has been recorded.
            // Those exceptional products require a reviewed reconciliation.
            if (Schema::hasTable('inventory_movements')) {
                $hasOperationalMovement = DB::table('inventory_movements')
                    ->where('product_id', $product->id)
                    ->where(function ($query) {
                        $query->whereNull('idempotency_key')
                            ->orWhere('idempotency_key', 'not like', 'opening-balance:%')
                            ->orWhere('quantity_change_pc', '<>', 0)
                            ->orWhere('quantity_before_pc', '<>', 0)
                            ->orWhere('quantity_after_pc', '<>', 0);
                    })
                    ->exists();

                if ($hasOperationalMovement) {
                    continue;
                }
            }

            DB::table('products')
                ->where('id', $product->id)
                ->where('stock_pc', 0)
                ->update(['stock_pc' => $pieces]);

            // Keep an already-created zero opening balance consistent. The
            // zero condition avoids overwriting inventory that has moved since
            // deployment.
            if (Schema::hasTable('inventory_balances')) {
                $balance = DB::table('inventory_balances')
                    ->where('product_id', $product->id)
                    ->where('quantity_pc', 0);
                $warehouseId === null
                    ? $balance->whereNull('warehouse_id')
                    : $balance->where('warehouse_id', $warehouseId);
                $balance->update([
                        'quantity_pc' => $pieces,
                        'updated_at' => now(),
                    ]);
            }

            if (Schema::hasTable('inventory_movements')) {
                $openingMovement = DB::table('inventory_movements')
                    ->where('product_id', $product->id)
                    ->where('idempotency_key', 'like', 'opening-balance:%')
                    ->where('quantity_after_pc', 0);
                $warehouseId === null
                    ? $openingMovement->whereNull('warehouse_id')
                    : $openingMovement->where('warehouse_id', $warehouseId);
                $openingMovement->update([
                        'quantity_change_pc' => DB::raw($pieces.' - quantity_before_pc'),
                        'quantity_after_pc' => $pieces,
                        'reason' => 'Inventory ledger opening balance (restored from legacy single-unit stock)',
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down()
    {
        // This is a corrective data migration. Reverting restored inventory
        // automatically could erase valid stock, so rollback is intentionally
        // non-destructive.
    }
};
