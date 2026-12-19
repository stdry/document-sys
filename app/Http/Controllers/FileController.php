<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\File;
use App\Services\AuditService;
use App\Services\DocumentStorageService;
use App\Services\PreviewService;
use App\Services\ShareService;
use ConvertApi\ConvertApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class FileController extends Controller
{
    public function __construct(
        private ShareService $shareService,
        private DocumentStorageService $storageService,
        private PreviewService $previewService,
        private AuditService $auditService
    ) {
    }

    public function index(Request $request)
    {
        //
    }

    public function share_by_link($id)
    {
        $share = $this->shareService->resolveShare((string) $id);
        if (! $this->shareService->isAccessible($share)) {
            return response()->view('error.404', [], 404);
        }

        $this->shareService->recordAccess($share, $this->auditService, 'share.viewed');

        $file = $share->file;
        $canDownload = $this->shareService->allowsDownload($share);
        $previewMeta = $this->previewService->resolvePreview($file);

        return view('share.by_link', compact('share', 'file', 'canDownload', 'previewMeta'));
    }

    public function download($id)
    {
        $share = $this->shareService->resolveShare((string) $id);
        if ($share) {
            if (! $this->shareService->isAccessible($share)) {
                return response()->view('error.404', [], 404);
            }
            if (! $this->shareService->allowsDownload($share)) {
                abort(403, 'This share link is preview-only and does not allow downloads.');
            }

            $file = $share->file;
            $path = $this->storageService->resolveFilePath($file);
            abort_unless($path, 404);

            $this->shareService->recordAccess($share, $this->auditService, 'share.downloaded');

            return response()->download($path, $this->downloadName($file));
        }

        abort_unless(Auth::check(), 403);
        $file = File::with('attachment')->findOrFail($id);
        abort_unless(Gate::allows('download', $file), 403);

        $path = $this->storageService->resolveFilePath($file);
        abort_unless($path, 404);

        $this->auditService->log("Downloaded file: {$file->name}", [
            'event_type' => 'file.downloaded',
            'subject' => $file,
            'file_id' => $file->id,
        ]);

        return response()->download($path, $this->downloadName($file));
    }

    public function downloadVersion($attachmentId)
    {
        abort_unless(Auth::check(), 403);
        $attachment = Attachment::with('has_file')->findOrFail($attachmentId);
        $file = $attachment->has_file;
        abort_unless($file && Gate::allows('download', $file), 403);

        $path = $this->storageService->resolveAttachmentPath($attachment);
        abort_unless($path, 404);

        $this->auditService->log("Downloaded version v{$attachment->version_number} of {$file->name}", [
            'event_type' => 'file.version_downloaded',
            'subject' => $file,
            'file_id' => $file->id,
            'metadata' => ['attachment_id' => $attachment->id, 'version' => $attachment->version_number],
        ]);

        $ext = $attachment->file_type ? '.' . $attachment->file_type : '';
        $name = $attachment->name ? ($attachment->name . $ext) : $this->downloadName($file);

        return response()->download($path, $name);
    }

    public function preview($id)
    {
        $share = $this->shareService->resolveShare((string) $id);
        if ($share) {
            if (! $this->shareService->isAccessible($share)) {
                return response()->view('error.404', [], 404);
            }

            $file = $share->file;
            $preview = $this->previewService->resolvePreview($file);
            if ($preview['path'] && is_file($preview['path'])) {
                $this->shareService->recordAccess($share, $this->auditService, 'share.previewed');
                return response()->file($preview['path'], ['Content-Disposition' => 'inline']);
            }

            if ($this->shareService->allowsDownload($share)) {
                $path = $this->storageService->resolveFilePath($file);
                abort_unless($path, 404);
                return response()->download($path, $this->downloadName($file));
            }

            abort(415, 'Preview is not available for this file type in preview-only mode.');
        }

        abort_unless(Auth::check(), 403);
        $file = File::with('attachment')->findOrFail($id);
        abort_unless(Gate::allows('view', $file), 403);

        return $this->serveAuthenticatedPreview($file);
    }

    public function preview_admin($id)
    {
        abort_unless(Auth::check(), 403);
        $file = File::with('attachment')->findOrFail($id);
        abort_unless(Gate::allows('view', $file), 403);

        return $this->serveAuthenticatedPreview($file);
    }

    private function serveAuthenticatedPreview(File $file)
    {
        $preview = $this->previewService->resolvePreview($file);

        $this->auditService->log("Previewed file: {$file->name}", [
            'event_type' => 'file.previewed',
            'subject' => $file,
            'file_id' => $file->id,
        ]);

        if ($preview['path'] && is_file($preview['path'])) {
            return response()->file($preview['path'], ['Content-Disposition' => 'inline']);
        }

        if ($preview['fallback_download'] && Gate::allows('download', $file)) {
            $path = $this->storageService->resolveFilePath($file);
            abort_unless($path, 404);
            return response()->download($path, $this->downloadName($file));
        }

        abort(404);
    }

    public function convertJPG($id)
    {
        abort_unless(Auth::check() && Auth::user()->can('files.manage'), 403);
        $file = File::with('attachment')->findOrFail($id);
        abort_unless(Gate::allows('update', $file), 403);
        $attachment = $file->attachment;
        abort_unless($attachment, 404);

        $source = $this->storageService->resolveAttachmentPath($attachment);
        abort_unless($source, 404);

        $secret = config('services.convertapi.secret');
        if (! $secret) {
            return back()->with('error', 'ConvertAPI secret is not configured.');
        }

        ConvertApi::setApiCredentials($secret);
        $result = ConvertApi::convert(
            'jpg',
            ['File' => $source],
            $attachment->file_type
        );
        $outputDir = storage_path('app/public/' . trim((string) $attachment->path, '/') . '/jpg');
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }
        $result->saveFiles($outputDir);

        return back()->with('message', 'File converted successfully.');
    }

    public function tmp_preview($file)
    {
        abort_unless(Auth::check(), 403);
        $safe = basename($file);
        $path = storage_path('app/livewire-tmp/' . $safe);
        abort_unless(is_file($path), 404);
        return response()->file($path);
    }

    public function file_preview($id)
    {
        abort_unless(Auth::check(), 403);
        $file = File::with('attachment')->findOrFail($id);
        abort_unless(Gate::allows('view', $file), 403);

        return $this->serveAuthenticatedPreview($file);
    }

    public function file_edit_airslate($id)
    {
        abort_unless(Auth::check(), 403);
        $file = File::with('attachment')->findOrFail($id);
        abort_unless(Gate::allows('update', $file), 403);

        $path = $this->storageService->resolveFilePath($file);
        abort_unless($path, 404);
        return response()->file($path);
    }

    public function create() {}
    public function store(Request $request) {}
    public function show(string $id) {}
    public function edit(string $id) {}
    public function update(Request $request, string $id) {}
    public function destroy(string $id) {}

    private function downloadName(File $file): string
    {
        $attachment = $file->attachment;
        if ($attachment && $attachment->name && $attachment->file_type) {
            $name = $attachment->name;
            $ext = $attachment->file_type;
            return str_ends_with(strtolower($name), '.' . strtolower($ext)) ? $name : ($name . '.' . $ext);
        }

        return $file->name ?: 'download';
    }
}
