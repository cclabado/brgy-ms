<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>Treasury actions</span><h2>Collection workspace</h2></div><small>Financial access only</small></div>
    <div class="dashboard-action-grid treasury-actions">
        <a href="{{ route('treasury') }}" class="dashboard-action primary"><b><x-heroicon-o-banknotes /></b><span><strong>Record Collection</strong><small>Create an official receipt</small></span><x-heroicon-o-chevron-right /></a>
        <a href="{{ route('treasury') }}" class="dashboard-action"><b><x-heroicon-o-receipt-percent /></b><span><strong>Collection Ledger</strong><small>Search audited transactions</small></span><x-heroicon-o-chevron-right /></a>
    </div>
</section>

<section class="dashboard-section">
    <div class="dashboard-section-heading"><div><span>Financial summary</span><h2>Collection performance</h2></div><small>{{ now()->format('F Y') }}</small></div>
    <div class="dashboard-metric-grid treasury-metrics">
        @foreach([
            ['Collected Today','₱'.number_format($treasuryToday,2),$transactionsToday.' transactions','banknotes','green'],
            ['Collected This Month','₱'.number_format($treasuryMonth,2),$transactionsMonth.' transactions','chart-bar','blue'],
            ['Unpaid Permits',$unpaidPermits,'Awaiting official receipt','briefcase','orange'],
            ['Unpaid Documents',$unpaidDocuments,'Chargeable requests','document-text','amber'],
        ] as $metric)
            <article class="dashboard-metric {{ $metric[4] }}"><span class="dashboard-metric-icon"><x-dynamic-component :component="'heroicon-o-'.$metric[3]" /></span><div><span>{{ $metric[0] }}</span><strong>{{ $metric[1] }}</strong><small>{{ $metric[2] }}</small></div></article>
        @endforeach
    </div>
</section>

<section class="panel dashboard-panel treasury-ledger-preview">
    <div class="dashboard-panel-heading"><div><span>Official receipts</span><h3>Recent collections</h3></div><a href="{{ route('treasury') }}">View full ledger</a></div>
    <div class="table-wrap"><table class="dashboard-table"><thead><tr><th>Receipt</th><th>Payer</th><th>Fee</th><th>Amount</th><th>Date</th></tr></thead><tbody>@forelse($recentCollections as $collection)<tr><td><strong>{{ $collection->receipt_no }}</strong><small>{{ $collection->payment_method }}</small></td><td>{{ $collection->payer_name }}</td><td>{{ $collection->fee_type }}</td><td><strong class="money-value">₱{{ number_format($collection->amount,2) }}</strong></td><td>{{ $collection->collected_at->format('M d, Y') }}</td></tr>@empty<tr><td colspan="5" class="dashboard-empty">No collections recorded.</td></tr>@endforelse</tbody></table></div>
</section>
