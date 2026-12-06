<?php
// app/Models/User.php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Bavix\Wallet\Traits\HasWallets;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, HasWallets, Auditable;

    protected $primaryKey = 'user_id';
    
    protected $fillable = [
        'nrp', 'username', 'email', 'password', 'full_name', 
        'phone', 'join_date', 'is_active'
    ];

    protected $hidden = ['password', 'remember_token'];
    
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'join_date' => 'date',
        'is_active' => 'boolean',
    ];

    /** Emails are unique regardless of case (see the users_email_lower_unique index). */
    public function setEmailAttribute(?string $value): void
    {
        $this->attributes['email'] = $value === null ? null : mb_strtolower(trim($value));
    }

    /** Wallets every Anggota needs: simpanan (savings), pinjaman (loans), operasional. */
    public function ensureMemberWallets(): void
    {
        foreach (['simpanan', 'pinjaman', 'operasional'] as $slug) {
            if (!$this->hasWallet($slug)) {
                $this->createWallet(['name' => $slug, 'slug' => $slug]);
            }
        }
    }

    /**
     * Why this account must not be deleted, or null if it can be.
     * simpanan, pinjaman and cash_out_transactions cascade on user delete, so deleting
     * a member with history would silently wipe the koperasi's financial records.
     */
    public function deletionBlockedReason(): ?string
    {
        if ($this->hasRole('Admin')) {
            return 'Akun Admin tidak bisa dihapus sendiri.';
        }

        $walletIds = $this->wallets()->pluck('id');
        $hasRecords = $this->simpanan()->exists()
            || $this->pinjaman()->exists()
            || CashOutTransaction::where('user_id', $this->user_id)->exists()
            || \Bavix\Wallet\Models\Transaction::whereIn('wallet_id', $walletIds)->exists();

        return $hasRecords
            ? 'Akun yang punya riwayat simpanan, pinjaman, atau transaksi tidak bisa dihapus. Hubungi pengurus koperasi.'
            : null;
    }

    // Relationships
    public function simpanan()
    {
        return $this->hasMany(Simpanan::class, 'user_id', 'user_id');
    }

    public function pinjaman()
    {
        return $this->hasMany(Pinjaman::class, 'user_id', 'user_id');
    }

    public function cashDrawers()
    {
        return $this->hasMany(CashDrawer::class, 'user_id', 'user_id');
    }

    public function salesAsCashier()
    {
        return $this->hasMany(SalesTransaction::class, 'cashier_id', 'user_id');
    }

    public function salesAsCustomer()
    {
        return $this->hasMany(SalesTransaction::class, 'user_id', 'user_id');
    }

    public function auditLabel(): string
    {
        return 'pengguna';
    }

    public function auditName(): string
    {
        return $this->full_name . ' (NRP ' . $this->nrp . ')';
    }
}
