<?php

namespace App\Livewire;

use App\Models\Blotter;
use App\Models\Complaint;
use App\Models\Resident;
use App\Models\User;
use App\Support\LookupLibrary;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Complaints extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $status = '';
    #[Url] public string $priority = '';
    #[Url] public string $category = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedPriority(): void { $this->resetPage(); }
    public function updatedCategory(): void { $this->resetPage(); }

    public function create(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $next = (Complaint::max('id') ?? 0) + 1;
        $this->form = [
            'complaint_no' => 'CMP-'.date('Y').'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT),
            'filed_at' => today()->format('Y-m-d'), 'category' => LookupLibrary::default('complaint.category'),
            'intake_channel' => LookupLibrary::default('complaint.channel'), 'priority' => LookupLibrary::default('complaint.priority'), 'status' => LookupLibrary::default('complaint.status'),
            'complainant_resident_id' => null, 'assigned_to' => null,
        ];
        $this->showForm = true;
    }

    public function updatedFormComplainantResidentId($residentId): void
    {
        if ($residentId && $resident = Resident::find($residentId)) {
            $this->form['complainant_name'] = $resident->full_name;
            $this->form['complainant_contact'] = $resident->contact_number;
        }
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();
        $complaint = Complaint::findOrFail($id);
        $this->editingId = $complaint->id;
        $this->form = $complaint->only([
            'complaint_no', 'complainant_resident_id', 'complainant_name', 'complainant_contact',
            'respondent_name', 'category', 'location', 'narrative', 'desired_action',
            'intake_channel', 'priority', 'status', 'assigned_to', 'resolution',
        ]);
        $this->form['filed_at'] = $complaint->filed_at->format('Y-m-d');
        $this->form['scheduled_at'] = $complaint->scheduled_at?->format('Y-m-d\TH:i');
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeManage();
        $data = $this->validate([
            'form.complaint_no' => ['required', 'string', 'max:30', Rule::unique('complaints', 'complaint_no')->ignore($this->editingId)],
            'form.complainant_resident_id' => ['nullable', 'exists:residents,id'],
            'form.complainant_name' => ['required', 'string', 'max:150'],
            'form.complainant_contact' => ['nullable', 'regex:/^(\+63|0)\d{10}$/'],
            'form.respondent_name' => ['required', 'string', 'max:150'],
            'form.filed_at' => ['required', 'date', 'before_or_equal:today'],
            'form.category' => ['required', Rule::in(LookupLibrary::values('complaint.category'))],
            'form.location' => ['required', 'string', 'max:255'],
            'form.narrative' => ['required', 'string', 'min:10', 'max:5000'],
            'form.desired_action' => ['nullable', 'string', 'max:2000'],
            'form.intake_channel' => ['required', Rule::in(LookupLibrary::values('complaint.channel'))],
            'form.priority' => ['required', Rule::in(LookupLibrary::values('complaint.priority'))],
            'form.status' => ['required', Rule::in(LookupLibrary::values('complaint.status'))],
            'form.assigned_to' => ['nullable', 'exists:users,id'],
            'form.scheduled_at' => ['nullable', 'required_if:form.status,Scheduled', 'date'],
            'form.resolution' => ['nullable', 'required_if:form.status,Resolved,Dismissed', 'string', 'max:5000'],
        ], [
            'form.complainant_contact.regex' => 'Enter a valid Philippine mobile number.',
            'form.scheduled_at.required_if' => 'Set the mediation or assessment schedule.',
            'form.resolution.required_if' => 'Record the outcome before resolving or dismissing a complaint.',
        ])['form'];

        foreach (['complainant_resident_id', 'assigned_to'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? (int) $data[$field] : null;
        }
        $data['complainant_contact'] = filled($data['complainant_contact'] ?? null) ? trim($data['complainant_contact']) : null;
        $data['scheduled_at'] = filled($data['scheduled_at'] ?? null) ? $data['scheduled_at'] : null;

        if ($this->editingId) Complaint::findOrFail($this->editingId)->update($data);
        else Complaint::create($data + ['created_by' => auth()->id()]);

        session()->flash('success', $this->editingId ? 'Complaint updated.' : 'Complaint received and recorded.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function endorseToBlotter(int $id): void
    {
        abort_unless(auth()->user()->can('complaints.manage') && auth()->user()->can('blotters.manage'), 403);
        $complaint = Complaint::findOrFail($id);
        if ($complaint->blotter_id) {
            session()->flash('error', 'This complaint is already linked to a blotter case.');
            return;
        }

        DB::transaction(function () use ($complaint) {
            $next = (Blotter::max('id') ?? 0) + 1;
            $blotter = Blotter::create([
                'case_no' => 'BLT-'.date('Y').'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT),
                'incident_date' => $complaint->filed_at,
                'complainant' => $complaint->complainant_name,
                'respondent' => $complaint->respondent_name,
                'incident_type' => $complaint->category,
                'location' => $complaint->location,
                'details' => $complaint->narrative,
                'priority' => $complaint->priority,
                'status' => 'Filed',
                'hearing_date' => $complaint->scheduled_at?->toDateString(),
            ]);
            $complaint->update(['blotter_id' => $blotter->id, 'status' => 'Endorsed']);
        });

        session()->flash('success', 'Complaint endorsed and a blotter case was created.');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'priority', 'category']);
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'form']);
        $this->resetValidation();
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('complaints.manage'), 403);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('complaints.view'), 403);
        $complaints = Complaint::with(['complainant', 'assignee', 'blotter'])
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('complaint_no', 'like', "%{$this->search}%")
                ->orWhere('complainant_name', 'like', "%{$this->search}%")
                ->orWhere('respondent_name', 'like', "%{$this->search}%")
                ->orWhere('location', 'like', "%{$this->search}%")))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->when($this->priority, fn ($query) => $query->where('priority', $this->priority))
            ->when($this->category, fn ($query) => $query->where('category', $this->category))
            ->latest('filed_at')->paginate(10);

        return view('livewire.complaints', [
            'complaints' => $complaints,
            'residents' => Resident::where('status', 'Active')->orderBy('last_name')->orderBy('first_name')->get(),
            'assignees' => User::role(['Captain', 'Secretary'])->orderBy('name')->get(),
            'categories' => LookupLibrary::options('complaint.category'),
            'channels' => LookupLibrary::options('complaint.channel'),
            'priorities' => LookupLibrary::options('complaint.priority'),
            'complaintStatuses' => LookupLibrary::options('complaint.status'),
            'totalComplaints' => Complaint::count(),
            'openComplaints' => Complaint::whereNotIn('status', ['Resolved', 'Dismissed', 'Endorsed'])->count(),
            'scheduledComplaints' => Complaint::where('status', 'Scheduled')->count(),
            'resolvedComplaints' => Complaint::whereIn('status', ['Resolved', 'Dismissed', 'Endorsed'])->count(),
        ])->layout('components.layouts.app', ['title' => 'Complaints']);
    }
}
