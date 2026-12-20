<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Console\Command;

class BackfillInventoryBalances extends Command
{
    protected $signature = 'inventory:backfill {warehouse_id?} {--commit : Write balances and opening movements}';
    protected $description = 'Preview or create inventory balances from the legacy products stock columns';

    public function handle(InventoryService $inventory): int
    {
        $warehouseId = $this->argument('warehouse_id') !== null
            ? (int) $this->argument('warehouse_id')
            : config('inventory.default_warehouse_id');

        if ($warehouseId === null) {
            $this->warn('No warehouse supplied. The opening balance will use the transitional global (NULL) location.');
        }

        $commit = (bool) $this->option('commit');
        $count = 0;
        Product::orderBy('id')->chunkById(200, function ($products) use ($inventory, $warehouseId, $commit, &$count) {
            foreach ($products as $product) {
                $count++;
                $pieces = $inventory->legacyPieces($product);
                $this->line("#{$product->id} {$product->product_name}: {$pieces} pc");
                if ($commit) {
                    $inventory->initializeOpeningBalance($product, $warehouseId);
                }
            }
        });

        $this->info(($commit ? 'Backfilled' : 'Previewed')." {$count} products.");
        if (!$commit) {
            $this->comment('Run again with --commit after verifying the warehouse and quantities.');
        }
        return self::SUCCESS;
    }
}
