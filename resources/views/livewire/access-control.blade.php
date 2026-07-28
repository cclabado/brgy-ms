<div class="page">
    <div class="page-heading">
        <div><p>Security Administration</p><h1>Role & Module Access</h1><span>Assign staff roles and control exactly which modules each role can access.</span></div>
        <div class="privacy-badge"><x-heroicon-o-lock-closed class="button-icon" /> {{ $isAdmin ? 'Administrator controls enabled' : 'Administrator-managed matrix' }}</div>
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif

    <div class="role-summary-grid">
        @foreach($rolePolicies as $roleName => $policy)
            <article class="role-summary-card role-{{ Str::slug($roleName) }}">
                <span class="role-summary-icon">
                    @switch($roleName)
                        @case('Admin') <x-heroicon-o-key /> @break
                        @case('Captain') <x-heroicon-o-shield-check /> @break
                        @case('Secretary') <x-heroicon-o-document-text /> @break
                        @case('Treasurer') <x-heroicon-o-banknotes /> @break
                        @default <x-heroicon-o-heart />
                    @endswitch
                </span>
                <div><strong>{{ $roleName }}</strong><span>{{ $policy['description'] }}</span></div>
                <b>{{ $users->filter(fn($user) => $user->hasRole($roleName))->count() }} staff</b>
            </article>
        @endforeach
    </div>

    <section class="panel access-panel">
        <div class="access-panel-head"><div><strong>Module Access Matrix</strong><span>{{ $isAdmin ? 'Choose an access level, then save the affected role. Changes take effect immediately.' : 'Permissions are enforced on navigation, routes, and record actions. Only administrators can change this matrix.' }}</span></div><div class="access-legend"><i class="access-full">Manage</i><i class="access-view">View</i><i class="access-none">No access</i></div></div>
        <div class="table-wrap">
            <table class="access-matrix editable-access-matrix">
                <thead><tr><th>Module</th>@foreach(array_keys($rolePolicies) as $roleName)<th><span>{{ $roleName }}</span>@if($roleName === 'Admin')<small>Protected</small>@elseif($isAdmin)<button wire:click="saveRoleAccess('{{ $roleName }}')" wire:loading.attr="disabled" wire:target="saveRoleAccess('{{ $roleName }}')">Save</button>@endif</th>@endforeach</tr></thead>
                <tbody>
                @foreach($modules as $moduleKey => $module)
                    <tr>
                        <td><strong>{{ $module['label'] }}</strong><small>{{ $module['description'] }}</small></td>
                        @foreach(array_keys($rolePolicies) as $roleName)
                            <td>
                                @php($level = $accessSelections[$roleName][$moduleKey] ?? 'none')
                                @if($isAdmin && $roleName !== 'Admin')
                                    <select class="access-level-select access-select-{{ $level }}" wire:model.live="accessSelections.{{ $roleName }}.{{ $moduleKey }}" aria-label="{{ $roleName }} access to {{ $module['label'] }}">
                                        <option value="none">No access</option>
                                        @if(collect($module['permissions'])->contains(fn($permission) => str_ends_with($permission, '.view')))<option value="view">View only</option>@endif
                                        <option value="manage">Manage</option>
                                    </select>
                                @else
                                <span class="access-pill access-{{ $level === 'manage' ? 'full' : $level }}">
                                    @if($level === 'manage')
                                        <x-heroicon-o-check-circle /> Manage
                                    @elseif($level === 'view')
                                        <x-heroicon-o-eye /> View
                                    @else
                                        <x-heroicon-o-minus-circle /> None
                                    @endif
                                </span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($isAdmin)
            <div class="access-role-actions">
                <div><x-heroicon-o-shield-check /><span><strong>Admin access is protected.</strong> Administrators always retain every module and security function.</span></div>
                <div class="access-reset-group"><span>Restore defaults:</span>@foreach(array_keys($rolePolicies) as $roleName)@if($roleName !== 'Admin')<button wire:click="resetRoleAccess('{{ $roleName }}')" wire:confirm="Restore the default {{ $roleName }} access policy?">{{ $roleName }}</button>@endif @endforeach</div>
            </div>
        @endif
    </section>

    <section class="panel access-panel staff-access-panel">
        <div class="access-panel-head"><div><strong>Staff Role Assignment</strong><span>Changing a role immediately updates the user’s sidebar, routes, and permitted actions.</span></div></div>
        <div class="staff-role-list">
            @foreach($users as $user)
                <div class="staff-role-row" wire:key="staff-role-{{ $user->id }}">
                    <span class="member-avatar">{{ collect(explode(' ', $user->name))->map(fn($name) => strtoupper(substr($name, 0, 1)))->take(2)->join('') }}</span>
                    <div class="staff-identity"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span></div>
                    <div class="staff-current-role"><span>Current access</span><strong>{{ $user->getRoleNames()->first() }}</strong></div>
                    <div class="staff-role-control">
                        <select wire:model="roleSelections.{{ $user->id }}" @disabled($user->is(auth()->user()))>
                            @foreach(array_keys($rolePolicies) as $roleName)<option>{{ $roleName }}</option>@endforeach
                        </select>
                        <button class="primary-button" wire:click="saveRole({{ $user->id }})" @disabled($user->is(auth()->user()))>Apply Role</button>
                        @error('roleSelections.'.$user->id)<em>{{ $message }}</em>@enderror
                    </div>
                    @if($user->is(auth()->user()))<span class="signed-in-label">Signed in</span>@endif
                </div>
            @endforeach
        </div>
    </section>
</div>
