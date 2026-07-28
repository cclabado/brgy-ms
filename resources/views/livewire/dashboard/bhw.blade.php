<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>Health actions</span><h2>Community care workspace</h2></div><small>Encrypted health access</small></div>
    <div class="dashboard-action-grid health-actions">
        <a href="{{ route('health') }}" class="dashboard-action primary"><b><x-heroicon-o-heart /></b><span><strong>Open Health Records</strong><small>Profiles and medical status</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('health') }}" class="dashboard-action"><b><x-heroicon-o-scale /></b><span><strong>Nutrition Tracking</strong><small>Record a new measurement</small></span><x-heroicon-o-chevron-right /></a>
    </div>
</section>

<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>Health coverage</span><h2>Community health indicators</h2></div><small>Authorized BHW view</small></div>
    <div class="dashboard-metric-grid health-metrics">
        @foreach([
            ['Health Profiles',number_format($healthProfiles),$coveragePercent.'% of active residents','heart','rose'],
            ['Without Profile',number_format($unprofiledResidents),'Residents to enroll','user-plus','orange'],
            ['Due for Checkup',number_format($dueCheckups),'Over six months or no date','calendar-days','amber'],
            ['Nutrition Today',number_format($nutritionToday),$nutritionMonth.' measurements this month','scale','green'],
        ] as $metric)
            <article class="dashboard-metric {{ $metric[4] }}"><span class="dashboard-metric-icon"><x-dynamic-component :component="'heroicon-o-'.$metric[3]" /></span><div><span>{{ $metric[0] }}</span><strong>{{ $metric[1] }}</strong><small>{{ $metric[2] }}</small></div></article>
        @endforeach
    </div>
</section>

<div class="dashboard-content-grid health-dashboard-content">
    <section class="panel dashboard-panel">
        <div class="dashboard-panel-heading"><div><span>Last 30 days</span><h3>Nutrition classifications</h3></div><a href="{{ route('health') }}">Open records</a></div>
        @php($classificationMax = max(1, (int) $classifications->max()))
        <div class="classification-list">@forelse($classifications as $classification => $count)<article><div><strong>{{ $classification }}</strong><span>{{ $count }} measurements</span></div><i><b style="width:{{ round(($count / $classificationMax) * 100) }}%"></b></i></article>@empty<div class="dashboard-empty">No nutrition measurements in the last 30 days.</div>@endforelse</div>
        <div class="coverage-meter"><div><span>Profile coverage</span><strong>{{ $coveragePercent }}%</strong></div><i><b style="width:{{ min(100,$coveragePercent) }}%"></b></i><small>{{ $healthProfiles }} of {{ $residentCount }} active residents have health profiles.</small></div>
    </section>
    <section class="panel dashboard-panel">
        <div class="dashboard-panel-heading"><div><span>Nutrition log</span><h3>Recent measurements</h3></div><a href="{{ route('health') }}">View all</a></div>
        <div class="dashboard-list compact">@forelse($recentNutrition as $record)<article><span class="dashboard-list-icon health"><x-heroicon-o-scale /></span><div><strong>{{ $record->resident?->full_name ?? 'Resident record' }}</strong><span>{{ $record->weight_kg }} kg · {{ $record->height_cm }} cm · BMI {{ $record->bmi }}</span></div><em>{{ $record->classification }}</em></article>@empty<div class="dashboard-empty">No nutrition measurements.</div>@endforelse</div>
    </section>
</div>
