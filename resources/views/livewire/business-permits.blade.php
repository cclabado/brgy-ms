<div class="page">
    <div class="page-heading">
        <div><p>Local Economic Services</p><h1>Business Permits</h1><span>Manage applications, inspections, treasury payments, approvals, and annual validity.</span></div>
        @can('permits.manage')<button class="primary-button" wire:click="create"><x-heroicon-o-briefcase class="button-icon" /> New Permit Application</button>@endcan
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif

    <div class="stats-grid compact">
        <article class="stat-card"><span>Total Applications</span><strong>{{ number_format($totalPermits) }}</strong><small>All permit records</small></article>
        <article class="stat-card"><span>Pending Inspection</span><strong>{{ number_format($pendingPermits) }}</strong><small>Applications in assessment</small></article>
        <article class="stat-card permit-unpaid"><span>Unpaid Fees</span><strong>{{ number_format($unpaidPermits) }}</strong><small>For Treasurer collection</small></article>
        <article class="stat-card"><span>Active Permits</span><strong>{{ number_format($activePermits) }}</strong><small>Released and unexpired</small></article>
    </div>

    <section class="panel table-panel">
        <div class="table-tools household-tools">
            <div><strong>Business Permit Registry</strong><span>Application-to-release processing queue</span></div>
            <div class="registry-filters permit-filters">
                <input wire:model.live.debounce.300ms="search" placeholder="Search permit, business, owner...">
                <select wire:model.live="type"><option value="">All business types</option>@foreach($businessTypes as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="payment"><option value="">All payments</option>@foreach($paymentStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                <select wire:model.live="status"><option value="">All statuses</option>@foreach($permitStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>
                @if($search || $type || $payment || $status)<button class="filter-reset" wire:click="resetFilters">Clear</button>@endif
            </div>
        </div>
        <div class="table-wrap">
            <table class="permit-table">
                <thead><tr><th>Permit</th><th>Business</th><th>Owner</th><th>Application</th><th>Payment</th><th>Validity</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($permits as $permit)
                    <tr wire:key="permit-{{ $permit->id }}">
                        <td><strong>{{ $permit->permit_no }}</strong><small>{{ $permit->business_type }}</small></td>
                        <td><strong>{{ $permit->business_name }}</strong><small>{{ $permit->business_address }}</small></td>
                        <td>{{ $permit->owner_name }}<small>{{ $permit->owner?->resident_no ?? 'External applicant' }}</small></td>
                        <td>{{ $permit->application_date->format('M d, Y') }}<small>{{ $permit->inspection_date ? 'Inspected '.$permit->inspection_date->format('M d') : 'Inspection pending' }}</small></td>
                        <td><span class="badge payment-{{ strtolower($permit->payment_status) }}">{{ $permit->payment_status }}</span><small>₱{{ number_format($permit->fee_amount, 2) }}{{ $permit->official_receipt_no ? ' · '.$permit->official_receipt_no : '' }}</small></td>
                        <td>@if($permit->valid_until){{ $permit->valid_from?->format('M d, Y') }}<small>Until {{ $permit->valid_until->format('M d, Y') }}</small>@else<span class="muted-label">Not issued</span>@endif</td>
                        <td><span class="badge permit-status-{{ Str::slug($permit->status) }}">{{ $permit->status }}</span></td>
                        <td class="row-actions">
                            @can('permits.manage')<button class="link-button" wire:click="edit({{ $permit->id }})">View / Edit</button>@endcan
                            @if($permit->status === 'Released')<a class="link-button" href="{{ route('business-permits.pdf', $permit) }}">PDF</a>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No business permits match the selected filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $permits->links() }}
    </section>

    @if($showForm)
        <div class="modal-backdrop">
            <form wire:submit="save" class="modal permit-modal">
                <div class="modal-head"><div><p>{{ $editingId ? 'Update' : 'New' }} Application</p><h2>Business Permit</h2><span>Payment is recorded separately by the Treasurer.</span></div><button type="button" wire:click="$set('showForm', false)" aria-label="Close">×</button></div>

                <div class="form-section-title"><x-heroicon-o-user class="section-icon" /><div><strong>Owner information</strong><span>Applicant identity and encrypted contact details</span></div></div>
                <div class="form-grid permit-form-grid">
                    <label><span>Permit number</span><input wire:model="form.permit_no">@error('form.permit_no')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Application date</span><input type="date" wire:model="form.application_date">@error('form.application_date')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Registered resident owner (optional)</span><select wire:model.live="form.owner_resident_id"><option value="">External / Unregistered owner</option>@foreach($residents as $resident)<option value="{{ $resident->id }}">{{ $resident->full_name }} · {{ $resident->resident_no }}</option>@endforeach</select></label>
                    <label><span>Owner name</span><input wire:model="form.owner_name">@error('form.owner_name')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Mobile number</span><input type="tel" wire:model="form.owner_contact" placeholder="09171234567">@error('form.owner_contact')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="form-section-title"><x-heroicon-o-building-storefront class="section-icon" /><div><strong>Business information</strong><span>Registration, location, capitalization, and employment</span></div></div>
                <div class="form-grid permit-form-grid">
                    <label><span>Business name</span><input wire:model="form.business_name">@error('form.business_name')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Business type</span><select wire:model.live="form.business_type">@foreach($businessTypes as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select></label>
                    <label><span>DTI / SEC / CDA number</span><input wire:model="form.registration_no">@error('form.registration_no')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Number of employees</span><input type="number" min="0" wire:model="form.employee_count">@error('form.employee_count')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Capital investment</span><input type="number" min="0" step="0.01" wire:model="form.capital_investment">@error('form.capital_investment')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Official permit fee</span><input type="number" min="0" step="0.01" wire:model="form.fee_amount" readonly><small>Set by the administrator in Dropdown Libraries</small>@error('form.fee_amount')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Business address</span><input wire:model="form.business_address">@error('form.business_address')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="form-section-title"><x-heroicon-o-clipboard-document-check class="section-icon" /><div><strong>Inspection and approval</strong><span>Release requires inspection, payment, and a validity period</span></div></div>
                <div class="form-grid permit-form-grid">
                    <label><span>Status</span><select wire:model.live="form.status">@foreach($permitStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('form.status')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Inspection date</span><input type="date" wire:model="form.inspection_date">@error('form.inspection_date')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Valid from</span><input type="date" wire:model="form.valid_from">@error('form.valid_from')<em>{{ $message }}</em>@enderror</label>
                    <label><span>Valid until</span><input type="date" wire:model="form.valid_until">@error('form.valid_until')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Permit conditions</span><textarea wire:model="form.conditions" rows="3" placeholder="Operating conditions and compliance requirements"></textarea>@error('form.conditions')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Assessment remarks</span><textarea wire:model="form.remarks" rows="3"></textarea>@error('form.remarks')<em>{{ $message }}</em>@enderror</label>
                </div>

                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="$set('showForm', false)">Cancel</button><button class="primary-button">Save Permit</button></div>
            </form>
        </div>
    @endif
</div>
