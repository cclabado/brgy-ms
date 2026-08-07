<div class="page forecast-page">
    <div class="page-heading forecast-page-heading">
        <div><p>Planning Support</p><h1>Forecasting & Trends</h1><span>Indicative projections from completed, role-authorized monthly aggregates.</span></div>
        <div class="forecast-method-badge"><x-heroicon-o-calculator /><div><strong>Transparent method</strong><span>Historical linear trend · 3-month outlook</span></div></div>
    </div>

    <section class="panel forecast-controls"><div><x-heroicon-o-calendar-days /><span><strong>Historical window</strong><small>Current partial month is excluded</small></span></div><select wire:model.live="window"><option value="12">Last 12 completed months</option><option value="18">Last 18 completed months</option><option value="24">Last 24 completed months</option></select><p>{{ $scope['from']->format('M Y') }} – {{ $scope['to']->format('M Y') }}</p></section>

    <div class="forecast-notice"><x-heroicon-o-information-circle /><span><strong>Planning estimate only.</strong> Forecasts do not predict individual behavior and must not be used for eligibility, enforcement, medical, or legal decisions.</span></div>

    <div class="forecast-grid">
        @forelse($forecasts as $key => $forecast)
            <article class="panel forecast-card">
                <div class="forecast-card-head"><div><span>{{ $forecast['subtitle'] }}</span><h2>{{ $forecast['title'] }}</h2></div><b class="forecast-domain-{{ $key }}">@switch($key) @case('cases')<x-heroicon-o-shield-exclamation />@break @case('services')<x-heroicon-o-document-check />@break @case('treasury')<x-heroicon-o-banknotes />@break @default<x-heroicon-o-heart />@endswitch</b></div>
                <div class="forecast-meta"><div><span>Recent trend</span><strong class="{{ ($forecast['trend'] ?? 0) > 0 ? 'up' : (($forecast['trend'] ?? 0) < 0 ? 'down' : '') }}">{{ $forecast['trend'] === null ? 'Not available' : (($forecast['trend'] > 0 ? '+' : '').$forecast['trend'].'%') }}</strong><small>Last 3 vs prior 3 months</small></div><div><span>Confidence</span><strong>{{ $forecast['confidence'] }}</strong><small>{{ $forecast['activeMonths'] }} active months</small></div></div>

                <div class="forecast-history"><h3>Historical monthly activity</h3>@php($maxValue = max(1, (float) $forecast['history']->max('value'), (float) $forecast['forecast']->max('value')))<div class="forecast-bars">@foreach($forecast['history'] as $point)<i title="{{ $point['label'] }}: {{ $point['value'] }}"><b style="height:{{ max(3, ($point['value'] / $maxValue) * 100) }}%"></b><span>{{ $loop->iteration % max(1, intdiv($forecast['history']->count(), 6)) === 1 ? $point['label'] : '' }}</span></i>@endforeach</div></div>

                @if($forecast['status'] === 'ready')
                    <div class="forecast-outlook"><h3>Next three completed months</h3><div>@foreach($forecast['forecast'] as $point)<span><small>{{ $point['label'] }}</small><strong>{{ $forecast['unit'] === 'currency' ? '₱'.number_format($point['value'], 2) : number_format($point['value']) }}</strong></span>@endforeach</div></div>
                @else
                    <div class="forecast-insufficient"><x-heroicon-o-circle-stack /><div><strong>More history needed</strong><span>{{ $forecast['message'] }}</span></div></div>
                @endif
                <p class="forecast-card-note">{{ $forecast['message'] }}</p>
            </article>
        @empty
            <section class="panel forecast-empty"><x-heroicon-o-lock-closed /><h2>No forecast domains available</h2><p>Your role does not currently include access to an analytics domain used for forecasting.</p></section>
        @endforelse
    </div>
    <footer class="forecast-footer-note">Generated {{ $generatedAt->format('M d, Y · h:i A') }} · Recalculate after monthly records are reviewed for completeness.</footer>
</div>
