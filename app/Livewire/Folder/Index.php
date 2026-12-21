<?php

namespace App\Livewire\Folder;

use App\Mail\ShareFile;
use App\Models\File;
use App\Models\FileShare;
use App\Models\Folder;
use App\Models\UserGroup;
use App\Services\AuditService;
use App\Services\DocumentStorageService;
use App\Services\PermissionService;
use App\Services\ShareService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\Rule;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use ZipArchive;

class Index extends Component
{
    use WithFileUploads, LivewireAlert;

    #[Url]
    public $uuid;

    public $query;
    public $countSize, $countData, $limit, $latestUpdate, $obj;
    public $itemSelected = [], $countSelected, $sortSelected, $selected_folder_id, $selected_file_id;
    public $tags = [];
    public $folders = [], $folder, $ancestors;
    public $files = [], $delete_id;
    public $open_form_upload, $upload_files = [], $uploaded_files = [];

    // F3 UX state: view mode, sorting, pagination, rename/move modals
    public string $viewMode = 'list';
    public string $sortBy = 'created_at';
    public string $sortDir = 'asc';
    public string $filterStatus = '';
    public string $filterType = '';
    public int $perPage = 25;
    public ?string $renameTargetId = null;
    public string $renameTargetType = 'file';
    public string $renameValue = '';
    public ?string $moveTargetFolderId = null;
    public $availableFolders = [];

    public $user_groups, $approval_group, $resolution_status, $approval_resolution, $approval_invited_emails;
    public $retention_status = 'Active', $retention_date_end, $retention_action = 'Move to Recycle Bin';

    // Share modal state
    public ?string $share_file_id = null;
    public string $share_file_name = '';
    public string $share_invited_emails = '';
    public string $share_by_email_role = 'Preview';
    public ?string $share_by_email_expires_at = null;
    public bool $share_by_link = false;
    public ?string $share_by_link_id = null;
    public ?string $share_by_link_token = null;
    public string $share_by_link_role = 'Preview';
    public ?string $share_by_link_expires_at = null;

    public $folder_name, $curent_link;

    protected $listeners = ['cancelDelete', 'confirmFileDelete'];

    public function mount()
    {
        abort_unless(Auth::check() && Auth::user()->can('files.view'), 403);
        $this->curent_link = Request::url() . ($this->uuid ? '?uuid=' . $this->uuid : '');

        if ($this->uuid) {
            $this->folder = Folder::findOrFail($this->uuid);
            abort_unless(Gate::allows('view', $this->folder), 403);
            $this->ancestors = $this->folder->joinAncestors()->reverse();
        } else {
            $this->folder = null;
            $this->ancestors = collect();
        }

        $this->user_groups = UserGroup::get();
        $this->availableFolders = app(PermissionService::class)
            ->filterVisibleFolders(Folder::orderBy('name'), Auth::user())
            ->get();

        $this->loadItems();
    }

    public function updatedQuery(): void
    {
        $this->loadItems();
    }

    public function loadItems(): void
    {
        $permissions = app(PermissionService::class);
        $user = Auth::user();

        $allowedSorts = ['name', 'created_at', 'updated_at'];
        $sortCol = in_array($this->sortBy, $allowedSorts, true) ? $this->sortBy : 'created_at';
        $sortDir = $this->sortDir === 'desc' ? 'desc' : 'asc';

        $searchTerm = mb_strtolower(trim((string) $this->query));

        $foldersQuery = Folder::where('parent_id', $this->uuid)->orderBy($sortCol, $sortDir);
        if ($searchTerm !== '') {
            $foldersQuery->whereRaw('LOWER(name) LIKE ?', ['%' . $searchTerm . '%']);
        }
        $this->folders = $permissions->filterVisibleFolders($foldersQuery, $user)->get();

        $last = $this->folders->sortByDesc('updated_at')->first();
        $this->latestUpdate = 'Update on ' . Carbon::parse($last->updated_at ?? null)->format('F d, Y . H:i A');

        $filesQuery = File::with('attachment')->where('folder_id', $this->uuid)->orderBy($sortCol, $sortDir);
        if ($searchTerm !== '') {
            $filesQuery->whereRaw('LOWER(name) LIKE ?', ['%' . $searchTerm . '%']);
        }
        if ($this->filterStatus !== '') {
            $filesQuery->where('status', $this->filterStatus);
        }
        if ($this->filterType !== '') {
            $ext = strtolower($this->filterType);
            $filesQuery->whereHas('attachment', fn ($aq) => $aq->where('file_type', $ext));
        }
        $this->files = $permissions->filterVisibleFiles($filesQuery, $user)->get();

        $this->countSize = bytesToHuman($this->files->sum('attachment.file_size'));
        $this->countData = $this->folders->count() + $this->files->count();
        $this->limit = $this->countData ?: 0;
    }

    public function resetFilters(): void
    {
        $this->filterStatus = '';
        $this->filterType = '';
        $this->loadItems();
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['list', 'grid'], true) ? $mode : 'list';
    }

    public function setSort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = 'asc';
        }
        $this->loadItems();
    }

    public function setModalFolderId(string $id): void
    {
        $this->selected_folder_id = $id;
        $this->obj = 'folder';
    }

    public function setModalFileId(string $id): void
    {
        $this->selected_file_id = $id;
        $this->obj = 'file';
    }

    public function openShareModal(string $fileId): void
    {
        $file = File::findOrFail($fileId);
        abort_unless(Gate::allows('share', $file), 403);

        $this->share_file_id = (string) $file->id;
        $this->share_file_name = (string) $file->name;
        $this->share_invited_emails = '';
        $this->share_by_email_role = 'Preview';
        $this->share_by_email_expires_at = null;

        $existing = FileShare::where('file_id', $file->id)
            ->where('by_link', true)
            ->whereNull('revoked_at')
            ->first();

        if ($existing) {
            $this->share_by_link = true;
            $this->share_by_link_id = (string) $existing->id;
            $this->share_by_link_token = (string) ($existing->token ?: $existing->id);
            $this->share_by_link_role = (string) ($existing->role ?: 'Preview');
            $this->share_by_link_expires_at = $existing->expires_at?->format('Y-m-d\TH:i');
        } else {
            $this->share_by_link = false;
            $this->share_by_link_id = null;
            $this->share_by_link_token = null;
            $this->share_by_link_role = 'Preview';
            $this->share_by_link_expires_at = null;
        }
    }

    public function updatedShareByLink(): void
    {
        if (! $this->share_file_id) {
            return;
        }

        $file = File::findOrFail($this->share_file_id);
        abort_unless(Gate::allows('share', $file), 403);
        $shareService = app(ShareService::class);

        if ($this->share_by_link) {
            $expiresAt = $this->share_by_link_expires_at ? Carbon::parse($this->share_by_link_expires_at) : null;
            $share = $shareService->createOrUpdatePublicLink(
                $file,
                $this->share_by_link_role ?: 'Preview',
                $expiresAt,
                (string) Auth::id()
            );
            $this->share_by_link_id = (string) $share->id;
            $this->share_by_link_token = (string) $share->token;

            app(AuditService::class)->log("Created/updated public share link for {$file->name}", [
                'event_type' => 'share.link_updated',
                'subject' => $file,
                'file_id' => $file->id,
            ]);
        } elseif ($this->share_by_link_id) {
            $share = FileShare::find($this->share_by_link_id);
            if ($share) {
                $shareService->revoke($share);
            }
            $this->share_by_link_id = null;
            $this->share_by_link_token = null;
        }
    }

    public function updatedShareByLinkRole(): void
    {
        if ($this->share_by_link) {
            $this->updatedShareByLink();
        }
    }

    public function updatedShareByLinkExpiresAt(): void
    {
        if ($this->share_by_link) {
            $this->updatedShareByLink();
        }
    }

    public function shareByEmail(): void
    {
        if (! $this->share_file_id) {
            return;
        }

        $file = File::findOrFail($this->share_file_id);
        abort_unless(Gate::allows('share', $file), 403);

        $this->validate([
            'share_invited_emails' => 'required|string|min:5',
            'share_by_email_role' => 'required|in:Preview,Download,Viewer,Editor',
        ]);

        $emails = array_filter(array_map('trim', explode(',', $this->share_invited_emails)));
        $shareService = app(ShareService::class);
        $sent = 0;

        foreach ($emails as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $share = FileShare::create([
                'token' => $shareService->generateToken(),
                'file_id' => $file->id,
                'created_by' => Auth::id(),
                'by_link' => false,
                'email' => strtolower($email),
                'role' => $this->share_by_email_role,
                'expires_at' => $this->share_by_email_expires_at ? Carbon::parse($this->share_by_email_expires_at) : null,
            ]);

            $shareKey = $share->token ?: $share->id;
            Mail::to($email)->send(new ShareFile([
                'subject' => 'Share Document: ' . $file->name,
                'title' => 'Share Document',
                'body' => 'A document has been shared with you.',
                'document_name' => $file->name,
                'file_name' => $file->name,
                'share_id' => $shareKey,
                'role' => $share->role,
                'link' => route('public.share.files', $shareKey),
            ]));

            app(AuditService::class)->log("Shared {$file->name} to {$email} as {$share->role}", [
                'event_type' => 'share.created',
                'subject' => $file,
                'file_id' => $file->id,
            ]);
            $sent++;
        }

        if ($sent === 0) {
            $this->addError('share_invited_emails', 'Please enter at least one valid email address.');
            return;
        }

        $this->share_invited_emails = '';
        session()->flash('success', "File shared to {$sent} email(s).");
    }

    public function updateUploadFiles($val)
    {
        $this->open_form_upload = $val;
    }

    public function updatedUploadFiles()
    {
        if ($this->folder) {
            abort_unless(Gate::allows('create', [Folder::class, $this->folder]) || Auth::user()->can('files.upload') || Auth::user()->can('files.manage'), 403);
        } else {
            abort_unless(Auth::user()->can('files.upload') || Auth::user()->can('files.manage'), 403);
        }

        $this->validate([
            'upload_files.*' => 'file|max:51200|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,jpg,jpeg,png,gif,webp,zip',
        ]);

        $storage = app(DocumentStorageService::class);
        $audit = app(AuditService::class);

        DB::beginTransaction();
        try {
            foreach ($this->upload_files as $file) {
                $originalName = $file->getClientOriginalName();
                $name = pathinfo($originalName, PATHINFO_FILENAME);
                $fileExt = strtolower((string) $file->getClientOriginalExtension());

                $newFile = new File();
                $newFile->name = $name . ($fileExt ? '.' . $fileExt : '');
                $newFile->folder_id = $this->uuid;
                $newFile->status = 'PENDING';
                $newFile->lock_status = null;
                $newFile->created_by = Auth::id();
                $newFile->save();

                $storage->storeUploadedFile($newFile, $file, (string) Auth::id(), 'Initial upload');

                \App\Jobs\IndexDocumentOcrJob::dispatch((string) $newFile->id);
                app(\App\Services\WorkflowService::class)->triggerForFolder($newFile, Auth::user());

                $audit->log("Uploaded {$newFile->name} to " . ($this->folder->name ?? 'root'), [
                    'event_type' => 'file.uploaded',
                    'subject' => $newFile,
                    'file_id' => $newFile->id,
                    'folder_id' => $this->uuid,
                ]);

                $this->uploaded_files[] = $newFile;
            }
            DB::commit();
            $this->upload_files = [];
            $this->open_form_upload = 'No';
            $this->loadItems();
            session()->flash('success', 'Files uploaded successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            session()->flash('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    public function duplicateFile()
    {
        $source = File::with('attachment')->findOrFail($this->selected_file_id);
        abort_unless(Gate::allows('view', $source) && (Auth::user()->can('files.upload') || Auth::user()->can('files.manage')), 403);

        DB::beginTransaction();
        try {
            $newFile = $source->replicate();
            $newFile->name = 'Copy of ' . $source->name;
            $newFile->folder_id = $this->selected_folder_id ?: $source->folder_id;
            $newFile->created_by = Auth::id();
            $newFile->current_attachment_id = null;
            $newFile->save();

            if ($source->attachment) {
                app(DocumentStorageService::class)->copyAttachmentToFile($source->attachment, $newFile, (string) Auth::id());
            }

            app(AuditService::class)->log("Duplicated file {$source->name} to {$newFile->name}", [
                'event_type' => 'file.duplicated',
                'subject' => $newFile,
                'file_id' => $newFile->id,
            ]);

            DB::commit();

            session()->flash('success', 'File duplicated successfully.');
            $this->redirect(route('file.index', ['uuid' => $newFile->id]), navigate: false);
        } catch (\Throwable $th) {
            DB::rollBack();
            session()->flash('error', $th->getMessage());
        }
    }

    public function startRename(string $type, string $id): void
    {
        $this->renameTargetType = $type;
        $this->renameTargetId = $id;
        if ($type === 'folder') {
            $folder = Folder::findOrFail($id);
            abort_unless(Gate::allows('update', $folder), 403);
            $this->renameValue = (string) $folder->name;
        } else {
            $file = File::findOrFail($id);
            abort_unless(Gate::allows('update', $file), 403);
            $this->renameValue = (string) $file->name;
        }
    }

    public function saveRename(): void
    {
        $this->validate([
            'renameValue' => 'required|string|max:255',
        ]);

        $newName = trim($this->renameValue);

        if ($this->renameTargetType === 'folder') {
            $folder = Folder::findOrFail($this->renameTargetId);
            abort_unless(Gate::allows('update', $folder), 403);

            $duplicate = Folder::where('parent_id', $folder->parent_id)
                ->where('name', $newName)
                ->where('id', '!=', $folder->id)
                ->exists();
            if ($duplicate) {
                $this->addError('renameValue', 'Folder name already exists in this parent folder.');
                return;
            }

            $oldName = $folder->name;
            $folder->update(['name' => $newName]);

            app(AuditService::class)->log("Renamed folder {$oldName} to {$newName}", [
                'event_type' => 'folder.renamed',
                'subject' => $folder,
                'folder_id' => $folder->id,
            ]);
        } else {
            $file = File::findOrFail($this->renameTargetId);
            abort_unless(Gate::allows('update', $file), 403);
            $oldName = $file->name;
            $file->update(['name' => $newName]);

            app(AuditService::class)->log("Renamed file {$oldName} to {$newName}", [
                'event_type' => 'file.renamed',
                'subject' => $file,
                'file_id' => $file->id,
            ]);
        }

        $this->reset(['renameTargetId', 'renameValue']);
        $this->loadItems();
        session()->flash('success', 'Renamed successfully.');
    }

    public function moveFile(string $fileId, ?string $targetFolderId): void
    {
        $targetFolderId = $targetFolderId ?: null;
        $file = File::findOrFail($fileId);
        abort_unless(Gate::allows('update', $file), 403);

        if ($targetFolderId) {
            $target = Folder::findOrFail($targetFolderId);
            abort_unless(Gate::allows('view', $target), 403);
        }

        $file->update(['folder_id' => $targetFolderId]);
        app(AuditService::class)->log("Moved file {$file->name}", [
            'event_type' => 'file.moved',
            'subject' => $file,
            'file_id' => $file->id,
            'folder_id' => $targetFolderId,
        ]);

        $this->loadItems();
        session()->flash('success', 'File moved successfully.');
    }

    public function moveFolder(string $folderId, ?string $targetParentId): void
    {
        $folder = Folder::findOrFail($folderId);
        abort_unless(Gate::allows('update', $folder), 403);

        if ($targetParentId === $folderId) {
            session()->flash('error', 'Cannot move a folder into itself.');
            return;
        }

        if ($targetParentId) {
            $target = Folder::findOrFail($targetParentId);
            abort_unless(Gate::allows('view', $target), 403);

            // Prevent cycle: walk ancestors of target
            $cursor = $target;
            while ($cursor) {
                if ((string) $cursor->id === (string) $folderId) {
                    session()->flash('error', 'Cannot move a folder into its own descendant.');
                    return;
                }
                $cursor = $cursor->parent_id ? Folder::find($cursor->parent_id) : null;
            }
        }

        $folder->update(['parent_id' => $targetParentId]);
        app(AuditService::class)->log("Moved folder {$folder->name}", [
            'event_type' => 'folder.moved',
            'subject' => $folder,
            'folder_id' => $folder->id,
        ]);

        $this->loadItems();
        session()->flash('success', 'Folder moved successfully.');
    }

    public function bulkDelete(): void
    {
        if (empty($this->itemSelected)) {
            return;
        }

        $audit = app(AuditService::class);
        DB::beginTransaction();
        try {
            foreach ($this->itemSelected as $id) {
                if ($folder = Folder::find($id)) {
                    abort_unless(Gate::allows('delete', $folder), 403);
                    $folder->delete();
                    $audit->log("Moved folder {$folder->name} to recycle bin", [
                        'event_type' => 'folder.deleted',
                        'subject' => $folder,
                        'folder_id' => $folder->id,
                    ]);
                } elseif ($file = File::find($id)) {
                    abort_unless(Gate::allows('delete', $file), 403);
                    $file->delete();
                    $audit->log("Moved file {$file->name} to recycle bin", [
                        'event_type' => 'file.deleted',
                        'subject' => $file,
                        'file_id' => $file->id,
                    ]);
                }
            }
            DB::commit();
            $this->itemSelected = [];
            $this->loadItems();
            session()->flash('success', 'Selected items moved to recycle bin.');
        } catch (\Throwable $e) {
            DB::rollBack();
            session()->flash('error', $e->getMessage());
        }
    }

    public function bulkMove(): void
    {
        if (empty($this->itemSelected)) {
            session()->flash('warning', 'Select at least one file or folder first.');
            return;
        }

        $targetId = $this->moveTargetFolderId ?: null;
        $moved = 0;

        foreach ($this->itemSelected as $id) {
            if (Folder::where('id', $id)->exists()) {
                $this->moveFolder((string) $id, $targetId);
                $moved++;
            } elseif (File::where('id', $id)->exists()) {
                $this->moveFile((string) $id, $targetId);
                $moved++;
            }
        }

        $this->itemSelected = [];
        $this->moveTargetFolderId = null;
        $this->loadItems();

        if ($moved > 0) {
            session()->flash('success', "{$moved} item(s) moved successfully.");
        }
    }

    public function bulkDownloadZip()
    {
        if (empty($this->itemSelected)) {
            session()->flash('warning', 'Select at least one file to download.');
            return null;
        }

        $storage = app(DocumentStorageService::class);
        $files = File::with('attachment')->whereIn('id', $this->itemSelected)->get();
        if ($files->isEmpty()) {
            session()->flash('warning', 'No files selected for ZIP download.');
            return null;
        }

        $zipDir = storage_path('app/tmp');
        if (! is_dir($zipDir)) {
            mkdir($zipDir, 0755, true);
        }
        $zipPath = $zipDir . '/docsys-export-' . now()->format('YmdHis') . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            session()->flash('error', 'Failed to create ZIP archive.');
            return null;
        }

        $added = 0;
        foreach ($files as $file) {
            if (! Gate::allows('download', $file)) {
                continue;
            }
            $path = $storage->resolveFilePath($file);
            if ($path && is_file($path)) {
                $zip->addFile($path, $file->name);
                $added++;
            }
        }
        $zip->close();

        if ($added === 0) {
            @unlink($zipPath);
            session()->flash('error', 'No downloadable files found in selection.');
            return null;
        }

        app(AuditService::class)->log("Bulk downloaded {$added} file(s) as ZIP", [
            'event_type' => 'file.bulk_downloaded',
            'folder_id' => $this->uuid,
        ]);

        return response()->download($zipPath, 'docsys-files.zip')->deleteFileAfterSend(true);
    }

    public function retention_store()
    {
        try {
            $this->validate([
                'retention_date_end' => 'required',
            ]);

            $retention_date_end = Carbon::parse($this->retention_date_end);

            DB::beginTransaction();
            if ($this->retention_status == 'Active') {
                if ($this->obj == 'folder') {
                    $folder = Folder::findOrFail($this->selected_folder_id);
                    abort_unless(Gate::allows('update', $folder), 403);
                    $folder->active_until = $retention_date_end;
                    $folder->save();

                    $folder->activities()->create([
                        'activity' => "Set retention conditions to: $this->retention_action at " . $retention_date_end->format('d m Y, h:i:s'),
                        'created_by' => Auth::id(),
                        'folder_id' => $this->selected_folder_id,
                    ]);
                } else {
                    $file = File::findOrFail($this->selected_file_id);
                    abort_unless(Gate::allows('update', $file), 403);
                    $file->active_until = $retention_date_end;
                    $file->save();

                    $file->activities()->create([
                        'activity' => "Set retention conditions to: $this->retention_action at " . $retention_date_end->format('d m Y, h:i:s'),
                        'created_by' => Auth::id(),
                        'file_id' => $this->selected_file_id,
                    ]);
                }
            }
            DB::commit();

            session()->flash('success', 'Retention updated!');
            $this->redirect($this->curent_link, navigate: false);
        } catch (\Throwable $th) {
            DB::rollBack();
            session()->flash('error', $th->getMessage());
        }
    }

    public function store()
    {
        abort_unless(Gate::allows('create', [Folder::class, $this->folder]), 403);

        try {
            $this->validate([
                'folder_name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('folders', 'name')->where(
                        fn ($q) => $q->where('parent_id', $this->uuid)->whereNull('deleted_at')
                    ),
                ],
            ]);

            DB::beginTransaction();

            $child = new Folder();
            $child->name = trim((string) $this->folder_name);
            if ($this->folder) {
                $child->parent()->associate($this->folder);
            }
            $child->status = 1;
            $child->created_by = Auth::id();
            $child->save();

            app(AuditService::class)->log("Created folder: {$child->name}", [
                'event_type' => 'folder.created',
                'subject' => $child,
                'folder_id' => $child->id,
            ]);

            DB::commit();

            session()->flash('success', 'Folder created successfully.');
            $this->redirect($this->curent_link, navigate: false);
        } catch (\Throwable $th) {
            DB::rollBack();
            session()->flash('error', $th->getMessage());
        }
    }

    public function delete()
    {
        $this->bulkDelete();
    }

    public function destroy_file($id, $permanent = false)
    {
        DB::beginTransaction();
        try {
            $file = File::withTrashed()->findOrFail($id);
            abort_unless(Gate::allows('delete', $file), 403);

            if ($permanent) {
                app(AuditService::class)->log("Permanently deleted file: {$file->name}", [
                    'event_type' => 'file.force_deleted',
                    'subject' => $file,
                    'file_id' => $file->id,
                ]);
                foreach ($file->attachments as $attachment) {
                    $attachment->forceDelete();
                }
                $file->forceDelete();
            } else {
                $file->delete();
                app(AuditService::class)->log("Deleted file: {$file->name}", [
                    'event_type' => 'file.deleted',
                    'subject' => $file,
                    'file_id' => $file->id,
                ]);
            }
            DB::commit();
            session()->flash('success', $permanent ? 'File permanently deleted.' : 'File moved to recycle bin.');
            $this->redirect(route('recycle-bin'), navigate: false);
        } catch (\Throwable $e) {
            DB::rollBack();
            session()->flash('error', $e->getMessage());
        }
    }

    public function del_file($id)
    {
        $file = File::withTrashed()->findOrFail($id);
        abort_unless(Gate::allows('delete', $file), 403);
        $this->delete_id = $id;

        $this->alert('question', '', [
            'title' => 'Anda yakin akan menghapus file ini ?',
            'text' => $file->name,
            'showConfirmButton' => true,
            'confirmButtonText' => 'Ya, Hapus',
            'showCancelButton' => true,
            'onConfirmed' => 'confirmFileDelete',
            'onDismissed' => 'cancelDelete',
            'cancelButtonText' => 'Tidak, Batalkan',
            'position' => 'center',
            'toast' => false,
            'timer' => null,
        ]);
    }

    public function confirmFileDelete()
    {
        DB::beginTransaction();
        $file = File::withTrashed()->findOrFail($this->delete_id);
        abort_unless(Gate::allows('delete', $file), 403);
        $file->delete();
        app(AuditService::class)->log("Deleted file: {$file->name}", [
            'event_type' => 'file.deleted',
            'subject' => $file,
            'file_id' => $file->id,
        ]);

        DB::commit();

        session()->flash('success', 'File berhasil dihapus.');
        $this->redirect($this->curent_link, navigate: false);
    }

    public function cancelDelete()
    {
        $this->reset(['delete_id']);
        $this->redirect($this->curent_link, navigate: false);
    }

    public function render()
    {
        return view('livewire.folder.index');
    }
}
