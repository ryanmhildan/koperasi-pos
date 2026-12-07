<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Pinjaman;
use App\Models\User;
use App\Models\Angsuran;
use Illuminate\Support\Facades\DB;

class ApprovalConfirmationModal extends Component
{
    // Rendered in the app layout on every page, so check access on every request,
    // not only when the page that opens this modal is loaded.
    public function boot(): void
    {
        abort_unless(auth()->user()?->can('edit pinjaman'), 403);
    }

    public $isOpen = false;
    public $pinjamanId;
    public $pinjaman;

    #[On('openApprovalModal')]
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

    public function approve()
    {
        try {
            \App\Actions\ApproveLoan::handle((int) $this->pinjamanId, auth()->user());
        } catch (\RuntimeException $e) {
            session()->flash('error', $e->getMessage());
            $this->closeModal();
            return;
        }

        session()->flash('message', 'Pinjaman berhasil disetujui.');

        $this->closeModal();
        $this->dispatch('loanApproved');
    }

    public function render()
    {
        return view('livewire.approval-confirmation-modal');
    }
}
