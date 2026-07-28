<div class="page">
    <div class="page-heading">
        <div><p>Public Safety Operations</p><h1>Incident Reports</h1><span>Document emergencies, accidents, hazards, and barangay response actions.</span></div>
        @can('incidents.manage')<button class="primary-button" wire:click="create"><x-heroicon-o-document-plus class="button-icon" /> File Incident Report</button>@endcan
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif

    <div class="stats-grid compact">
        <article class="stat-card"><span>Total Reports</span><strong>{{ number_format($totalIncidents) }}</strong><small>All recorded incidents</small></article>
        <article class="stat-card"><span>Open Incidents</span><strong>{{ number_format($openIncidents) }}</strong><small>Requires monitoring</small></article>
        <article class="stat-card incident-critical"><span>Critical & Open</span><strong>{{ number_format($criticalIncidents) }}</strong><small>Immediate attention</small></article>
        <article class="stat-card"><span>Resolved</span><strong>{{ number_format($resolvedIncidents) }}</strong><small>Completed response</small></article>
    </div>

    <section class="panel table-panel">
        <div class="table-tools household-tools">
            <div><strong>Incident Registry</strong><span>Operational reports and response tracking</span></div>
            <div class="registry-filters incident-filters">
                <input wire:model.live.debounce.300ms="search" placeholder="Search report, reporter, location...">
                <select wire:model.live="type"><option value="">All incident types</option>@foreach($incidentTypes as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="severity"><option value="">All severities</option>@foreach($incidentSeverities as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="status"><option value="">All statuses</option>@foreach($incidentStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                @if($search || $type || $severity || $status)<button class="filter-reset" wire:click="resetFilters">Clear</button>@endif
            </div>
        </div>
        <div class="table-wrap">
            <table class="incident-table">
                <thead><tr><th>Report</th><th>Incident</th><th>Reporter</th><th>Location</th><th>Severity</th><th>Status</th><th>Assigned To</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($incidents as $incident)
                    <tr wire:key="incident-{{ $incident->id }}">
                        <td><strong>{{ $incident->incident_no }}</strong><small>{{ $incident->occurred_at->format('M d, Y · h:i A') }}</small></td>
                        <td><strong>{{ $incident->incident_type }}</strong><small class="incident-description">{{ Str::limit($incident->description, 70) }}</small></td>
                        <td>{{ $incident->reporter_name }}<small>{{ $incident->reporter ? $incident->reporter->resident_no : 'Walk-in / External' }}</small></td>
                        <td>{{ $incident->location }}</td>
                        <td><span class="severity-badge severity-{{ strtolower($incident->severity) }}">{{ $incident->severity }}</span></td>
                        <td><span class="badge incident-status-{{ Str::slug($incident->status) }}">{{ $incident->status }}</span></td>
                        <td>{{ $incident->assignee?->name ?? 'Unassigned' }}</td>
                        <td>@can('incidents.manage')<button class="link-button" wire:click="edit({{ $incident->id }})">View / Edit</button>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No incident reports match the selected filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $incidents->links() }}
    </section>

    @if($showForm)
        <div class="modal-backdrop">
            <form wire:submit="save" class="modal incident-modal">
                <div class="modal-head"><div><p>{{ $editingId ? 'Update' : 'New' }} Incident</p><h2>Incident Report</h2><span>Fields marked with required validation must be completed.</span></div><button type="button" wire:click="$set('showForm', false)" aria-label="Close">×</button></div>

                <div class="form-section-title"><x-heroicon-o-clipboard-document-list class="section-icon" /><div><strong>Incident details</strong><span>When, where, and what happened</span></div></div>
                <div class="form-grid incident-form-grid">
                    <label><span>Incident number</span><input wire:model="form.incident_no">@error('form.incident_no')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Date and time occurred</span><input type="datetime-local" wire:model="form.occurred_at">@error('form.occurred_at')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Incident type</span><select wire:model="form.incident_type">@foreach($incidentTypes as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('form.incident_type')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Severity</span><select wire:model="form.severity">@foreach($incidentSeverities as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label class="wide"><span>Exact location</span><input wire:model="form.location" placeholder="Street, purok, landmark, or facility">@error('form.location')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Description</span><textarea wire:model="form.description" rows="4" placeholder="Provide a clear factual account of the incident"></textarea>@error('form.description')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Involved parties</span><textarea wire:model="form.involved_parties" rows="2" placeholder="Names and roles of people involved, if known"></textarea>@error('form.involved_parties')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Witnesses</span><textarea wire:model="form.witnesses" rows="2" placeholder="Witness names and available contact information"></textarea>@error('form.witnesses')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="form-section-title"><x-heroicon-o-user class="section-icon" /><div><strong>Reporter information</strong><span>Reporter contact is encrypted in the database</span></div></div>
                <div class="form-grid incident-form-grid compact-form-grid">
                    <label><span>Registered resident (optional)</span><select wire:model.live="form.reporter_resident_id"><option value="">Walk-in / External reporter</option>@foreach($residents as $resident)<option value="{{ $resident->id }}">{{ $resident->full_name }} · {{ $resident->resident_no }}</option>@endforeach</select></label>
                    <label><span>Reporter name</span><input wire:model="form.reporter_name">@error('form.reporter_name')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Mobile number</span><input type="tel" wire:model="form.reporter_contact" placeholder="09171234567">@error('form.reporter_contact')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="form-section-title"><x-heroicon-o-shield-check class="section-icon" /><div><strong>Response and resolution</strong><span>Assign responsibility and maintain a complete response record</span></div></div>
                <div class="form-grid incident-form-grid">
                    <label><span>Status</span><select wire:model.live="form.status">@foreach($incidentStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Assigned officer</span><select wire:model="form.assigned_to"><option value="">Unassigned</option>@foreach($assignees as $assignee)<option value="{{ $assignee->id }}">{{ $assignee->name }} · {{ $assignee->getRoleNames()->first() }}</option>@endforeach</select>@error('form.assigned_to')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Actions taken</span><textarea wire:model="form.actions_taken" rows="3" placeholder="Dispatch, first aid, coordination, notices, or other response actions"></textarea>@error('form.actions_taken')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Resolution summary @if(in_array($form['status'] ?? '', ['Resolved','Closed']))<b class="required-note">Required</b>@endif</span><textarea wire:model="form.resolution" rows="3" placeholder="Final outcome, referrals, and follow-up requirements"></textarea>@error('form.resolution')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('showForm', false)">Cancel</button><button class="primary-button">{{ $editingId ? 'Update Report' : 'File Report' }}</button></div>
            </form>
        </div>
    @endif
</div>
