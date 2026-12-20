<?php

namespace Tests\Feature;

use App\Jobs\IndexDocumentOcrJob;
use App\Models\DocumentNumberingRule;
use App\Models\File;
use App\Models\Folder;
use App\Models\GlobalSetting;
use App\Models\Metadata;
use App\Models\User;
use App\Models\WorkflowTemplate;
use App\Services\DocumentNumberingService;
use App\Services\DocumentStorageService;
use App\Services\MetadataService;
use App\Services\PasswordPolicyService;
use App\Services\PermissionService;
use App\Services\SearchService;
use App\Services\WorkflowService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DmsPhasesF5F7Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');
    }

    public function test_metadata_service_validates_typed_fields(): void
    {
        $def = Metadata::create([
            'name' => 'Department',
            'data_type' => 'dropdown',
            'field_type' => 'dropdown',
            'options' => json_encode(['HR', 'Finance', 'Legal']),
            'is_required' => true,
            'scope_type' => 'global',
        ]);

        $service = app(MetadataService::class);
        $this->assertSame('Finance', $service->validateValue($def, 'Finance'));

        $this->expectException(ValidationException::class);
        $service->validateValue($def, 'Marketing');
    }

    public function test_ocr_job_and_permission_aware_search(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('contributor');
        $other = User::factory()->create();
        $other->assignRole('viewer');

        $folder = Folder::create(['name' => 'Confidential', 'status' => 1, 'created_by' => $owner->id]);
        $file = File::create(['name' => 'memo.txt', 'folder_id' => $folder->id, 'status' => 'PENDING', 'created_by' => $owner->id]);

        app(DocumentStorageService::class)->storeUploadedFile(
            $file,
            UploadedFile::fake()->createWithContent('memo.txt', 'quarterly alpha projection'),
            (string) $owner->id
        );

        app(PermissionService::class)->grant('folder', (string) $folder->id, 'user', (string) $owner->id, 'view', true, (string) $owner->id);

        (new IndexDocumentOcrJob((string) $file->id))->handle(app(DocumentStorageService::class));
        $this->assertSame('completed', $file->fresh()->ocr_status);
        $this->assertStringContainsString('alpha projection', (string) $file->fresh()->ocr_text);

        $search = app(SearchService::class);
        $ownerResults = $search->search($owner, ['query' => 'alpha projection', 'search_on' => 'ocr']);
        $otherResults = $search->search($other, ['query' => 'alpha projection', 'search_on' => 'ocr']);

        $this->assertSame(1, $ownerResults['files']->count());
        $this->assertSame(0, $otherResults['files']->count());
    }

    public function test_serial_workflow_advances_and_completes(): void
    {
        $starter = User::factory()->create();
        $approver1 = User::factory()->create();
        $approver2 = User::factory()->create();

        $file = File::create(['name' => 'policy.pdf', 'status' => 'PENDING', 'created_by' => $starter->id]);
        $template = WorkflowTemplate::create([
            'name' => 'Two-Step Approval',
            'type' => 'approval',
            'resolution_rule' => 'serial',
            'is_active' => true,
            'steps' => [
                ['step_name' => 'Manager Review', 'assignee_id' => $approver1->id, 'action_type' => 'approval'],
                ['step_name' => 'Director Signoff', 'assignee_id' => $approver2->id, 'action_type' => 'approval'],
            ],
        ]);

        $wf = app(WorkflowService::class);
        $instance = $wf->startWorkflow($file, $template->steps, $starter, 'approval', null, $template);

        $this->assertSame('in_progress', $instance->status);
        $this->assertSame('pending', $instance->tasks[0]->status);
        $this->assertSame('waiting', $instance->tasks[1]->status);

        $wf->decideTask($instance->tasks[0], $approver1, 'approved', 'Looks good');
        $this->assertSame('pending', $instance->tasks[1]->fresh()->status);

        $wf->decideTask($instance->tasks[1], $approver2, 'approved', 'Approved');
        $this->assertSame('approved', $instance->fresh()->status);
        $this->assertNotNull($instance->fresh()->completed_at);
    }

    public function test_document_numbering_and_password_policy_enforcement(): void
    {
        $rule = DocumentNumberingRule::create([
            'prefix' => 'INV',
            'date_format' => 'Ym',
            'separator' => '-',
            'padding' => 4,
            'next_counter' => 1,
            'is_active' => true,
        ]);

        $file1 = File::create(['name' => 'a.pdf', 'status' => 'PENDING']);
        $file2 = File::create(['name' => 'b.pdf', 'status' => 'PENDING']);

        $numbering = app(DocumentNumberingService::class);
        $num1 = $numbering->generateForFile($file1, 'pdf');
        $num2 = $numbering->generateForFile($file2, 'pdf');

        $expectedPrefix = 'INV-' . now()->format('Ym') . '-';
        $this->assertSame($expectedPrefix . '0001', $num1);
        $this->assertSame($expectedPrefix . '0002', $num2);
        $this->assertSame(3, $rule->fresh()->next_counter);

        GlobalSetting::create(['name' => 'enable_password_policy', 'value' => '1']);
        GlobalSetting::create(['name' => 'minimum_length', 'value' => '10']);
        GlobalSetting::create(['name' => 'uppercase', 'value' => '1']);
        GlobalSetting::create(['name' => 'numbers', 'value' => '1']);
        GlobalSetting::create(['name' => 'special_characters', 'value' => '1']);

        $policyRule = app(PasswordPolicyService::class)->rule();
        $this->assertTrue(Validator::make(['password' => 'weakpass'], ['password' => [$policyRule]])->fails());
        $this->assertFalse(Validator::make(['password' => 'StrongPass1!'], ['password' => [$policyRule]])->fails());
    }
}
