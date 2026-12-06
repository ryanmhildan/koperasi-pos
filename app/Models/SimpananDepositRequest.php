<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\Simpanan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SimpananDepositRequest extends Model
{
    protected $primaryKey = 'deposit_request_id';

    protected $fillable = ['user_id', 'amount', 'kind', 'period', 'notes', 'status', 'reject_reason', 'processed_by', 'processed_at'];

    protected $casts = [
        'amount' => 'decimal:2',
        'processed_at' => 'datetime',
        'period' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by', 'user_id');
    }

    /**
     * Credit the member's savings and mark the request approved, all or nothing.
     * The row lock stops two admins from approving the same request twice.
     */
    public static function approve(int $id, User $admin): self
    {
        return DB::transaction(function () use ($id, $admin) {
            $request = self::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($request->status !== 'pending') {
                throw new RuntimeException('Pengajuan ini sudah diproses.');
            }

            $request->user->ensureMemberWallets();
            $request->user->getWallet('simpanan')->deposit((int) $request->amount,
                Simpanan::meta($request->kind ?? 'sukarela', $request->period, $request->notes, [
                    'reference_id' => $request->deposit_request_id,
                    'source' => 'deposit_request',
                ]));

            $request->update(['status' => 'approved', 'processed_by' => $admin->user_id, 'processed_at' => now()]);
            \App\Support\Audit::log('simpanan.setoran_disetujui', 'Menyetujui setoran ' . Simpanan::label($request->kind) . ' Rp ' . number_format((float) $request->amount, 0, ',', '.') . ' untuk ' . $request->user->full_name, $request, null, $admin->user_id);

            return $request;
        });
    }

    public static function reject(int $id, User $admin, ?string $reason = null): self
    {
        return DB::transaction(function () use ($id, $admin, $reason) {
            $request = self::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($request->status !== 'pending') {
                throw new RuntimeException('Pengajuan ini sudah diproses.');
            }

            $request->update([
                'status' => 'rejected',
                'reject_reason' => $reason ?: 'Ditolak oleh admin',
                'processed_by' => $admin->user_id,
                'processed_at' => now(),
            ]);

            \App\Support\Audit::log('simpanan.setoran_ditolak', 'Menolak pengajuan setoran Rp ' . number_format((float) $request->amount, 0, ',', '.') . ' dari ' . $request->user->full_name, $request, null, $admin->user_id);

            return $request;
        });
    }
}
