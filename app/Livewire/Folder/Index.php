<?php

namespace App\Livewire\Folder;

use App\Mail\ShareFile;
use App\Models\File;
use App\Models\FileShare;
use App\Models\Folder;
use App\Models\FolderShare;
use App\Models\UserGroup;
use App\Models\FolderMetadata;
use App\Models\Metadata;
use App\Models\DocumentNumberingRule;
use App\Models\RetentionRule;
use App\Models\WorkflowTemplate;
use App\Services\AuditService;
use App\Services\ColumnPreferenceService;
use App\Services\DocumentNumberingService;
use App\Services\DocumentStorageService;
use App\Services\MetadataService;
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

    // Fase 5: Retention rule & Workflow template builder state
    public string $wf_template_name = '';
    public string $wf_type = 'approval';
    public string $wf_assignee_email = '';
    public string $wf_due_days = '3';
    public string $retention_rule_name = '';
    public string $retention_rule_action = 'archive';
    public int $retention_rule_days = 365;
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

    // Fase 3: columns/preferences/metadata/numbering
    public array $enabledColumns = [];
    public array $columnOptions = [];
    public array $visibleColumns = [];
    public array $folderMetadataDefs = [];
    public array $uploadMetadataValues = [];
    public array $availableMetadataDefs = [];
    public array $folderMetaSelection = []; // metadata_id => ['enabled'=>bool,'required'=>bool,'inherit'=>bool]
    public $numbering_prefix = '';
    public $numbering_date_format = 'Y';
    public $numbering_separator = '-';
    public $numbering_padding = 4;
    public $numbering_next_counter = 1;
    public $numbering_is_active = true;
    public ?string $numbering_rule_id = null;
    public int $page = 1;
    public int $totalItems = 0;
    public int $totalPages = 1;

    // Fase 4: folder share
    public ?string $share_folder_id = null;
    public string $share_folder_name = '';
    public string $share_folder_emails = '';
    public string $share_folder_role = 'Viewer';
    public ?string $share_folder_expires_at = null;
    public bool $share_folder_by_link = false;
    public ?string $share_folder_link_id = null;
    public ?string $share_folder_link_token = null;
    public string $share_folder_link_role = 'Viewer';
    public ?string $share_folder_link_expires_at = null;

    // Fase 5: retention rule
    public $retention_name = '';
    public $retention_after_days = 30;
    public $retention_basis = 'updated_at';
    public $retention_is_active = true;
    public ?string $retention_rule_id = null;

    // Fase 5: workflow template builder
    public $workflow_template_name = '';
    public $workflow_template_type = 'approval';
    public $workflow_template_is_active = true;
    public $workflow_template_resolution = 'serial';
    public array $workflow_steps = [];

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

        $this->loadPreferences();
        $this->loadFolderConfig();
        $this->loadItems();
    }

    public function loadPreferences(): void
    {
        $pref = app(ColumnPreferenceService::class)->forFolder($this->uuid);
        $this->viewMode = $pref->view_mode ?: 'list';
        $this->sortBy = $pref->sort['by'] ?? 'name';
        $this->sortDir = $pref->sort['dir'] ?? 'asc';
        $this->perPage = (int) ($pref->per_page ?: 25);
        $this->columnOptions = $pref->columns ?: app(ColumnPreferenceService::class)->defaultColumns();
        $this->enabledColumns = collect($this->columnOptions)
            ->filter(fn($m, $k) => !empty($m['enabled']) || !empty($m['locked']))
            ->keys()->values()->all();
        $this->visibleColumns = app(ColumnPreferenceService::class)->enabledColumns($pref);
    }

    public function savePreferences(): void
    {
        $pref = app(ColumnPreferenceService::class)->forFolder($this->uuid);
        $pref = app(ColumnPreferenceService::class)->save($pref, [
            'enabled_columns' => $this->enabledColumns,
            'view_mode' => $this->viewMode,
            'sort_by' => $this->sortBy,
            'sort_dir' => $this->sortDir,
            'per_page' => $this->perPage,
        ]);
        $this->columnOptions = $pref->columns;
        $this->visibleColumns = app(ColumnPreferenceService::class)->enabledColumns($pref);
        $this->loadItems();
    }

    public function loadFolderConfig(): void
    {
        $defs = app(MetadataService::class)->definitionsFor($this->uuid);
        $this->folderMetadataDefs = $defs->map(fn($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'field_type' => $m->field_type ?: $m->data_type ?: 'text',
            'is_required' => (bool) ($m->getAttribute('is_required_effective') ?? $m->is_required),
            'options' => $m->option_list,
        ])->all();

        // defaults for upload metadata inputs
        foreach ($this->folderMetadataDefs as $def) {
            if (!array_key_exists((string)$def['id'], $this->uploadMetadataValues)) {
                $this->uploadMetadataValues[(string)$def['id']] = '';
            }
        }

        // metadata assignment config (for folder settings modal)
        $this->availableMetadataDefs = Metadata::whereNull('file_id')
            ->orderBy('name')
            ->get()
            ->map(fn($m) => ['id'=>$m->id,'name'=>$m->name,'scope_type'=>$m->scope_type,'field_type'=>$m->field_type ?: $m->data_type])
            ->all();

        $this->folderMetaSelection = [];
        if ($this->uuid) {
            $assigned = FolderMetadata::where('folder_id', $this->uuid)->get()->keyBy('metadata_id');
            foreach ($this->availableMetadataDefs as $m) {
                $a = $assigned->get($m['id']);
                $this->folderMetaSelection[(string)$m['id']] = [
                    'enabled' => (bool) $a,
                    'required' => (bool) ($a->is_required ?? false),
                    'inherit' => (bool) ($a->inherit_to_children ?? true),
                ];
            }

            $rule = DocumentNumberingRule::where('folder_id', $this->uuid)->whereNull('file_type')->first();
            $this->numbering_rule_id = $rule?->id;
            $this->numbering_prefix = $rule->prefix ?? strtoupper(substr((string)($this->folder->name ?? 'DOC'), 0, 3));
            $this->numbering_date_format = $rule->date_format ?? 'Y';
            $this->numbering_separator = $rule->separator ?? '-';
            $this->numbering_padding = (int) ($rule->padding ?? 4);
            $this->numbering_next_counter = (int) ($rule->next_counter ?? 1);
            $this->numbering_is_active = (bool) ($rule->is_active ?? true);

            $ret = RetentionRule::where('folder_id', $this->uuid)->first();
            $this->retention_rule_id = $ret?->id;
            $this->retention_name = $ret->name ?? ('Retention - ' . ($this->folder->name ?? 'Folder'));
            $this->retention_action = $ret->action ?? 'review';
            $this->retention_after_days = (int) ($ret->after_days ?? 30);
            $this->retention_basis = $ret->basis ?? 'updated_at';
            $this->retention_is_active = (bool) ($ret->is_active ?? false);

            $tpl = WorkflowTemplate::where('folder_id', $this->uuid)->where('is_active', true)->latest()->first()
                ?? WorkflowTemplate::where('folder_id', $this->uuid)->latest()->first();
            $this->workflow_template_name = $tpl->name ?? ('Workflow - ' . ($this->folder->name ?? 'Folder'));
            $this->workflow_template_type = $tpl->type ?? 'approval';
            $this->workflow_template_is_active = (bool) ($tpl->is_active ?? false);
            $this->workflow_template_resolution = $tpl->resolution_rule ?? 'serial';
            $this->workflow_steps = is_array($tpl?->steps) ? array_values($tpl->steps) : [];
            if (empty($this->workflow_steps)) {
                $this->workflow_steps = [['step_name' => 'Review', 'action_type' => 'approve', 'assignee_email' => '']];
            }
        }
    }

    public function updatedQuery(): void
    {
        $this->page = 1;
        $this->loadItems();
    }

    public function updatedPerPage(): void
    {
        $this->page = 1;
        $this->savePreferences();
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, min($page, max(1, $this->totalPages)));
        $this->loadItems();
    }

    public function nextPage(): void { $this->gotoPage($this->page + 1); }
    public function previousPage(): void { $this->gotoPage($this->page - 1); }

    public function loadItems(): void
    {
        $permissions = app(PermissionService::class);
        $user = Auth::user();

        $allowedSorts = ['name', 'created_at', 'updated_at', 'document_number', 'due_date'];
        $sortCol = in_array($this->sortBy, $allowedSorts, true) ? $this->sortBy : 'name';
        $sortDir = $this->sortDir === 'desc' ? 'desc' : 'asc';
        $this->perPage = in_array((int)$this->perPage, [25,50,100], true) ? (int)$this->perPage : 25;
        $this->page = max(1, (int)$this->page);

        $searchTerm = mb_strtolower(trim((string) $this->query));

        $foldersQuery = Folder::where('parent_id', $this->uuid);
        if ($searchTerm !== '') {
            $foldersQuery->whereRaw('LOWER(name) LIKE ?', ['%' . $searchTerm . '%']);
        }
        $allFolders = $permissions->filterVisibleFolders($foldersQuery, $user)->get();
        $allFolders = $this->sortCollection($allFolders, $sortCol, $sortDir);

        $filesQuery = File::with(['attachment', 'createdBy', 'metadatas', 'latestWorkflowInstance'])
            ->withCount(['shares as active_shares_count' => function($q){ $q->whereNull('revoked_at')->where(function($qq){ $qq->whereNull('expires_at')->orWhere('expires_at','>',now()); }); }])
            ->where('folder_id', $this->uuid);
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
        $allFiles = $permissions->filterVisibleFiles($filesQuery, $user)->get();
        $allFiles = $this->sortCollection($allFiles, $sortCol, $sortDir);

        $this->totalItems = $allFolders->count() + $allFiles->count();
        $this->totalPages = max(1, (int) ceil($this->totalItems / $this->perPage));
        if ($this->page > $this->totalPages) $this->page = $this->totalPages;
        $offset = ($this->page - 1) * $this->perPage;

        $combined = $allFolders->map(fn($f) => ['type' => 'folder', 'item' => $f])
            ->concat($allFiles->map(fn($f) => ['type' => 'file', 'item' => $f]))
            ->values();
        // Keep folders then files but preserve sort within each group? Folderit shows mixed; we keep mixed but stable by chosen sort.
        $combined = $this->sortCombined($combined, $sortCol, $sortDir);
        $paged = $combined->slice($offset, $this->perPage)->values();

        $this->folders = $paged->where('type', 'folder')->pluck('item')->values();
        $this->files = $paged->where('type', 'file')->pluck('item')->values();

        $last = $allFolders->sortByDesc('updated_at')->first();
        $this->latestUpdate = 'Update on ' . Carbon::parse($last->updated_at ?? null)->format('F d, Y . H:i A');
        $this->countSize = bytesToHuman($allFiles->sum('attachment.file_size'));
        $this->countData = $this->totalItems;
        $this->limit = $this->countData ?: 0;

        $this->visibleColumns = app(ColumnPreferenceService::class)->enabledColumns(app(ColumnPreferenceService::class)->forFolder($this->uuid));
    }

    private function sortCollection($collection, string $col, string $dir)
    {
        $sorted = $collection->sortBy(function ($item) use ($col) {
            return match ($col) {
                'name' => mb_strtolower((string) $item->name),
                'document_number' => (string) ($item->document_number ?? ''),
                'due_date' => $item->due_date ? (string) $item->due_date : '9999-12-31',
                'updated_at' => optional($item->updated_at)->timestamp ?? 0,
                'created_at' => optional($item->created_at)->timestamp ?? 0,
                default => mb_strtolower((string) $item->name),
            };
        }, SORT_NATURAL, $dir === 'desc')->values();
        return $sorted;
    }

    private function sortCombined($rows, string $col, string $dir)
    {
        return $rows->sortBy(function ($row) use ($col) {
            $item = $row['item'];
            return match ($col) {
                'name' => mb_strtolower((string) $item->name),
                'document_number' => (string) ($item->document_number ?? ''),
                'due_date' => $item->due_date ? (string) $item->due_date : '9999-12-31',
                'updated_at' => optional($item->updated_at)->timestamp ?? 0,
                'created_at' => optional($item->created_at)->timestamp ?? 0,
                default => mb_strtolower((string) $item->name),
            };
        }, SORT_NATURAL, $dir === 'desc')->values();
    }

    public function resetFilters(): void
    {
        $this->filterStatus = '';
        $this->filterType = '';
        $this->page = 1;
        $this->loadItems();
    }

    public function applyFilters(): void
    {
        $this->page = 1;
        $this->loadItems();
    }

    public function updatedFilterStatus(): void { $this->page = 1; $this->loadItems(); }
    public function updatedFilterType(): void { $this->page = 1; $this->loadItems(); }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['list', 'grid'], true) ? $mode : 'list';
        $this->savePreferences();
    }

    public function setSort(string $column): void
    {
        $allowed = ['name','created_at','updated_at','document_number','due_date'];
        if (!in_array($column, $allowed, true)) return;
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = 'asc';
        }
        $this->page = 1;
        $this->savePreferences();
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

    public function saveFolderMetadataConfig(): void
    {
        abort_unless($this->folder && Gate::allows('update', $this->folder), 403);

        DB::transaction(function () {
            $keepIds = [];
            $sort = 0;
            foreach ($this->folderMetaSelection as $metaId => $cfg) {
                if (empty($cfg['enabled'])) continue;
                $keepIds[] = (string)$metaId;
                FolderMetadata::updateOrCreate(
                    ['folder_id' => $this->uuid, 'metadata_id' => (int)$metaId],
                    [
                        'is_required' => (bool)($cfg['required'] ?? false),
                        'inherit_to_children' => (bool)($cfg['inherit'] ?? true),
                        'sort_order' => $sort++,
                    ]
                );
            }
            FolderMetadata::where('folder_id', $this->uuid)
                ->when(!empty($keepIds), fn($q) => $q->whereNotIn('metadata_id', $keepIds))
                ->when(empty($keepIds), fn($q) => $q)
                ->delete();
        });

        $this->loadFolderConfig();
        $this->loadItems();
        session()->flash('success', 'Folder metadata configuration saved.');
    }

    public function saveNumberingRule(): void
    {
        abort_unless($this->folder && Gate::allows('update', $this->folder), 403);
        $this->validate([
            'numbering_prefix' => 'nullable|string|max:50',
            'numbering_date_format' => 'nullable|string|max:20',
            'numbering_separator' => 'nullable|string|max:5',
            'numbering_padding' => 'required|integer|min:2|max:10',
            'numbering_next_counter' => 'required|integer|min:1',
        ]);

        $rule = DocumentNumberingRule::updateOrCreate(
            ['folder_id' => $this->uuid, 'file_type' => null],
            [
                'prefix' => $this->numbering_prefix ?: null,
                'date_format' => $this->numbering_date_format ?: null,
                'separator' => $this->numbering_separator ?? '-',
                'padding' => (int)$this->numbering_padding,
                'next_counter' => (int)$this->numbering_next_counter,
                'is_active' => (bool)$this->numbering_is_active,
            ]
        );
        $this->numbering_rule_id = $rule->id;
        session()->flash('success', 'Numbering rule saved.');
    }

    // ---------------- Fase 4: Folder share ----------------
    public function openFolderShareModal(?string $folderId = null): void
    {
        $folderId = $folderId ?: $this->uuid;
        if (! $folderId) return;
        $folder = Folder::findOrFail($folderId);
        abort_unless(Gate::allows('view', $folder), 403);

        $this->share_folder_id = $folder->id;
        $this->share_folder_name = $folder->name;

        $share = FolderShare::where('folder_id', $folder->id)->where('by_link', true)->whereNull('revoked_at')->first();
        $this->share_folder_by_link = (bool) $share;
        $this->share_folder_link_id = $share?->id;
        $this->share_folder_link_token = $share?->token ?: $share?->id;
        $this->share_folder_link_role = $share->role ?? 'Viewer';
        $this->share_folder_link_expires_at = $share?->expires_at?->format('Y-m-d\TH:i');
    }

    public function saveFolderShareLink(): void
    {
        if (! $this->share_folder_id) return;
        $folder = Folder::findOrFail($this->share_folder_id);
        abort_unless(Gate::allows('share', $folder) || Gate::allows('update', $folder), 403);

        $expiresAt = $this->share_folder_link_expires_at ? Carbon::parse($this->share_folder_link_expires_at) : null;
        $share = app(ShareService::class)->createOrUpdateFolderPublicLink($folder, $this->share_folder_link_role, $expiresAt, (string) Auth::id());
        $this->share_folder_by_link = true;
        $this->share_folder_link_id = $share->id;
        $this->share_folder_link_token = $share->token ?: $share->id;
        session()->flash('success', 'Folder share link updated.');
    }

    public function revokeFolderShareLink(): void
    {
        if (! $this->share_folder_link_id) return;
        $share = FolderShare::findOrFail($this->share_folder_link_id);
        $folder = Folder::findOrFail($share->folder_id);
        abort_unless(Gate::allows('share', $folder) || Gate::allows('update', $folder), 403);
        $share->update(['revoked_at' => now()]);
        $this->share_folder_by_link = false;
        $this->share_folder_link_id = null;
        $this->share_folder_link_token = null;
        session()->flash('success', 'Folder share link revoked.');
    }

    public function shareFolderByEmail(): void
    {
        if (! $this->share_folder_id) return;
        $folder = Folder::findOrFail($this->share_folder_id);
        abort_unless(Gate::allows('share', $folder) || Gate::allows('update', $folder), 403);
        $this->validate([
            'share_folder_emails' => 'required|string|min:5',
            'share_folder_role' => 'required|in:Viewer,Editor,Preview,Download',
        ]);
        $emails = array_filter(array_map('trim', explode(',', $this->share_folder_emails)));
        $sent = 0;
        foreach ($emails as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
            FolderShare::create([
                'token' => app(ShareService::class)->generateToken(),
                'folder_id' => $folder->id,
                'created_by' => Auth::id(),
                'by_link' => false,
                'email' => strtolower($email),
                'role' => $this->share_folder_role,
                'expires_at' => $this->share_folder_expires_at ? Carbon::parse($this->share_folder_expires_at) : null,
            ]);
            $sent++;
        }
        $this->share_folder_emails = '';
        session()->flash('success', $sent > 0 ? "Folder shared to {$sent} email(s)." : 'No valid email.');
    }

    // ---------------- Fase 5: Retention ----------------
    public function saveRetentionRule(): void
    {
        abort_unless($this->folder && Gate::allows('update', $this->folder), 403);
        $this->validate([
            'retention_name' => 'nullable|string|max:255',
            'retention_action' => 'required|in:review,archive,delete',
            'retention_after_days' => 'required|integer|min:1|max:36500',
            'retention_basis' => 'required|in:updated_at,created_at,due_date',
        ]);

        $rule = RetentionRule::updateOrCreate(
            ['folder_id' => $this->uuid],
            [
                'scope_type' => 'folder',
                'name' => $this->retention_name ?: ('Retention - ' . $this->folder->name),
                'action' => $this->retention_action,
                'after_days' => (int) $this->retention_after_days,
                'basis' => $this->retention_basis,
                'is_active' => (bool) $this->retention_is_active,
                'created_by' => Auth::id(),
            ]
        );
        $this->retention_rule_id = $rule->id;
        session()->flash('success', 'Retention rule saved.');
    }

    public function runRetentionRuleNow(): void
    {
        abort_unless($this->folder && Gate::allows('update', $this->folder), 403);
        $rule = RetentionRule::where('folder_id', $this->uuid)->first();
        if (! $rule || ! $rule->is_active) {
            session()->flash('warning', 'No active retention rule for this folder.');
            return;
        }
        $count = $this->applyRetentionRule($rule);
        $rule->update(['last_run_at' => now()]);
        session()->flash('success', "Retention executed. Affected files: {$count}.");
        $this->loadItems();
    }

    private function applyRetentionRule(RetentionRule $rule): int
    {
        $basis = in_array($rule->basis, ['updated_at','created_at','due_date'], true) ? $rule->basis : 'updated_at';
        $cutoff = now()->subDays((int) $rule->after_days);
        $q = File::where('folder_id', $rule->folder_id);
        $q->whereNotNull($basis)->where($basis, '<=', $cutoff);
        $files = $q->get();
        $affected = 0;
        foreach ($files as $file) {
            if ($rule->action === 'archive') {
                $file->update(['archived_at' => now()]);
            } elseif ($rule->action === 'delete') {
                $file->delete(); // soft delete -> recycle bin
            } elseif ($rule->action === 'review') {
                $file->update(['status' => 'REVIEW']);
            }
            RetentionLog::create([
                'retention_rule_id' => $rule->id,
                'file_id' => $file->id,
                'folder_id' => $rule->folder_id,
                'action' => $rule->action,
                'status' => 'done',
                'message' => "Applied {$rule->action} by rule {$rule->name}",
                'executed_at' => now(),
            ]);
            $affected++;
        }
        return $affected;
    }

    // ---------------- Fase 5: Workflow template builder ----------------
    public function addWorkflowStep(): void
    {
        $this->workflow_steps[] = ['step_name' => 'Step ' . (count($this->workflow_steps) + 1), 'action_type' => 'approve', 'assignee_email' => ''];
    }

    public function removeWorkflowStep(int $index): void
    {
        unset($this->workflow_steps[$index]);
        $this->workflow_steps = array_values($this->workflow_steps);
        if (empty($this->workflow_steps)) $this->addWorkflowStep();
    }

    public function saveWorkflowTemplate(): void
    {
        abort_unless($this->folder && Gate::allows('update', $this->folder), 403);
        $this->validate([
            'workflow_template_name' => 'required|string|max:255',
            'workflow_template_type' => 'required|in:approval,review,signature',
            'workflow_template_resolution' => 'required|in:serial,parallel',
        ]);

        $steps = [];
        foreach (array_values($this->workflow_steps) as $i => $step) {
            $name = trim((string)($step['step_name'] ?? ''));
            $email = trim((string)($step['assignee_email'] ?? ''));
            if ($name === '' && $email === '') continue;
            $steps[] = [
                'step_name' => $name ?: ('Step ' . ($i + 1)),
                'action_type' => in_array(($step['action_type'] ?? 'approve'), ['approve','review','sign'], true) ? $step['action_type'] : 'approve',
                'assignee_email' => $email ?: null,
            ];
        }
        if (empty($steps)) {
            $this->addError('workflow_steps', 'Add at least one workflow step.');
            return;
        }

        // one active template per folder for now
        if ($this->workflow_template_is_active) {
            WorkflowTemplate::where('folder_id', $this->uuid)->update(['is_active' => false]);
        }

        WorkflowTemplate::updateOrCreate(
            ['folder_id' => $this->uuid, 'name' => $this->workflow_template_name],
            [
                'type' => $this->workflow_template_type,
                'resolution_rule' => $this->workflow_template_resolution,
                'steps' => $steps,
                'is_active' => (bool) $this->workflow_template_is_active,
                'created_by' => Auth::id(),
            ]
        );
        $this->workflow_steps = $steps;
        session()->flash('success', 'Workflow template saved.');
    }

    public function updateUploadFiles($val)
    {
        $this->open_form_upload = $val;
        if ($val === 'Yes') {
            $this->loadFolderConfig();
        }
    }

    public function resetUploadMetadataValues(): void
    {
        foreach ($this->folderMetadataDefs as $def) {
            $this->uploadMetadataValues[(string)$def['id']] = '';
        }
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
        $metadataService = app(MetadataService::class);
        $numbering = app(DocumentNumberingService::class);
        $defs = app(MetadataService::class)->definitionsFor($this->uuid);

        // validate metadata inputs once (applied to each uploaded file)
        $metaRules = [];
        $metaAttrs = [];
        foreach ($defs as $def) {
            $key = 'uploadMetadataValues.' . $def->id;
            $metaRules[$key] = $metadataService->rulesFor($def);
            $metaAttrs[$key] = $def->name;
        }
        if (!empty($metaRules)) {
            $this->validate($metaRules, [], $metaAttrs);
        }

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

                // Apply folder metadata values to file (stored as file-level metadata rows)
                foreach ($defs as $def) {
                    $raw = $this->uploadMetadataValues[(string)$def->id] ?? null;
                    if ($raw === '' || $raw === null) {
                        if ($def->getAttribute('is_required_effective')) {
                            // validation above should catch, but keep safe
                        }
                        if ($raw === '' || $raw === null) continue;
                    }
                    $value = $metadataService->validateValue($def, $raw);
                    $newFile->metadatas()->create([
                        'file_id' => $newFile->id,
                        'name' => $def->name,
                        'description' => $def->description,
                        'data_type' => $def->data_type ?: ($def->field_type ?: 'text'),
                        'field_type' => $def->field_type ?: ($def->data_type ?: 'text'),
                        'options' => $def->options,
                        'is_required' => (bool) ($def->getAttribute('is_required_effective') ?? $def->is_required),
                        'scope_type' => $def->scope_type,
                        'scope_value' => $def->scope_value,
                        'value' => is_bool($value) ? ($value ? '1' : '0') : $value,
                    ]);
                }

                $storage->storeUploadedFile($newFile, $file, (string) Auth::id(), 'Initial upload');
                $numbering->generateForFile($newFile, $fileExt);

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
            $this->resetUploadMetadataValues();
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
            // maybe folders selected only
            $folderIds = collect($this->itemSelected)->filter(fn($id) => Folder::where('id', $id)->exists())->values();
            if ($folderIds->count() === 1) {
                return $this->downloadFolderZip((string) $folderIds->first());
            }
            session()->flash('warning', 'No files selected for ZIP download. Select files or one folder.');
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

    public function downloadFolderZip(string $folderId)
    {
        $folder = Folder::findOrFail($folderId);
        abort_unless(Gate::allows('view', $folder), 403);

        $storage = app(DocumentStorageService::class);
        $files = app(PermissionService::class)->filterVisibleFiles(File::with('attachment')->where('folder_id', $folderId), Auth::user())->get();
        if ($files->isEmpty()) {
            session()->flash('warning', 'No downloadable files in this folder.');
            return null;
        }

        $zipDir = storage_path('app/tmp');
        if (! is_dir($zipDir)) {
            mkdir($zipDir, 0755, true);
        }
        $safeName = preg_replace('/[^A-Za-z0-9_\-]+/', '_', (string)$folder->name) ?: 'folder';
        $zipPath = $zipDir . '/docsys-folder-' . now()->format('YmdHis') . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            session()->flash('error', 'Failed to create ZIP archive.');
            return null;
        }

        $added = 0;
        foreach ($files as $file) {
            if (! Gate::allows('download', $file)) continue;
            $path = $storage->resolveFilePath($file);
            if ($path && is_file($path)) {
                $zip->addFile($path, $file->name);
                $added++;
            }
        }
        $zip->close();

        if ($added === 0) {
            @unlink($zipPath);
            session()->flash('error', 'No downloadable files found in this folder.');
            return null;
        }

        app(AuditService::class)->log("Downloaded folder {$folder->name} as ZIP ({$added} files)", [
            'event_type' => 'folder.downloaded_zip',
            'folder_id' => $folder->id,
        ]);

        return response()->download($zipPath, $safeName . '.zip')->deleteFileAfterSend(true);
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
