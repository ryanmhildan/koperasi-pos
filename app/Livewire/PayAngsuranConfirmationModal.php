<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use Livewire\Attributes\On;

class PayAngsuranConfirmationModal extends Component
{
    public $isOpen = false;
    public $pinjaman_id;
    public $amount;
    public ?Pinjaman $pinjaman = null;

    #[On('openPayAngsuranModal')]
    public function openModal($pinjaman_id, $amount)
    {
        $this->pinjaman_id = $pinjaman_id;
        $this->amount = $amount;
        // Only the member's own loan; this can be called with any id from the browser.
        $this->pinjaman = Pinjaman::where('user_id', auth()->id())->find($pinjaman_id);
        if (!$this->pinjaman) {
            $this->closeModal();
            return;
        }
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->pinjaman_id = null;
        $this->amount = null;
        $this->pinjaman = null;
    }

    public function confirm()
    {
        $this->dispatch('paymentConfirmed', pinjaman_id: $this->pinjaman_id, amount: $this->amount);
        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.pay-angsuran-confirmation-modal');
    }
}
