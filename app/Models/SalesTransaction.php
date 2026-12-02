<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesTransaction extends Model
{
    use HasFactory;

    protected $primaryKey = 'transaction_id';
    
    protected $fillable = [
        'transaction_number', 'user_id', 'cashier_id', 'drawer_id',
        'transaction_date', 'transaction_time', 'sub_total',
        'discount', 'total_amount', 'amount_paid', 'change_amount', 'payment_method', 'status', 'notes'
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'sub_total' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'change_amount' => 'decimal:2',
    ];

    /** When the sale happened: transaction_date plus transaction_time (created_at can differ, e.g. imported data). */
    public function getOccurredAtAttribute(): \Carbon\Carbon
    {
        return $this->transaction_date && $this->transaction_time
            ? $this->transaction_date->copy()->setTimeFromTimeString(substr((string) $this->transaction_time, -8))
            : $this->created_at;
    }

    /** "Tunai" / "Wallet" for display. */
    public function getPaymentLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'cash' => 'Tunai',
            'wallet' => 'Wallet',
            default => ucfirst(str_replace('_', ' ', (string) $this->payment_method)),
        };
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id', 'user_id');
    }

    public function cashDrawer()
    {
        return $this->belongsTo(CashDrawer::class, 'drawer_id', 'drawer_id');
    }

    public function details()
    {
        return $this->hasMany(SalesTransactionDetail::class, 'transaction_id', 'transaction_id');
    }
}