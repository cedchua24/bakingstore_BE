<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryCountSession extends Model
{
    protected $fillable = [
        'warehouse_id', 'status', 'started_by', 'completed_by', 'started_at',
        'completed_at', 'inventory_posted_at', 'inventory_reversed_at', 'notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'inventory_posted_at' => 'datetime',
        'inventory_reversed_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(InventoryCountItem::class);
    }
}
