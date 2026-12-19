<?php

namespace App\Services;

use App\Models\File;
use App\Models\FileShare;
use App\Models\Folder;
use App\Models\ResourcePermission;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PermissionService
{
    public const ACTION_TO_SPATIE = [
        'view' => ['files.view'],
        'download' => ['files.download', 'files.view'],
        'upload' => ['files.upload', 'files.manage'],
        'edit' => ['files.edit', 'files.manage'],
        'delete' => ['files.delete', 'files.manage'],
        'manage_permission' => ['shares.manage'],
        'manage_workflow' => ['workflows.manage', 'files.manage'],
    ];

    public function userCanOnFile(User $user, File $file, string $action): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($this->hasActiveEmailShare($user, $file, $action)) {
            return true;
        }

        $groupIds = $this->userGroupIds($user);

        // 1. Check direct item-level permissions on the file
        $direct = $this->evaluateResourceGrants('file', (string) $file->id, $user, $groupIds, $action);
        if ($direct !== null) {
            return $direct;
        }

        // 2. Inherit from parent folder chain
        if ($file->folder_id) {
            $folder = $file->folder ?? Folder::find($file->folder_id);
            if ($folder) {
                $inherited = $this->evaluateFolderChain($folder, $user, $groupIds, $action);
                if ($inherited !== null) {
                    return $inherited;
                }
            }
        }

        // 3. Creator or global Spatie role fallback (when no restrictive ACL is set)
        if ((string) $file->created_by === (string) $user->id && $this->hasSpatieFallback($user, $action)) {
            return true;
        }

        if ($this->hasAnyAclOnFileOrAncestors($file)) {
            return false;
        }

        return $this->hasSpatieFallback($user, $action);
    }

    public function userCanOnFolder(User $user, Folder $folder, string $action): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $groupIds = $this->userGroupIds($user);
        $evaluated = $this->evaluateFolderChain($folder, $user, $groupIds, $action);
        if ($evaluated !== null) {
            return $evaluated;
        }

        if ((string) $folder->created_by === (string) $user->id && $this->hasSpatieFallback($user, $action)) {
            return true;
        }

        if ($this->hasAnyAclOnFolderChain($folder)) {
            return false;
        }

        return $this->hasSpatieFallback($user, $action);
    }

    public function filterVisibleFiles(Builder $query, User $user): Builder
    {
        if ($user->hasRole('admin')) {
            return $query;
        }

        $visibleIds = (clone $query)->get()->filter(
            fn (File $file) => $this->userCanOnFile($user, $file, 'view')
        )->pluck('id');

        return $query->whereIn('id', $visibleIds);
    }

    public function filterVisibleFolders(Builder $query, User $user): Builder
    {
        if ($user->hasRole('admin')) {
            return $query;
        }

        $visibleIds = (clone $query)->get()->filter(
            fn (Folder $folder) => $this->userCanOnFolder($user, $folder, 'view')
        )->pluck('id');

        return $query->whereIn('id', $visibleIds);
    }

    public function grant(
        string $resourceType,
        string $resourceId,
        string $granteeType,
        string $granteeId,
        string $permission,
        bool $isAllowed = true,
        ?string $grantedBy = null
    ): ResourcePermission {
        return ResourcePermission::updateOrCreate(
            [
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
                'grantee_type' => $granteeType,
                'grantee_id' => $granteeId,
                'permission' => $permission,
            ],
            [
                'is_allowed' => $isAllowed,
                'granted_by' => $grantedBy,
            ]
        );
    }

    public function revokeAllForUser(string $userId): int
    {
        return ResourcePermission::where('grantee_type', 'user')
            ->where('grantee_id', $userId)
            ->delete();
    }

    private function evaluateFolderChain(Folder $folder, User $user, Collection $groupIds, string $action): ?bool
    {
        $current = $folder;
        $visited = [];

        while ($current && ! in_array((string) $current->id, $visited, true)) {
            $visited[] = (string) $current->id;
            $result = $this->evaluateResourceGrants('folder', (string) $current->id, $user, $groupIds, $action);
            if ($result !== null) {
                return $result;
            }
            $current = $current->parent_id ? Folder::find($current->parent_id) : null;
        }

        return null;
    }

    private function evaluateResourceGrants(
        string $resourceType,
        string $resourceId,
        User $user,
        Collection $groupIds,
        string $action
    ): ?bool {
        $grants = ResourcePermission::where('resource_type', $resourceType)
            ->where('resource_id', $resourceId)
            ->where('permission', $action)
            ->where(function ($q) use ($user, $groupIds) {
                $q->where(function ($uq) use ($user) {
                    $uq->where('grantee_type', 'user')
                        ->where('grantee_id', (string) $user->id);
                });
                if ($groupIds->isNotEmpty()) {
                    $q->orWhere(function ($gq) use ($groupIds) {
                        $gq->where('grantee_type', 'group')
                            ->whereIn('grantee_id', $groupIds->all());
                    });
                }
            })
            ->get();

        if ($grants->isEmpty()) {
            return null;
        }

        // Explicit user-level override takes precedence over group grants
        $userGrant = $grants->firstWhere('grantee_type', 'user');
        if ($userGrant) {
            return (bool) $userGrant->is_allowed;
        }

        // Deny wins over allow among group grants
        if ($grants->contains(fn ($g) => ! $g->is_allowed)) {
            return false;
        }

        return $grants->contains(fn ($g) => (bool) $g->is_allowed) ? true : null;
    }

    private function hasAnyAclOnFileOrAncestors(File $file): bool
    {
        if (ResourcePermission::where('resource_type', 'file')->where('resource_id', (string) $file->id)->exists()) {
            return true;
        }

        if ($file->folder_id) {
            $folder = $file->folder ?? Folder::find($file->folder_id);
            if ($folder) {
                return $this->hasAnyAclOnFolderChain($folder);
            }
        }

        return false;
    }

    private function hasAnyAclOnFolderChain(Folder $folder): bool
    {
        $current = $folder;
        $visited = [];

        while ($current && ! in_array((string) $current->id, $visited, true)) {
            $visited[] = (string) $current->id;
            if (ResourcePermission::where('resource_type', 'folder')->where('resource_id', (string) $current->id)->exists()) {
                return true;
            }
            $current = $current->parent_id ? Folder::find($current->parent_id) : null;
        }

        return false;
    }

    private function hasActiveEmailShare(User $user, File $file, string $action): bool
    {
        if (! $user->email) {
            return false;
        }

        $shares = FileShare::where('file_id', $file->id)
            ->where('email', $user->email)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->get();

        foreach ($shares as $share) {
            $role = strtolower((string) $share->role);
            if ($action === 'view') {
                return true;
            }
            if ($action === 'download' && in_array($role, ['download', 'viewer', 'editor'], true)) {
                return true;
            }
            if ($action === 'edit' && $role === 'editor') {
                return true;
            }
        }

        return false;
    }

    private function userGroupIds(User $user): Collection
    {
        if (! $user->email) {
            return collect();
        }

        $email = strtolower($user->email);

        return UserGroup::all()
            ->filter(function (UserGroup $group) use ($email) {
                $emails = array_filter(array_map(
                    fn ($item) => strtolower(trim($item)),
                    explode(',', (string) $group->emails)
                ));
                return in_array($email, $emails, true);
            })
            ->pluck('id')
            ->map(fn ($id) => (string) $id);
    }

    private function hasSpatieFallback(User $user, string $action): bool
    {
        $candidates = self::ACTION_TO_SPATIE[$action] ?? ['files.view'];
        foreach ($candidates as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }
}
