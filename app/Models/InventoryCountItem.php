<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryCountItem extends Model
{
    protected $fillable = [
        'inventory_count_session_id', 'product_id', 'expected_quantity_pc',
        'counted_quantity_pc', 'variance_quantity_pc', 'unit_cost_pc', 'counted_by', 'counted_at',
    ];

    protected $casts = [
        'expected_quantity_pc' => 'float',
        'counted_quantity_pc' => 'float',
        'variance_quantity_pc' => 'float',
        'unit_cost_pc' => 'float',
        'counted_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
