<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>Executive actions</span><h2>Priority workspaces</h2></div><small>Captain access</small></div>
    <div class="dashboard-action-grid">
        <a href="{{ route('complaints') }}" class="dashboard-action primary"><b><x-heroicon-o-chat-bubble-left-right /></b><span><strong>Review Complaints</strong><small>{{ $openComplaints }} currently open</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('blotters') }}" class="dashboard-action"><b><x-heroicon-o-scale /></b><span><strong>Blotter Desk</strong><small>{{ $activeBlotters }} active cases</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('business-permits') }}" class="dashboard-action"><b><x-heroicon-o-briefcase /></b><span><strong>Permit Review</strong><small>{{ $pendingPermits }} awaiting action</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('access-control') }}" class="dashboard-action"><b><x-heroicon-o-user-group /></b><span><strong>Staff Access</strong><small>Assign operational roles</small></span><x-heroicon-o-chevron-right /></a>
    </div>
</section>

<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>Community pulse</span><h2>Governance indicators</h2></div><small>Today</small></div>
    <div class="dashboard-metric-grid">
        @foreach([
            ['Residents',number_format($residentCount),'Across '.number_format($householdCount).' households','users','blue'],
            ['Active Officials',$activeOfficials,'Current governing roster','identification','indigo'],
            ['Open Complaints',$openComplaints,'Assessment or mediation','chat-bubble-left-right','orange'],
            ['Active Incidents',$activeIncidents,'Response monitoring','exclamation-triangle','rose'],
            ['Pending Documents',$pendingDocuments,'Awaiting approval or release','document-check','amber'],
            ['Pending Permits',$pendingPermits,$activePermits.' active permits','briefcase','violet'],
            ['Collections Today','₱'.number_format($treasuryToday,2),'Recorded by Treasury','banknotes','green'],
            ['Priority Groups',$seniorCount + $pwdCount,$seniorCount.' seniors · '.$pwdCount.' PWD','heart','slate'],
        ] as $metric)
            <article class="dashboard-metric {{ $metric[4] }}"><span class="dashboard-metric-icon"><x-dynamic-component :component="'heroicon-o-'.$metric[3]" /></span><div><span>{{ $metric[0] }}</span><strong>{{ $metric[1] }}</strong><small>{{ $metric[2] }}</small></div></article>
        @endforeach
    </div>
</section>

<div class="dashboard-content-grid captain-content">
    <section class="panel dashboard-panel">
        <div class="dashboard-panel-heading"><div><span>Schedule</span><h3>Upcoming blotter hearings</h3></div><a href="{{ route('blotters') }}">Open blotter</a></div>
        <div class="dashboard-list">@forelse($upcomingHearings as $hearing)<article><span class="dashboard-date"><strong>{{ $hearing->hearing_date->format('d') }}</strong><small>{{ $hearing->hearing_date->format('M') }}</small></span><div><strong>{{ $hearing->case_no }} · {{ $hearing->incident_type }}</strong><span>{{ $hearing->complainant }} and {{ $hearing->respondent }}</span></div><em>{{ $hearing->status }}</em></article>@empty<div class="dashboard-empty">No upcoming hearings scheduled.</div>@endforelse</div>
    </section>
    <section class="panel dashboard-panel">
        <div class="dashboard-panel-heading"><div><span>Constituent concerns</span><h3>Recent complaints</h3></div><a href="{{ route('complaints') }}">View all</a></div>
        <div class="dashboard-list compact">@forelse($recentComplaints as $complaint)<article><span class="dashboard-list-icon"><x-heroicon-o-chat-bubble-left /></span><div><strong>{{ $complaint->complaint_no }} · {{ $complaint->category }}</strong><span>{{ $complaint->complainant_name }} · {{ $complaint->filed_at->format('M d') }}</span></div><em>{{ $complaint->status }}</em></article>@empty<div class="dashboard-empty">No complaint records.</div>@endforelse</div>
    </section>
</div>
