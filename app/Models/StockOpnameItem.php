<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpnameItem extends Model
{
    protected $primaryKey = 'opname_item_id';

    protected $fillable = ['opname_id', 'product_id', 'system_qty', 'counted_qty', 'difference', 'unit_cost', 'value', 'reason', 'note'];

    protected $casts = [
        'unit_cost' => 'decimal:2',
        'value' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
