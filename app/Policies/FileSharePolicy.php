<?php

namespace App\Policies;

use App\Models\FileShare;
use App\Models\User;

class FileSharePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('shares.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('shares.manage');
    }

    public function delete(User $user, FileShare $fileShare): bool
    {
        return $user->hasRole('admin')
            || $user->can('shares.manage')
            || (string) $fileShare->created_by === (string) $user->id;
    }
}
