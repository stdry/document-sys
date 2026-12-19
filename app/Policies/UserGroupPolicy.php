<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserGroup;

class UserGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('groups.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('groups.manage');
    }

    public function update(User $user, UserGroup $group): bool
    {
        return $user->hasRole('admin') || $user->can('groups.manage');
    }

    public function delete(User $user, UserGroup $group): bool
    {
        return $user->hasRole('admin') || $user->can('groups.manage');
    }
}
