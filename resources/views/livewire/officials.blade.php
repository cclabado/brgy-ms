<div class="page">
    <div class="page-heading">
        <div><p>Barangay Governance</p><h1>Barangay Officials</h1><span>Maintain the official roster, committees, responsibilities, and term history.</span></div>
        @can('officials.manage')<button class="primary-button" wire:click="create"><x-heroicon-o-user-plus class="button-icon" /> Add Official</button>@endcan
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif

    <div class="stats-grid compact officials-stats">
        <article class="stat-card"><span>Active Officials</span><strong>{{ number_format($activeCount) }}</strong><small>Current governing roster</small></article>
        <article class="stat-card"><span>Terms Ending Soon</span><strong>{{ number_format($endingSoonCount) }}</strong><small>Within the next six months</small></article>
        <article class="stat-card"><span>Linked Accounts</span><strong>{{ number_format($linkedAccountsCount) }}</strong><small>Connected system users</small></article>
        <article class="stat-card"><span>Total Records</span><strong>{{ number_format($officials->total()) }}</strong><small>Current filtered registry</small></article>
    </div>

    @if($activeRoster->isNotEmpty())
        <section class="official-roster-section">
            <div class="section-heading"><div><strong>Current Official Roster</strong><span>Ordered by office and display priority</span></div></div>
            <div class="official-roster-grid">
                @foreach($activeRoster as $official)
                    <article class="official-card {{ $official->position === 'Punong Barangay' ? 'official-card-captain' : '' }}">
                        <span class="official-avatar">{{ $official->initials }}</span>
                        <div><strong>{{ $official->full_name }}</strong><span>{{ $official->position }}</span></div>
                        <small>{{ $official->committee ?: 'General Administration' }}</small>
                        <p>{{ $official->term_start->format('Y') }}–{{ $official->term_end->format('Y') }} Term</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="panel table-panel">
        <div class="table-tools household-tools">
            <div><strong>Officials Registry</strong><span>Active and historical term records</span></div>
            <div class="registry-filters official-filters">
                <input wire:model.live.debounce.300ms="search" placeholder="Search official, position, committee...">
                <select wire:model.live="position"><option value="">All positions</option>@foreach($positions as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="status"><option value="">All statuses</option>@foreach($officialStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                @if($search || $position || $status)<button class="filter-reset" wire:click="resetFilters">Clear</button>@endif
            </div>
        </div>
        <div class="table-wrap">
            <table class="officials-table">
                <thead><tr><th>Official</th><th>Position</th><th>Committee</th><th>Term</th><th>Links</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($officials as $official)
                    <tr wire:key="official-{{ $official->id }}">
                        <td><strong>{{ $official->full_name }}</strong><small>{{ $official->official_no }} · {{ $official->contact_number ?: 'No contact' }}</small></td>
                        <td>{{ $official->position }}<small>Display order {{ $official->sort_order }}</small></td>
                        <td>{{ $official->committee ?: 'Not assigned' }}</td>
                        <td>{{ $official->term_start->format('M d, Y') }}<small>Until {{ $official->term_end->format('M d, Y') }}</small></td>
                        <td>@if($official->resident)<strong>{{ $official->resident->resident_no }}</strong><small>Resident record</small>@elseif($official->user)<strong>{{ $official->user->email }}</strong><small>Staff account</small>@else<span class="muted-label">Manual record</span>@endif</td>
                        <td><span class="badge official-status-{{ Str::slug($official->status) }}">{{ $official->status }}</span></td>
                        <td class="row-actions">@can('officials.manage')<button class="link-button" wire:click="edit({{ $official->id }})">Edit</button><button class="link-button {{ $official->status === 'Active' ? 'danger' : '' }}" wire:click="toggleStatus({{ $official->id }})" wire:confirm="Change this official's active status?">{{ $official->status === 'Active' ? 'Deactivate' : 'Activate' }}</button>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No official records match the selected filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $officials->links() }}
    </section>

    @if($showForm)
        <div class="modal-backdrop">
            <form wire:submit="save" class="modal official-modal">
                <div class="modal-head"><div><p>{{ $editingId ? 'Update' : 'New' }} Official</p><h2>Official & Term Record</h2><span>Link existing records when available to avoid duplicate personal data.</span></div><button type="button" wire:click="$set('showForm', false)" aria-label="Close">×</button></div>

                <div class="form-section-title"><x-heroicon-o-identification class="section-icon" /><div><strong>Identity and account links</strong><span>Contact numbers are encrypted in the database</span></div></div>
                <div class="form-grid official-form-grid">
                    <label><span>Official ID</span><input wire:model="form.official_no">@error('form.official_no')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Resident record (optional)</span><select wire:model.live="form.resident_id"><option value="">Not linked</option>@foreach($residents as $resident)<option value="{{ $resident->id }}">{{ $resident->full_name }} · {{ $resident->resident_no }}</option>@endforeach</select></label>
                    <label><span>System account (optional)</span><select wire:model.live="form.user_id"><option value="">Not linked</option>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }} · {{ $user->getRoleNames()->first() }}</option>@endforeach</select></label>
                    <label><span>Full name</span><input wire:model="form.full_name">@error('form.full_name')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Contact number</span><input type="tel" wire:model="form.contact_number" placeholder="09171234567">@error('form.contact_number')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Email</span><input type="email" wire:model="form.email">@error('form.email')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="form-section-title"><x-heroicon-o-building-library class="section-icon" /><div><strong>Office and term</strong><span>Position, committee assignment, and service period</span></div></div>
                <div class="form-grid official-form-grid">
                    <label><span>Position</span><select wire:model="form.position">@foreach($positions as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Committee</span><select wire:model="form.committee"><option value="">Not assigned</option>@foreach($committees as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('form.committee')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Term start</span><input type="date" wire:model="form.term_start">@error('form.term_start')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Term end</span><input type="date" wire:model="form.term_end">@error('form.term_end')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Status</span><select wire:model="form.status">@foreach($officialStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Display order</span><input type="number" min="1" max="999" wire:model="form.sort_order">@error('form.sort_order')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Responsibilities</span><textarea wire:model="form.responsibilities" rows="3" placeholder="Primary duties and assigned programs"></textarea>@error('form.responsibilities')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Remarks</span><textarea wire:model="form.remarks" rows="3"></textarea>@error('form.remarks')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('showForm', false)">Cancel</button><button class="primary-button">Save Official</button></div>
            </form>
        </div>
    @endif
</div>
