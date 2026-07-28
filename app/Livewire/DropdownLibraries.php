<?php

namespace App\Livewire;

use App\Models\LookupOption;
use App\Support\LookupLibrary;
use Illuminate\Validation\Rule;
use Livewire\Component;

class DropdownLibraries extends Component
{
    public string $selectedGroup = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public array $form = [];

    public function mount(): void
    {
        $this->authorizeManagement();
        $this->selectedGroup = array_key_first(config('lookups'));
    }

    public function selectGroup(string $group): void
    {
        abort_unless(array_key_exists($group, config('lookups')), 404);
        $this->selectedGroup = $group;
        $this->resetForm();
    }

    public function create(): void
    {
        $this->authorizeManagement();
        $this->resetForm();
        $this->form = ['label' => '', 'description' => '', 'price' => $this->isPricedGroup() ? 0 : null, 'sort_order' => 100, 'is_active' => true];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManagement();
        $option = LookupOption::where('group_key', $this->selectedGroup)->findOrFail($id);
        $this->editingId = $option->id;
        $this->form = $option->only(['label', 'description', 'price', 'sort_order', 'is_active']);
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeManagement();
        $data = $this->validate([
            'form.label' => ['required', 'string', 'max:150'],
            'form.description' => ['nullable', 'string', 'max:500'],
            'form.price' => [$this->isPricedGroup() ? 'required' : 'nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'form.sort_order' => ['required', 'integer', 'min:1', 'max:9999'],
            'form.is_active' => ['boolean'],
        ])['form'];

        if (! $this->isPricedGroup()) $data['price'] = null;

        if ($this->editingId) {
            $option = LookupOption::where('group_key', $this->selectedGroup)->findOrFail($this->editingId);
            if ($option->is_system) $data['is_active'] = true;
            $option->update($data);
        } else {
            $value = trim($data['label']);
            $this->validate([
                'form.label' => [Rule::unique('lookup_options', 'value')->where('group_key', $this->selectedGroup)],
            ], ['form.label.unique' => 'This choice already exists in the selected library.']);
            LookupOption::create($data + ['group_key' => $this->selectedGroup, 'value' => $value, 'is_system' => false]);
        }

        LookupLibrary::flush();
        session()->flash('success', $this->editingId ? 'Dropdown choice updated.' : 'New dropdown choice added.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function toggle(int $id): void
    {
        $this->authorizeManagement();
        $option = LookupOption::where('group_key', $this->selectedGroup)->findOrFail($id);
        if ($option->is_system) {
            session()->flash('error', 'Required workflow choices cannot be deactivated. You can rename or reorder them.');
            return;
        }
        $option->update(['is_active' => ! $option->is_active]);
        LookupLibrary::flush();
        session()->flash('success', $option->is_active ? 'Choice activated.' : 'Choice deactivated. Existing records are preserved.');
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'form', 'showForm']);
        $this->resetValidation();
    }

    private function authorizeManagement(): void
    {
        abort_unless(auth()->user()->can('libraries.manage'), 403);
    }

    private function isPricedGroup(): bool
    {
        return (bool) ((config('lookups')[$this->selectedGroup]['priced'] ?? false));
    }

    public function render()
    {
        $this->authorizeManagement();
        $groups = collect(config('lookups'));
        return view('livewire.dropdown-libraries', [
            'groups' => $groups,
            'selectedDefinition' => $groups[$this->selectedGroup],
            'options' => LookupOption::where('group_key', $this->selectedGroup)->orderBy('sort_order')->orderBy('label')->get(),
            'moduleCounts' => $groups->groupBy('module')->map->count(),
        ])->layout('components.layouts.app', ['title' => 'Dropdown Libraries']);
    }
}
