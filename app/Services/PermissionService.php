<?php

namespace App\Services;

use App\Models\File;
use App\Models\FileShare;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    public function isAdmin(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function userCanOnFile(User $user, File $file, string $ability): bool
    {
        return match ($ability) {
            'view' => $this->canViewFile($user, $file),
            'download' => $this->canDownloadFile($user, $file),
            'edit', 'update', 'manage' => $this->canManageFile($user, $file),
            'delete' => $this->canDeleteFile($user, $file),
            'manage_permission', 'share' => $this->canShareFile($user, $file),
            default => $this->isAdmin($user),
        };
    }

    public function userCanOnFolder(User $user, Folder $folder, string $ability): bool
    {
        return match ($ability) {
            'view' => $this->canViewFolder($user, $folder),
            'upload', 'edit', 'update', 'delete', 'manage', 'manage_permission' => $this->canManageFolder($user, $folder),
            default => $this->isAdmin($user),
        };
    }

    public function canViewFile(User $user, File $file): bool
    {
        if ($this->isAdmin($user) || $user->can('files.view')) {
            return true;
        }
        if ((string) $file->created_by === (string) $user->id) {
            return true;
        }
        if ($this->hasSharedFolderAccessToFile($user, $file, ['preview', 'download', 'viewer', 'editor'])) {
            return true;
        }
        return $this->hasSharedAccess($user, $file, ['preview', 'download', 'viewer', 'editor']);
    }

    public function canDownloadFile(User $user, File $file): bool
    {
        if ($this->isAdmin($user) || $user->can('files.manage') || $user->can('files.view')) {
            return true;
        }
        return $this->hasSharedAccess($user, $file, ['download', 'editor']);
    }

    public function canManageFile(User $user, File $file): bool
    {
        if ($this->isAdmin($user) || $user->can('files.manage')) {
            return true;
        }
        if ((string) $file->created_by === (string) $user->id) {
            return true;
        }
        if ($this->hasSharedFolderAccessToFile($user, $file, ['editor'])) {
            return true;
        }
        return $this->hasSharedAccess($user, $file, ['editor']);
    }

    public function canShareFile(User $user, File $file): bool
    {
        if ($this->isAdmin($user) || $user->can('shares.manage') || $user->can('files.manage')) {
            return true;
        }
        return (string) $file->created_by === (string) $user->id;
    }

    public function canDeleteFile(User $user, File $file): bool
    {
        return $this->canManageFile($user, $file);
    }

    public function canViewFolder(User $user, Folder $folder): bool
    {
        if ($this->isAdmin($user) || $user->can('files.view') || $user->can('folders.manage')) {
            return true;
        }
        return (string) $folder->created_by === (string) $user->id;
    }

    public function canManageFolder(User $user, Folder $folder): bool
    {
        if ($this->isAdmin($user) || $user->can('folders.manage')) {
            return true;
        }
        return (string) $folder->created_by === (string) $user->id;
    }

    public function filterVisibleFiles(Builder $query, User $user): Builder
    {
        if ($this->isAdmin($user) || $user->can('files.view')) {
            return $query;
        }

        $email = strtolower((string) $user->email);
        return $query->where(function (Builder $q) use ($user, $email) {
            $q->where('created_by', $user->id)
                ->orWhereHas('shares', function (Builder $s) use ($email) {
                    $s->whereNull('revoked_at')
                        ->where(function (Builder $x) {
                            $x->whereNull('expires_at')->orWhere('expires_at', '>', now());
                        })
                        ->where(function (Builder $x) use ($email) {
                            $x->whereRaw('LOWER(email) = ?', [$email]);
                        });
                });
        });
    }

    public function filterVisibleFolders(Builder $query, User $user): Builder
    {
        if ($this->isAdmin($user) || $user->can('files.view') || $user->can('folders.manage')) {
            return $query;
        }

        return $query->where('created_by', $user->id);
    }

    private function hasSharedFolderAccessToFile(User $user, File $file, array $roles): bool
    {
        if (! $file->folder_id) return false;
        $email = strtolower((string) $user->email);
        $roles = array_map('strtolower', $roles);
        return \App\Models\FolderShare::query()
            ->where('folder_id', $file->folder_id)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereIn(DB::raw('LOWER(role)'), $roles)
            ->where(function ($q) use ($email) {
                $q->whereRaw('LOWER(email) = ?', [$email]);
            })
            ->exists();
    }

    private function hasSharedAccess(User $user, File $file, array $roles): bool
    {
        $email = strtolower((string) $user->email);
        $roles = array_map('strtolower', $roles);

        return FileShare::query()
            ->where('file_id', $file->id)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function ($q) use ($roles) {
                $q->whereIn(DB::raw('LOWER(role)'), $roles);
            })
            ->where(function ($q) use ($email) {
                $q->whereRaw('LOWER(email) = ?', [$email]);
            })
            ->exists();
    }
}
