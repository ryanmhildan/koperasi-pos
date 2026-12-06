<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SellingPrice extends Model
{
    use HasFactory, Auditable;

    protected $primaryKey = 'selling_id';
    
    protected $fillable = [
        'product_id', 'location_id', 'average_price', 'discount', 'selling_price'
    ];

    protected $casts = [
        'average_price' => 'decimal:2',
        'discount' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'transaction_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id', 'location_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function auditLabel(): string
    {
        return 'harga jual';
    }

    public function auditName(): string
    {
        return ($this->product?->product_name ?? 'produk #' . $this->product_id) . ' di ' . ($this->location?->location_name ?? 'lokasi #' . $this->location_id);
    }
}
