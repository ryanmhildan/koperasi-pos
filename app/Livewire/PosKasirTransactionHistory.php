<?php

namespace App\Livewire;

use App\Actions\VoidSale;
use Livewire\Component;
use App\Models\{SalesTransaction, SalesTransactionDetail, Stock, StockMovement};
use Livewire\WithPagination;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PosKasirTransactionHistory extends Component
{
    use WithPagination;

    public $transactions; // Will hold the last 10 transactions
    public $selectedTransaction;

    public $confirmingVoid = false;
    public $transactionToVoidId;

    protected $listeners = ['transactionVoided' => 'refreshTransactions']; // Listen for voided event

    public function mount()
    {
        $this->loadTransactions();
    }

    public function loadTransactions()
    {
        $this->transactions = SalesTransaction::with(['cashier', 'customer'])
            ->latest()
            ->limit(10)
            ->get();
    }

    public function refreshTransactions()
    {
        $this->loadTransactions();
    }

    public function viewDetails($transactionId)
    {
        $this->selectedTransaction = SalesTransaction::with(['details.product', 'cashier', 'customer'])->find($transactionId);
    }

    public function closeModal()
    {
        $this->selectedTransaction = null;
    }

    public function confirmVoid($transactionId)
    {
        $this->confirmingVoid = true;
        $this->transactionToVoidId = $transactionId;
        $this->dispatch('open-modal', 'confirm-void-transaction-pos-kasir'); // Unique modal ID
    }

    public function voidTransaction($transactionId)
    {
        $this->authorize('void sales');

        try {
            VoidSale::handle((int) $transactionId, auth()->user());
            session()->flash('success', 'Transaksi dibatalkan. Stok dan saldo pelanggan (jika bayar via wallet) sudah dikembalikan.');
        } catch (\RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->reset(['confirmingVoid', 'transactionToVoidId']);
        $this->dispatch('close-modal', 'confirm-void-transaction-pos-kasir');
        $this->dispatch('transactionVoided');
    }

    public function cancelVoid()
    {
        $this->reset(['confirmingVoid', 'transactionToVoidId']);
        $this->dispatch('close-modal', 'confirm-void-transaction-pos-kasir');
    }

    public function render()
    {
        return view('livewire.pos-kasir-transaction-history');
    }
}