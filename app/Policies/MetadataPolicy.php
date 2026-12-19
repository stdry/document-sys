<?php

namespace App\Policies;

use App\Models\Metadata;
use App\Models\User;

class MetadataPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('settings.manage') || $user->can('files.view');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('settings.manage') || $user->can('files.manage');
    }

    public function update(User $user, Metadata $metadata): bool
    {
        return $user->hasRole('admin') || $user->can('settings.manage') || $user->can('files.manage');
    }

    public function delete(User $user, Metadata $metadata): bool
    {
        return $user->hasRole('admin') || $user->can('settings.manage') || $user->can('files.manage');
    }
}
