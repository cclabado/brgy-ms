<div class="page treasury-page" x-data="{ queueTab: 'documents' }">
    <div class="page-heading treasury-page-heading">
        <div><p>Financial Accountability</p><h1>Treasury & Fee Collection</h1><span>Collect configured fees, settle pending charges, and maintain an auditable receipt ledger.</span></div>
        @can('treasury.manage')<button class="primary-button" wire:click="create"><x-heroicon-o-banknotes class="button-icon" /> Record Collection</button>@endcan
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif

    <div class="treasury-summary-grid">
        <article class="treasury-summary-card green"><b><x-heroicon-o-sun /></b><div><span>Collected Today</span><strong>₱{{ number_format($totalToday, 2) }}</strong><small>{{ $transactionsToday }} {{ Str::plural('receipt', $transactionsToday) }}</small></div></article>
        <article class="treasury-summary-card blue"><b><x-heroicon-o-calendar-days /></b><div><span>This Month</span><strong>₱{{ number_format($totalMonth, 2) }}</strong><small>{{ $transactionsMonth }} {{ Str::plural('transaction', $transactionsMonth) }}</small></div></article>
        <article class="treasury-summary-card violet"><b><x-heroicon-o-chart-bar /></b><div><span>{{ now()->year }} Collections</span><strong>₱{{ number_format($totalYear, 2) }}</strong><small>Year-to-date revenue</small></div></article>
        <article class="treasury-summary-card amber"><b><x-heroicon-o-clock /></b><div><span>Awaiting Payment</span><strong>{{ $outstandingDocumentCount + $outstandingPermitCount }}</strong><small>{{ $outstandingDocumentCount }} documents · {{ $outstandingPermitCount }} permits</small></div></article>
    </div>

    <div class="treasury-workspace">
        <section class="panel treasury-queue-panel">
            <div class="treasury-panel-head">
                <div><span>Payment Queue</span><h2>Pending charges</h2><p>Settle issued documents and active permit applications.</p></div>
                <span class="treasury-count">{{ $outstandingDocumentCount + $outstandingPermitCount }} pending</span>
            </div>
            <div class="treasury-queue-tabs">
                <button type="button" :class="queueTab === 'documents' && 'active'" @click="queueTab = 'documents'"><x-heroicon-o-document-text /> Documents <span>{{ $outstandingDocumentCount }}</span></button>
                <button type="button" :class="queueTab === 'permits' && 'active'" @click="queueTab = 'permits'"><x-heroicon-o-building-storefront /> Business Permits <span>{{ $outstandingPermitCount }}</span></button>
            </div>
            <div class="treasury-queue-list" x-show="queueTab === 'documents'">
                @forelse($documentQueue as $document)
                    <article><b><x-heroicon-o-document-text /></b><div><strong>{{ $document->control_no }}</strong><span>{{ $document->resident->full_name }} · {{ $document->document_category }}</span></div><em>₱{{ number_format($document->amount, 2) }}</em>@can('treasury.manage')<button wire:click="payDocument({{ $document->id }})">Collect</button>@endcan</article>
                @empty <div class="treasury-queue-empty"><x-heroicon-o-check-circle /><strong>Documents are settled</strong><span>No chargeable document is waiting for payment.</span></div>
                @endforelse
                @if($outstandingDocumentCount > 5)<p class="treasury-more">Showing the 5 oldest of {{ $outstandingDocumentCount }} pending documents.</p>@endif
            </div>
            <div class="treasury-queue-list" x-show="queueTab === 'permits'" x-cloak>
                @forelse($permitQueue as $permit)
                    <article><b><x-heroicon-o-building-storefront /></b><div><strong>{{ $permit->permit_no }}</strong><span>{{ $permit->business_name }} · {{ $permit->owner_name }}</span></div><em>₱{{ number_format($permit->fee_amount, 2) }}</em>@can('treasury.manage')<button wire:click="payPermit({{ $permit->id }})">Collect</button>@endcan</article>
                @empty <div class="treasury-queue-empty"><x-heroicon-o-check-circle /><strong>Permits are settled</strong><span>No active permit is waiting for payment.</span></div>
                @endforelse
                @if($outstandingPermitCount > 5)<p class="treasury-more">Showing the 5 oldest of {{ $outstandingPermitCount }} pending permits.</p>@endif
            </div>
        </section>

        <section class="panel treasury-method-panel">
            <div class="treasury-panel-head"><div><span>Monthly Mix</span><h2>Payment methods</h2><p>{{ now()->format('F Y') }} collection distribution.</p></div></div>
            <div class="treasury-method-list">
                @forelse($paymentMethods as $option)
                    @php($methodTotal = (float) ($methodBreakdown[$option->value] ?? 0))
                    @php($share = $totalMonth > 0 ? min(100, ($methodTotal / $totalMonth) * 100) : 0)
                    <article><div><strong>{{ $option->label }}</strong><span>₱{{ number_format($methodTotal, 2) }}</span></div><i><b style="width: {{ $share }}%"></b></i><small>{{ number_format($share, 1) }}% of monthly collections</small></article>
                @empty <div class="treasury-queue-empty"><span>No payment methods configured.</span></div>
                @endforelse
            </div>
        </section>
    </div>

    <section class="panel table-panel treasury-ledger">
        <div class="treasury-ledger-head"><div><span>Official Records</span><h2>Collection ledger</h2><p>₱{{ number_format($filteredTotal, 2) }} across {{ number_format($collections->total()) }} filtered {{ Str::plural('receipt', $collections->total()) }}</p></div></div>
        <div class="treasury-filters">
            <label class="treasury-search"><x-heroicon-o-magnifying-glass /><input wire:model.live.debounce.300ms="search" placeholder="Receipt, payer, or fee..."></label>
            <select wire:model.live="source"><option value="">All sources</option><option value="general">General fees</option><option value="document">Documents</option><option value="permit">Business permits</option></select>
            <select wire:model.live="method"><option value="">All methods</option>@foreach($paymentMethods as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
            <label class="treasury-date"><span>From</span><input type="date" wire:model.live="dateFrom"></label>
            <label class="treasury-date"><span>To</span><input type="date" wire:model.live="dateTo"></label>
            @if($search || $source || $method || $dateFrom || $dateTo)<button class="treasury-reset" wire:click="resetFilters"><x-heroicon-o-x-mark /> Clear</button>@endif
        </div>
        <div class="table-wrap"><table class="treasury-table"><thead><tr><th>Official Receipt</th><th>Payer</th><th>Source</th><th>Fee</th><th>Amount</th><th>Collected</th><th>Collector</th><th>Actions</th></tr></thead><tbody>
            @forelse($collections as $collection)
                <tr>
                    <td><strong>{{ $collection->receipt_no }}</strong><small>{{ $collection->payment_method }}</small></td>
                    <td>{{ $collection->payer_name }}</td>
                    <td>@if($collection->businessPermit)<span class="treasury-source permit">Permit</span><small>{{ $collection->businessPermit->permit_no }}</small>@elseif($collection->certificate)<span class="treasury-source document">Document</span><small>{{ $collection->certificate->control_no }}</small>@else<span class="treasury-source general">General</span><small>Barangay fee</small>@endif</td>
                    <td>{{ $collection->fee_type }}</td><td><strong class="treasury-amount">₱{{ number_format($collection->amount, 2) }}</strong></td>
                    <td>{{ $collection->collected_at->format('M d, Y') }}</td><td>{{ $collection->collector?->name ?? '—' }}</td>
                    <td><div class="treasury-row-actions"><button wire:click="viewReceipt({{ $collection->id }})" title="View receipt"><x-heroicon-o-eye /></button>@can('treasury.manage')<button wire:click="edit({{ $collection->id }})" title="Edit payment details"><x-heroicon-o-pencil-square /></button>@endcan</div></td>
                </tr>
            @empty <tr><td colspan="8" class="empty">No collection records match the selected filters.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="treasury-pagination">{{ $collections->links() }}</div>
    </section>

    @if($showForm)
        <div class="modal-backdrop" wire:keydown.escape="closeForm">
            <form wire:submit="save" class="modal treasury-modal">
                <div class="modal-head"><div><p>{{ $editingId ? 'Receipt Maintenance' : 'Official Collection' }}</p><h2>{{ $editingId ? 'Update payment details' : 'Record a payment' }}</h2></div><button type="button" wire:click="closeForm" aria-label="Close">×</button></div>
                @if(!$editingId)
                    <div class="treasury-source-picker">
                        <button type="button" wire:click="$set('paymentSource','general')" class="{{ $paymentSource === 'general' ? 'active' : '' }}"><x-heroicon-o-banknotes /><strong>General Fee</strong><span>Barangay service</span></button>
                        <button type="button" wire:click="$set('paymentSource','document')" class="{{ $paymentSource === 'document' ? 'active' : '' }}"><x-heroicon-o-document-text /><strong>Document</strong><span>Issued certificate</span></button>
                        <button type="button" wire:click="$set('paymentSource','permit')" class="{{ $paymentSource === 'permit' ? 'active' : '' }}"><x-heroicon-o-building-storefront /><strong>Permit</strong><span>Business application</span></button>
                    </div>
                @else
                    <div class="treasury-lock-note"><x-heroicon-o-lock-closed /><span>Receipt identity, payer, source, fee, and amount are locked to protect the audit trail.</span></div>
                @endif
                <div class="form-grid treasury-form-grid">
                    @if(!$editingId && $paymentSource === 'document')
                        <label class="wide"><span>Chargeable document</span><select wire:model.live="form.certificate_id"><option value="">Select a pending document</option>@foreach($certificates as $document)<option value="{{ $document->id }}">{{ $document->control_no }} · {{ $document->resident->full_name }} · ₱{{ number_format($document->amount, 2) }}</option>@endforeach</select>@error('form.certificate_id')<em>{{ $message }}</em>@enderror</label>
                    @elseif(!$editingId && $paymentSource === 'permit')
                        <label class="wide"><span>Unpaid business permit</span><select wire:model.live="form.business_permit_id"><option value="">Select a pending permit</option>@foreach($businessPermits as $permit)<option value="{{ $permit->id }}">{{ $permit->permit_no }} · {{ $permit->business_name }} · ₱{{ number_format($permit->fee_amount, 2) }}</option>@endforeach</select>@error('form.business_permit_id')<em>{{ $message }}</em>@enderror</label>
                    @endif
                    <label><span>Receipt number</span><input wire:model="form.receipt_no" readonly>@error('form.receipt_no')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Payer name</span><input wire:model="form.payer_name" @readonly($editingId || $paymentSource !== 'general') placeholder="Full name">@error('form.payer_name')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Fee type</span>@if(!$editingId && $paymentSource === 'general')<select wire:model.live="form.fee_type">@foreach($feeTypes as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@else<input wire:model="form.fee_type" readonly>@endif @error('form.fee_type')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Official amount</span><div class="treasury-money-input"><b>₱</b><input type="number" step="0.01" wire:model="form.amount" readonly></div><small>Controlled by the fee library or linked record.</small>@error('form.amount')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Payment method</span><select wire:model="form.payment_method">@foreach($paymentMethods as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('form.payment_method')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Collection date</span><input type="date" max="{{ today()->format('Y-m-d') }}" wire:model="form.collected_at">@error('form.collected_at')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Notes</span><textarea wire:model="form.notes" placeholder="Optional payment reference or remarks"></textarea>@error('form.notes')<em>{{ $message }}</em>@enderror</label>
                </div>
                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="closeForm">Cancel</button><button class="primary-button" wire:loading.attr="disabled"><x-heroicon-o-check-circle class="button-icon" /> {{ $editingId ? 'Save Changes' : 'Record Payment' }}</button></div>
            </form>
        </div>
    @endif

    @if($viewingReceipt)
        <div class="modal-backdrop" wire:keydown.escape="$set('viewingId', null)">
            <section class="modal treasury-receipt-modal">
                <div class="modal-head"><div><p>Official Receipt</p><h2>{{ $viewingReceipt->receipt_no }}</h2></div><button type="button" wire:click="$set('viewingId', null)" aria-label="Close">×</button></div>
                <div class="treasury-receipt-amount"><span>Amount collected</span><strong>₱{{ number_format($viewingReceipt->amount, 2) }}</strong><small>{{ $viewingReceipt->payment_method }} · {{ $viewingReceipt->collected_at->format('F d, Y') }}</small></div>
                <dl class="treasury-receipt-details"><div><dt>Payer</dt><dd>{{ $viewingReceipt->payer_name }}</dd></div><div><dt>Fee</dt><dd>{{ $viewingReceipt->fee_type }}</dd></div><div><dt>Source</dt><dd>@if($viewingReceipt->certificate)Document · {{ $viewingReceipt->certificate->control_no }}@elseif($viewingReceipt->businessPermit)Business Permit · {{ $viewingReceipt->businessPermit->permit_no }}@else General barangay fee @endif</dd></div><div><dt>Collected by</dt><dd>{{ $viewingReceipt->collector?->name ?? 'Not recorded' }}</dd></div>@if($viewingReceipt->notes)<div class="wide"><dt>Notes</dt><dd>{{ $viewingReceipt->notes }}</dd></div>@endif</dl>
                <div class="treasury-receipt-foot"><x-heroicon-o-shield-check /><span>This transaction is recorded in the system audit trail.</span></div>
                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('viewingId', null)">Close</button>@can('treasury.manage')<button type="button" class="primary-button" wire:click="edit({{ $viewingReceipt->id }})"><x-heroicon-o-pencil-square class="button-icon" /> Edit Details</button>@endcan</div>
            </section>
        </div>
    @endif
</div>
