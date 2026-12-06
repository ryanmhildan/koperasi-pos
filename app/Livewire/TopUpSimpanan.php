<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\User;
use App\Support\Simpanan;
use Illuminate\Support\Carbon;

class TopUpSimpanan extends Component
{
    use WithPagination;

    public $search = '';
    public $showModal = false;
    public $selectedUser;
    public $amount;
    public $kind = 'sukarela';
    // "2026-12": the month a simpanan wajib payment is for.
    public $period;
    public $description;

    protected $listeners = ['transactionProcessed' => '$refresh'];

    protected function rules()
    {
        return [
            'kind' => 'required|in:' . implode(',', array_keys(Simpanan::KINDS)),
            'period' => 'required_if:kind,wajib|nullable|date_format:Y-m',
            'amount' => 'required|integer|min:1|max:1000000000',
            'description' => 'nullable|string|max:255',
        ];
    }

    public function openModal(User $user)
    {
        $this->selectedUser = $user;
        $this->period = now()->format('Y-m');
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->selectedUser = null;
        $this->showModal = false;
        $this->reset(['amount', 'description', 'kind', 'period']);
    }

    public function processTransaction()
    {
        $this->validate();

        try {
            $simpananWallet = $this->selectedUser->getWallet('simpanan');

            if (!$simpananWallet) {
                $this->selectedUser->createWallet(['name' => 'simpanan', 'slug' => 'simpanan']);
                $simpananWallet = $this->selectedUser->getWallet('simpanan');
            }

            $period = $this->kind === 'wajib' ? Carbon::createFromFormat('Y-m', $this->period)->startOfMonth() : null;
            $simpananWallet->deposit((int) $this->amount, Simpanan::meta($this->kind, $period, $this->description, [
                'action_by_user_id' => auth()->id(),
            ]));
            \App\Support\Audit::log('simpanan.top_up', 'Mencatat ' . Simpanan::label($this->kind) . ' Rp ' . number_format((float) $this->amount, 0, ',', '.') . ' untuk ' . $this->selectedUser->full_name, $this->selectedUser);

            $this->dispatch('toast', type: 'success', message: 'Transaksi berhasil diproses.');

            $this->dispatch('transactionProcessed');
            $this->closeModal();
        } catch (\Exception $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $users = User::where(function ($query) {
                $query->where('full_name', 'ilike', '%' . $this->search . '%')
                      ->orWhere('nrp', 'ilike', '%' . $this->search . '%');
            })
            ->with('wallets')
            ->paginate(10);

        return view('livewire.top-up-simpanan', [
            'users' => $users,
        ]);
    }
}