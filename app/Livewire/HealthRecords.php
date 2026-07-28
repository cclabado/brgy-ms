<?php

namespace App\Livewire;

use App\Models\HealthProfile;
use App\Models\NutritionRecord;
use App\Models\Resident;
use App\Support\LookupLibrary;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

class HealthRecords extends Component
{
    #[Url] public string $search = '';
    #[Url] public string $filter = 'all';
    public ?int $selectedResidentId = null;
    public array $profile = [];
    public array $nutrition = [];

    public function selectResident(int $id): void
    {
        $this->authorizeView();
        $resident = Resident::with('healthProfile')->where('status', 'Active')->findOrFail($id);
        $this->selectedResidentId = $resident->id;
        $health = $resident->healthProfile;

        $this->profile = $health ? array_merge(
            $health->only(['blood_type', 'medical_conditions', 'allergies', 'pregnancy_status', 'immunization_status', 'medical_notes']),
            ['last_checkup_at' => $health->last_checkup_at?->format('Y-m-d')]
        ) : [
            'blood_type' => LookupLibrary::default('health.blood_type'),
            'medical_conditions' => '', 'allergies' => '',
            'pregnancy_status' => LookupLibrary::default('health.pregnancy_status'),
            'immunization_status' => LookupLibrary::default('health.immunization_status'),
            'medical_notes' => '', 'last_checkup_at' => today()->format('Y-m-d'),
        ];

        $this->resetNutritionForm();
        $this->resetValidation();
    }

    public function clearSelection(): void
    {
        $this->reset(['selectedResidentId', 'profile', 'nutrition']);
        $this->resetValidation();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filter']);
        $this->filter = 'all';
    }

    public function saveProfile(): void
    {
        $this->authorizeManage();
        abort_unless($this->selectedResidentId, 422, 'Select a resident first.');

        $data = $this->validate([
            'profile.blood_type' => ['nullable', Rule::in(LookupLibrary::values('health.blood_type'))],
            'profile.medical_conditions' => ['nullable', 'string', 'max:1000'],
            'profile.allergies' => ['nullable', 'string', 'max:1000'],
            'profile.pregnancy_status' => ['nullable', Rule::in(LookupLibrary::values('health.pregnancy_status'))],
            'profile.immunization_status' => ['nullable', Rule::in(LookupLibrary::values('health.immunization_status'))],
            'profile.medical_notes' => ['nullable', 'string', 'max:2000'],
            'profile.last_checkup_at' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'profile.last_checkup_at.before_or_equal' => 'The checkup date cannot be in the future.',
        ])['profile'];

        HealthProfile::updateOrCreate(['resident_id' => $this->selectedResidentId], $data);
        session()->flash('profile_success', 'Encrypted health profile saved.');
    }

    public function addNutrition(): void
    {
        $this->authorizeManage();
        abort_unless($this->selectedResidentId, 422, 'Select a resident first.');

        $data = $this->validate([
            'nutrition.measured_at' => ['required', 'date', 'before_or_equal:today'],
            'nutrition.weight_kg' => ['required', 'numeric', 'min:1', 'max:500'],
            'nutrition.height_cm' => ['required', 'numeric', 'min:30', 'max:250'],
            'nutrition.classification' => ['required', Rule::in(LookupLibrary::values('health.nutrition_classification'))],
            'nutrition.notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'nutrition.measured_at.before_or_equal' => 'The measurement date cannot be in the future.',
        ])['nutrition'];

        $height = (float) $data['height_cm'] / 100;
        $data['bmi'] = round((float) $data['weight_kg'] / ($height * $height), 2);
        $data['resident_id'] = $this->selectedResidentId;
        $data['recorded_by'] = auth()->id();
        NutritionRecord::create($data);

        $this->resetNutritionForm();
        session()->flash('nutrition_success', 'Nutrition measurement recorded.');
    }

    private function resetNutritionForm(): void
    {
        $this->nutrition = [
            'measured_at' => today()->format('Y-m-d'),
            'weight_kg' => '', 'height_cm' => '',
            'classification' => LookupLibrary::default('health.nutrition_classification'),
            'notes' => '',
        ];
    }

    private function authorizeView(): void
    {
        abort_unless(auth()->user()->can('health.view'), 403);
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('health.manage'), 403);
    }

    public function render()
    {
        $this->authorizeView();
        $activeResidents = Resident::where('status', 'Active');
        $sixMonthsAgo = today()->subMonths(6);

        $residents = Resident::query()->where('status', 'Active')->with('healthProfile')
            ->withMax('nutritionRecords', 'measured_at')
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('first_name', 'like', "%{$this->search}%")
                ->orWhere('last_name', 'like', "%{$this->search}%")
                ->orWhere('resident_no', 'like', "%{$this->search}%")))
            ->when($this->filter === 'unprofiled', fn ($query) => $query->whereDoesntHave('healthProfile'))
            ->when($this->filter === 'due', fn ($query) => $query->whereHas('healthProfile', fn ($health) => $health
                ->where(fn ($health) => $health->whereNull('last_checkup_at')->orWhereDate('last_checkup_at', '<', $sixMonthsAgo))))
            ->orderBy('last_name')->limit(40)->get();

        $selected = $this->selectedResidentId
            ? Resident::with(['healthProfile', 'nutritionRecords' => fn ($query) => $query->with('recorder')->latest('measured_at')->latest('id')])->find($this->selectedResidentId)
            : null;

        $weight = (float) ($this->nutrition['weight_kg'] ?? 0);
        $height = (float) ($this->nutrition['height_cm'] ?? 0) / 100;
        $bmiPreview = $weight > 0 && $height > 0 ? round($weight / ($height * $height), 2) : null;
        $activeCount = (clone $activeResidents)->count();
        $profileCount = HealthProfile::whereHas('resident', fn ($query) => $query->where('status', 'Active'))->count();

        return view('livewire.health-records', [
            'residents' => $residents, 'selected' => $selected, 'bmiPreview' => $bmiPreview,
            'bloodTypes' => LookupLibrary::options('health.blood_type'),
            'pregnancyStatuses' => LookupLibrary::options('health.pregnancy_status'),
            'immunizationStatuses' => LookupLibrary::options('health.immunization_status'),
            'nutritionClassifications' => LookupLibrary::options('health.nutrition_classification'),
            'activeResidentCount' => $activeCount,
            'profileCount' => $profileCount,
            'coveragePercent' => $activeCount ? round(($profileCount / $activeCount) * 100) : 0,
            'dueCount' => HealthProfile::whereHas('resident', fn ($query) => $query->where('status', 'Active'))
                ->where(fn ($query) => $query->whereNull('last_checkup_at')->orWhereDate('last_checkup_at', '<', $sixMonthsAgo))->count(),
            'nutritionMonth' => NutritionRecord::whereBetween('measured_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
        ])->layout('components.layouts.app', ['title' => 'Health & Nutrition']);
    }
}
