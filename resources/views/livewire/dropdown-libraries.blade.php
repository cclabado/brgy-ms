<div class="page">
    <div class="page-heading">
        <div><p>System Administration</p><h1>Dropdown Libraries</h1><span>Manage reusable form choices across every barangay module without editing code.</span></div>
        <div class="privacy-badge"><x-heroicon-o-key class="button-icon" /> Admin only</div>
    </div>

    @if(session('success'))<div class="alert">✓ {{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif

    <div class="library-layout">
        <aside class="panel library-groups">
            <div class="library-groups-head"><strong>Libraries</strong><span>{{ $groups->count() }} dropdown groups</span></div>
            @foreach($groups->groupBy('module', preserveKeys: true) as $module => $moduleGroups)
                <div class="library-module">
                    <p>{{ $module }}</p>
                    @foreach($moduleGroups as $key => $definition)
                        <button wire:click="selectGroup(@js($key))" class="{{ $selectedGroup === $key ? 'selected' : '' }}">
                            <span>{{ $definition['label'] }}</span>
                            <b>{{ \App\Models\LookupOption::where('group_key', $key)->where('is_active', true)->count() }}</b>
                        </button>
                    @endforeach
                </div>
            @endforeach
        </aside>

        <section class="panel library-options">
            <div class="library-options-head">
                <div><p>{{ $selectedDefinition['module'] }}</p><h2>{{ $selectedDefinition['label'] }}</h2><span>{{ ($selectedDefinition['priced'] ?? false) ? 'Set the official price for every fee. Changes apply to new transactions.' : 'Changes appear automatically in related forms and filters.' }}</span></div>
                <button class="primary-button" wire:click="create"><x-heroicon-o-plus class="button-icon" /> Add Choice</button>
            </div>

            @if($selectedDefinition['system'] ?? false)
                <div class="system-library-note"><x-heroicon-o-shield-check /><span><strong>Workflow-protected library</strong> Required system choices cannot be deactivated, but they can be renamed or reordered. Custom choices remain fully manageable.</span></div>
            @endif

            <div class="library-option-list">
                @forelse($options as $option)
                    <article class="library-option-row {{ $option->is_active ? '' : 'inactive' }}" wire:key="lookup-{{ $option->id }}">
                        <span class="library-order">{{ $option->sort_order }}</span>
                        <div><strong>{{ $option->label }}</strong><span>{{ $option->description ?: 'No description provided' }}</span><small>Stored value: {{ $option->value }}</small></div>
                        @if($selectedDefinition['priced'] ?? false)<strong class="library-price">₱{{ number_format((float) $option->price, 2) }}</strong>@endif
                        <span class="badge {{ $option->is_active ? 'active' : 'inactive' }}">{{ $option->is_active ? 'Active' : 'Inactive' }}</span>
                        @if($option->is_system)<span class="system-choice"><x-heroicon-o-lock-closed /> Required</span>@endif
                        <button class="link-button" wire:click="edit({{ $option->id }})">Edit</button>
                        <button class="link-button {{ $option->is_active ? 'danger' : '' }}" wire:click="toggle({{ $option->id }})" wire:confirm="Change availability of this dropdown choice?">{{ $option->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </article>
                @empty
                    <div class="empty">No choices exist in this library yet.</div>
                @endforelse
            </div>
        </section>
    </div>

    @if($showForm)
        <div class="modal-backdrop">
            <form wire:submit="save" class="modal library-modal">
                <div class="modal-head"><div><p>{{ $selectedDefinition['label'] }}</p><h2>{{ $editingId ? 'Edit' : 'Add' }} Dropdown Choice</h2></div><button type="button" wire:click="resetForm" aria-label="Close">×</button></div>
                <div class="form-grid">
                    <label class="wide"><span>Display label</span><input wire:model="form.label" placeholder="Choice shown to users">@error('form.label')<em>{{ $message }}</em>@enderror</label>
                    <label class="wide"><span>Description</span><textarea wire:model="form.description" rows="3" placeholder="Optional guidance for administrators"></textarea>@error('form.description')<em>{{ $message }}</em>@enderror</label>
                    @if($selectedDefinition['priced'] ?? false)<label><span>Official price</span><input type="number" min="0" step="0.01" wire:model="form.price" placeholder="0.00">@error('form.price')<em>{{ $message }}</em>@enderror</label>@endif
                    <label><span>Display order</span><input type="number" min="1" max="9999" wire:model="form.sort_order">@error('form.sort_order')<em>{{ $message }}</em>@enderror</label>
                    <label class="check-card"><input type="checkbox" wire:model="form.is_active"><span><strong>Available for selection</strong><small>Show this choice in dropdowns</small></span></label>
                </div>
                <div class="modal-actions"><button type="button" class="secondary-button" wire:click="resetForm">Cancel</button><button class="primary-button">Save Choice</button></div>
            </form>
        </div>
    @endif
</div>
