<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentStorageService
{
    public function storeUploadedFile(
        File $file,
        UploadedFile $upload,
        ?string $actorId = null,
        ?string $notes = null
    ): Attachment {
        $originalName = $upload->getClientOriginalName();
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $safeBase = Str::limit(Str::slug($baseName) ?: 'file', 100, '');
        $ext = strtolower((string) $upload->getClientOriginalExtension());
        $storedName = $safeBase . '-' . Str::lower(Str::random(8)) . ($ext ? '.' . $ext : '');
        $dir = 'uploads/' . $file->id;

        Storage::disk('public')->putFileAs($dir, $upload, $storedName);

        $realPath = $upload->getRealPath();
        $checksum = ($realPath && is_file($realPath)) ? hash_file('sha256', $realPath) : null;
        $nextVersion = ((int) $file->attachments()->max('version_number')) + 1;

        $file->attachments()->update(['is_current' => false]);

        $attachment = $file->attachments()->create([
            'name' => $baseName,
            'file' => '/' . $dir . '/' . $storedName,
            'file_type' => $ext,
            'file_size' => $upload->getSize(),
            'version_number' => $nextVersion,
            'checksum' => $checksum,
            'notes' => $notes,
            'is_current' => true,
            'path' => '/' . $dir . '/',
            'created_by' => $actorId,
            'user_id' => $actorId,
        ]);

        $file->forceFill(['current_attachment_id' => $attachment->id])->save();

        return $attachment;
    }

    public function restoreVersion(File $file, Attachment $attachment): Attachment
    {
        $file->attachments()->update(['is_current' => false]);
        Attachment::where('id', $attachment->id)->update([
            'is_current' => true,
            'updated_at' => now(),
        ]);

        $file->forceFill(['current_attachment_id' => $attachment->id])->save();

        return $attachment->fresh();
    }

    public function copyAttachmentToFile(Attachment $source, File $target, ?string $actorId = null): ?Attachment
    {
        $sourcePath = $this->resolveAttachmentPath($source);
        if (! $sourcePath || ! is_file($sourcePath)) {
            return null;
        }

        $ext = strtolower((string) $source->file_type);
        $safeBase = Str::limit(Str::slug((string) $source->name) ?: 'file', 100, '');
        $storedName = $safeBase . '-' . Str::lower(Str::random(8)) . ($ext ? '.' . $ext : '');
        $dir = 'uploads/' . $target->id;

        Storage::disk('public')->put($dir . '/' . $storedName, file_get_contents($sourcePath));

        $attachment = $target->attachments()->create([
            'name' => $source->name,
            'file' => '/' . $dir . '/' . $storedName,
            'file_type' => $ext,
            'file_size' => $source->file_size,
            'version_number' => 1,
            'checksum' => $source->checksum ?? hash_file('sha256', $sourcePath),
            'notes' => 'Duplicated from attachment ' . $source->id,
            'is_current' => true,
            'path' => '/' . $dir . '/',
            'created_by' => $actorId,
            'user_id' => $actorId,
        ]);

        $target->forceFill(['current_attachment_id' => $attachment->id])->save();

        return $attachment;
    }

    public function resolveAttachmentPath(?Attachment $attachment): ?string
    {
        if (! $attachment) {
            return null;
        }
        $file = ltrim((string) $attachment->file, '/');
        $candidates = [
            Storage::disk('public')->path($file),
            storage_path('app/public/' . $file),
            storage_path('app/' . $file),
        ];
        $base = basename($file);
        $dir = trim((string) $attachment->path, '/');
        if ($dir !== '') {
            $candidates[] = Storage::disk('public')->path($dir . '/' . $base);
            $candidates[] = storage_path('app/public/' . $dir . '/' . $base);
        }
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    public function resolveFilePath(?File $file): ?string
    {
        if (! $file) {
            return null;
        }
        $file->loadMissing('attachment');
        $attachment = $file->attachment;
        $path = $this->resolveAttachmentPath($attachment);
        if ($path) {
            return $path;
        }
        $legacy = storage_path('app/public/uploads/' . $file->id . '/' . $file->name);
        return is_file($legacy) ? $legacy : null;
    }
}
