<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'analytics.view', 'analytics.export', 'analytics.manage', 'analytics.residents',
            'analytics.cases', 'analytics.services', 'analytics.treasury', 'analytics.health',
        ];

        foreach ($permissions as $permission) Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);

        $grants = [
            'Admin' => $permissions,
            'Captain' => $permissions,
            'Secretary' => ['analytics.view', 'analytics.export', 'analytics.residents', 'analytics.cases', 'analytics.services'],
            'Treasurer' => ['analytics.view', 'analytics.export', 'analytics.treasury'],
            'BHW' => ['analytics.view', 'analytics.health'],
        ];

        foreach ($grants as $roleName => $rolePermissions) {
            if ($role = Role::where('name', $roleName)->first()) $role->givePermissionTo($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::whereIn('name', [
            'analytics.view', 'analytics.export', 'analytics.manage', 'analytics.residents',
            'analytics.cases', 'analytics.services', 'analytics.treasury', 'analytics.health',
        ])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
