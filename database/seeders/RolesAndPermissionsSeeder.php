<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'users.manage',
            'groups.manage',
            'settings.manage',
            'audit.view',
            'files.view',
            'files.download',
            'files.upload',
            'files.edit',
            'files.delete',
            'files.manage',
            'folders.manage',
            'shares.manage',
            'workflows.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate('admin', 'web');
        $manager = Role::findOrCreate('manager', 'web');
        $contributor = Role::findOrCreate('contributor', 'web');
        $viewer = Role::findOrCreate('viewer', 'web');

        $admin->syncPermissions($permissions);
        $manager->syncPermissions([
            'files.view',
            'files.download',
            'files.upload',
            'files.edit',
            'files.delete',
            'files.manage',
            'folders.manage',
            'shares.manage',
            'workflows.manage',
            'audit.view',
        ]);
        $contributor->syncPermissions([
            'files.view',
            'files.download',
            'files.upload',
            'files.edit',
            'files.manage',
            'folders.manage',
            'shares.manage',
        ]);
        $viewer->syncPermissions([
            'files.view',
            'files.download',
        ]);
    }
}
