<?php

namespace App\Livewire\File;

use App\Mail\ApprovalFile;
use App\Mail\ShareFile;
use App\Models\Attachment;
use App\Models\File;
use App\Models\FileShare;
use App\Models\Folder;
use App\Models\UserGroup;
use App\Services\AuditService;
use App\Services\DocumentStorageService;
use App\Services\PreviewService;
use App\Services\ShareService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Request;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class Index extends Component
{
    use WithFileUploads, LivewireAlert;

    #[Url]
    public $uuid;

    public $tags = [];
    public $file, $folder, $ancestors, $another_version_files = [], $user_groups, $link_file;
    public $open_form_upload, $upload_file, $version_notes = '', $emailLists = [], $invited_emails, $email;
    public $restore_attachment_id;
    public array $previewMeta = [];

    // Modal share
    public $share_by_email_group, $share_by_email_role = 'Preview', $share_by_email_expiration, $share_by_email_expires_at;
    public $share_by_link, $share_by_link_id, $share_by_link_token, $share_by_link_expiration, $share_by_link_expires_at, $share_by_link_role = 'Preview';

    // Modal approval
    public $approval_resolution, $approval_invited_emails, $approval_by_email_expiration, $approval_by_email_expires_at;
    public $activeWorkflow = null;
    public $workflowTasks = [];

    // Modal ESign
    public $esign_x = 400, $esign_y = 700, $esign_signature_option = 0, $esign_signature_file, $esign_signature_file_url;

    public $curent_link;

    protected $listeners = ['cancelDelete', 'confirmFileDelete', 'confirmAttachmentRestore'];

    public function mount()
    {
        abort_unless(Auth::check() && Auth::user()->can('files.view'), 403);
        $this->curent_link = Request::url() . '?uuid=' . request()->uuid;

        $this->file = File::with(['attachments', 'attachment', 'createdBy', 'lockedBy', 'metadatas', 'activities'])->findOrFail($this->uuid);
        abort_unless(Gate::allows('view', $this->file), 403);

        $this->folder = $this->file->folder_id ? Folder::find($this->file->folder_id) : null;
        $this->ancestors = $this->folder ? $this->folder->joinAncestors()->reverse() : collect();
        $this->user_groups = UserGroup::get();
        $this->link_file = route('admin.preview.file', $this->uuid);
        $this->previewMeta = app(PreviewService::class)->resolvePreview($this->file, null, false);

        $share = FileShare::where('file_id', $this->uuid)
            ->where('by_link', true)
            ->whereNull('revoked_at')
            ->first();

        if ($share) {
            $this->share_by_link = true;
            $this->share_by_link_id = $share->id;
            $this->share_by_link_token = $share->token ?: $share->id;
            $this->share_by_link_expiration = (bool) $share->expires_at;
            $this->share_by_link_expires_at = $share->expires_at?->format('Y-m-d\TH:i');
            $this->share_by_link_role = $share->role;
        }
    }

    public function lock_file()
    {
        abort_unless(Gate::allows('update', $this->file), 403);

        DB::transaction(function () {
            $this->file->update([
                'lock_status' => 1,
                'locked_by' => Auth::id(),
                'locked_at' => now(),
            ]);

            app(AuditService::class)->log("Locked file: {$this->file->name}", [
                'event_type' => 'file.locked',
                'subject' => $this->file,
                'file_id' => $this->file->id,
            ]);
        });

        $this->flash('success', 'File locked!', [
            'position' => 'top-end',
            'timer' => 3000,
            'toast' => true,
            'timerProgressBar' => true,
        ], $this->curent_link);
    }

    public function unlock_file()
    {
        abort_unless(Gate::allows('update', $this->file), 403);

        if ($this->file->locked_by && (string) $this->file->locked_by !== (string) Auth::id() && ! Auth::user()->hasRole('admin')) {
            session()->flash('error', 'Only the user who locked this file or an admin can unlock it.');
            return;
        }

        DB::transaction(function () {
            $this->file->update([
                'lock_status' => 0,
                'locked_by' => null,
                'locked_at' => null,
            ]);

            app(AuditService::class)->log("Unlocked file: {$this->file->name}", [
                'event_type' => 'file.unlocked',
                'subject' => $this->file,
                'file_id' => $this->file->id,
            ]);
        });

        $this->flash('success', 'File unlocked!', [
            'position' => 'top-end',
            'timer' => 3000,
            'toast' => true,
            'timerProgressBar' => true,
        ], $this->curent_link);
    }

    public function updateUploadFiles($val)
    {
        $this->open_form_upload = $val;
    }

    public function updatedUploadFile()
    {
        abort_unless(Gate::allows('update', $this->file), 403);

        if ($this->file->lock_status && $this->file->locked_by && (string) $this->file->locked_by !== (string) Auth::id()) {
            session()->flash('error', 'This file is currently locked by another user.');
            $this->upload_file = null;
            return;
        }

        $this->validate([
            'upload_file' => 'required|file|max:51200|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,jpg,jpeg,png,gif,webp,zip',
            'version_notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $attachment = app(DocumentStorageService::class)->storeUploadedFile(
                $this->file,
                $this->upload_file,
                (string) Auth::id(),
                $this->version_notes ?: null
            );

            app(AuditService::class)->log(
                "Uploaded version v{$attachment->version_number} for {$this->file->name}",
                [
                    'event_type' => 'file.version_uploaded',
                    'subject' => $this->file,
                    'file_id' => $this->file->id,
                    'metadata' => [
                        'attachment_id' => $attachment->id,
                        'version_number' => $attachment->version_number,
                        'checksum' => $attachment->checksum,
                    ],
                ]
            );

            DB::commit();
            $this->version_notes = '';
            session()->flash('success', "Version v{$attachment->version_number} uploaded.");
            $this->redirect($this->curent_link, navigate: false);
        } catch (\Throwable $e) {
            DB::rollBack();
            session()->flash('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    public function restoreVersion($id)
    {
        abort_unless(Gate::allows('update', $this->file), 403);
        $attachment = Attachment::where('file_id', $this->file->id)->findOrFail($id);
        $this->restore_attachment_id = $attachment->id;

        $this->alert('question', '', [
            'title' => 'Anda yakin akan mengembalikan file ke versi ini?',
            'text' => "v{$attachment->version_number} - {$attachment->name}",
            'showConfirmButton' => true,
            'confirmButtonText' => 'Ya, kembalikan',
            'showCancelButton' => true,
            'onConfirmed' => 'confirmAttachmentRestore',
            'cancelButtonText' => 'Tidak, Batalkan',
            'position' => 'center',
            'toast' => false,
            'timer' => null,
        ]);
    }

    public function confirmAttachmentRestore()
    {
        abort_unless(Gate::allows('update', $this->file), 403);
        DB::beginTransaction();
        try {
            $attachment = Attachment::where('file_id', $this->file->id)->findOrFail($this->restore_attachment_id);
            app(DocumentStorageService::class)->restoreVersion($this->file, $attachment);

            app(AuditService::class)->log(
                "Restored file {$this->file->name} to version v{$attachment->version_number}",
                [
                    'event_type' => 'file.version_restored',
                    'subject' => $this->file,
                    'file_id' => $this->file->id,
                    'metadata' => [
                        'attachment_id' => $attachment->id,
                        'version_number' => $attachment->version_number,
                    ],
                ]
            );

            DB::commit();
            $this->flash('success', "File restored to version v{$attachment->version_number}.", [], $this->curent_link);
        } catch (\Throwable $e) {
            DB::rollBack();
            session()->flash('error', 'Restore failed: ' . $e->getMessage());
        }
    }

    public function downloadAttachment($id)
    {
        abort_unless(Gate::allows('download', $this->file), 403);
        $attachment = Attachment::where('file_id', $this->file->id)->findOrFail($id);
        return $this->redirect(route('admin.download.version', $attachment->id), navigate: false);
    }

    public function deleteAttachment($id)
    {
        abort_unless(Gate::allows('delete', $this->file), 403);
        $attachment = Attachment::where('file_id', $this->file->id)->findOrFail($id);

        $this->alert('question', '', [
            'title' => 'Anda yakin akan menghapus versi ini?',
            'text' => $attachment->name,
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

    public function updatedShareByEmailExpiration($value): void
    {
        if (! $value) {
            $this->share_by_email_expires_at = null;
        }
    }

    public function share_by_email()
    {
        abort_unless(Gate::allows('share', $this->file), 403);

        try {
            $groupId = null;
            if (! $this->share_by_email_group) {
                $this->validate([
                    'invited_emails' => 'required|min:5',
                    'share_by_email_role' => 'required|in:Preview,Download,Viewer,Editor',
                ]);
                $invitedEmails = array_filter(array_map('trim', explode(',', (string) $this->invited_emails)));
            } else {
                $this->validate([
                    'share_by_email_group' => 'required',
                    'share_by_email_role' => 'required|in:Preview,Download,Viewer,Editor',
                ]);
                $group = UserGroup::findOrFail($this->share_by_email_group);
                $groupId = $group->id;
                $invitedEmails = array_filter(array_map('trim', explode(',', (string) $group->emails)));
            }

            if ($this->share_by_email_expiration) {
                $this->validate([
                    'share_by_email_expires_at' => 'required|date|after:now',
                ]);
            }

            $shareService = app(ShareService::class);
            $audit = app(AuditService::class);

            $invitedEmails = array_values(array_filter($invitedEmails, fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
            if (empty($invitedEmails)) {
                throw new \RuntimeException('No valid email address found.');
            }

            if (! empty($invitedEmails)) {
                DB::beginTransaction();
                foreach ($invitedEmails as $email) {

                    $share = new FileShare();
                    $share->file_id = $this->file->id;
                    $share->token = $shareService->generateToken();
                    $share->email = strtolower($email);
                    $share->role = $this->share_by_email_role;
                    $share->expires_at = ($this->share_by_email_expiration && $this->share_by_email_expires_at)
                        ? Carbon::parse($this->share_by_email_expires_at)
                        : null;
                    // Optional columns (present in hardened schema)
                    if (\Schema::hasColumn($share->getTable(), 'created_by')) {
                        $share->created_by = Auth::id();
                    }
                    if (\Schema::hasColumn($share->getTable(), 'user_group_id')) {
                        $share->user_group_id = $groupId;
                    }
                    $share->save();

                    $shareUrl = route('public.share.files', $share->token ?: $share->id);
                    $data = [
                        'subject' => 'Share Document: ' . $this->file->name,
                        'title' => 'Share Document',
                        'body' => 'A document has been shared with you.',
                        'document_name' => $this->file->name,
                        'file_name' => $this->file->name,
                        'share_id' => $share->token ?: $share->id,
                        'link' => $shareUrl,
                        'role' => $share->role,
                    ];

                    Mail::to($email)->send(new ShareFile($data));

                    $audit->log("Shared {$this->file->name} to {$email} as {$share->role}", [
                        'event_type' => 'share.created',
                        'subject' => $this->file,
                        'file_id' => $this->file->id,
                    ]);
                }

                DB::commit();
            }

            $this->flash('success', 'Share via email berhasil!', [
                'position' => 'top-end',
                'timer' => 3000,
                'toast' => true,
                'timerProgressBar' => true,
            ], $this->curent_link);
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->flash('error', $th->getMessage(), [
                'position' => 'center',
                'timer' => 0,
                'toast' => false,
                'showCancelButton' => true,
                'cancelButtonText' => 'OK',
            ], $this->curent_link);
        }
    }

    public function updatedShareByLink()
    {
        abort_unless(Gate::allows('share', $this->file), 403);
        $shareService = app(ShareService::class);

        try {
            if ($this->share_by_link && $this->share_by_link_expiration) {
                $this->validate([
                    'share_by_link_expires_at' => 'required|date|after:now',
                ]);
            }

            DB::beginTransaction();
            if ($this->share_by_link) {
                $expiresAt = $this->share_by_link_expiration && $this->share_by_link_expires_at
                    ? Carbon::parse($this->share_by_link_expires_at)
                    : null;
                $share = $shareService->createOrUpdatePublicLink(
                    $this->file,
                    $this->share_by_link_role ?: 'Preview',
                    $expiresAt,
                    (string) Auth::id()
                );
                $this->share_by_link_id = $share->id;
                $this->share_by_link_token = $share->token;
                $this->share_by_link_expiration = (bool) $share->expires_at;

                app(AuditService::class)->log("Created/updated public share link for {$this->file->name}", [
                    'event_type' => 'share.link_updated',
                    'subject' => $this->file,
                    'file_id' => $this->file->id,
                ]);
            } elseif ($this->share_by_link_id) {
                $share = FileShare::find($this->share_by_link_id);
                if ($share) {
                    $shareService->revoke($share);
                }
                $this->share_by_link_id = null;
                $this->share_by_link_token = null;
                $this->share_by_link_expires_at = null;
                $this->share_by_link_expiration = false;
            } else {
                $this->share_by_link_token = null;
                $this->share_by_link_expires_at = null;
                $this->share_by_link_expiration = false;
            }
            DB::commit();
            session()->flash('success', $this->share_by_link ? 'Public link updated.' : 'Public link revoked.');
        } catch (\Throwable $th) {
            DB::rollBack();
            session()->flash('error', $th->getMessage());
        }
    }

    public function updatedShareByLinkRole()
    {
        if ($this->share_by_link) {
            $this->updatedShareByLink();
        }
    }

    public function updatedShareByLinkExpiresAt()
    {
        if ($this->share_by_link) {
            $this->updatedShareByLink();
        }
    }

    public function updatedShareByLinkExpiration($value): void
    {
        if (! $value) {
            $this->share_by_link_expires_at = null;
        }

        if ($this->share_by_link && (! $value || $this->share_by_link_expires_at)) {
            $this->updatedShareByLink();
        }
    }

    public function loadWorkflowState(): void
    {
        $this->file->load(['latestWorkflowInstance.tasks', 'latestWorkflowInstance.starter']);
        $this->activeWorkflow = $this->file->latestWorkflowInstance;
        $this->workflowTasks = $this->activeWorkflow ? $this->activeWorkflow->tasks : collect();

        // Keep file approval_status in sync with the latest workflow state (covers auto-triggered workflows).
        $mapped = match ($this->activeWorkflow?->status) {
            'in_progress' => 'Waiting Approval',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'acknowledged' => 'Acknowledged',
            default => null,
        };
        if ($mapped && $this->file->approval_status !== $mapped) {
            $this->file->forceFill(['approval_status' => $mapped])->save();
        }
    }

    public function start_approval()
    {
        abort_unless(Gate::allows('share', $this->file), 403);
        try {
            $this->validate([
                'approval_invited_emails' => 'required|min:5',
            ]);

            $this->loadWorkflowState();
            if ($this->activeWorkflow && $this->activeWorkflow->status === 'in_progress') {
                session()->flash('error', 'Masih ada workflow approval yang sedang berjalan untuk file ini.');
                return;
            }

            $invitedEmails = collect(explode(',', (string) $this->approval_invited_emails))
                ->map(fn ($email) => strtolower(trim((string) $email)))
                ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
                ->unique()
                ->values()
                ->all();

            if (empty($invitedEmails)) {
                session()->flash('error', 'Masukkan minimal 1 email approver yang valid.');
                return;
            }

            $steps = collect($invitedEmails)->map(function ($email, $index) {
                $user = \App\Models\User::where('email', $email)->first();
                return [
                    'step_name' => 'Approval ' . ($index + 1),
                    'assignee_id' => $user?->id,
                    'assignee_email' => $email,
                    'action_type' => 'approve',
                ];
            })->all();

            $instance = app(\App\Services\WorkflowService::class)->startWorkflow(
                $this->file,
                $steps,
                Auth::user(),
                'approval',
                null,
                null,
                $this->approval_resolution
            );

            foreach ($invitedEmails as $email) {
                $data = [
                    'subject' => 'Approval Request: ' . $this->file->name,
                    'title' => 'Approval Request',
                    'body' => 'Please review and approve this document.',
                    'document_name' => $this->file->name,
                    'file_name' => $this->file->name,
                    'share_id' => $this->file->id,
                    'approval_url' => route('approval.files', $this->file->id),
                    'resolution' => $this->approval_resolution,
                ];

                Mail::to($email)->send(new ApprovalFile($data));

                app(AuditService::class)->log("Requested approval for {$this->file->name} from {$email}", [
                    'event_type' => 'approval.requested',
                    'subject' => $this->file,
                    'file_id' => $this->file->id,
                    'metadata' => ['workflow_instance_id' => $instance->id, 'email' => $email],
                ]);
            }

            $this->approval_invited_emails = '';
            $this->approval_resolution = '';
            $this->loadWorkflowState();

            $this->flash('success', 'Approval workflow started!', [
                'position' => 'top-end',
                'timer' => 3000,
                'toast' => true,
                'timerProgressBar' => true,
            ], $this->curent_link);
        } catch (\Throwable $th) {
            DB::rollBack();
            session()->flash('error', $th->getMessage());
        }
    }

    public function updatedEsignSignatureFile()
    {
        $this->esign_signature_file_url = route('public.tmp.preview.files', $this->esign_signature_file->getFileName());
    }

    public function eSignPDFCo()
    {
        abort_unless(Gate::allows('update', $this->file), 403);
        $baseUrl = rtrim((string) config('app.url'), '/');
        $this->esign_signature_file_url = $this->esign_signature_file_url ?: $baseUrl . '/signature.png';
        $apiKey = config('services.pdfco.key');
        abort_unless($apiKey, 500, 'PDF.co API key is not configured.');

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'x-api-key' => $apiKey,
        ])->post(rtrim((string) config('services.pdfco.base_url', 'https://api.pdf.co/v1/pdf'), '/') . '/edit/add', [
            'async' => false,
            'inline' => true,
            'name' => 'Signed_' . $this->file->name,
            'url' => route('public.ext.preview.files', $this->uuid),
            'images' => [
                [
                    'url' => $this->esign_signature_file_url,
                    'x' => $this->esign_x,
                    'y' => $this->esign_y,
                    'width' => 140,
                    'pages' => '0',
                ],
            ],
        ]);

        $response = json_decode($response->getBody()->getContents());

        return redirect($response->url);
    }

    public function render()
    {
        return view('livewire.file.index');
    }
}
