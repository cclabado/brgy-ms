<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessControl extends Component
{
    public array $roleSelections = [];
    public array $accessSelections = [];

    public function mount(): void
    {
        $this->authorizeManagement();
        $this->refreshSelections();
        $this->refreshAccessSelections();
    }

    public function saveRoleAccess(string $roleName): void
    {
        $this->authorizeAdmin();
        abort_unless(array_key_exists($roleName, config('rbac.roles')) && $roleName !== 'Admin', 404);

        $rules = [];
        foreach (array_keys(config('rbac.modules')) as $moduleKey) {
            $rules["accessSelections.{$roleName}.{$moduleKey}"] = ['required', Rule::in(['none', 'view', 'manage'])];
        }
        $this->validate($rules);

        $permissions = collect(config('rbac.modules'))->flatMap(function (array $module, string $moduleKey) use ($roleName) {
            $level = $this->accessSelections[$roleName][$moduleKey] ?? 'none';
            if ($level === 'none') return [];
            if ($level === 'manage') return $module['permissions'];

            return collect($module['permissions'])
                ->filter(fn (string $permission) => str_ends_with($permission, '.view'))
                ->values()->all();
        })->unique()->values()->all();

        DB::transaction(function () use ($roleName, $permissions) {
            $role = Role::where('name', $roleName)->firstOrFail();
            $oldPermissions = $role->permissions->pluck('name')->sort()->values()->all();
            $role->syncPermissions($permissions);

            activity('access-control')->causedBy(auth()->user())->performedOn($role)
                ->withProperties(['old_permissions' => $oldPermissions, 'new_permissions' => $permissions])
                ->log('Role module access updated');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->refreshAccessSelections();
        session()->flash('success', "{$roleName} module access has been updated.");
    }

    public function resetRoleAccess(string $roleName): void
    {
        $this->authorizeAdmin();
        abort_unless(array_key_exists($roleName, config('rbac.roles')) && $roleName !== 'Admin', 404);

        $permissions = $this->configuredPermissionsFor($roleName);
        $role = Role::where('name', $roleName)->firstOrFail();
        $oldPermissions = $role->permissions->pluck('name')->sort()->values()->all();
        $role->syncPermissions($permissions);

        activity('access-control')->causedBy(auth()->user())->performedOn($role)
            ->withProperties(['old_permissions' => $oldPermissions, 'new_permissions' => $permissions, 'reset_to_default' => true])
            ->log('Role module access reset');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->refreshAccessSelections();
        session()->flash('success', "{$roleName} access was restored to the system default.");
    }

    public function saveRole(int $userId): void
    {
        $this->authorizeManagement();
        $user = User::with('roles')->findOrFail($userId);

        if ($user->is(auth()->user())) {
            $this->addError("roleSelections.{$userId}", 'You cannot change your own role while signed in.');
            return;
        }

        $data = $this->validate([
            "roleSelections.{$userId}" => ['required', Rule::in(array_keys(config('rbac.roles')))],
        ]);
        $newRole = $data['roleSelections'][$userId];
        $oldRole = $user->getRoleNames()->first();

        if ($oldRole === 'Captain' && $newRole !== 'Captain' && User::role('Captain')->count() <= 1) {
            $this->addError("roleSelections.{$userId}", 'At least one Captain account must remain active.');
            return;
        }

        $user->syncRoles([$newRole]);
        activity('access-control')->causedBy(auth()->user())->performedOn($user)
            ->withProperties(['old_role' => $oldRole, 'new_role' => $newRole])
            ->log('Staff role changed');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        session()->flash('success', "{$user->name} is now assigned as {$newRole}.");
        $this->refreshSelections();
    }

    private function refreshSelections(): void
    {
        $this->roleSelections = User::with('roles')->get()
            ->mapWithKeys(fn (User $user) => [$user->id => $user->getRoleNames()->first()])->all();
    }

    private function refreshAccessSelections(): void
    {
        $roles = Role::with('permissions')->whereIn('name', array_keys(config('rbac.roles')))->get()->keyBy('name');
        $this->accessSelections = [];

        foreach (array_keys(config('rbac.roles')) as $roleName) {
            foreach (config('rbac.modules') as $moduleKey => $module) {
                $granted = $roles[$roleName]->permissions->pluck('name');
                $modulePermissions = collect($module['permissions']);
                $grantedCount = $modulePermissions->filter(fn (string $permission) => $granted->contains($permission))->count();
                $hasView = $modulePermissions->contains(fn (string $permission) => str_ends_with($permission, '.view') && $granted->contains($permission));

                $this->accessSelections[$roleName][$moduleKey] = $grantedCount === 0
                    ? 'none'
                    : ($grantedCount === $modulePermissions->count() ? 'manage' : ($hasView ? 'view' : 'manage'));
            }
        }
    }

    private function configuredPermissionsFor(string $roleName): array
    {
        $all = collect(config('rbac.modules'))->flatMap(fn (array $module) => $module['permissions'])->unique()->values()->all();
        $configured = config("rbac.roles.{$roleName}.permissions");

        return match ($configured) {
            '*' => $all,
            '*-libraries.manage' => array_values(array_diff($all, ['libraries.manage'])),
            '*-roles.manage,libraries.manage,analytics.manage,analytics.treasury,analytics.health' => array_values(array_diff($all, ['roles.manage', 'libraries.manage', 'analytics.manage', 'analytics.treasury', 'analytics.health'])),
            default => $configured,
        };
    }

    private function authorizeManagement(): void
    {
        abort_unless(auth()->user()->can('roles.manage'), 403);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->hasRole('Admin'), 403);
    }

    public function render()
    {
        $this->authorizeManagement();
        return view('livewire.access-control', [
            'users' => User::with('roles')->orderBy('name')->get(),
            'roles' => Role::with('permissions')->whereIn('name', array_keys(config('rbac.roles')))->get()->keyBy('name'),
            'modules' => config('rbac.modules'),
            'rolePolicies' => config('rbac.roles'),
            'isAdmin' => auth()->user()->hasRole('Admin'),
        ])->layout('components.layouts.app', ['title' => 'Access Control']);
    }
}
