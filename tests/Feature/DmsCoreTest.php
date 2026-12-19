<?php

namespace Tests\Feature;

use App\Models\File;
use App\Models\Folder;
use App\Models\User;
use App\Services\DocumentStorageService;
use App\Services\PermissionService;
use App\Services\PreviewService;
use App\Services\ShareService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DmsCoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');
    }

    public function test_roles_and_policies_enforce_rbac_and_folder_inheritance(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('contributor');

        $viewer = User::factory()->create();
        $viewer->assignRole('viewer');

        $restrictedFolder = Folder::create([
            'name' => 'Secret Docs',
            'status' => 1,
            'created_by' => $owner->id,
        ]);

        $file = File::create([
            'name' => 'secret.pdf',
            'folder_id' => $restrictedFolder->id,
            'status' => 'PENDING',
            'created_by' => $owner->id,
        ]);

        $permissions = app(PermissionService::class);
        // Restrict folder to owner only
        $permissions->grant('folder', (string) $restrictedFolder->id, 'user', (string) $owner->id, 'view', true, (string) $owner->id);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $file));
        $this->assertFalse(Gate::forUser($viewer)->allows('view', $file));

        // Override at file level for viewer
        $permissions->grant('file', (string) $file->id, 'user', (string) $viewer->id, 'view', true, (string) $owner->id);
        $this->assertTrue(Gate::forUser($viewer)->allows('view', $file));
        $this->assertFalse(Gate::forUser($viewer)->allows('delete', $file));
    }

    public function test_public_share_link_enforces_preview_only_and_revoke(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('contributor');

        $folder = Folder::create([
            'name' => 'Shared Folder',
            'status' => 1,
            'created_by' => $owner->id,
        ]);

        $file = File::create([
            'name' => 'sample.txt',
            'folder_id' => $folder->id,
            'status' => 'PENDING',
            'created_by' => $owner->id,
        ]);

        app(DocumentStorageService::class)->storeUploadedFile(
            $file,
            UploadedFile::fake()->createWithContent('sample.txt', 'hello docsys'),
            (string) $owner->id,
            'v1'
        );

        $shareService = app(ShareService::class);
        $share = $shareService->createOrUpdatePublicLink($file, 'Preview', now()->addDay(), (string) $owner->id);

        $this->assertNotEmpty($share->token);
        $this->assertTrue($shareService->isAccessible($share));
        $this->assertFalse($shareService->allowsDownload($share));

        $this->get(route('public.download.files', $share->token))->assertStatus(403);

        $shareService->revoke($share);
        $this->assertFalse($shareService->isAccessible($share->fresh()));
    }

    public function test_versioning_increments_checksum_and_restores_current_attachment(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('contributor');

        $folder = Folder::create([
            'name' => 'Versions Folder',
            'status' => 1,
            'created_by' => $owner->id,
        ]);

        $file = File::create([
            'name' => 'contract.txt',
            'folder_id' => $folder->id,
            'status' => 'PENDING',
            'created_by' => $owner->id,
        ]);

        $storage = app(DocumentStorageService::class);
        $v1 = $storage->storeUploadedFile(
            $file,
            UploadedFile::fake()->createWithContent('contract.txt', 'version one content'),
            (string) $owner->id,
            'Initial draft'
        );

        $v2 = $storage->storeUploadedFile(
            $file,
            UploadedFile::fake()->createWithContent('contract.txt', 'version two content'),
            (string) $owner->id,
            'Updated draft'
        );

        $this->assertSame(1, $v1->version_number);
        $this->assertSame(2, $v2->version_number);
        $this->assertNotEmpty($v1->checksum);
        $this->assertNotEquals($v1->checksum, $v2->checksum);
        $this->assertFalse($v1->fresh()->is_current);
        $this->assertTrue($v2->fresh()->is_current);
        $this->assertSame($v2->id, $file->fresh()->current_attachment_id);

        $storage->restoreVersion($file, $v1);
        $this->assertTrue($v1->fresh()->is_current);
        $this->assertFalse($v2->fresh()->is_current);
        $this->assertSame($v1->id, $file->fresh()->current_attachment_id);
    }

    public function test_preview_service_classifies_file_types(): void
    {
        $preview = app(PreviewService::class);

        $this->assertSame('pdf', $preview->classify('pdf'));
        $this->assertSame('image', $preview->classify('PNG'));
        $this->assertSame('office', $preview->classify('docx'));
        $this->assertSame('text', $preview->classify('txt'));
        $this->assertSame('unsupported', $preview->classify('bin'));
    }
}
