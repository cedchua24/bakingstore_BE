<?php

return [
    // The legacy products table has a global balance. Set this to the warehouse
    // that owns that balance before running inventory:backfill --commit.
    'default_warehouse_id' => env('INVENTORY_DEFAULT_WAREHOUSE_ID'),
    'allow_negative_stock' => env('INVENTORY_ALLOW_NEGATIVE_STOCK', false),
];
