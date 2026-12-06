<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory, Auditable;

    protected $primaryKey = 'category_id';
    
    protected $fillable = [
        'category_name', 'description', 'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id', 'category_id');
    }

    public function auditLabel(): string
    {
        return 'kategori';
    }

    public function auditName(): string
    {
        return (string) $this->category_name;
    }
}
