<?php

namespace App\Livewire;

use App\Models\Household;
use App\Models\Resident;
use App\Support\LookupLibrary;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Residents extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $purok = '';
    #[Url] public string $status = '';
    #[Url] public string $household = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedPurok(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedHousehold(): void { $this->resetPage(); }

    public function create(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $next = (Resident::withTrashed()->max('id') ?? 0) + 1;
        $this->form = [
            'resident_no' => 'RES-'.date('Y').'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT),
            'sex' => LookupLibrary::default('resident.sex'), 'civil_status' => LookupLibrary::default('resident.civil_status'), 'purok' => LookupLibrary::default('location.purok'), 'status' => 'Active',
            'household_id' => null, 'relationship_to_head' => null,
            'is_voter' => false, 'is_senior' => false, 'is_pwd' => false,
        ];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();
        $resident = Resident::findOrFail($id);
        $this->editingId = $id;
        $this->form = $resident->only([
            'resident_no', 'first_name', 'middle_name', 'last_name', 'sex', 'civil_status',
            'purok', 'address', 'contact_number', 'occupation', 'household_id',
            'relationship_to_head', 'is_voter', 'is_senior', 'is_pwd', 'status',
        ]);
        $this->form['birth_date'] = $resident->birth_date->format('Y-m-d');
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeManage();
        $data = $this->validate([
            'form.resident_no' => ['required', 'string', 'max:30', Rule::unique('residents', 'resident_no')->ignore($this->editingId)],
            'form.first_name' => ['required', 'string', 'max:100'],
            'form.middle_name' => ['nullable', 'string', 'max:100'],
            'form.last_name' => ['required', 'string', 'max:100'],
            'form.birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'form.sex' => ['required', Rule::in(LookupLibrary::values('resident.sex'))],
            'form.civil_status' => ['required', Rule::in(LookupLibrary::values('resident.civil_status'))],
            'form.purok' => ['required', Rule::in(LookupLibrary::values('location.purok'))],
            'form.address' => ['required', 'string', 'max:255'],
            'form.contact_number' => ['nullable', 'regex:/^(\+63|0)\d{10}$/'],
            'form.occupation' => ['nullable', 'string', 'max:100'],
            'form.household_id' => ['nullable', 'exists:households,id'],
            'form.relationship_to_head' => ['nullable', 'required_with:form.household_id', Rule::in(LookupLibrary::values('resident.relationship'))],
            'form.is_voter' => ['boolean'],
            'form.is_senior' => ['boolean'],
            'form.is_pwd' => ['boolean'],
            'form.status' => ['required', Rule::in(LookupLibrary::values('resident.status'))],
        ], ['form.contact_number.regex' => 'Enter a valid Philippine mobile number (for example, 09171234567).'])['form'];

        $data['middle_name'] = filled($data['middle_name'] ?? null) ? trim($data['middle_name']) : null;
        $data['contact_number'] = filled($data['contact_number'] ?? null) ? trim($data['contact_number']) : null;
        $data['household_id'] = filled($data['household_id'] ?? null) ? (int) $data['household_id'] : null;
        $data['relationship_to_head'] = $data['household_id'] ? $data['relationship_to_head'] : null;

        DB::transaction(function () use ($data) {
            $resident = $this->editingId ? Resident::findOrFail($this->editingId) : new Resident();
            $oldHouseholdId = $resident->household_id;

            if ($oldHouseholdId && ($oldHouseholdId !== $data['household_id'] || $data['relationship_to_head'] !== 'Head')) {
                Household::whereKey($oldHouseholdId)->where('head_resident_id', $resident->id)->update(['head_resident_id' => null]);
            }

            $resident->fill($data)->save();

            if ($data['household_id'] && $data['relationship_to_head'] === 'Head') {
                $household = Household::lockForUpdate()->findOrFail($data['household_id']);
                Resident::where('household_id', $household->id)->where('id', '!=', $resident->id)->where('relationship_to_head', 'Head')
                    ->update(['relationship_to_head' => 'Member']);
                $household->update(['head_resident_id' => $resident->id]);
            }
        });

        session()->flash('success', $this->editingId ? 'Resident updated.' : 'Resident registered.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function toggleStatus(int $id): void
    {
        $this->authorizeManage();
        $resident = Resident::findOrFail($id);
        $resident->update(['status' => $resident->status === 'Active' ? 'Inactive' : 'Active']);
        session()->flash('success', 'Resident status updated without deleting their history.');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'purok', 'status', 'household']);
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'form']);
        $this->resetValidation();
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('residents.manage'), 403);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('residents.view'), 403);

        $query = Resident::query()->with('household')
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('resident_no', 'like', "%{$this->search}%")
                ->orWhere('first_name', 'like', "%{$this->search}%")
                ->orWhere('last_name', 'like', "%{$this->search}%")
                ->orWhere('purok', 'like', "%{$this->search}%")
                ->orWhereHas('household', fn ($household) => $household->where('household_no', 'like', "%{$this->search}%"))))
            ->when($this->purok, fn ($query) => $query->where('purok', $this->purok))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->when($this->household === 'assigned', fn ($query) => $query->whereNotNull('household_id'))
            ->when($this->household === 'unassigned', fn ($query) => $query->whereNull('household_id'));

        $allResidents = Resident::all();

        return view('livewire.residents', [
            'residents' => $query->latest()->paginate(10),
            'households' => Household::where('status', 'Active')->orderBy('household_no')->get(),
            'totalResidents' => $allResidents->count(),
            'activeResidents' => $allResidents->where('status', 'Active')->count(),
            'seniorCount' => $allResidents->filter->is_senior->count(),
            'unassignedCount' => $allResidents->whereNull('household_id')->count(),
            'lookupOptions' => [
                'sex' => LookupLibrary::options('resident.sex'), 'civil_status' => LookupLibrary::options('resident.civil_status'),
                'purok' => LookupLibrary::options('location.purok'), 'status' => LookupLibrary::options('resident.status'),
                'relationship' => LookupLibrary::options('resident.relationship'),
            ],
        ])->layout('components.layouts.app', ['title' => 'Residents']);
    }
}
