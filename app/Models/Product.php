<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table ='products';
    
    public $primaryKey ='id';

    public $timestamps = true;

    protected $appends = ['stock'];

    protected $hidden = ['stock_legacy'];

    public static function packStockSql(string $table = 'products'): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $table)) {
            throw new \InvalidArgumentException('Invalid product table alias.');
        }

        return "CAST(COALESCE({$table}.stock_pc, 0) / "
            ."CASE WHEN COALESCE({$table}.quantity, 1) > 0 THEN {$table}.quantity ELSE 1 END "
            .'AS SIGNED INTEGER)';
    }

    public function getStockAttribute($value)
    {
        $stockPc = $this->attributes['stock_pc'] ?? null;
        if ($stockPc === null) {
            return (int) ($this->attributes['stock_legacy'] ?? $value ?? 0);
        }

        return $this->packStock();
    }

    public function packStock(): int
    {
        return intdiv(
            (int) ($this->attributes['stock_pc'] ?? 0),
            max((int) ($this->attributes['quantity'] ?? 1), 1)
        );
    }

    public function setStockAttribute($value): void
    {
        $this->attributes['stock_pc'] = (int) $value
            * max((int) ($this->attributes['quantity'] ?? 1), 1);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
