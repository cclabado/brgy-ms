<div class="page">
    <div class="page-heading">
        <div><p>Community Registry</p><h1>Household Management</h1><span>Organize families, household heads, members, and living conditions.</span></div>
        @can('households.manage')<button class="primary-button" wire:click="create"><x-heroicon-o-plus class="button-icon" /> Register Household</button>@endcan
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif

    <div class="stats-grid compact">
        <article class="stat-card"><span>Total Households</span><strong>{{ number_format($totalHouseholds) }}</strong><small>Registered family units</small></article>
        <article class="stat-card"><span>Active Households</span><strong>{{ number_format($activeHouseholds) }}</strong><small>Currently residing</small></article>
        <article class="stat-card"><span>Assigned Residents</span><strong>{{ number_format($assignedResidents) }}</strong><small>Linked to a household</small></article>
        <article class="stat-card"><span>Unassigned Residents</span><strong>{{ number_format($unassignedResidents) }}</strong><small>Needs household assignment</small></article>
    </div>

    <section class="panel table-panel">
        <div class="table-tools household-tools">
            <div><strong>Household Registry</strong><span>Heads, members, addresses, and household status</span></div>
            <div class="registry-filters">
                <input wire:model.live.debounce.300ms="search" placeholder="Search ID, head, or address...">
                <select wire:model.live="purok"><option value="">All puroks</option>@foreach($lookupOptions['purok'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="status"><option value="">All statuses</option>@foreach($lookupOptions['status'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                @if($search || $purok || $status)<button class="filter-reset" wire:click="resetFilters">Clear</button>@endif
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Household</th><th>Household Head</th><th>Location</th><th>Members</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($households as $household)
                    <tr wire:key="household-{{ $household->id }}">
                        <td><strong>{{ $household->household_no }}</strong><small>{{ $household->housing_type ?: 'Housing type not set' }} · {{ $household->tenure_status ?: 'Tenure not set' }}</small></td>
                        <td>{{ $household->head?->full_name ?? 'Not assigned' }}<small>{{ $household->head?->contact_number ?: 'No household head yet' }}</small></td>
                        <td>{{ $household->purok }}<small>{{ $household->address }}</small></td>
                        <td><strong>{{ $household->members_count }}</strong><small>{{ Str::plural('resident', $household->members_count) }}</small></td>
                        <td><span class="badge {{ strtolower($household->status) }}">{{ $household->status }}</span></td>
                        <td class="row-actions">
                            <button class="link-button" wire:click="manageMembers({{ $household->id }})">Members</button>
                            @can('households.manage')
                                <button class="link-button" wire:click="edit({{ $household->id }})">Edit</button>
                                <button class="link-button {{ $household->status === 'Active' ? 'danger' : '' }}" wire:click="toggleStatus({{ $household->id }})" wire:confirm="Change this household's status?">{{ $household->status === 'Active' ? 'Deactivate' : 'Activate' }}</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No households match the selected filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $households->links() }}
    </section>

    @if($showForm)
        <div class="modal-backdrop">
            <form wire:submit="save" class="modal">
                <div class="modal-head"><div><p>{{ $editingId ? 'Update' : 'New' }} Household</p><h2>Household Information</h2></div><button type="button" wire:click="$set('showForm', false)" aria-label="Close">×</button></div>
                <div class="form-grid">
                    <label><span>Household ID</span><input wire:model="form.household_no">@error('form.household_no')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Purok</span><select wire:model="form.purok">@foreach($lookupOptions['purok'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('form.purok')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Complete address</span><input wire:model="form.address" placeholder="House number, street, and landmark">@error('form.address')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Housing type</span><select wire:model="form.housing_type">@foreach($lookupOptions['housing_type'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Tenure status</span><select wire:model="form.tenure_status">@foreach($lookupOptions['tenure_status'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Water source</span><select wire:model="form.water_source">@foreach($lookupOptions['water_source'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Toilet facility</span><select wire:model="form.toilet_facility">@foreach($lookupOptions['toilet_facility'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Status</span><select wire:model="form.status">@foreach($lookupOptions['status'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label class="check-card"><input type="checkbox" wire:model="form.has_electricity"><span><strong>Electricity available</strong><small>Household has an electrical connection</small></span></label>
                    <label class="wide"><span>Notes</span><textarea wire:model="form.notes" rows="3" placeholder="Optional household notes"></textarea>@error('form.notes')<em>{{ $message }}</em>@enderror</label>
                </div>
                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('showForm', false)">Cancel</button><button class="primary-button">Save Household</button></div>
            </form>
        </div>
    @endif

    @if($showMembers && $selectedHousehold)
        <div class="modal-backdrop">
            <section class="modal household-members-modal">
                <div class="modal-head"><div><p>{{ $selectedHousehold->household_no }}</p><h2>Household Members</h2><span>{{ $selectedHousehold->address }}</span></div><button type="button" wire:click="$set('showMembers', false)" aria-label="Close">×</button></div>
                @if(session('member_success'))<div class="alert member-alert">✓ {{ session('member_success') }}</div>@endif
                @can('households.manage')
                    <form wire:submit="addMember" class="member-assignment">
                        <label><span>Resident</span><select wire:model="memberResidentId"><option value="">Select a resident</option>@foreach($availableResidents as $resident)<option value="{{ $resident->id }}">{{ $resident->full_name }} · {{ $resident->resident_no }}</option>@endforeach</select>@error('memberResidentId')<em>{{ $message }}</em>@enderror</label>
                        <label><span>Relationship to head</span><select wire:model="memberRelationship">@foreach($lookupOptions['relationship'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                        <button class="primary-button">Add Member</button>
                    </form>
                @endcan
                <div class="member-list">
                    @forelse($selectedHousehold->members as $member)
                        <div class="member-row" wire:key="member-{{ $member->id }}">
                            <span class="member-avatar">{{ strtoupper(substr($member->first_name, 0, 1).substr($member->last_name, 0, 1)) }}</span>
                            <div><strong>{{ $member->full_name }}</strong><small>{{ $member->resident_no }} · {{ $member->relationship_to_head ?: 'Member' }}</small></div>
                            @if($selectedHousehold->head_resident_id === $member->id)<span class="head-badge">Household Head</span>@endif
                            @can('households.manage')<button class="link-button danger" wire:click="removeMember({{ $member->id }})" wire:confirm="Remove this resident from the household?">Remove</button>@endcan
                        </div>
                    @empty
                        <div class="empty">No residents have been assigned to this household.</div>
                    @endforelse
                </div>
                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('showMembers', false)">Done</button></div>
            </section>
        </div>
    @endif
</div>
