<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\SimpananDepositRequest;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;

class MySimpanan extends Component
{
    use WithPagination;

    public $amount;
    public $description;

    protected $rules = [
        'amount' => 'required|integer|min:10000|max:1000000000',
        'description' => 'nullable|string|max:255',
    ];

    protected $validationAttributes = [
        'amount' => 'jumlah',
        'description' => 'catatan',
    ];

    /**
     * A member only asks to deposit. The balance changes when an admin approves,
     * after the money has actually been received (see SimpananManagement).
     */
    public function requestDeposit()
    {
        $this->validate();

        SimpananDepositRequest::create([
            'user_id' => Auth::id(),
            'amount' => (int) $this->amount,
            'notes' => $this->description,
        ]);

        $this->reset(['amount', 'description']);
        session()->flash('message', 'Pengajuan setoran terkirim. Saldo bertambah setelah admin menerima uangnya dan menyetujui.');
    }

    public function render()
    {
        $user = Auth::user();
        $simpananWallet = $user->getWallet('simpanan');

        return view('livewire.my-simpanan', [
            // Empty paginator when there is no wallet yet, so ->links() still works.
            'transactions' => $simpananWallet
                ? $simpananWallet->transactions()->latest()->paginate(10)
                : new LengthAwarePaginator([], 0, 10),
            'wallet' => $simpananWallet,
            'requests' => SimpananDepositRequest::where('user_id', $user->user_id)->latest()->limit(10)->get(),
        ]);
    }
}