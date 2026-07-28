<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>Service desk</span><h2>Start a transaction</h2></div><small>Secretary access</small></div>
    <div class="dashboard-action-grid">
        <a href="{{ route('residents') }}" class="dashboard-action primary"><b><x-heroicon-o-user-plus /></b><span><strong>Register Resident</strong><small>Create a constituent record</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('clearances') }}" class="dashboard-action"><b><x-heroicon-o-shield-check /></b><span><strong>New Clearance</strong><small>{{ $pendingClearances }} in process</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('certificates') }}" class="dashboard-action"><b><x-heroicon-o-document-check /></b><span><strong>New Certificate</strong><small>{{ $pendingCertificates }} in process</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('business-permits') }}" class="dashboard-action"><b><x-heroicon-o-briefcase /></b><span><strong>Permit Application</strong><small>{{ $pendingPermits }} pending</small></span><x-heroicon-o-chevron-right /></a>
    </div>
</section>

<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>Daily workload</span><h2>Records and services</h2></div><small>Current queue</small></div>
    <div class="dashboard-metric-grid secretary-metrics">
        @foreach([
            ['Residents',number_format($residentCount),$newResidentsMonth.' added this month','users','blue'],
            ['Households',number_format($householdCount),'Registered family units','home-modern','indigo'],
            ['Clearances',$pendingClearances,'Pending or approved','shield-check','amber'],
            ['Certificates',$pendingCertificates,'Pending or approved','document-check','violet'],
            ['Business Permits',$pendingPermits,'Awaiting service action','briefcase','orange'],
            ['Issued Today',$issuedToday,'Completed documents','check-badge','green'],
            ['Open Cases',$openCases,'Complaints and incidents','exclamation-circle','rose'],
        ] as $metric)
            <article class="dashboard-metric {{ $metric[4] }}"><span class="dashboard-metric-icon"><x-dynamic-component :component="'heroicon-o-'.$metric[3]" /></span><div><span>{{ $metric[0] }}</span><strong>{{ $metric[1] }}</strong><small>{{ $metric[2] }}</small></div></article>
        @endforeach
    </div>
</section>

<div class="dashboard-content-grid">
    <section class="panel dashboard-panel">
        <div class="dashboard-panel-heading"><div><span>Document queue</span><h3>Recent requests</h3></div><a href="{{ route('certificates') }}">Open documents</a></div>
        <div class="dashboard-list compact">@forelse($recentDocuments as $document)<article><span class="dashboard-list-icon"><x-heroicon-o-document-text /></span><div><strong>{{ $document->control_no }} · {{ $document->type }}</strong><span>{{ $document->resident->full_name }} · {{ $document->requested_at->format('M d, Y') }}</span></div><em>{{ $document->status }}</em></article>@empty<div class="dashboard-empty">No document requests.</div>@endforelse</div>
    </section>
    <section class="panel dashboard-panel">
        <div class="dashboard-panel-heading"><div><span>Registry</span><h3>Recently registered residents</h3></div><a href="{{ route('residents') }}">View all</a></div>
        <div class="dashboard-feed residents-feed">@forelse($recentResidents as $resident)<article><b>{{ strtoupper(substr($resident->first_name,0,1).substr($resident->last_name,0,1)) }}</b><div><strong>{{ $resident->full_name }}</strong><span>{{ $resident->resident_no }} · {{ $resident->purok }}</span></div></article>@empty<div class="dashboard-empty">No resident records.</div>@endforelse</div>
    </section>
</div>
