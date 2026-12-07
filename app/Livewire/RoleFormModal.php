<?php

namespace App\Livewire;

use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;

class RoleFormModal extends Component
{
    // Rendered in the app layout on every page, so check access on every request,
    // not only when the page that opens this modal is loaded.
    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('Admin'), 403);
    }

    public $role_id;
    public $name;
    public $selectedPermissions = [];
    public $allPermissions;

    public $confirmingRoleSave = false;

    public function mount()
    {
        $this->allPermissions = Permission::all();
    }

    #[On('createRole')]
    public function create()
    {
        $this->resetInputFields();
        $this->dispatch('open-modal', 'role-modal');
    }

    #[On('editRole')]
    public function edit($id)
    {
        $role = Role::findOrFail($id);
        $this->role_id = $id;
        $this->name = $role->name;
        $this->selectedPermissions = $role->permissions->pluck('name')->toArray();
        $this->dispatch('open-modal', 'role-modal');
    }

    public function confirmRoleSave()
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($this->role_id)],
            'selectedPermissions' => 'array'
        ]);
        $this->confirmingRoleSave = true;
        $this->dispatch('open-modal', 'confirm-role-save');
    }

    public function store()
    {
        if (\App\Support\Demo::restricted()) {
            session()->flash('error', \App\Support\Demo::BLOCKED_MESSAGE);
            $this->confirmingRoleSave = false;
            $this->dispatch('close-modal', 'confirm-role-save');
            return;
        }

        $role = Role::updateOrCreate(['id' => $this->role_id], ['name' => $this->name]);
        $before = $role->wasRecentlyCreated ? [] : $role->permissions()->pluck('name')->all();
        $role->syncPermissions($this->selectedPermissions);
        $after = $role->permissions()->pluck('name')->all();
        \App\Support\Audit::log('role.izin_diubah', 'Mengubah izin role ' . $role->name, null, ['ditambah' => array_values(array_diff($after, $before)), 'dicabut' => array_values(array_diff($before, $after))]);

        session()->flash('message', $this->role_id ? 'Role Berhasil Diperbarui.' : 'Role Berhasil Dibuat.');

        $this->closeModal();

        // Dispatch an event to tell the RoleManagement table to re-render
        $this->dispatch('roleSaved');
    }

    public function closeModal()
    {
        $this->dispatch('close-modal', 'role-modal');
        $this->dispatch('close-modal', 'confirm-role-save');
        $this->resetInputFields();
    }

    private function resetInputFields()
    {
        $this->role_id = null;
        $this->name = '';
        $this->selectedPermissions = [];
    }

    public function render()
    {
        return view('livewire.role-form-modal');
    }
}
