<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table ='products';
    
    public $primaryKey ='id';

    public $timestamps = true;

    public function getStockAttribute($value)
    {
        $stockPc = $this->attributes['stock_pc'] ?? null;
        if ($stockPc === null) {
            return (int) ($value ?? 0);
        }

        return intdiv((int) $stockPc, max((int) ($this->attributes['quantity'] ?? 1), 1));
    }

    public function setStockAttribute($value): void
    {
        if ((int) ($this->attributes['quantity'] ?? 1) <= 1) {
            $this->attributes['stock_pc'] = (int) $value;
        }
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
