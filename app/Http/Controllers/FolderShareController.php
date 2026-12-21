<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\DocumentStorageService;
use App\Services\PermissionService;
use App\Services\ShareService;
use Illuminate\Support\Facades\Auth;
use ZipArchive;
use App\Models\File;

class FolderShareController extends Controller
{
    public function show(string $id, ShareService $shareService)
    {
        $share = $shareService->resolveFolderShare($id);
        if (! $shareService->isFolderShareAccessible($share)) {
            return response()->view('error.404', [], 404);
        }

        $share->forceFill([
            'access_count' => (int) $share->access_count + 1,
            'last_accessed_at' => now(),
        ])->save();

        $folder = $share->folder;
        $files = File::with('attachment')->where('folder_id', $folder->id)->orderBy('name')->get();

        return view('share.folder', [
            'share' => $share,
            'folder' => $folder,
            'files' => $files,
        ]);
    }

    public function download(string $id, ShareService $shareService, DocumentStorageService $storage, AuditService $audit)
    {
        $share = $shareService->resolveFolderShare($id);
        if (! $shareService->isFolderShareAccessible($share)) {
            return response()->view('error.404', [], 404);
        }
        $role = strtolower((string) $share->role);
        if (! in_array($role, ['download', 'editor', 'viewer'], true)) {
            abort(403, 'This share link does not allow downloads.');
        }

        $folder = $share->folder;
        $files = File::with('attachment')->where('folder_id', $folder->id)->get();
        if ($files->isEmpty()) abort(404, 'No files in this folder.');

        $zipDir = storage_path('app/tmp');
        if (! is_dir($zipDir)) mkdir($zipDir, 0755, true);
        $safeName = preg_replace('/[^A-Za-z0-9_\-]+/', '_', (string) $folder->name) ?: 'folder';
        $zipPath = $zipDir . '/share-folder-' . now()->format('YmdHis') . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Failed to create ZIP.');
        }
        $added = 0;
        foreach ($files as $file) {
            $path = $storage->resolveFilePath($file);
            if ($path && is_file($path)) {
                $zip->addFile($path, $file->name);
                $added++;
            }
        }
        $zip->close();
        if ($added === 0) { @unlink($zipPath); abort(404, 'No downloadable files.'); }

        $audit->log("Downloaded shared folder {$folder->name} as ZIP ({$added} files)", [
            'event_type' => 'share.folder_downloaded',
            'folder_id' => $folder->id,
            'metadata' => ['share_id' => $share->id],
        ]);

        return response()->download($zipPath, $safeName . '.zip')->deleteFileAfterSend(true);
    }
}
