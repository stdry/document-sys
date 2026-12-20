<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\File;
use App\Models\Folder;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\SignatureService;
use App\Services\WatermarkService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class DmsPhasesF8F9Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_negative_permissions_block_unauthorized_user(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('contributor');
        $unauthorized = User::factory()->create();
        $unauthorized->assignRole('viewer');

        $folder = Folder::create(['name' => 'Private', 'status' => 1, 'created_by' => $owner->id]);
        $file = File::create(['name' => 'private.pdf', 'folder_id' => $folder->id, 'status' => 'PENDING', 'created_by' => $owner->id]);

        app(PermissionService::class)->grant('folder', (string) $folder->id, 'user', (string) $owner->id, 'view', true, (string) $owner->id);

        $this->assertFalse(Gate::forUser($unauthorized)->allows('view', $file));
        $this->assertFalse(Gate::forUser($unauthorized)->allows('download', $file));
        $this->assertFalse(Gate::forUser($unauthorized)->allows('update', $file));
        $this->assertFalse(Gate::forUser($unauthorized)->allows('delete', $file));

        $this->actingAs($unauthorized)
            ->get(route('admin.preview.file', $file->id))
            ->assertStatus(403);
    }

    public function test_internal_signature_and_watermark_services(): void
    {
        $user = User::factory()->create(['email' => 'signer@docsys.test']);
        $file = File::create(['name' => 'nda.pdf', 'status' => 'APPROVED', 'created_by' => $user->id]);

        $sig = app(SignatureService::class)->signInternal($file, $user);
        $this->assertSame('internal', $sig->provider);
        $this->assertSame(64, strlen($sig->signature_hash));

        $watermark = app(WatermarkService::class)->buildText($user, 'INTERNAL');
        $this->assertStringContainsString('INTERNAL', $watermark);
        $this->assertStringContainsString('signer@docsys.test', $watermark);
    }

    public function test_api_token_auth_and_scope_enforcement(): void
    {
        $user = User::factory()->create();
        $user->assignRole('viewer');

        $plain = 'docsys-test-token-12345';
        ApiToken::create([
            'user_id' => $user->id,
            'name' => 'Read Files Token',
            'token_hash' => hash('sha256', $plain),
            'scopes' => ['files.read'],
        ]);

        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('status', 'ok');
        $this->getJson('/api/v1/files')->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer ' . $plain)
            ->getJson('/api/v1/files')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer ' . $plain)
            ->getJson('/api/v1/folders')
            ->assertStatus(403);
    }
}
