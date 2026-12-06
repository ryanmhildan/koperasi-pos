<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use HasFactory, Auditable;

    protected $primaryKey = 'unit_id';
    
    protected $fillable = [
        'unit_name', 'description'
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'unit_id', 'unit_id');
    }

    public function auditLabel(): string
    {
        return 'satuan';
    }

    public function auditName(): string
    {
        return (string) $this->unit_name;
    }
}
