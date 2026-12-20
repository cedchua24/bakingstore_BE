<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopOrderTransaction extends Model
{
    public const STATUS_COMPLETED = 1;
    public const STATUS_PENDING = 2;
    public const STATUS_CANCELLED = 3;

    protected $table ='shop_order_transaction';
    
    public $primaryKey ='id';

    public $timestamps = true;

    protected $casts = [
        'cancelled_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'requestor');
    }

    public function shopOrders()
    {
        return $this->hasMany(ShopOrder::class, 'shop_transaction_id')->active()->orderBy('id');
    }
}
