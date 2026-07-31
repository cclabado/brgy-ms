<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(config('rbac.modules'))
            ->flatMap(fn (array $module) => $module['permissions'])
            ->unique()->values()->all();

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        foreach (config('rbac.roles') as $name => $policy) {
            $grants = match ($policy['permissions']) {
                '*' => $permissions,
                '*-libraries.manage' => array_values(array_diff($permissions, ['libraries.manage'])),
                '*-roles.manage,libraries.manage,analytics.manage,analytics.treasury,analytics.health' => array_values(array_diff($permissions, ['roles.manage', 'libraries.manage', 'analytics.manage', 'analytics.treasury', 'analytics.health', 'ai.manage', 'forecast.manage'])),
                default => $policy['permissions'],
            };
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web'])->syncPermissions($grants);
        }

        $password = env('BMS_DEFAULT_PASSWORD', 'ChangeMe123!');
        $accounts = [
            ['Admin', 'System Administrator', 'admin@barangay.local', env('BMS_ADMIN_PASSWORD', 'Admin@BMS2026!')],
            ['Captain', 'Barangay Captain', 'captain@barangay.local', $password],
            ['Secretary', 'Barangay Secretary', 'secretary@barangay.local', $password],
            ['Treasurer', 'Barangay Treasurer', 'treasurer@barangay.local', $password],
            ['BHW', 'Barangay Health Worker', 'bhw@barangay.local', $password],
        ];

        foreach ($accounts as [$role, $name, $email, $accountPassword]) {
            $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => Hash::make($accountPassword), 'email_verified_at' => now()]);
            if (! $user->roles()->exists()) $user->assignRole($role);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->call(LookupOptionSeeder::class);
    }
}
