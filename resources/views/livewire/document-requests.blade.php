<div class="page">
    <div class="page-heading">
        <div>
            <p>Official Document Services</p>
            <h1>{{ $category }} Management</h1>
            <span>{{ $category === 'Clearance' ? 'Process eligibility and compliance clearances separately from civil certificates.' : 'Issue fact-based resident certifications and social assistance documents.' }}</span>
        </div>
        @can($permissionPrefix.'.manage')<button class="primary-button" wire:click="create"><x-heroicon-o-document-plus class="button-icon" /> New {{ $category }}</button>@endcan
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif

    <div class="stats-grid compact document-stats">
        <article class="stat-card"><span>Total {{ $category }}s</span><strong>{{ number_format($documents->total()) }}</strong><small>Current filtered registry</small></article>
        <article class="stat-card"><span>Pending</span><strong>{{ number_format($pendingCount) }}</strong><small>Awaiting assessment</small></article>
        <article class="stat-card"><span>Approved</span><strong>{{ number_format($approvedCount) }}</strong><small>Ready for release</small></article>
        <article class="stat-card"><span>Released</span><strong>{{ number_format($releasedCount) }}</strong><small>Issued and QR-verifiable</small></article>
    </div>

    <div class="quick-grid document-type-grid">
        @foreach($documentTypes as $type)
            <button wire:click="create(@js($type))" class="quick-card" @cannot($permissionPrefix.'.manage') disabled @endcannot>
                <b>@if($category === 'Clearance')<x-heroicon-o-shield-check class="result-icon" />@else<x-heroicon-o-document-check class="result-icon" />@endif</b>
                <strong>{{ $type }}</strong>
                <span>{{ match($type) {
                    'Barangay Clearance' => 'General employment, legal, and local transaction requirements',
                    'Business Clearance' => 'Barangay-level business compliance and operation',
                    'Certificate of Residency' => 'Official proof of barangay residence',
                    'Certificate of Indigency' => 'Support for social assistance and fee exemption',
                    'Certificate of Good Moral Character' => 'Community standing for school or employment',
                    'Certificate of No Income' => 'Verification for assistance and benefit applications',
                    'Certificate of Solo Parent' => 'Local supporting document for solo parent services',
                    default => 'Official barangay document service',
                } }}</span>
            </button>
        @endforeach
    </div>

    <section class="panel table-panel">
        <div class="table-tools household-tools">
            <div><strong>{{ $category }} Requests</strong><span>Dedicated QR-verifiable processing queue</span></div>
            <div class="registry-filters document-filters">
                <input wire:model.live.debounce.300ms="search" placeholder="Search control number, resident, type...">
                <select wire:model.live="status"><option value="">All statuses</option>@foreach($documentStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                @if($search || $status)<button class="filter-reset" wire:click="resetFilters">Clear</button>@endif
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Control No.</th><th>Resident</th><th>{{ $category }} Type</th><th>Requested</th><th>Fee</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($documents as $document)
                    <tr wire:key="document-{{ $document->id }}">
                        <td><strong>{{ $document->control_no }}</strong><small>QR verification enabled</small></td>
                        <td>{{ $document->resident->full_name }}<small>{{ $document->resident->resident_no }}</small></td>
                        <td>{{ $document->type }}<small>{{ $document->purpose }}</small></td>
                        <td>{{ $document->requested_at->format('M d, Y') }}@if($document->released_at)<small>Released {{ $document->released_at->format('M d, Y') }}</small>@endif</td>
                        <td>₱{{ number_format($document->amount, 2) }}</td>
                        <td><span class="badge {{ strtolower($document->status) }}">{{ $document->status }}</span><small>{{ $document->smsMessages->last()?->status ? 'SMS: '.$document->smsMessages->last()->status : '' }}</small></td>
                        <td class="row-actions">
                            @can($permissionPrefix.'.manage')<button class="link-button" wire:click="edit({{ $document->id }})">Edit</button>@endcan
                            @if($document->status === 'Released')
                                <a class="link-button" href="{{ route('certificates.pdf', $document) }}">PDF</a>
                                @can($permissionPrefix.'.issue')<button class="link-button" wire:click="queueSms({{ $document->id }})">SMS</button>@endcan
                            @elseif($document->status !== 'Cancelled')
                                @can($permissionPrefix.'.manage')<button class="link-button danger" wire:click="cancel({{ $document->id }})" wire:confirm="Cancel this request while preserving its history?">Cancel</button>@endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No {{ strtolower($category) }} requests match the selected filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $documents->links() }}
    </section>

    @if($showForm)
        <div class="modal-backdrop">
            <form wire:submit="save" class="modal">
                <div class="modal-head"><div><p>{{ $category }} Processing</p><h2>{{ $editingId ? 'Update' : 'New' }} Request</h2></div><button type="button" wire:click="$set('showForm', false)" aria-label="Close">×</button></div>
                <div class="form-grid">
                    <label><span>Control number</span><input wire:model="form.control_no">@error('form.control_no')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Resident</span><select wire:model="form.resident_id"><option value="">Select resident</option>@foreach($residents as $resident)<option value="{{ $resident->id }}">{{ $resident->full_name }} · {{ $resident->resident_no }}</option>@endforeach</select>@error('form.resident_id')<em>{{ $message }}</em>@enderror</label>
                    <label><span>{{ $category }} type</span><select wire:model.live="form.type">@foreach($documentTypes as $type)<option>{{ $type }}</option>@endforeach</select>@error('form.type')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Purpose</span><input wire:model="form.purpose">@error('form.purpose')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Official fee</span><input type="number" min="0" step="0.01" wire:model="form.amount" readonly><small>Set by the administrator in Dropdown Libraries</small>@error('form.amount')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Status</span><select wire:model="form.status">@foreach($documentStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>Request date</span><input type="date" wire:model="form.requested_at">@error('form.requested_at')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Release date</span><input type="date" wire:model="form.released_at">@error('form.released_at')<em>{{ $message }}</em>@enderror</label>
                </div>
                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('showForm', false)">Cancel</button><button class="primary-button">Save {{ $category }}</button></div>
            </form>
        </div>
    @endif
</div>
