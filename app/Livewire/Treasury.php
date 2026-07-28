<?php

namespace App\Livewire;

use App\Models\BusinessPermit;
use App\Models\Certificate;
use App\Models\FeeCollection;
use App\Support\LookupLibrary;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Treasury extends Component
{
    use WithPagination;

    public bool $showForm = false;
    public ?int $editingId = null;
    public ?int $viewingId = null;
    public string $paymentSource = 'general';
    #[Url] public string $search = '';
    #[Url] public string $method = '';
    #[Url] public string $source = '';
    #[Url] public string $dateFrom = '';
    #[Url] public string $dateTo = '';
    public array $form = [];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedMethod(): void { $this->resetPage(); }
    public function updatedSource(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void { $this->resetPage(); }

    public function updatedPaymentSource(string $source): void
    {
        if ($this->editingId) return;
        $this->form['certificate_id'] = null;
        $this->form['business_permit_id'] = null;
        $this->form['payer_name'] = '';
        $feeType = LookupLibrary::default('treasury.fee_type');
        $this->form['fee_type'] = $feeType;
        $this->form['amount'] = LookupLibrary::price('treasury.fee_type', $feeType);
    }

    public function updatedFormFeeType($feeType): void
    {
        if (! $this->editingId && $this->paymentSource === 'general') {
            $this->form['amount'] = LookupLibrary::price('treasury.fee_type', $feeType);
        }
    }

    public function updatedFormCertificateId($id): void
    {
        if ($this->editingId || ! $id) return;
        if ($document = Certificate::with('resident')->whereDoesntHave('feeCollection')->find($id)) {
            $this->fillFromDocument($document);
        }
    }

    public function updatedFormBusinessPermitId($id): void
    {
        if ($this->editingId || ! $id) return;
        if ($permit = BusinessPermit::whereDoesntHave('feeCollection')->find($id)) {
            $this->fillFromPermit($permit);
        }
    }

    public function create(): void
    {
        $this->authorizeManage();
        $this->initializeForm('general');
    }

    public function payDocument(int $id): void
    {
        $this->authorizeManage();
        $document = Certificate::with('resident')->whereDoesntHave('feeCollection')->where('amount', '>', 0)->findOrFail($id);
        $this->initializeForm('document');
        $this->fillFromDocument($document);
    }

    public function payPermit(int $id): void
    {
        $this->authorizeManage();
        $permit = BusinessPermit::whereDoesntHave('feeCollection')->where('payment_status', 'Unpaid')->whereNotIn('status', ['Rejected', 'Expired'])->findOrFail($id);
        $this->initializeForm('permit');
        $this->fillFromPermit($permit);
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();
        $record = FeeCollection::findOrFail($id);
        $this->editingId = $record->id;
        $this->viewingId = null;
        $this->paymentSource = $record->certificate_id ? 'document' : ($record->business_permit_id ? 'permit' : 'general');
        $this->form = $record->only(['receipt_no', 'certificate_id', 'business_permit_id', 'payer_name', 'fee_type', 'amount', 'payment_method', 'notes']);
        $this->form['collected_at'] = $record->collected_at->format('Y-m-d');
        $this->showForm = true;
    }

    public function viewReceipt(int $id): void
    {
        abort_unless(auth()->user()->can('treasury.view'), 403);
        $this->viewingId = FeeCollection::findOrFail($id)->id;
    }

    public function closeForm(): void
    {
        $this->reset(['showForm', 'editingId', 'form']);
        $this->paymentSource = 'general';
        $this->resetValidation();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'method', 'source', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function save(): void
    {
        $this->authorizeManage();
        $data = $this->validate([
            'form.receipt_no' => ['required', 'string', 'max:40', Rule::unique('fee_collections', 'receipt_no')->ignore($this->editingId)],
            'form.certificate_id' => ['nullable', 'exists:certificates,id'],
            'form.business_permit_id' => ['nullable', 'exists:business_permits,id'],
            'form.payer_name' => ['required', 'string', 'max:150'],
            'form.fee_type' => ['required', 'string', 'max:100'],
            'form.amount' => ['required', 'numeric', 'min:0'],
            'form.payment_method' => ['required', Rule::in(LookupLibrary::values('treasury.payment_method'))],
            'form.collected_at' => ['required', 'date', 'before_or_equal:today'],
            'form.notes' => ['nullable', 'string', 'max:500'],
        ], [
            'form.collected_at.before_or_equal' => 'The collection date cannot be in the future.',
        ])['form'];

        foreach (['certificate_id', 'business_permit_id'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? (int) $data[$field] : null;
        }

        if ($this->editingId) {
            $existing = FeeCollection::findOrFail($this->editingId);
            foreach (['receipt_no', 'certificate_id', 'business_permit_id', 'payer_name', 'fee_type', 'amount', 'collected_by'] as $locked) {
                $data[$locked] = $existing->{$locked};
            }
        } elseif ($data['certificate_id']) {
            $document = Certificate::with('resident')->whereDoesntHave('feeCollection')->findOrFail($data['certificate_id']);
            $data['business_permit_id'] = null;
            $data['payer_name'] = $document->resident->full_name;
            $data['fee_type'] = $document->document_category.' Fee';
            $data['amount'] = $document->amount;
            $data['collected_by'] = auth()->id();
        } elseif ($data['business_permit_id']) {
            $permit = BusinessPermit::whereDoesntHave('feeCollection')->whereNotIn('status', ['Rejected', 'Expired'])->findOrFail($data['business_permit_id']);
            $data['certificate_id'] = null;
            $data['payer_name'] = $permit->owner_name;
            $data['fee_type'] = 'Business Permit Fee';
            $data['amount'] = $permit->fee_amount;
            $data['collected_by'] = auth()->id();
        } else {
            if (! in_array($data['fee_type'], LookupLibrary::values('treasury.fee_type'), true)) {
                $this->addError('form.fee_type', 'Select a valid configured fee.');
                return;
            }
            $data['amount'] = LookupLibrary::price('treasury.fee_type', $data['fee_type']);
            $data['collected_by'] = auth()->id();
        }

        DB::transaction(function () use ($data) {
            $record = $this->editingId ? FeeCollection::findOrFail($this->editingId) : new FeeCollection();
            $record->fill($data)->save();

            if ($record->business_permit_id) {
                BusinessPermit::whereKey($record->business_permit_id)->update([
                    'payment_status' => 'Paid', 'official_receipt_no' => $record->receipt_no,
                ]);
            }
        });

        $message = $this->editingId ? 'Receipt notes and payment details updated.' : 'Official collection recorded successfully.';
        $this->closeForm();
        session()->flash('success', $message);
    }

    private function initializeForm(string $source): void
    {
        $this->editingId = null;
        $this->viewingId = null;
        $this->paymentSource = $source;
        $feeType = LookupLibrary::default('treasury.fee_type');
        $this->form = [
            'receipt_no' => 'OR-'.date('Ymd').'-'.str_pad((string) ((FeeCollection::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT),
            'fee_type' => $feeType, 'amount' => LookupLibrary::price('treasury.fee_type', $feeType),
            'payment_method' => LookupLibrary::default('treasury.payment_method'),
            'collected_at' => today()->format('Y-m-d'), 'certificate_id' => null,
            'business_permit_id' => null, 'payer_name' => '', 'notes' => '',
        ];
        $this->resetValidation();
        $this->showForm = true;
    }

    private function fillFromDocument(Certificate $document): void
    {
        $this->paymentSource = 'document';
        $this->form['certificate_id'] = $document->id;
        $this->form['business_permit_id'] = null;
        $this->form['payer_name'] = $document->resident->full_name;
        $this->form['fee_type'] = $document->document_category.' Fee';
        $this->form['amount'] = $document->amount;
    }

    private function fillFromPermit(BusinessPermit $permit): void
    {
        $this->paymentSource = 'permit';
        $this->form['business_permit_id'] = $permit->id;
        $this->form['certificate_id'] = null;
        $this->form['payer_name'] = $permit->owner_name;
        $this->form['fee_type'] = 'Business Permit Fee';
        $this->form['amount'] = $permit->fee_amount;
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('treasury.manage'), 403);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('treasury.view'), 403);

        $collectionsQuery = FeeCollection::with(['certificate.resident', 'businessPermit', 'collector'])
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('receipt_no', 'like', "%{$this->search}%")
                ->orWhere('payer_name', 'like', "%{$this->search}%")
                ->orWhere('fee_type', 'like', "%{$this->search}%")))
            ->when($this->method, fn ($query) => $query->where('payment_method', $this->method))
            ->when($this->source === 'document', fn ($query) => $query->whereNotNull('certificate_id'))
            ->when($this->source === 'permit', fn ($query) => $query->whereNotNull('business_permit_id'))
            ->when($this->source === 'general', fn ($query) => $query->whereNull('certificate_id')->whereNull('business_permit_id'))
            ->when($this->dateFrom, fn ($query) => $query->whereDate('collected_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($query) => $query->whereDate('collected_at', '<=', $this->dateTo));

        $outstandingDocuments = Certificate::with('resident')->where('amount', '>', 0)->whereDoesntHave('feeCollection')->whereNotIn('status', ['Cancelled']);
        $outstandingPermits = BusinessPermit::where('payment_status', 'Unpaid')->whereDoesntHave('feeCollection')->whereNotIn('status', ['Rejected', 'Expired']);
        $monthCollections = FeeCollection::whereBetween('collected_at', [now()->startOfMonth(), now()->endOfMonth()]);

        return view('livewire.treasury', [
            'collections' => (clone $collectionsQuery)->latest('collected_at')->latest('id')->paginate(12),
            'filteredTotal' => (clone $collectionsQuery)->sum('amount'),
            'certificates' => (clone $outstandingDocuments)->orderBy('requested_at')->get(),
            'businessPermits' => (clone $outstandingPermits)->orderBy('application_date')->get(),
            'documentQueue' => (clone $outstandingDocuments)->orderBy('requested_at')->limit(5)->get(),
            'permitQueue' => (clone $outstandingPermits)->orderBy('application_date')->limit(5)->get(),
            'outstandingDocumentCount' => (clone $outstandingDocuments)->count(),
            'outstandingPermitCount' => (clone $outstandingPermits)->count(),
            'totalToday' => FeeCollection::whereDate('collected_at', today())->sum('amount'),
            'transactionsToday' => FeeCollection::whereDate('collected_at', today())->count(),
            'totalMonth' => (clone $monthCollections)->sum('amount'),
            'transactionsMonth' => (clone $monthCollections)->count(),
            'totalYear' => FeeCollection::whereYear('collected_at', now()->year)->sum('amount'),
            'methodBreakdown' => (clone $monthCollections)->select('payment_method', DB::raw('sum(amount) as total'))->groupBy('payment_method')->pluck('total', 'payment_method'),
            'paymentMethods' => LookupLibrary::options('treasury.payment_method'),
            'feeTypes' => LookupLibrary::options('treasury.fee_type'),
            'viewingReceipt' => $this->viewingId ? FeeCollection::with(['certificate.resident', 'businessPermit', 'collector'])->find($this->viewingId) : null,
        ])->layout('components.layouts.app', ['title' => 'Treasury']);
    }
}
