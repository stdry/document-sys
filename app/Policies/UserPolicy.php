<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('users.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->can('users.manage');
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole('admin') || $user->can('users.manage') || (string) $user->id === (string) $model->id;
    }

    public function delete(User $user, User $model): bool
    {
        return ($user->hasRole('admin') || $user->can('users.manage')) && (string) $user->id !== (string) $model->id;
    }
}
