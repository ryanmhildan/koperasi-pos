<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;

#[Layout('layouts.app')]
class UserManagement extends Component
{
    use WithPagination;

    public $search = '';
    public $totalUsers, $activeUsers, $inactiveUsers;

    public $user_id;
    public $confirmingUserDeletion = false;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function create()
    {
        $this->dispatch('createUser');
    }

    public function edit($id)
    {
        $this->dispatch('editUser', id: $id);
    }

    public function confirmUserDeletion($id)
    {
        $this->user_id = $id;
        $this->confirmingUserDeletion = true;
        $this->dispatch('open-modal', 'confirm-user-deletion');
    }

    public function deleteUser()
    {
        abort_unless(auth()->user()->can('delete users'), 403);
        $this->confirmingUserDeletion = false;
        $this->dispatch('close-modal', 'confirm-user-deletion');

        $user = User::find($this->user_id);
        if (!$user) {
            return;
        }
        if (\App\Support\Demo::restricted()) {
            session()->flash('error', \App\Support\Demo::BLOCKED_MESSAGE);
            return;
        }
        // simpanan, pinjaman and cash-outs cascade on delete: never wipe a member's financial history.
        if ($reason = $user->deletionBlockedReason()) {
            session()->flash('error', $reason);
            return;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            $user->wallets()->delete(); // empty wallets only: deletionBlockedReason() checked for transactions
            $user->delete();
        });
        session()->flash('message', 'User berhasil dihapus.');
    }

    #[On('userSaved')]
    public function render()
    {
        $this->totalUsers = User::count();
        $this->activeUsers = User::where('is_active', true)->count();
        $this->inactiveUsers = User::where('is_active', false)->count();

        $users = User::with('roles')
            ->where(function($query) {
                $query->where('full_name', 'ilike', '%'.$this->search.'%')
                      ->orWhere('nrp', 'ilike', '%'.$this->search.'%')
                      ->orWhere('email', 'ilike', '%'.$this->search.'%');
            })
            ->paginate(10);

        // This is passed for the main view, not the modal
        $roles = Role::all();

        return view('livewire.user-management', compact('users', 'roles'));
    }
}