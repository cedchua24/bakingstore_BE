<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ShopOrder extends Model
{
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $table ='shop_order';
    
    public $primaryKey ='id';

    public $timestamps = true;

    protected $casts = [
        'cancelled_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        if (!Schema::hasColumn($this->getTable(), 'status')) {
            return $query;
        }

        return $query->where($this->getTable().'.status', self::STATUS_ACTIVE);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
