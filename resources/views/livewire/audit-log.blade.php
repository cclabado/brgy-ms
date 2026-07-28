<div class="page audit-page">
    <div class="page-heading audit-page-heading">
        <div><p>Administrative Oversight</p><h1>Audit Trail</h1><span>Review who changed system records, what was affected, and when it occurred.</span></div>
        <div class="privacy-badge"><x-heroicon-o-shield-check class="button-icon" /> Tamper-resistant activity log</div>
    </div>

    <div class="audit-summary-grid">
        <article class="audit-summary-card blue"><b><x-heroicon-o-clipboard-document-list /></b><div><span>Total Events</span><strong>{{ number_format($totalActivities) }}</strong><small>Complete recorded history</small></div></article>
        <article class="audit-summary-card green"><b><x-heroicon-o-bolt /></b><div><span>Today</span><strong>{{ number_format($activitiesToday) }}</strong><small>{{ now()->format('F d, Y') }}</small></div></article>
        <article class="audit-summary-card violet"><b><x-heroicon-o-calendar-days /></b><div><span>This Week</span><strong>{{ number_format($activitiesThisWeek) }}</strong><small>Since {{ now()->startOfWeek()->format('M d') }}</small></div></article>
        <article class="audit-summary-card amber"><b><x-heroicon-o-user-group /></b><div><span>Active Staff</span><strong>{{ number_format($activeActors) }}</strong><small>Actors during the last 30 days</small></div></article>
    </div>

    <section class="panel audit-panel">
        <div class="audit-panel-head">
            <div><span>System Accountability</span><h2>Activity history</h2><p>{{ number_format($filteredCount) }} {{ Str::plural('event', $filteredCount) }} match the current view.</p></div>
            <div class="audit-integrity"><i></i><span>Logging active</span></div>
        </div>

        <div class="audit-filters">
            <label class="audit-search"><x-heroicon-o-magnifying-glass /><input wire:model.live.debounce.300ms="search" placeholder="Search action, record, or staff..."></label>
            <select wire:model.live="logName"><option value="">All modules</option>@foreach($logNames as $name)<option value="{{ $name }}">{{ Str::headline($name) }}</option>@endforeach</select>
            <select wire:model.live="event"><option value="">All actions</option>@foreach($events as $name)<option value="{{ $name }}">{{ Str::headline($name) }}</option>@endforeach</select>
            <select wire:model.live="actor"><option value="">All staff</option>@foreach($actors as $staff)<option value="{{ $staff->id }}">{{ $staff->name }}</option>@endforeach</select>
            <label class="audit-date"><span>From</span><input type="date" wire:model.live="dateFrom"></label>
            <label class="audit-date"><span>To</span><input type="date" wire:model.live="dateTo"></label>
            @if($search || $logName || $event || $actor || $dateFrom || $dateTo)<button class="audit-reset" wire:click="resetFilters"><x-heroicon-o-x-mark /> Clear</button>@endif
        </div>

        <div class="table-wrap">
            <table class="audit-table">
                <thead><tr><th>Date & Time</th><th>Staff Member</th><th>Activity</th><th>Affected Record</th><th>Changed Fields</th><th></th></tr></thead>
                <tbody>
                @forelse($activities as $activity)
                    @php
                        $changedFields = collect($activity->properties->get('attributes', []))->keys();
                        $eventName = strtolower($activity->event ?: $activity->description);
                        $eventClass = Str::contains($eventName, ['delete', 'removed']) ? 'deleted' : (Str::contains($eventName, ['create', 'added']) ? 'created' : (Str::contains($eventName, ['login', 'auth']) ? 'security' : 'updated'));
                    @endphp
                    <tr wire:key="audit-{{ $activity->id }}">
                        <td><strong>{{ $activity->created_at->format('M d, Y') }}</strong><small>{{ $activity->created_at->format('h:i:s A') }} · {{ $activity->created_at->diffForHumans() }}</small></td>
                        <td><div class="audit-actor"><b>{{ $activity->causer ? collect(explode(' ', $activity->causer->name))->map(fn($name) => strtoupper(substr($name, 0, 1)))->take(2)->join('') : 'SYS' }}</b><span><strong>{{ $activity->causer?->name ?? 'System Process' }}</strong><small>{{ $activity->causer?->email ?? 'Automated event' }}</small></span></div></td>
                        <td><span class="audit-event audit-event-{{ $eventClass }}">@if($eventClass === 'created')<x-heroicon-o-plus-circle />@elseif($eventClass === 'deleted')<x-heroicon-o-trash />@elseif($eventClass === 'security')<x-heroicon-o-lock-closed />@else<x-heroicon-o-pencil-square />@endif {{ Str::headline($activity->description) }}</span><small>{{ Str::headline($activity->log_name) }}</small></td>
                        <td><strong>{{ class_basename($activity->subject_type ?? 'System') }}</strong><small>{{ $activity->subject_id ? 'Record #'.$activity->subject_id : 'System-wide event' }}</small></td>
                        <td><div class="audit-field-list">@forelse($changedFields->take(3) as $field)<span>{{ Str::headline($field) }}</span>@empty<em>No field details</em>@endforelse @if($changedFields->count() > 3)<span>+{{ $changedFields->count() - 3 }}</span>@endif</div></td>
                        <td><button class="audit-view-button" wire:click="viewActivity({{ $activity->id }})" aria-label="View audit event details"><x-heroicon-o-eye /></button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty"><div class="audit-empty"><x-heroicon-o-document-magnifying-glass /><strong>No activity found</strong><span>Try clearing or adjusting the selected filters.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="audit-pagination">{{ $activities->links() }}</div>
    </section>

    @if($viewingActivity)
        @php
            $newValues = collect($viewingActivity->properties->get('attributes', []));
            $oldValues = collect($viewingActivity->properties->get('old', []));
            $allFields = $newValues->keys()->merge($oldValues->keys())->unique();
        @endphp
        <div class="modal-backdrop" wire:keydown.escape="$set('viewingId', null)">
            <section class="modal audit-detail-modal">
                <div class="modal-head"><div><p>Audit Event #{{ $viewingActivity->id }}</p><h2>{{ Str::headline($viewingActivity->description) }}</h2></div><button type="button" wire:click="$set('viewingId', null)" aria-label="Close">×</button></div>
                <div class="audit-detail-hero">
                    <span><x-heroicon-o-shield-check /> Verified system record</span>
                    <strong>{{ $viewingActivity->created_at->format('F d, Y · h:i:s A') }}</strong>
                    <small>{{ $viewingActivity->created_at->diffForHumans() }}</small>
                </div>
                <dl class="audit-detail-meta">
                    <div><dt>Performed by</dt><dd>{{ $viewingActivity->causer?->name ?? 'System Process' }}</dd></div>
                    <div><dt>Module</dt><dd>{{ Str::headline($viewingActivity->log_name) }}</dd></div>
                    <div><dt>Record type</dt><dd>{{ class_basename($viewingActivity->subject_type ?? 'System') }}</dd></div>
                    <div><dt>Record ID</dt><dd>{{ $viewingActivity->subject_id ?? 'Not applicable' }}</dd></div>
                </dl>
                <div class="audit-change-section">
                    <div class="audit-change-head"><div><span>Recorded Changes</span><h3>{{ $allFields->count() }} {{ Str::plural('field', $allFields->count()) }}</h3></div><x-heroicon-o-arrows-right-left /></div>
                    @forelse($allFields as $field)
                        @php($protected = preg_match('/password|token|contact|birth|medical|address/i', $field))
                        <article class="audit-change-row">
                            <strong>{{ Str::headline($field) }}</strong>
                            <div><span>Previous</span><p>{{ $protected ? 'Protected value' : Str::limit(is_array($oldValues->get($field)) ? json_encode($oldValues->get($field)) : (string) ($oldValues->get($field) ?? '—'), 120) }}</p></div>
                            <x-heroicon-o-arrow-right />
                            <div><span>New value</span><p>{{ $protected ? 'Protected value' : Str::limit(is_array($newValues->get($field)) ? json_encode($newValues->get($field)) : (string) ($newValues->get($field) ?? '—'), 120) }}</p></div>
                        </article>
                    @empty
                        <div class="audit-no-changes"><x-heroicon-o-information-circle /><span>This event contains no field-level change payload.</span></div>
                    @endforelse
                </div>
                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('viewingId', null)">Close</button></div>
            </section>
        </div>
    @endif
</div>
