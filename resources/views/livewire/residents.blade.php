<div class="page">
    <div class="page-heading">
        <div><p>Constituent Registry</p><h1>Residents Management</h1><span>Maintain accurate resident identities, eligibility, and household membership.</span></div>
        @can('residents.manage')<button class="primary-button" wire:click="create"><x-heroicon-o-user-plus class="button-icon" /> Register Resident</button>@endcan
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif

    <div class="stats-grid compact">
        <article class="stat-card"><span>Total Residents</span><strong>{{ number_format($totalResidents) }}</strong><small>Registered records</small></article>
        <article class="stat-card"><span>Active Records</span><strong>{{ number_format($activeResidents) }}</strong><small>Current constituents</small></article>
        <article class="stat-card"><span>Senior Citizens</span><strong>{{ number_format($seniorCount) }}</strong><small>Protected encrypted status</small></article>
        <article class="stat-card"><span>Without Household</span><strong>{{ number_format($unassignedCount) }}</strong><small>Needs household assignment</small></article>
    </div>

    <section class="panel table-panel">
        <div class="table-tools household-tools">
            <div><strong>Resident Registry</strong><span>Search and filter the complete master list</span></div>
            <div class="registry-filters">
                <input wire:model.live.debounce.300ms="search" placeholder="Search name, ID, household...">
                <select wire:model.live="purok"><option value="">All puroks</option>@foreach($lookupOptions['purok'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="status"><option value="">All statuses</option>@foreach($lookupOptions['status'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="household"><option value="">All households</option><option value="assigned">Assigned</option><option value="unassigned">Unassigned</option></select>
                @if($search || $purok || $status || $household)<button class="filter-reset" wire:click="resetFilters">Clear</button>@endif
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Resident</th><th>Resident ID</th><th>Household</th><th>Location</th><th>Profile</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($residents as $resident)
                    <tr wire:key="resident-{{ $resident->id }}">
                        <td><strong>{{ $resident->full_name }}</strong><small>{{ $resident->contact_number ?: 'No contact number' }}</small></td>
                        <td>{{ $resident->resident_no }}<small>Age {{ $resident->birth_date->age }}</small></td>
                        <td>@if($resident->household)<strong>{{ $resident->household->household_no }}</strong><small>{{ $resident->relationship_to_head ?: 'Member' }}</small>@else<span class="muted-label">Unassigned</span>@endif</td>
                        <td>{{ $resident->purok }}<small>{{ $resident->address }}</small></td>
                        <td>{{ $resident->sex }} · {{ $resident->civil_status }}<small>{{ $resident->occupation ?: 'Occupation not provided' }}</small></td>
                        <td><span class="badge {{ strtolower($resident->status) }}">{{ $resident->status }}</span></td>
                        <td class="row-actions">
                            @can('residents.manage')
                                <button class="link-button" wire:click="edit({{ $resident->id }})">Edit</button>
                                <button class="link-button {{ $resident->status === 'Active' ? 'danger' : '' }}" wire:click="toggleStatus({{ $resident->id }})" wire:confirm="Change this resident's status?">{{ $resident->status === 'Active' ? 'Deactivate' : 'Activate' }}</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No residents match the selected filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $residents->links() }}
    </section>

    @if($showForm)
        <div class="modal-backdrop">
            <form wire:submit="save" class="modal resident-modal">
                <div class="modal-head"><div><p>{{ $editingId ? 'Update' : 'New' }} Resident</p><h2>Resident Information</h2></div><button type="button" wire:click="$set('showForm', false)" aria-label="Close">×</button></div>
                <div class="form-section-title"><x-heroicon-o-identification class="section-icon" /><div><strong>Personal information</strong><span>Required identity and demographic details</span></div></div>
                <div class="form-grid resident-form-grid">
                    @foreach([['resident_no','Resident ID','text'],['first_name','First name','text'],['middle_name','Middle name','text'],['last_name','Last name','text'],['birth_date','Birth date','date'],['contact_number','Mobile number','tel'],['occupation','Occupation','text']] as $field)
                        <label><span>{{ $field[1] }}</span><input type="{{ $field[2] }}" wire:model="form.{{ $field[0] }}" @if($field[0] === 'contact_number') placeholder="09171234567" @endif>@error('form.'.$field[0])<em>{{ $message }}</em>@enderror</label>
                    @endforeach
                    <label><span>Sex</span><select wire:model="form.sex">@foreach($lookupOptions['sex'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Civil status</span><select wire:model="form.civil_status">@foreach($lookupOptions['civil_status'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Purok</span><select wire:model="form.purok">@foreach($lookupOptions['purok'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label class="wide"><span>Complete address</span><input wire:model="form.address" placeholder="House number, street, and landmark">@error('form.address')<em>{{ $message }}</em>@enderror</label>
                </div>
                <div class="form-section-title"><x-heroicon-o-home-modern class="section-icon" /><div><strong>Household assignment</strong><span>Connect this resident to a registered household</span></div></div>
                <div class="form-grid resident-form-grid compact-form-grid">
                    <label><span>Household</span><select wire:model.live="form.household_id"><option value="">Not assigned</option>@foreach($households as $item)<option value="{{ $item->id }}">{{ $item->household_no }} · {{ $item->purok }}</option>@endforeach</select>@error('form.household_id')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Relationship to household head</span><select wire:model="form.relationship_to_head" @disabled(empty($form['household_id']))><option value="">Select relationship</option>@foreach($lookupOptions['relationship'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('form.relationship_to_head')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Record status</span><select wire:model="form.status">@foreach($lookupOptions['status'] as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                </div>
                <div class="form-section-title"><x-heroicon-o-check-badge class="section-icon" /><div><strong>Eligibility flags</strong><span>Sensitive classifications are encrypted in the database</span></div></div>
                <div class="checks eligibility-checks">
                    <label><input type="checkbox" wire:model="form.is_voter"><span><strong>Registered voter</strong><small>Eligible local voter</small></span></label>
                    <label><input type="checkbox" wire:model="form.is_senior"><span><strong>Senior citizen</strong><small>60 years old or above</small></span></label>
                    <label><input type="checkbox" wire:model="form.is_pwd"><span><strong>PWD member</strong><small>Registered person with disability</small></span></label>
                </div>
                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('showForm', false)">Cancel</button><button class="primary-button">Save Resident</button></div>
            </form>
        </div>
    @endif
</div>
