<div class="page">
    <div class="page-heading">
        <div><p>Community Concerns</p><h1>Complaints Management</h1><span>Receive, assess, mediate, resolve, or endorse community complaints.</span></div>
        @can('complaints.manage')<button class="primary-button" wire:click="create"><x-heroicon-o-chat-bubble-left-ellipsis class="button-icon" /> Receive Complaint</button>@endcan
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif

    <div class="stats-grid compact">
        <article class="stat-card"><span>Total Complaints</span><strong>{{ number_format($totalComplaints) }}</strong><small>All recorded concerns</small></article>
        <article class="stat-card"><span>Open Cases</span><strong>{{ number_format($openComplaints) }}</strong><small>Requires action</small></article>
        <article class="stat-card"><span>Scheduled</span><strong>{{ number_format($scheduledComplaints) }}</strong><small>Upcoming assessment or mediation</small></article>
        <article class="stat-card"><span>Completed</span><strong>{{ number_format($resolvedComplaints) }}</strong><small>Resolved, dismissed, or endorsed</small></article>
    </div>

    <section class="panel table-panel">
        <div class="table-tools household-tools">
            <div><strong>Complaint Registry</strong><span>Intake, mediation, and endorsement tracking</span></div>
            <div class="registry-filters complaint-filters">
                <input wire:model.live.debounce.300ms="search" placeholder="Search number, parties, location...">
                <select wire:model.live="category"><option value="">All categories</option>@foreach($categories as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="priority"><option value="">All priorities</option>@foreach($priorities as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="status"><option value="">All statuses</option>@foreach($complaintStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                @if($search || $category || $priority || $status)<button class="filter-reset" wire:click="resetFilters">Clear</button>@endif
            </div>
        </div>
        <div class="table-wrap">
            <table class="complaint-table">
                <thead><tr><th>Complaint</th><th>Parties</th><th>Category</th><th>Location</th><th>Priority</th><th>Status</th><th>Assignment</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($complaints as $complaint)
                    <tr wire:key="complaint-{{ $complaint->id }}">
                        <td><strong>{{ $complaint->complaint_no }}</strong><small>{{ $complaint->filed_at->format('M d, Y') }} · {{ $complaint->intake_channel }}</small></td>
                        <td><strong>{{ $complaint->complainant_name }}</strong><small>Against: {{ $complaint->respondent_name }}</small></td>
                        <td>{{ $complaint->category }}<small>{{ Str::limit($complaint->narrative, 60) }}</small></td>
                        <td>{{ $complaint->location }}</td>
                        <td><span class="severity-badge severity-{{ strtolower($complaint->priority) }}">{{ $complaint->priority }}</span></td>
                        <td><span class="badge complaint-status-{{ Str::slug($complaint->status) }}">{{ $complaint->status }}</span>@if($complaint->blotter)<small><a href="{{ route('blotters', ['search' => $complaint->blotter->case_no]) }}">{{ $complaint->blotter->case_no }}</a></small>@endif</td>
                        <td>{{ $complaint->assignee?->name ?? 'Unassigned' }}@if($complaint->scheduled_at)<small>{{ $complaint->scheduled_at->format('M d · h:i A') }}</small>@endif</td>
                        <td class="row-actions">
                            @can('complaints.manage')<button class="link-button" wire:click="edit({{ $complaint->id }})">View / Edit</button>@endcan
                            @if(!$complaint->blotter_id && !in_array($complaint->status, ['Resolved','Dismissed']))
                                @can('blotters.manage')<button class="link-button endorse-button" wire:click="endorseToBlotter({{ $complaint->id }})" wire:confirm="Create a formal blotter case from this complaint?">Endorse</button>@endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No complaints match the selected filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $complaints->links() }}
    </section>

    @if($showForm)
        <div class="modal-backdrop">
            <form wire:submit="save" class="modal complaint-modal">
                <div class="modal-head"><div><p>{{ $editingId ? 'Update' : 'New' }} Complaint</p><h2>Complaint Intake Form</h2><span>Record the concern objectively and protect confidential contact information.</span></div><button type="button" wire:click="$set('showForm', false)" aria-label="Close">×</button></div>

                <div class="form-section-title"><x-heroicon-o-user-group class="section-icon" /><div><strong>Parties</strong><span>Complainant and respondent information</span></div></div>
                <div class="form-grid complaint-form-grid">
                    <label><span>Complaint number</span><input wire:model="form.complaint_no">@error('form.complaint_no')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Date filed</span><input type="date" wire:model="form.filed_at">@error('form.filed_at')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Registered complainant (optional)</span><select wire:model.live="form.complainant_resident_id"><option value="">Walk-in / External complainant</option>@foreach($residents as $resident)<option value="{{ $resident->id }}">{{ $resident->full_name }} · {{ $resident->resident_no }}</option>@endforeach</select></label>
                    <label><span>Complainant name</span><input wire:model="form.complainant_name">@error('form.complainant_name')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Mobile number</span><input type="tel" wire:model="form.complainant_contact" placeholder="09171234567">@error('form.complainant_contact')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Respondent name</span><input wire:model="form.respondent_name">@error('form.respondent_name')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="form-section-title"><x-heroicon-o-document-text class="section-icon" /><div><strong>Complaint details</strong><span>Nature, location, narrative, and requested action</span></div></div>
                <div class="form-grid complaint-form-grid">
                    <label><span>Category</span><select wire:model="form.category">@foreach($categories as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Intake channel</span><select wire:model="form.intake_channel">@foreach($channels as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Priority</span><select wire:model="form.priority">@foreach($priorities as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Location</span><input wire:model="form.location">@error('form.location')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Complaint narrative</span><textarea wire:model="form.narrative" rows="4" placeholder="Provide a clear factual account of the complaint"></textarea>@error('form.narrative')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Desired action</span><textarea wire:model="form.desired_action" rows="2" placeholder="What assistance or outcome is being requested?"></textarea>@error('form.desired_action')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="form-section-title"><x-heroicon-o-scale class="section-icon" /><div><strong>Assessment and resolution</strong><span>Assignment, schedule, outcome, or endorsement</span></div></div>
                <div class="form-grid complaint-form-grid">
                    <label><span>Status</span><select wire:model.live="form.status">@foreach($complaintStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Assigned officer</span><select wire:model="form.assigned_to"><option value="">Unassigned</option>@foreach($assignees as $assignee)<option value="{{ $assignee->id }}">{{ $assignee->name }} · {{ $assignee->getRoleNames()->first() }}</option>@endforeach</select></label>
                    <label class="wide"><span>Assessment / mediation schedule @if(($form['status'] ?? '') === 'Scheduled')<b class="required-note">Required</b>@endif</span><input type="datetime-local" wire:model="form.scheduled_at">@error('form.scheduled_at')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Resolution or disposition @if(in_array($form['status'] ?? '', ['Resolved','Dismissed']))<b class="required-note">Required</b>@endif</span><textarea wire:model="form.resolution" rows="3" placeholder="Document agreements, outcome, dismissal reason, or follow-up"></textarea>@error('form.resolution')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('showForm', false)">Cancel</button><button class="primary-button">{{ $editingId ? 'Update Complaint' : 'Record Complaint' }}</button></div>
            </form>
        </div>
    @endif
</div>
