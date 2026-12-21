<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    protected $fillable = [
        'inventory_movement_type_id', 'warehouse_id', 'product_id',
        'quantity_change_pc', 'quantity_before_pc', 'quantity_after_pc',
        'unit_cost_pc', 'reference_type', 'reference_id',
        'reversal_of_movement_id', 'idempotency_key', 'reason', 'user_id', 'occurred_at',
    ];

    protected $casts = [
        'quantity_change_pc' => 'float',
        'quantity_before_pc' => 'float',
        'quantity_after_pc' => 'float',
        'unit_cost_pc' => 'float',
        'occurred_at' => 'datetime',
    ];

    public function type()
    {
        return $this->belongsTo(InventoryMovementType::class, 'inventory_movement_type_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
