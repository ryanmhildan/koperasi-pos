<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Angsuran;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;

class MarkAsPaidConfirmationModal extends Component
{
    // Rendered in the app layout on every page, so check access on every request,
    // not only when the page that opens this modal is loaded.
    public function boot(): void
    {
        abort_unless(auth()->user()?->can('edit angsuran'), 403);
    }

    public $isOpen = false;
    public $angsuranId;
    public $angsuran;

    #[On('openMarkAsPaidModal')]
    public function openModal($angsuranId)
    {
        $this->angsuranId = $angsuranId;
        $this->angsuran = Angsuran::with('pinjaman.user')->find($angsuranId);
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->angsuran = null;
        $this->angsuranId = null;
    }

    public function markAsPaid()
    {
        // Locked so it cannot be marked paid twice, and saved together with the loan balance.
        $angsuran = DB::transaction(function () {
            $angsuran = Angsuran::whereKey($this->angsuranId)->lockForUpdate()->firstOrFail();
            if ($angsuran->status === 'paid') {
                return null;
            }

            // Both columns: the member's page reads paid_date, older admin code wrote payment_date.
            $angsuran->forceFill(['status' => 'paid', 'paid_date' => now(), 'payment_date' => now()])->save();
            $angsuran->pinjaman?->recalculateRemainingBalance();
            \App\Support\Audit::log('angsuran.ditandai_lunas', 'Menandai lunas angsuran #' . $angsuran->angsuran_id . ' pinjaman #' . $angsuran->pinjaman_id . ' Rp ' . number_format((float) $angsuran->amount, 0, ',', '.'), $angsuran);

            return $angsuran;
        });

        if (!$angsuran) {
            session()->flash('error', 'Angsuran ini sudah lunas.');
            $this->closeModal();
            $this->dispatch('installmentPaymentFailed');
            return;
        }

        session()->flash('message', 'Angsuran berhasil ditandai sebagai lunas.');
        
        $this->closeModal();
        $this->dispatch('installmentPaid', pinjamanId: $angsuran->pinjaman_id);
    }

    public function render()
    {
        return view('livewire.mark-as-paid-confirmation-modal');
    }
}
