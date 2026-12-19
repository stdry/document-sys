<?php

namespace App\Policies;

use App\Models\Folder;
use App\Models\User;
use App\Services\PermissionService;

class FolderPolicy
{
    public function __construct(private PermissionService $permissions)
    {
    }

    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('files.view') || $user->can('folders.manage');
    }

    public function view(User $user, Folder $folder): bool
    {
        return $this->permissions->userCanOnFolder($user, $folder, 'view');
    }

    public function create(User $user, ?Folder $parent = null): bool
    {
        if ($parent) {
            return $this->permissions->userCanOnFolder($user, $parent, 'upload')
                || $user->can('folders.manage');
        }

        return $user->hasRole('admin') || $user->can('folders.manage');
    }

    public function update(User $user, Folder $folder): bool
    {
        return $this->permissions->userCanOnFolder($user, $folder, 'edit')
            || $user->can('folders.manage');
    }

    public function delete(User $user, Folder $folder): bool
    {
        return $this->permissions->userCanOnFolder($user, $folder, 'delete')
            || $user->can('folders.manage');
    }

    public function managePermissions(User $user, Folder $folder): bool
    {
        return $this->permissions->userCanOnFolder($user, $folder, 'manage_permission');
    }
}
