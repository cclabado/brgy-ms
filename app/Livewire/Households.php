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

class Households extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $purok = '';
    #[Url] public string $status = '';
    public bool $showForm = false;
    public bool $showMembers = false;
    public ?int $editingId = null;
    public ?int $selectedHouseholdId = null;
    public ?int $memberResidentId = null;
    public string $memberRelationship = 'Member';
    public array $form = [];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedPurok(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }

    public function create(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $next = (Household::max('id') ?? 0) + 1;
        $this->form = [
            'household_no' => 'HH-'.date('Y').'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT),
            'purok' => LookupLibrary::default('location.purok'), 'housing_type' => LookupLibrary::default('household.housing_type'), 'tenure_status' => LookupLibrary::default('household.tenure_status'),
            'water_source' => LookupLibrary::default('household.water_source'), 'toilet_facility' => LookupLibrary::default('household.toilet_facility'),
            'has_electricity' => true, 'status' => 'Active',
        ];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();
        $household = Household::findOrFail($id);
        $this->editingId = $household->id;
        $this->form = $household->only([
            'household_no', 'purok', 'address', 'housing_type', 'tenure_status',
            'water_source', 'toilet_facility', 'has_electricity', 'notes', 'status',
        ]);
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeManage();
        $data = $this->validate([
            'form.household_no' => ['required', 'string', 'max:30', Rule::unique('households', 'household_no')->ignore($this->editingId)],
            'form.purok' => ['required', Rule::in(LookupLibrary::values('location.purok'))],
            'form.address' => ['required', 'string', 'max:255'],
            'form.housing_type' => ['nullable', Rule::in(LookupLibrary::values('household.housing_type'))],
            'form.tenure_status' => ['nullable', Rule::in(LookupLibrary::values('household.tenure_status'))],
            'form.water_source' => ['nullable', Rule::in(LookupLibrary::values('household.water_source'))],
            'form.toilet_facility' => ['nullable', Rule::in(LookupLibrary::values('household.toilet_facility'))],
            'form.has_electricity' => ['boolean'],
            'form.notes' => ['nullable', 'string', 'max:1000'],
            'form.status' => ['required', Rule::in(LookupLibrary::values('household.status'))],
        ])['form'];

        Household::updateOrCreate(['id' => $this->editingId], $data);
        session()->flash('success', $this->editingId ? 'Household updated.' : 'Household registered.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function manageMembers(int $id): void
    {
        $this->selectedHouseholdId = Household::findOrFail($id)->id;
        $this->reset(['memberResidentId']);
        $this->memberRelationship = 'Member';
        $this->showMembers = true;
    }

    public function addMember(): void
    {
        $this->authorizeManage();
        $this->validate([
            'selectedHouseholdId' => ['required', 'exists:households,id'],
            'memberResidentId' => ['required', 'exists:residents,id'],
            'memberRelationship' => ['required', Rule::in(LookupLibrary::values('resident.relationship'))],
        ]);

        $resident = Resident::findOrFail($this->memberResidentId);
        if ($resident->household_id && $resident->household_id !== $this->selectedHouseholdId) {
            $this->addError('memberResidentId', 'This resident already belongs to another household.');
            return;
        }

        DB::transaction(function () use ($resident) {
            $household = Household::lockForUpdate()->findOrFail($this->selectedHouseholdId);
            if ($this->memberRelationship === 'Head') {
                Resident::where('household_id', $household->id)->where('relationship_to_head', 'Head')
                    ->update(['relationship_to_head' => 'Member']);
                $household->update(['head_resident_id' => $resident->id]);
            } elseif ($household->head_resident_id === $resident->id) {
                $household->update(['head_resident_id' => null]);
            }
            $resident->update(['household_id' => $household->id, 'relationship_to_head' => $this->memberRelationship]);
        });

        $this->reset(['memberResidentId']);
        $this->memberRelationship = 'Member';
        session()->flash('member_success', 'Household member saved.');
    }

    public function removeMember(int $residentId): void
    {
        $this->authorizeManage();
        $resident = Resident::where('household_id', $this->selectedHouseholdId)->findOrFail($residentId);
        DB::transaction(function () use ($resident) {
            Household::whereKey($this->selectedHouseholdId)->where('head_resident_id', $resident->id)->update(['head_resident_id' => null]);
            $resident->update(['household_id' => null, 'relationship_to_head' => null]);
        });
        session()->flash('member_success', 'Resident removed from household.');
    }

    public function toggleStatus(int $id): void
    {
        $this->authorizeManage();
        $household = Household::findOrFail($id);
        $household->update(['status' => $household->status === 'Active' ? 'Inactive' : 'Active']);
        session()->flash('success', 'Household status updated.');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'purok', 'status']);
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'form']);
        $this->resetValidation();
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('households.manage'), 403);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('households.view'), 403);

        $households = Household::query()->with(['head'])->withCount('members')
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('household_no', 'like', "%{$this->search}%")
                ->orWhere('address', 'like', "%{$this->search}%")
                ->orWhereHas('head', fn ($head) => $head->where('first_name', 'like', "%{$this->search}%")->orWhere('last_name', 'like', "%{$this->search}%"))))
            ->when($this->purok, fn ($query) => $query->where('purok', $this->purok))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->latest()->paginate(10);

        $selectedHousehold = $this->selectedHouseholdId
            ? Household::with(['members', 'head'])->find($this->selectedHouseholdId)
            : null;

        return view('livewire.households', [
            'households' => $households,
            'selectedHousehold' => $selectedHousehold,
            'availableResidents' => Resident::where(fn ($query) => $query->whereNull('household_id')->orWhere('household_id', $this->selectedHouseholdId))->orderBy('last_name')->orderBy('first_name')->get(),
            'totalHouseholds' => Household::count(),
            'activeHouseholds' => Household::where('status', 'Active')->count(),
            'assignedResidents' => Resident::whereNotNull('household_id')->count(),
            'unassignedResidents' => Resident::whereNull('household_id')->count(),
            'lookupOptions' => [
                'purok' => LookupLibrary::options('location.purok'), 'status' => LookupLibrary::options('household.status'),
                'housing_type' => LookupLibrary::options('household.housing_type'), 'tenure_status' => LookupLibrary::options('household.tenure_status'),
                'water_source' => LookupLibrary::options('household.water_source'), 'toilet_facility' => LookupLibrary::options('household.toilet_facility'),
                'relationship' => LookupLibrary::options('resident.relationship'),
            ],
        ])->layout('components.layouts.app', ['title' => 'Households']);
    }
}
