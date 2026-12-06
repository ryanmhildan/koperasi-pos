<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\SimpananDepositRequest;
use App\Support\Simpanan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;

class MySimpanan extends Component
{
    use WithPagination;

    public $kind = 'wajib';
    // "2026-12": the month a simpanan wajib payment is for.
    public $period;
    public $amount;
    public $description;

    protected $validationAttributes = [
        'kind' => 'jenis simpanan',
        'period' => 'bulan',
        'amount' => 'jumlah',
        'description' => 'catatan',
    ];

    public function mount()
    {
        $this->period = now()->format('Y-m');
        $this->amount = config('koperasi.simpanan_wajib');
    }

    /** Pre-fill the usual amount for wajib and pokok; sukarela is up to the member. */
    public function updatedKind($kind)
    {
        $this->amount = match ($kind) {
            'wajib' => config('koperasi.simpanan_wajib'),
            'pokok' => config('koperasi.simpanan_pokok'),
            default => null,
        };
    }

    protected function rules()
    {
        return [
            'kind' => 'required|in:' . implode(',', array_keys(Simpanan::KINDS)),
            'period' => 'required_if:kind,wajib|nullable|date_format:Y-m',
            'amount' => 'required|integer|min:10000|max:1000000000',
            'description' => 'nullable|string|max:255',
        ];
    }

    /**
     * A member only asks to deposit. The balance changes when an admin approves,
     * after the money has actually been received (see SimpananManagement).
     */
    public function requestDeposit()
    {
        $this->validate();

        SimpananDepositRequest::create([
            'user_id' => Auth::id(),
            'kind' => $this->kind,
            'period' => $this->kind === 'wajib' ? Carbon::createFromFormat('Y-m', $this->period)->startOfMonth() : null,
            'amount' => (int) $this->amount,
            'notes' => $this->description,
        ]);

        $this->reset(['description']);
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