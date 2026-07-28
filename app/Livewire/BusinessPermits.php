<?php

namespace App\Livewire;

use App\Jobs\SendSemaphoreSms;
use App\Models\BusinessPermit;
use App\Models\Resident;
use App\Models\SmsMessage;
use App\Support\LookupLibrary;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class BusinessPermits extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $status = '';
    #[Url] public string $payment = '';
    #[Url] public string $type = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedPayment(): void { $this->resetPage(); }
    public function updatedType(): void { $this->resetPage(); }

    public function updatedFormBusinessType($type): void
    {
        $this->form['fee_amount'] = LookupLibrary::price('permit.business_type', $type);
    }

    public function create(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $next = (BusinessPermit::max('id') ?? 0) + 1;
        $businessType = LookupLibrary::default('permit.business_type');
        $this->form = [
            'permit_no' => 'BP-'.date('Y').'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT),
            'business_type' => $businessType, 'application_date' => today()->format('Y-m-d'),
            'fee_amount' => LookupLibrary::price('permit.business_type', $businessType), 'employee_count' => 0, 'status' => 'Pending', 'owner_resident_id' => null,
        ];
        $this->showForm = true;
    }

    public function updatedFormOwnerResidentId($residentId): void
    {
        if ($residentId && $resident = Resident::find($residentId)) {
            $this->form['owner_name'] = $resident->full_name;
            $this->form['owner_contact'] = $resident->contact_number;
        }
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();
        $permit = BusinessPermit::findOrFail($id);
        $this->editingId = $permit->id;
        $this->form = $permit->only([
            'permit_no', 'owner_resident_id', 'owner_name', 'owner_contact', 'business_name',
            'business_type', 'registration_no', 'business_address', 'capital_investment',
            'employee_count', 'fee_amount', 'status', 'conditions', 'remarks',
        ]);
        foreach (['application_date', 'inspection_date', 'valid_from', 'valid_until'] as $field) {
            $this->form[$field] = $permit->{$field}?->format('Y-m-d');
        }
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeManage();
        $data = $this->validate([
            'form.permit_no' => ['required', 'string', 'max:30', Rule::unique('business_permits', 'permit_no')->ignore($this->editingId)],
            'form.owner_resident_id' => ['nullable', 'exists:residents,id'],
            'form.owner_name' => ['required', 'string', 'max:150'],
            'form.owner_contact' => ['nullable', 'regex:/^(\+63|0)\d{10}$/'],
            'form.business_name' => ['required', 'string', 'max:200'],
            'form.business_type' => ['required', Rule::in(LookupLibrary::values('permit.business_type'))],
            'form.registration_no' => ['nullable', 'string', 'max:100'],
            'form.business_address' => ['required', 'string', 'max:255'],
            'form.capital_investment' => ['nullable', 'numeric', 'min:0'],
            'form.employee_count' => ['required', 'integer', 'min:0'],
            'form.application_date' => ['required', 'date', 'before_or_equal:today'],
            'form.inspection_date' => ['nullable', 'required_if:form.status,Approved,Released', 'date'],
            'form.valid_from' => ['nullable', 'required_if:form.status,Released', 'date'],
            'form.valid_until' => ['nullable', 'required_if:form.status,Released', 'date', 'after:form.valid_from'],
            'form.fee_amount' => ['required', 'numeric', 'min:0'],
            'form.status' => ['required', Rule::in(LookupLibrary::values('permit.status'))],
            'form.conditions' => ['nullable', 'string', 'max:3000'],
            'form.remarks' => ['nullable', 'string', 'max:3000'],
        ], [
            'form.owner_contact.regex' => 'Enter a valid Philippine mobile number.',
            'form.inspection_date.required_if' => 'Inspection must be completed before approval or release.',
            'form.valid_from.required_if' => 'Set the permit validity period before release.',
            'form.valid_until.required_if' => 'Set the permit expiration date before release.',
        ])['form'];

        $permit = $this->editingId ? BusinessPermit::with('feeCollection')->findOrFail($this->editingId) : null;
        if ($data['status'] === 'Released' && ! $permit?->feeCollection && (float) $data['fee_amount'] > 0) {
            $this->addError('form.status', 'The Treasurer must record payment before this permit can be released.');
            return;
        }

        foreach (['owner_resident_id'] as $field) $data[$field] = filled($data[$field] ?? null) ? (int) $data[$field] : null;
        $data['owner_contact'] = filled($data['owner_contact'] ?? null) ? trim($data['owner_contact']) : null;
        $data['processed_by'] = auth()->id();
        if (in_array($data['status'], ['Approved', 'Released'], true)) $data['approved_by'] = auth()->id();

        if ($permit) $permit->update($data);
        else $permit = BusinessPermit::create($data);

        if ($permit->status === 'Released' && $permit->owner_contact && ! $permit->smsMessages()->exists()) {
            $sms = SmsMessage::create([
                'messageable_type' => BusinessPermit::class, 'messageable_id' => $permit->id,
                'recipient' => $permit->owner_contact,
                'message' => "Business permit {$permit->permit_no} for {$permit->business_name} is ready. Verify: ".route('business-permits.verify', $permit->verification_token),
                'status' => 'Queued',
            ]);
            SendSemaphoreSms::dispatch($sms->id)->afterCommit();
        }

        session()->flash('success', $this->editingId ? 'Business permit updated.' : 'Business permit application recorded.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'payment', 'type']);
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'form']);
        $this->resetValidation();
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('permits.manage'), 403);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('permits.view'), 403);
        BusinessPermit::where('status', 'Released')->whereDate('valid_until', '<', today())->update(['status' => 'Expired']);

        $permits = BusinessPermit::with(['owner', 'feeCollection', 'processor'])
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('permit_no', 'like', "%{$this->search}%")
                ->orWhere('business_name', 'like', "%{$this->search}%")
                ->orWhere('owner_name', 'like', "%{$this->search}%")
                ->orWhere('business_address', 'like', "%{$this->search}%")))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->when($this->payment, fn ($query) => $query->where('payment_status', $this->payment))
            ->when($this->type, fn ($query) => $query->where('business_type', $this->type))
            ->latest('application_date')->paginate(10);

        return view('livewire.business-permits', [
            'permits' => $permits,
            'residents' => Resident::where('status', 'Active')->orderBy('last_name')->get(),
            'businessTypes' => LookupLibrary::options('permit.business_type'),
            'permitStatuses' => LookupLibrary::options('permit.status'),
            'paymentStatuses' => LookupLibrary::options('permit.payment_status'),
            'totalPermits' => BusinessPermit::count(),
            'pendingPermits' => BusinessPermit::whereIn('status', ['Pending', 'For Inspection'])->count(),
            'unpaidPermits' => BusinessPermit::where('payment_status', 'Unpaid')->whereNotIn('status', ['Rejected', 'Expired'])->count(),
            'activePermits' => BusinessPermit::where('status', 'Released')->whereDate('valid_until', '>=', today())->count(),
        ])->layout('components.layouts.app', ['title' => 'Business Permits']);
    }
}
