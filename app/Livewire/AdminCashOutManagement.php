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

            return 'approved';
        });

        if ($result === 'processed') {
            return;
        }

        $this->dispatch('swal:success', [
            'title' => $result === 'approved' ? 'Berhasil!' : 'Ditolak',
            'text' => $result === 'approved'
                ? 'Permintaan cash out berhasil disetujui.'
                : 'Saldo simpanan anggota tidak mencukupi, permintaan ditolak.',
        ]);
    }

    public function reject($cashOutId)
    {
        $this->authorize('edit cashout');

        $rejected = DB::transaction(function () use ($cashOutId) {
            $transaction = CashOutTransaction::whereKey($cashOutId)->lockForUpdate()->first();
            if (!$transaction || $transaction->status !== 'pending') {
                return false;
            }

            return $transaction->update([
                'status' => 'rejected',
                'processed_by' => Auth::id(),
                'notes' => 'Ditolak oleh admin',
            ]);
        });

        if (!$rejected) {
            return;
        }

        $this->dispatch('swal:success', [
            'title' => 'Berhasil!',
            'text' => 'Permintaan cash out berhasil ditolak.',
        ]);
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
