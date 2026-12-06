<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\User;
use App\Support\Simpanan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;

class SimpananFormModal extends Component
{
    // Rendered in the app layout on every page, so check access on every request,
    // not only when the page that opens this modal is loaded.
    public function boot(): void
    {
        abort_unless(auth()->user()?->can('create simpanan'), 403);
    }

    public $isOpen = false;
    public $user_id;
    public $kind = 'wajib';
    public $period;
    public $amount;
    public $transaction_date;
    public $description;

    public $users;
    public $modalTitle = 'Tambah Simpanan';

    protected function rules()
    {
        return [
            'user_id' => 'required|exists:users,user_id',
            'amount' => 'required|integer|min:1000|max:1000000000',
            'kind' => 'required|in:' . implode(',', array_keys(Simpanan::KINDS)),
            'period' => 'required_if:kind,wajib|nullable|date_format:Y-m',
            'description' => 'nullable|string|max:255',
            'transaction_date' => 'required|date',
        ];
    }

    public function mount()
    {
        // Removed role filtering to show all users
        $this->users = User::orderBy('full_name')->get();
        $this->transaction_date = now()->format('Y-m-d');
        $this->period = now()->format('Y-m');
    }

    #[On('createSimpanan')]
    public function createSimpanan()
    {
        $this->resetForm();
        $this->modalTitle = 'Tambah Simpanan';
        $this->isOpen = true;
    }

    public function save()
    {
        $this->validate();

        DB::transaction(function () {
            $user = User::findOrFail($this->user_id);
            $simpananWallet = $user->getWallet('simpanan');
            if (!$simpananWallet) {
                $user->createWallet(['name' => 'Simpanan', 'slug' => 'simpanan']);
                $simpananWallet = $user->getWallet('simpanan');
            }
            
            // We only create new deposits. Editing/deleting transactions is not allowed.
            $period = $this->kind === 'wajib' ? Carbon::createFromFormat('Y-m', $this->period)->startOfMonth() : null;
            $simpananWallet->deposit((int) $this->amount, Simpanan::meta($this->kind, $period, $this->description, [
                'transaction_date' => $this->transaction_date,
                'action_by_user_id' => auth()->id(),
            ]));
            \App\Support\Audit::log('simpanan.setoran_admin', 'Mencatat ' . Simpanan::label($this->kind) . ' Rp ' . number_format((float) $this->amount, 0, ',', '.') . ' untuk ' . $user->full_name, $user);
            session()->flash('message', 'Data simpanan berhasil ditambahkan.');
        });

        $this->closeModal();
        $this->dispatch('simpananSaved');
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->user_id = null;
        $this->amount = null;
        $this->description = '';
        $this->transaction_date = now()->format('Y-m-d');
        $this->kind = 'wajib';
        $this->period = now()->format('Y-m');
    }

    public function render()
    {
        return view('livewire.simpanan-form-modal');
    }
}