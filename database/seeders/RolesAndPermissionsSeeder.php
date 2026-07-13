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
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'manage listings',   // create/update/delete own listings
            'manage inquiries',  // view & respond to inquiries
            'manage users',      // admin only
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Refresh the cache so the newly created permissions are resolvable below.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = Role::findOrCreate('user', 'web');

        $agent = Role::findOrCreate('agent', 'web');
        $agent->syncPermissions(['manage listings', 'manage inquiries']);

        $admin = Role::findOrCreate('admin', 'web');
        $admin->syncPermissions($permissions);
    }
}
