<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['forecast.view', 'forecast.manage'] as $permission) Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        foreach (['Admin', 'Captain'] as $roleName) Role::where('name', $roleName)->first()?->givePermissionTo(['forecast.view', 'forecast.manage']);
        foreach (['Secretary', 'Treasurer', 'BHW'] as $roleName) Role::where('name', $roleName)->first()?->givePermissionTo('forecast.view');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::whereIn('name', ['forecast.view', 'forecast.manage'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
