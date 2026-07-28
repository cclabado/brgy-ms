<?php

namespace App\Livewire;

use App\Jobs\SendSemaphoreSms;
use App\Models\Certificate;
use App\Models\Resident;
use App\Models\SmsMessage;
use App\Support\LookupLibrary;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

abstract class DocumentRequests extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $status = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    abstract protected function category(): string;
    abstract protected function documentTypes(): array;
    abstract protected function permissionPrefix(): string;

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }

    public function updatedFormType($type): void
    {
        $this->form['amount'] = LookupLibrary::price($this->documentTypeGroup(), $type);
    }

    public function create(?string $type = null): void
    {
        $this->authorizeAction('manage');
        $this->resetForm();
        $type = in_array($type, $this->documentTypes(), true) ? $type : $this->documentTypes()[0];
        $prefix = $this->category() === 'Clearance' ? 'CLR' : 'CERT';
        $next = (Certificate::where('document_category', $this->category())->max('id') ?? 0) + 1;
        $this->form = [
            'control_no' => $prefix.'-'.date('Y').'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT),
            'type' => $type, 'status' => 'Pending', 'requested_at' => today()->format('Y-m-d'),
            'amount' => LookupLibrary::price($this->documentTypeGroup(), $type),
        ];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeAction('manage');
        $document = $this->documentQuery()->findOrFail($id);
        $this->editingId = $document->id;
        $this->form = $document->only(['control_no', 'resident_id', 'type', 'purpose', 'amount', 'status']);
        $this->form['requested_at'] = $document->requested_at->format('Y-m-d');
        $this->form['released_at'] = $document->released_at?->format('Y-m-d');
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeAction('manage');
        $data = $this->validate([
            'form.control_no' => ['required', 'string', 'max:30', Rule::unique('certificates', 'control_no')->ignore($this->editingId)],
            'form.resident_id' => ['required', 'exists:residents,id'],
            'form.type' => ['required', Rule::in($this->documentTypes())],
            'form.purpose' => ['required', 'string', 'max:255'],
            'form.amount' => ['required', 'numeric', 'min:0'],
            'form.status' => ['required', Rule::in(LookupLibrary::values('document.status'))],
            'form.requested_at' => ['required', 'date'],
            'form.released_at' => ['nullable', 'date', 'after_or_equal:form.requested_at'],
        ])['form'];

        $data['document_category'] = $this->category();
        if ($data['status'] === 'Released' && empty($data['released_at'])) $data['released_at'] = today();
        if ($data['status'] === 'Released') $data['issued_by'] = auth()->id();
        else $data['released_at'] = null;

        if ($this->editingId) {
            $document = $this->documentQuery()->findOrFail($this->editingId);
            $document->update($data);
        } else {
            $document = Certificate::create($data);
        }

        if ($document->status === 'Released' && $document->resident->contact_number && ! $document->smsMessages()->exists()) {
            $this->queueNotification($document);
        }

        session()->flash('success', $this->category().' request saved.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function queueSms(int $id): void
    {
        $this->authorizeAction('issue');
        $document = $this->documentQuery()->with('resident')->findOrFail($id);
        abort_unless($document->status === 'Released', 422);
        $this->queueNotification($document);
        session()->flash('success', 'SMS notification queued for offline-safe delivery.');
    }

    public function cancel(int $id): void
    {
        $this->authorizeAction('manage');
        $document = $this->documentQuery()->findOrFail($id);
        abort_if($document->status === 'Released', 422, 'Released documents cannot be cancelled.');
        $document->update(['status' => 'Cancelled', 'released_at' => null]);
        session()->flash('success', $this->category().' request cancelled without deleting its history.');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status']);
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'form']);
        $this->resetValidation();
    }

    protected function documentQuery()
    {
        return Certificate::query()->where('document_category', $this->category());
    }

    private function documentTypeGroup(): string
    {
        return $this->category() === 'Clearance' ? 'document.clearance_type' : 'document.certificate_type';
    }

    private function authorizeAction(string $action): void
    {
        abort_unless(auth()->user()->can($this->permissionPrefix().'.'.$action), 403);
    }

    private function queueNotification(Certificate $document): void
    {
        $sms = SmsMessage::create([
            'messageable_type' => Certificate::class, 'messageable_id' => $document->id,
            'recipient' => $document->resident->contact_number,
            'message' => "Your {$document->type} ({$document->control_no}) is ready for release. Verify: ".route('certificates.verify', $document->verification_token),
            'status' => 'Queued',
        ]);
        SendSemaphoreSms::dispatch($sms->id)->afterCommit();
    }

    public function render()
    {
        $this->authorizeAction('view');
        $documents = $this->documentQuery()->with(['resident', 'smsMessages'])
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('control_no', 'like', "%{$this->search}%")
                ->orWhere('type', 'like', "%{$this->search}%")
                ->orWhereHas('resident', fn ($resident) => $resident
                    ->where('first_name', 'like', "%{$this->search}%")
                    ->orWhere('last_name', 'like', "%{$this->search}%"))))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->latest()->paginate(10);

        return view('livewire.document-requests', [
            'documents' => $documents,
            'residents' => Resident::where('status', 'Active')->orderBy('last_name')->get(),
            'documentTypes' => $this->documentTypes(),
            'documentStatuses' => LookupLibrary::options('document.status'),
            'category' => $this->category(),
            'permissionPrefix' => $this->permissionPrefix(),
            'pendingCount' => $this->documentQuery()->where('status', 'Pending')->count(),
            'approvedCount' => $this->documentQuery()->where('status', 'Approved')->count(),
            'releasedCount' => $this->documentQuery()->where('status', 'Released')->count(),
        ])->layout('components.layouts.app', ['title' => $this->category().'s']);
    }
}
