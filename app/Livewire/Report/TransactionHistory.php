<?php

namespace App\Livewire\Report;

use App\Actions\VoidSale;
use Livewire\Component;
use App\Models\{SalesTransaction, SalesTransactionDetail, Stock, StockMovement};
use Livewire\WithPagination;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB; // Import DB facade

class TransactionHistory extends Component
{
    use WithPagination;

    public $startDate;
    public $endDate;
    public $search;
    public $selectedTransaction;
    public $userId; // New property

    public $confirmingVoid = false; // New property for confirmation modal
    public $transactionToVoidId; // New property to store the ID of the transaction to be voided


    public function mount()
    {
        $this->startDate = Carbon::today()->startOfMonth()->toDateString();
        $this->endDate = Carbon::today()->endOfMonth()->toDateString();
        $this->selectedTransaction = null;
        // Optionally, if this component is always for the logged-in user, you can set it here:
        // $this->userId = auth()->id();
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
        $this->dispatch('open-modal', 'confirm-void-transaction'); // Assuming a modal for confirmation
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
        $this->dispatch('close-modal', 'confirm-void-transaction');
        $this->selectedTransaction = null;
    }

    public function cancelVoid()
    {
        $this->reset(['confirmingVoid', 'transactionToVoidId']);
        $this->dispatch('close-modal', 'confirm-void-transaction');
    }

    public function render()
    {
        $transactions = SalesTransaction::with(['cashier', 'customer'])
            ->whereBetween('transaction_date', [$this->startDate, $this->endDate])
            ->when($this->search, function ($query) {
                // Grouped so the search cannot bypass the date and user filters.
                $query->where(function ($q) {
                    $q->where('transaction_number', 'ilike', '%' . $this->search . '%')
                        ->orWhereHas('cashier', function ($c) {
                            $c->where('full_name', 'ilike', '%' . $this->search . '%');
                        });
                });
            })
            // Add this new condition
            ->when($this->userId, function ($query) {
                $query->where('user_id', $this->userId);
            })
            ->latest()
            ->paginate(10);

        return view('livewire.report.transaction-history', [
            'transactions' => $transactions,
        ])->layout('layouts.app');
    }
}