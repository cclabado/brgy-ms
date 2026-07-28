<?php

namespace App\Livewire;

use App\Models\BarangayOfficial;
use App\Models\Resident;
use App\Models\User;
use App\Support\LookupLibrary;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Officials extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $status = '';
    #[Url] public string $position = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedPosition(): void { $this->resetPage(); }

    public function create(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $next = (BarangayOfficial::max('id') ?? 0) + 1;
        $this->form = [
            'official_no' => 'OFF-'.date('Y').'-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT),
            'position' => LookupLibrary::default('official.position'), 'status' => 'Active',
            'term_start' => now()->startOfYear()->format('Y-m-d'),
            'term_end' => now()->addYears(3)->endOfYear()->format('Y-m-d'),
            'sort_order' => 100, 'resident_id' => null, 'user_id' => null,
        ];
        $this->showForm = true;
    }

    public function updatedFormResidentId($residentId): void
    {
        if ($residentId && $resident = Resident::find($residentId)) {
            $this->form['full_name'] = $resident->full_name;
            $this->form['contact_number'] = $resident->contact_number;
        }
    }

    public function updatedFormUserId($userId): void
    {
        if ($userId && $user = User::find($userId)) {
            $this->form['email'] = $user->email;
            if (blank($this->form['full_name'] ?? null)) $this->form['full_name'] = $user->name;
        }
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();
        $official = BarangayOfficial::findOrFail($id);
        $this->editingId = $official->id;
        $this->form = $official->only([
            'official_no', 'resident_id', 'user_id', 'full_name', 'contact_number', 'email',
            'position', 'committee', 'status', 'sort_order', 'responsibilities', 'remarks',
        ]);
        $this->form['term_start'] = $official->term_start->format('Y-m-d');
        $this->form['term_end'] = $official->term_end->format('Y-m-d');
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeManage();
        $data = $this->validate([
            'form.official_no' => ['required', 'string', 'max:30', Rule::unique('barangay_officials', 'official_no')->ignore($this->editingId)],
            'form.resident_id' => ['nullable', 'exists:residents,id'],
            'form.user_id' => ['nullable', 'exists:users,id'],
            'form.full_name' => ['required', 'string', 'max:150'],
            'form.contact_number' => ['nullable', 'regex:/^(\+63|0)\d{10}$/'],
            'form.email' => ['nullable', 'email', 'max:150'],
            'form.position' => ['required', Rule::in(LookupLibrary::values('official.position'))],
            'form.committee' => ['nullable', Rule::in(LookupLibrary::values('official.committee'))],
            'form.term_start' => ['required', 'date'],
            'form.term_end' => ['required', 'date', 'after:form.term_start'],
            'form.status' => ['required', Rule::in(LookupLibrary::values('official.status'))],
            'form.sort_order' => ['required', 'integer', 'min:1', 'max:999'],
            'form.responsibilities' => ['nullable', 'string', 'max:3000'],
            'form.remarks' => ['nullable', 'string', 'max:3000'],
        ], ['form.contact_number.regex' => 'Enter a valid Philippine mobile number.'])['form'];

        foreach (['resident_id', 'user_id'] as $field) $data[$field] = filled($data[$field] ?? null) ? (int) $data[$field] : null;
        $data['contact_number'] = filled($data['contact_number'] ?? null) ? trim($data['contact_number']) : null;

        BarangayOfficial::updateOrCreate(['id' => $this->editingId], $data);
        session()->flash('success', $this->editingId ? 'Official record updated.' : 'Barangay official added to the roster.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function toggleStatus(int $id): void
    {
        $this->authorizeManage();
        $official = BarangayOfficial::findOrFail($id);
        $official->update(['status' => $official->status === 'Active' ? 'Inactive' : 'Active']);
        session()->flash('success', 'Official status updated while preserving term history.');
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'position']);
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'form']);
        $this->resetValidation();
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('officials.manage'), 403);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('officials.view'), 403);
        BarangayOfficial::where('status', 'Active')->whereDate('term_end', '<', today())->update(['status' => 'Term Ended']);

        $officials = BarangayOfficial::with(['resident', 'user'])
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('official_no', 'like', "%{$this->search}%")
                ->orWhere('full_name', 'like', "%{$this->search}%")
                ->orWhere('position', 'like', "%{$this->search}%")
                ->orWhere('committee', 'like', "%{$this->search}%")))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->when($this->position, fn ($query) => $query->where('position', $this->position))
            ->orderBy('sort_order')->orderBy('full_name')->paginate(12);

        return view('livewire.officials', [
            'officials' => $officials,
            'activeRoster' => BarangayOfficial::where('status', 'Active')->orderBy('sort_order')->limit(12)->get(),
            'residents' => Resident::where('status', 'Active')->orderBy('last_name')->get(),
            'users' => User::orderBy('name')->get(),
            'positions' => LookupLibrary::options('official.position'),
            'committees' => LookupLibrary::options('official.committee'),
            'officialStatuses' => LookupLibrary::options('official.status'),
            'activeCount' => BarangayOfficial::where('status', 'Active')->count(),
            'endingSoonCount' => BarangayOfficial::where('status', 'Active')->whereBetween('term_end', [today(), today()->addMonths(6)])->count(),
            'linkedAccountsCount' => BarangayOfficial::whereNotNull('user_id')->count(),
        ])->layout('components.layouts.app', ['title' => 'Barangay Officials']);
    }
}
