<?php

namespace App\Services;

use App\Models\File;
use App\Models\FileShare;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ShareService
{
    public function resolveShare(string $tokenOrId): ?FileShare
    {
        $query = FileShare::with(['file.attachments', 'file.createdBy'])
            ->where('token', $tokenOrId);

        if (Str::isUuid($tokenOrId)) {
            $query->orWhere('id', $tokenOrId);
        }

        return $query->first();
    }

    public function isAccessible(?FileShare $share): bool
    {
        if (! $share || ! $share->file || $share->revoked_at !== null) {
            return false;
        }
        if (! $share->expires_at) {
            return true;
        }

        return Carbon::parse($share->expires_at)->isFuture();
    }

    public function allowsDownload(?FileShare $share): bool
    {
        if (! $this->isAccessible($share)) {
            return false;
        }

        return in_array(strtolower((string) $share->role), ['download', 'editor'], true);
    }

    public function resolveFolderShare(string $tokenOrId): ?\App\Models\FolderShare
    {
        $query = \App\Models\FolderShare::with(['folder'])
            ->where('token', $tokenOrId);
        if (\Illuminate\Support\Str::isUuid($tokenOrId)) {
            $query->orWhere('id', $tokenOrId);
        }
        return $query->first();
    }

    public function isFolderShareAccessible(?\App\Models\FolderShare $share): bool
    {
        if (! $share || ! $share->folder || $share->revoked_at !== null) {
            return false;
        }
        if (! $share->expires_at) {
            return true;
        }
        return \Carbon\Carbon::parse($share->expires_at)->isFuture();
    }

    public function createOrUpdateFolderPublicLink(
        \App\Models\Folder $folder,
        string $role = 'Viewer',
        ?\Carbon\Carbon $expiresAt = null,
        ?string $createdBy = null
    ): \App\Models\FolderShare {
        $share = \App\Models\FolderShare::where('folder_id', $folder->id)
            ->where('by_link', true)
            ->whereNull('revoked_at')
            ->first();

        if (! $share) {
            $share = new \App\Models\FolderShare();
            $share->folder_id = $folder->id;
            $share->created_by = $createdBy;
            $share->by_link = true;
            $share->token = $this->generateToken();
        }

        $share->role = $role;
        $share->expires_at = $expiresAt;
        $share->save();
        return $share;
    }

    public function createOrUpdatePublicLink(
        File $file,
        string $role = 'Preview',
        ?Carbon $expiresAt = null,
        ?string $createdBy = null
    ): FileShare {
        $share = FileShare::where('file_id', $file->id)
            ->where('by_link', true)
            ->whereNull('revoked_at')
            ->first();

        if (! $share) {
            $share = new FileShare();
            $share->file_id = $file->id;
            $share->by_link = true;
            $share->token = $this->generateToken();
            $share->created_by = $createdBy;
        } elseif (! $share->token) {
            $share->token = $this->generateToken();
        }

        $share->role = $role;
        $share->expires_at = $expiresAt;
        $share->save();

        return $share;
    }

    public function recordAccess(FileShare $share, AuditService $auditService, string $event = 'share.accessed'): void
    {
        $share->increment('access_count');
        $share->forceFill(['last_accessed_at' => now()])->save();

        $auditService->log("Public share {$event} for " . ($share->file->name ?? $share->file_id), [
            'event_type' => $event,
            'subject' => $share->file,
            'file_id' => $share->file_id,
            'metadata' => [
                'share_id' => $share->id,
                'role' => $share->role,
            ],
        ]);
    }

    public function revoke(FileShare $share): void
    {
        $share->forceFill(['revoked_at' => now()])->save();
    }

    public function generateToken(): string
    {
        return Str::random(48);
    }
}
