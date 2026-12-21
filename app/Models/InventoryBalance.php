<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryBalance extends Model
{
    protected $fillable = ['warehouse_id', 'product_id', 'quantity_pc', 'reserved_quantity_pc'];

    protected $casts = [
        'quantity_pc' => 'float',
        'reserved_quantity_pc' => 'float',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
