<div class="page analytics-page">
    <div class="page-heading analytics-page-heading">
        <div><p>Evidence-Based Governance</p><h1>Barangay Data Analytics</h1><span>Verified operational indicators based on your authorized modules and selected reporting period.</span></div>
        @can('analytics.export')<div class="analytics-export-actions"><a class="secondary-button" href="{{ route('analytics.csv', ['from' => $scope['from']->toDateString(), 'to' => $scope['to']->toDateString(), 'purok' => $scope['purok']]) }}"><x-heroicon-o-table-cells class="button-icon" /> CSV</a><a class="primary-button" href="{{ route('analytics.pdf', ['from' => $scope['from']->toDateString(), 'to' => $scope['to']->toDateString(), 'purok' => $scope['purok']]) }}"><x-heroicon-o-document-arrow-down class="button-icon" /> PDF Report</a></div>@endcan
    </div>

    <section class="panel analytics-filter-panel">
        <div class="analytics-filter-copy"><x-heroicon-o-adjustments-horizontal /><div><strong>Reporting scope</strong><span>Period metrics use the selected dates. Population metrics show the current registry.</span></div></div>
        <div class="analytics-filters">
            <select wire:model.live="period"><option value="month">This month</option><option value="quarter">This quarter</option><option value="year">This year</option><option value="last12">Last 12 months</option><option value="custom">Custom range</option></select>
            <label><span>From</span><input type="date" wire:model.live="dateFrom" @disabled($period !== 'custom')></label>
            <label><span>To</span><input type="date" wire:model.live="dateTo" @disabled($period !== 'custom')></label>
            <select wire:model.live="purok"><option value="">All puroks</option>@foreach($puroks as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach</select>
            <button wire:click="resetFilters"><x-heroicon-o-arrow-path /> Reset</button>
        </div>
    </section>

    <div class="analytics-scope-note"><x-heroicon-o-calendar-days /><span>{{ $scope['from']->format('M d, Y') }} – {{ $scope['to']->format('M d, Y') }}</span><i></i><x-heroicon-o-map-pin /><span>{{ $scope['purok'] ?: 'All puroks' }}</span><em>Generated {{ $generatedAt->format('M d, Y · h:i A') }}</em></div>

    <div class="analytics-kpi-grid">
        @if(!is_null($overview['residents']))<article><b class="blue"><x-heroicon-o-users /></b><div><span>Active Residents</span><strong>{{ number_format($overview['residents']) }}</strong><small>Current registry</small></div></article>@endif
        @if(isset($sections['cases']))<article><b class="amber"><x-heroicon-o-shield-exclamation /></b><div><span>Cases Reported</span><strong>{{ number_format($overview['cases']) }}</strong><small>{{ $sections['cases']['resolutionRate'] }}% resolution rate</small></div></article>@endif
        @if(isset($sections['services']))<article><b class="violet"><x-heroicon-o-document-check /></b><div><span>Service Requests</span><strong>{{ number_format($overview['services']) }}</strong><small>Documents and permits</small></div></article>@endif
        @if(!is_null($overview['collections']))<article><b class="green"><x-heroicon-o-banknotes /></b><div><span>Collections</span><strong>₱{{ number_format($overview['collections'], 2) }}</strong><small>Selected period</small></div></article>@endif
        @if(!is_null($overview['healthCoverage']))<article><b class="rose"><x-heroicon-o-heart /></b><div><span>Health Coverage</span><strong>{{ $overview['healthCoverage'] }}%</strong><small>Residents with profiles</small></div></article>@endif
    </div>

    <div class="analytics-dashboard-grid">
        @if(isset($sections['residents']))
            @php($residentData = $sections['residents'])
            <section class="panel analytics-card analytics-wide">
                <div class="analytics-card-head"><div><span>Community Profile</span><h2>Population and households</h2></div><x-heroicon-o-users /></div>
                <div class="analytics-inline-stats"><div><span>Households</span><strong>{{ number_format($residentData['households']) }}</strong></div><div><span>Registered voters</span><strong>{{ number_format($residentData['voters']) }}</strong></div><div><span>Senior citizens</span><strong>{{ number_format($residentData['seniors']) }}</strong></div><div><span>PWD residents</span><strong>{{ number_format($residentData['pwd']) }}</strong></div></div>
                <div class="analytics-split-charts">
                    <div><h3>Age distribution</h3><div class="analytics-bars">@php($ageMax = max(1, (int) collect($residentData['ageGroups'])->max()))@foreach($residentData['ageGroups'] as $label => $value)<div><span><strong>{{ $label }}</strong><em>{{ $value }}</em></span><i><b style="width:{{ ($value / $ageMax) * 100 }}%"></b></i></div>@endforeach</div></div>
                    <div><h3>Population by purok</h3><div class="analytics-bars alternate">@php($purokMax = max(1, (int) collect($residentData['puroks'])->max()))@forelse($residentData['puroks']->take(7) as $label => $value)<div><span><strong>{{ $label }}</strong><em>{{ $value }}</em></span><i><b style="width:{{ ($value / $purokMax) * 100 }}%"></b></i></div>@empty<p class="analytics-empty-copy">No purok data available.</p>@endforelse</div></div>
                </div>
            </section>
        @endif

        @if(isset($sections['cases']))
            @php($caseData = $sections['cases'])
            <section class="panel analytics-card">
                <div class="analytics-card-head"><div><span>Public Safety</span><h2>Cases and resolution</h2></div><x-heroicon-o-shield-exclamation /></div>
                <div class="analytics-focus-stat"><strong>{{ $caseData['resolutionRate'] }}%</strong><span>Overall resolution rate</span><i><b style="width:{{ $caseData['resolutionRate'] }}%"></b></i></div>
                <div class="analytics-mini-grid"><div><span>Incidents</span><strong>{{ $caseData['incidents'] }}</strong></div><div><span>Complaints</span><strong>{{ $caseData['complaints'] }}</strong></div><div><span>Resolved</span><strong>{{ $caseData['resolved'] }}</strong></div><div><span>Avg. response</span><strong>{{ $caseData['avgIncidentHours'] }}h</strong></div></div>
                <div class="analytics-ranked"><h3>Top incident types</h3>@forelse($caseData['incidentTypes'] as $label => $value)<div><span>{{ $label }}</span><strong>{{ $value }}</strong></div>@empty<p class="analytics-empty-copy">No incidents in this period.</p>@endforelse</div>
            </section>
        @endif

        @if(isset($sections['services']))
            @php($serviceData = $sections['services'])
            <section class="panel analytics-card">
                <div class="analytics-card-head"><div><span>Public Services</span><h2>Documents and permits</h2></div><x-heroicon-o-document-check /></div>
                <div class="analytics-mini-grid"><div><span>Documents</span><strong>{{ $serviceData['documents'] }}</strong></div><div><span>Released</span><strong>{{ $serviceData['releasedDocuments'] }}</strong></div><div><span>Permits</span><strong>{{ $serviceData['permits'] }}</strong></div><div><span>Released permits</span><strong>{{ $serviceData['releasedPermits'] }}</strong></div></div>
                <div class="analytics-service-time"><b><x-heroicon-o-clock /></b><div><span>Average document turnaround</span><strong>{{ $serviceData['avgDocumentDays'] }} days</strong></div></div>
                <div class="analytics-ranked"><h3>Most requested documents</h3>@forelse($serviceData['documentTypes'] as $label => $value)<div><span>{{ $label }}</span><strong>{{ $value }}</strong></div>@empty<p class="analytics-empty-copy">No document requests in this period.</p>@endforelse</div>
            </section>
        @endif

        @if(isset($sections['treasury']))
            @php($treasuryData = $sections['treasury'])
            <section class="panel analytics-card analytics-wide">
                <div class="analytics-card-head"><div><span>Financial Accountability</span><h2>Collection performance</h2></div><x-heroicon-o-banknotes /></div>
                <div class="analytics-inline-stats"><div><span>Total collected</span><strong>₱{{ number_format($treasuryData['total'], 2) }}</strong></div><div><span>Transactions</span><strong>{{ number_format($treasuryData['transactions']) }}</strong></div><div><span>Average receipt</span><strong>₱{{ number_format($treasuryData['average'], 2) }}</strong></div><div><span>Outstanding charges</span><strong>{{ $treasuryData['unpaidDocuments'] + $treasuryData['unpaidPermits'] }}</strong></div></div>
                <div class="analytics-split-charts"><div><h3>Payment methods</h3><div class="analytics-bars green">@php($methodMax = max(1, (float) collect($treasuryData['methods'])->max()))@forelse($treasuryData['methods'] as $label => $value)<div><span><strong>{{ $label }}</strong><em>₱{{ number_format($value, 2) }}</em></span><i><b style="width:{{ ($value / $methodMax) * 100 }}%"></b></i></div>@empty<p class="analytics-empty-copy">No collections in this period.</p>@endforelse</div></div><div><h3>Collection by fee</h3><div class="analytics-ranked">@forelse($treasuryData['feeTypes'] as $label => $value)<div><span>{{ $label }}</span><strong>₱{{ number_format($value, 2) }}</strong></div>@empty<p class="analytics-empty-copy">No fee data available.</p>@endforelse</div></div></div>
            </section>
        @endif

        @if(isset($sections['health']))
            @php($healthData = $sections['health'])
            <section class="panel analytics-card">
                <div class="analytics-card-head"><div><span>Community Health</span><h2>Health and nutrition</h2></div><x-heroicon-o-heart /></div>
                <div class="analytics-focus-stat health"><strong>{{ $healthData['coverage'] }}%</strong><span>Health-profile coverage</span><i><b style="width:{{ $healthData['coverage'] }}%"></b></i></div>
                <div class="analytics-mini-grid"><div><span>Profiles</span><strong>{{ $healthData['profiles'] }}</strong></div><div><span>Due checkups</span><strong>{{ $healthData['dueCheckups'] }}</strong></div><div><span>Measurements</span><strong>{{ $healthData['nutritionRecords'] }}</strong></div><div><span>Residents</span><strong>{{ $healthData['residents'] }}</strong></div></div>
                <div class="analytics-ranked"><h3>Nutrition classifications</h3>@forelse($healthData['classifications'] as $label => $value)<div><span>{{ $label }}</span><strong>{{ $value }}</strong></div>@empty<p class="analytics-empty-copy">No nutrition measurements in this period.</p>@endforelse</div>
            </section>
        @endif

        @if($quality)
            <section class="panel analytics-card analytics-quality">
                <div class="analytics-card-head"><div><span>Administrator Review</span><h2>Data-quality checks</h2></div><x-heroicon-o-circle-stack /></div>
                <p class="analytics-quality-intro">These indicators identify records that may need staff review. Nothing is changed automatically.</p>
                <div class="analytics-quality-list">@foreach($quality as $check)<a href="{{ Route::has($check['route']) && auth()->user()->can($check['route'] === 'health' ? 'health.view' : ($check['route'] === 'treasury' ? 'treasury.view' : ($check['route'] === 'incidents' ? 'incidents.view' : $check['route'].'.view'))) ? route($check['route']) : '#' }}" class="quality-{{ $check['level'] }}"><i></i><span>{{ $check['label'] }}</span><strong>{{ number_format($check['count']) }}</strong><x-heroicon-o-chevron-right /></a>@endforeach</div>
            </section>
        @endif
    </div>
</div>
