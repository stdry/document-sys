<?php

namespace App\Livewire\Account;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class Roles extends Component
{
    public $roles = [];
    public $permissions = [];
    public $users = [];
    public string $newRoleName = '';

    public function mount(): void
    {
        abort_unless(Auth::check() && (Auth::user()->hasRole('admin') || Auth::user()->can('users.manage')), 403);
        $this->loadData();
    }

    public function loadData(): void
    {
        $this->roles = Role::with('permissions')->orderBy('name')->get();
        $this->permissions = Permission::orderBy('name')->get();
        $this->users = User::with('roles')->orderBy('name')->get();
    }

    public function createRole(): void
    {
        $this->validate([
            'newRoleName' => 'required|string|max:50|unique:roles,name',
        ]);

        Role::findOrCreate(strtolower(trim($this->newRoleName)), 'web');
        $this->newRoleName = '';
        $this->loadData();
        session()->flash('success', 'Role created.');
    }

    public function togglePermission(int $roleId, string $permissionName): void
    {
        $role = Role::findOrFail($roleId);
        if ($role->hasPermissionTo($permissionName)) {
            $role->revokePermissionTo($permissionName);
        } else {
            $role->givePermissionTo($permissionName);
        }
        $this->loadData();
    }

    public function assignRole(string $userId, string $roleName): void
    {
        $user = User::findOrFail($userId);
        if ($roleName === '') {
            $user->syncRoles([]);
        } else {
            $user->syncRoles([$roleName]);
        }
        $this->loadData();
        session()->flash('success', "Updated role for {$user->email}.");
    }

    public function render()
    {
        return view('livewire.account.roles');
    }
}
