<?php

namespace App\Policies;

use App\Models\File;
use App\Models\User;
use App\Services\PermissionService;

class FilePolicy
{
    public function __construct(private PermissionService $permissions)
    {
    }

    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('files.view');
    }

    public function view(User $user, File $file): bool
    {
        return $this->permissions->userCanOnFile($user, $file, 'view');
    }

    public function download(User $user, File $file): bool
    {
        return $this->permissions->userCanOnFile($user, $file, 'download');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('files.upload') || $user->can('files.manage');
    }

    public function update(User $user, File $file): bool
    {
        return $this->permissions->userCanOnFile($user, $file, 'edit');
    }

    public function delete(User $user, File $file): bool
    {
        return $this->permissions->userCanOnFile($user, $file, 'delete');
    }

    public function share(User $user, File $file): bool
    {
        return $this->permissions->userCanOnFile($user, $file, 'manage_permission')
            || $user->can('shares.manage');
    }
}
