<?php

namespace App\Livewire\Account;

use App\Models\FileShare;
use App\Models\ResourcePermission;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PermissionService;
use App\Services\ShareService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;

class AccessOverviewIndex extends Component
{
    use LivewireAlert;

    public $users, $public_links, $email_shares, $resource_permissions;
    public $name, $email, $position;
    public $e_id, $e_name, $e_email, $e_position;
    public $curent_link;

    protected $messages = [
        'email.required' => 'Email wajib diisi',
        'email.unique' => 'Email sudah terdaftar..',
    ];

    public function mount()
    {
        abort_unless(Auth::user() && Auth::user()->can('shares.manage'), 403);
        $this->curent_link = Request::url();
        $this->loadOverviewData();
    }

    private function loadOverviewData(): void
    {
        $this->users = User::with('roles')->get();
        $this->public_links = FileShare::with('file')
            ->where('by_link', true)
            ->whereNull('revoked_at')
            ->latest()
            ->get();
        $this->email_shares = FileShare::with(['file', 'userGroup'])
            ->whereNotNull('email')
            ->whereNull('revoked_at')
            ->latest()
            ->get();
        $this->resource_permissions = ResourcePermission::with('grantedBy')
            ->latest()
            ->get();
    }

    public function edit_user($id)
    {
        abort_unless(Auth::user() && Auth::user()->can('users.manage'), 403);
        $user = User::findOrFail($id);
        $this->e_id = $user->id;
        $this->e_name = $user->name;
        $this->e_email = $user->email;
        $this->e_position = $user->position;
    }

    public function store_edit()
    {
        abort_unless(Auth::user() && Auth::user()->can('users.manage'), 403);
        try {
            $this->validate([
                'e_name' => 'required|min:3',
                'e_position' => 'nullable|string|max:255',
            ]);

            DB::beginTransaction();

            $user = User::findOrFail($this->e_id);
            $user->name = $this->e_name;
            $user->position = $this->e_position;
            $user->save();

            app(AuditService::class)->log("Modified team user: {$user->email}", [
                'event_type' => 'user.updated',
                'subject' => $user,
            ]);

            DB::commit();

            session()->flash('success', 'Data berhasil disimpan.');
            $this->redirect($this->curent_link, navigate: false);
        } catch (\Throwable $th) {
            DB::rollBack();
            session()->flash('error', $th->getMessage());
            $this->redirect($this->curent_link, navigate: false);
        }
    }

    public function remove_all_access(?string $userId = null)
    {
        abort_unless(Auth::user() && Auth::user()->can('shares.manage'), 403);
        if (! $userId) {
            session()->flash('warning', 'Select a user to revoke access.');
            return;
        }

        $targetUser = User::findOrFail($userId);
        if ((string) $targetUser->id === (string) Auth::id()) {
            session()->flash('warning', 'Cannot revoke your own access.');
            return;
        }

        DB::transaction(function () use ($targetUser) {
            $revokedGrants = app(PermissionService::class)->revokeAllForUser((string) $targetUser->id);
            $revokedShares = FileShare::where('email', $targetUser->email)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            app(AuditService::class)->log("Revoked all access for {$targetUser->email}", [
                'event_type' => 'access.revoked_all',
                'subject' => $targetUser,
                'metadata' => [
                    'revoked_grants' => $revokedGrants,
                    'revoked_shares' => $revokedShares,
                ],
            ]);
        });

        $this->loadOverviewData();
        session()->flash('success', "All resource & share access revoked for {$targetUser->email}.");
    }

    public function removePublicLink($id)
    {
        abort_unless(Auth::user() && Auth::user()->can('shares.manage'), 403);
        try {
            $share = FileShare::where('by_link', true)->findOrFail($id);
            app(ShareService::class)->revoke($share);
            app(AuditService::class)->log("Revoked public link {$share->id}", [
                'event_type' => 'share.revoked',
                'subject' => $share->file,
                'file_id' => $share->file_id,
            ]);
            $this->loadOverviewData();
            session()->flash('success', 'Public link revoked.');
        } catch (\Throwable $th) {
            session()->flash('error', $th->getMessage());
        }
    }

    public function revokeEmailShare($id)
    {
        abort_unless(Auth::user() && Auth::user()->can('shares.manage'), 403);
        $share = FileShare::findOrFail($id);
        app(ShareService::class)->revoke($share);
        app(AuditService::class)->log("Revoked share for {$share->email}", [
            'event_type' => 'share.revoked',
            'subject' => $share->file,
            'file_id' => $share->file_id,
        ]);
        $this->loadOverviewData();
        session()->flash('success', 'Share access revoked.');
    }

    public function revokeResourcePermission($id)
    {
        abort_unless(Auth::user() && Auth::user()->can('shares.manage'), 403);
        $grant = ResourcePermission::findOrFail($id);
        $grant->delete();
        app(AuditService::class)->log("Revoked resource permission {$grant->permission} on {$grant->resource_type}:{$grant->resource_id}", [
            'event_type' => 'permission.revoked',
        ]);
        $this->loadOverviewData();
        session()->flash('success', 'Resource permission revoked.');
    }

    public function render()
    {
        return view('livewire.account.access-overview-index');
    }
}
