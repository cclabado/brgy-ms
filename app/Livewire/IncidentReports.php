<?php

namespace App\Livewire;

use App\Models\IncidentReport;
use App\Models\Resident;
use App\Models\User;
use App\Support\LookupLibrary;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class IncidentReports extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $status = '';
    #[Url] public string $severity = '';
    #[Url] public string $type = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedSeverity(): void { $this->resetPage(); }
    public function updatedType(): void { $this->resetPage(); }

    public function create(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $next = (IncidentReport::max('id') ?? 0) + 1;
        $this->form = [
            'incident_no' => 'INC-'.date('Y').'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT),
            'occurred_at' => now()->format('Y-m-d\TH:i'),
            'incident_type' => LookupLibrary::default('incident.type'), 'severity' => LookupLibrary::default('incident.severity'), 'status' => LookupLibrary::default('incident.status'),
            'reporter_resident_id' => null, 'assigned_to' => null,
        ];
        $this->showForm = true;
    }

    public function updatedFormReporterResidentId($residentId): void
    {
        if ($residentId && $resident = Resident::find($residentId)) {
            $this->form['reporter_name'] = $resident->full_name;
            $this->form['reporter_contact'] = $resident->contact_number;
        }
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();
        $incident = IncidentReport::findOrFail($id);
        $this->editingId = $incident->id;
        $this->form = $incident->only([
            'incident_no', 'reporter_resident_id', 'reporter_name', 'reporter_contact',
            'incident_type', 'location', 'description', 'involved_parties', 'witnesses',
            'severity', 'status', 'assigned_to', 'actions_taken', 'resolution',
        ]);
        $this->form['occurred_at'] = $incident->occurred_at->format('Y-m-d\TH:i');
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeManage();
        $data = $this->validate([
            'form.incident_no' => ['required', 'string', 'max:30', Rule::unique('incident_reports', 'incident_no')->ignore($this->editingId)],
            'form.reporter_resident_id' => ['nullable', 'exists:residents,id'],
            'form.reporter_name' => ['required', 'string', 'max:150'],
            'form.reporter_contact' => ['nullable', 'regex:/^(\+63|0)\d{10}$/'],
            'form.occurred_at' => ['required', 'date', 'before_or_equal:now'],
            'form.incident_type' => ['required', Rule::in(LookupLibrary::values('incident.type'))],
            'form.location' => ['required', 'string', 'max:255'],
            'form.description' => ['required', 'string', 'min:10', 'max:5000'],
            'form.involved_parties' => ['nullable', 'string', 'max:2000'],
            'form.witnesses' => ['nullable', 'string', 'max:2000'],
            'form.severity' => ['required', Rule::in(LookupLibrary::values('incident.severity'))],
            'form.status' => ['required', Rule::in(LookupLibrary::values('incident.status'))],
            'form.assigned_to' => ['nullable', 'exists:users,id'],
            'form.actions_taken' => ['nullable', 'string', 'max:5000'],
            'form.resolution' => ['nullable', 'required_if:form.status,Resolved,Closed', 'string', 'max:5000'],
        ], [
            'form.reporter_contact.regex' => 'Enter a valid Philippine mobile number.',
            'form.resolution.required_if' => 'A resolution summary is required before resolving or closing an incident.',
        ])['form'];

        $data['reporter_resident_id'] = filled($data['reporter_resident_id'] ?? null) ? (int) $data['reporter_resident_id'] : null;
        $data['assigned_to'] = filled($data['assigned_to'] ?? null) ? (int) $data['assigned_to'] : null;
        $data['reporter_contact'] = filled($data['reporter_contact'] ?? null) ? trim($data['reporter_contact']) : null;
        $data['resolved_at'] = in_array($data['status'], ['Resolved', 'Closed'], true) ? now() : null;

        DB::transaction(function () use ($data) {
            if ($this->editingId) {
                IncidentReport::findOrFail($this->editingId)->update($data);
            } else {
                IncidentReport::create($data + ['created_by' => auth()->id()]);
            }
        });

        session()->flash('success', $this->editingId ? 'Incident report updated.' : 'Incident report filed.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'severity', 'type']);
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'form']);
        $this->resetValidation();
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('incidents.manage'), 403);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('incidents.view'), 403);

        $incidents = IncidentReport::query()->with(['reporter', 'assignee'])
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('incident_no', 'like', "%{$this->search}%")
                ->orWhere('reporter_name', 'like', "%{$this->search}%")
                ->orWhere('location', 'like', "%{$this->search}%")
                ->orWhere('description', 'like', "%{$this->search}%")))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->when($this->severity, fn ($query) => $query->where('severity', $this->severity))
            ->when($this->type, fn ($query) => $query->where('incident_type', $this->type))
            ->latest('occurred_at')->paginate(10);

        return view('livewire.incident-reports', [
            'incidents' => $incidents,
            'residents' => Resident::where('status', 'Active')->orderBy('last_name')->orderBy('first_name')->get(),
            'assignees' => User::role(['Captain', 'Secretary'])->orderBy('name')->get(),
            'incidentTypes' => LookupLibrary::options('incident.type'),
            'incidentSeverities' => LookupLibrary::options('incident.severity'),
            'incidentStatuses' => LookupLibrary::options('incident.status'),
            'totalIncidents' => IncidentReport::count(),
            'openIncidents' => IncidentReport::whereNotIn('status', ['Resolved', 'Closed'])->count(),
            'criticalIncidents' => IncidentReport::where('severity', 'Critical')->whereNotIn('status', ['Resolved', 'Closed'])->count(),
            'resolvedIncidents' => IncidentReport::whereIn('status', ['Resolved', 'Closed'])->count(),
        ])->layout('components.layouts.app', ['title' => 'Incident Reports']);
    }
}
