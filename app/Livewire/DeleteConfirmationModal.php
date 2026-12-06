<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Pinjaman;
use Livewire\Attributes\On;

class DeleteConfirmationModal extends Component
{
    // Rendered in the app layout on every page, so check access on every request,
    // not only when the page that opens this modal is loaded.
    public function boot(): void
    {
        abort_unless(auth()->user()?->can('delete pinjaman'), 403);
    }

    public $isOpen = false;
    public $pinjamanId;
    public $pinjaman;

    #[On('openDeleteModal')]
    public function openModal($pinjamanId)
    {
        $this->pinjamanId = $pinjamanId;
        $this->pinjaman = Pinjaman::with('user')->find($pinjamanId);
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->pinjaman = null;
        $this->pinjamanId = null;
    }

    public function delete()
    {
        $pinjaman = Pinjaman::findOrFail($this->pinjamanId);

        // This logic is from the original PinjamanManagement component.
        // It only allows deletion of 'pending' loans.
        if ($pinjaman->status !== 'pending') {
            session()->flash('error', 'Hanya pinjaman dengan status "Pending" yang dapat dihapus.');
            $this->closeModal();
            $this->dispatch('loanDeletionFailed');
            return;
        }
        
        // No need to handle wallet logic since pending loans are not disbursed.
        $pinjaman->angsuran()->delete();
        \App\Support\Audit::log('pinjaman.dihapus', 'Menghapus pengajuan pinjaman #' . $pinjaman->pinjaman_id . ' Rp ' . number_format((float) $pinjaman->loan_amount, 0, ',', '.'), $pinjaman, ['lama' => $pinjaman->only(['user_id', 'loan_amount', 'tenor_months', 'loan_purpose'])]);
        $pinjaman->delete();
        
        session()->flash('message', 'Pinjaman berhasil dihapus.');
        
        $this->closeModal();
        $this->dispatch('loanDeleted');
    }

    public function render()
    {
        return view('livewire.delete-confirmation-modal');
    }
}
