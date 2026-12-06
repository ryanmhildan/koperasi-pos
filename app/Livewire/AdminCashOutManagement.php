<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\CashOutTransaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminCashOutManagement extends Component
{
    use WithPagination;

    public $statusFilter = 'pending';
    public $search = '';

    /**
     * Withdraw from the member's savings and mark the request approved, all or nothing.
     * The row lock stops a double click from withdrawing twice.
     */
    public function approve($cashOutId)
    {
        $this->authorize('edit cashout');

        $result = DB::transaction(function () use ($cashOutId) {
            $transaction = CashOutTransaction::whereKey($cashOutId)->lockForUpdate()->first();
            if (!$transaction || $transaction->status !== 'pending') {
                return 'processed';
            }

            $amount = (int) round($transaction->amount);
            $simpananWallet = $transaction->user->getWallet('simpanan');
            if (!$simpananWallet || $simpananWallet->balance < $amount) {
                $transaction->update(['status' => 'rejected', 'processed_by' => Auth::id(), 'notes' => 'Saldo tidak mencukupi']);
                return 'insufficient';
            }

            $simpananWallet->withdraw($amount, [
                'description' => 'Penarikan tunai disetujui: ' . $transaction->notes,
                'reference_id' => $transaction->cash_out_id,
            ]);
            $transaction->update(['status' => 'approved', 'processed_by' => Auth::id()]);
            \App\Support\Audit::log('pencairan.disetujui', 'Menyetujui pencairan Rp ' . number_format((float) $amount, 0, ',', '.') . ' untuk ' . $transaction->user->full_name, $transaction);

            return 'approved';
        });

        if ($result === 'processed') {
            return;
        }

        $result === 'approved'
            ? $this->dispatch('toast', type: 'success', message: 'Pencairan disetujui dan saldo simpanan anggota sudah dipotong.')
            : $this->dispatch('toast', type: 'error', message: 'Saldo simpanan anggota tidak mencukupi, pengajuan ditolak.');
    }

    public function reject($cashOutId)
    {
        $this->authorize('edit cashout');

        $rejected = DB::transaction(function () use ($cashOutId) {
            $transaction = CashOutTransaction::whereKey($cashOutId)->lockForUpdate()->first();
            if (!$transaction || $transaction->status !== 'pending') {
                return false;
            }

            \App\Support\Audit::log('pencairan.ditolak', 'Menolak pencairan Rp ' . number_format((float) $transaction->amount, 0, ',', '.') . ' dari ' . $transaction->user->full_name, $transaction);

            return $transaction->update([
                'status' => 'rejected',
                'processed_by' => Auth::id(),
                'notes' => 'Ditolak oleh admin',
            ]);
        });

        if (!$rejected) {
            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Pengajuan pencairan ditolak.');
    }

    public function render()
    {
        $cashouts = CashOutTransaction::with('user', 'processor')
            ->where(function ($query) {
                $query->whereHas('user', function($q) {
                    $q->where('full_name', 'ilike', '%'.$this->search.'%')
                      ->orWhere('nrp', 'ilike', '%'.$this->search.'%');
                });
            })
            ->when($this->statusFilter, function ($query) {
                $query->where('status', $this->statusFilter);
            })
            ->latest()
            ->paginate(10);

        return view('livewire.admin-cash-out-management', [
            'cashouts' => $cashouts,
        ]);
    }
}
