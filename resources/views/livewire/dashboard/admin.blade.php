<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>Administration</span><h2>System shortcuts</h2></div><small>Full system access</small></div>
    <div class="dashboard-action-grid admin-actions">
        <a href="{{ route('residents') }}" class="dashboard-action primary"><b><x-heroicon-o-user-plus /></b><span><strong>Register Resident</strong><small>Add a constituent record</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('access-control') }}" class="dashboard-action"><b><x-heroicon-o-lock-closed /></b><span><strong>Access Control</strong><small>Manage staff roles</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('dropdown-libraries') }}" class="dashboard-action"><b><x-heroicon-o-list-bullet /></b><span><strong>Libraries & Fees</strong><small>Manage choices and pricing</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('audit') }}" class="dashboard-action"><b><x-heroicon-o-clipboard-document-list /></b><span><strong>Audit Trail</strong><small>Review system changes</small></span><x-heroicon-o-chevron-right /></a>
    </div>
</section>

<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>System pulse</span><h2>Operational overview</h2></div><small>Live totals</small></div>
    <div class="dashboard-metric-grid">
        @foreach([
            ['Residents',number_format($residentCount),'Registered constituents','users','blue'],
            ['Households',number_format($householdCount),'Family units','home-modern','indigo'],
            ['Active Officials',number_format($activeOfficials),'Current roster','identification','violet'],
            ['Open Cases',number_format($openCases),'Require attention','exclamation-triangle','orange'],
            ['Pending Services',number_format($pendingServices),'Documents and permits','clock','amber'],
            ['Collections Today','₱'.number_format($treasuryToday,2),'Month: ₱'.number_format($treasuryMonth,2),'banknotes','green'],
            ['Staff Accounts',number_format($staffAccounts),'Role-controlled users','key','slate'],
            ['Health Coverage',$healthCoverage.'%','Active residents profiled','heart','rose'],
        ] as $metric)
            <article class="dashboard-metric {{ $metric[4] }}"><span class="dashboard-metric-icon"><x-dynamic-component :component="'heroicon-o-'.$metric[3]" /></span><div><span>{{ $metric[0] }}</span><strong>{{ $metric[1] }}</strong><small>{{ $metric[2] }}</small></div></article>
        @endforeach
    </div>
</section>

<div class="dashboard-content-grid">
    <section class="panel dashboard-panel population-panel">
        <div class="dashboard-panel-heading"><div><span>Demographics</span><h3>Population by age group</h3></div><a href="{{ route('residents') }}">Open registry</a></div>
        <div class="dashboard-bars">@foreach($ageGroups as $group)<div><span><strong>{{ $group['count'] }}</strong><small>{{ $group['label'] }}</small></span><i><b style="height:{{ $group['count'] ? max(8, round(($group['count'] / $maxAgeCount) * 100)) : 0 }}%"></b></i></div>@endforeach</div>
        <div class="dashboard-mini-stats"><span>Senior citizens <strong>{{ $seniorCount }}</strong></span><span>PWD members <strong>{{ $pwdCount }}</strong></span></div>
    </section>
    <section class="panel dashboard-panel">
        <div class="dashboard-panel-heading"><div><span>Security</span><h3>Recent system activity</h3></div><a href="{{ route('audit') }}">View all</a></div>
        <div class="dashboard-feed">@forelse($recentActivities as $activity)<article><b><x-heroicon-o-bolt /></b><div><strong>{{ $activity->description }}</strong><span>{{ $activity->causer?->name ?? 'System' }} · {{ $activity->created_at->diffForHumans() }}</span></div></article>@empty<div class="dashboard-empty">No recent activity.</div>@endforelse</div>
    </section>
</div>
