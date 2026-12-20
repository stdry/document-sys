<?php

namespace Database\Seeders;

use App\Models\File;
use App\Models\Folder;
use App\Models\Metadata;
use App\Models\User;
use App\Models\WorkflowTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UatDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $users = [
            ['email' => 'manager@docsys.test', 'name' => 'Demo Manager', 'role' => 'manager'],
            ['email' => 'contributor@docsys.test', 'name' => 'Demo Contributor', 'role' => 'contributor'],
            ['email' => 'viewer@docsys.test', 'name' => 'Demo Viewer', 'role' => 'viewer'],
        ];

        $seededUsers = [];
        foreach ($users as $u) {
            $user = User::firstOrCreate(
                ['email' => $u['email']],
                ['id' => (string) Str::orderedUuid(), 'name' => $u['name'], 'password' => Hash::make('DocsysPass1!')]
            );
            if (! $user->hasRole($u['role'])) {
                $user->assignRole($u['role']);
            }
            $seededUsers[$u['role']] = $user;
        }

        $root = Folder::firstOrCreate(
            ['name' => 'UAT Documents', 'parent_id' => null],
            ['status' => 1, 'created_by' => $seededUsers['manager']->id]
        );

        File::firstOrCreate(
            ['name' => 'SOP-Onboarding.pdf', 'folder_id' => $root->id],
            ['status' => 'APPROVED', 'created_by' => $seededUsers['contributor']->id]
        );

        Metadata::firstOrCreate(
            ['name' => 'Department', 'file_id' => null],
            ['data_type' => 'dropdown', 'field_type' => 'dropdown', 'options' => json_encode(['HR', 'Finance', 'Legal', 'IT']), 'scope_type' => 'global']
        );

        WorkflowTemplate::firstOrCreate(
            ['name' => 'UAT Approval Flow'],
            [
                'type' => 'approval',
                'folder_id' => $root->id,
                'resolution_rule' => 'serial',
                'is_active' => true,
                'created_by' => $seededUsers['manager']->id,
                'steps' => [
                    ['step_name' => 'Manager Approval', 'assignee_id' => $seededUsers['manager']->id, 'action_type' => 'approval'],
                ],
            ]
        );
    }
}
