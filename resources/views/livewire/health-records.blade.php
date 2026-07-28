<div class="page health-page" x-data="{ healthTab: 'profile' }">
    <div class="page-heading health-page-heading">
        <div><p>Barangay Health Services</p><h1>Health & Nutrition</h1><span>Encrypted resident health profiles, checkup monitoring, and nutrition records.</span></div>
        <div class="privacy-badge"><x-heroicon-o-lock-closed class="button-icon" /> Encrypted health data</div>
    </div>

    <section class="health-summary-grid">
        <article class="health-summary-card blue"><b><x-heroicon-o-users /></b><div><span>Active Residents</span><strong>{{ number_format($activeResidentCount) }}</strong><small>Health service population</small></div></article>
        <article class="health-summary-card green"><b><x-heroicon-o-heart /></b><div><span>Health Profiles</span><strong>{{ number_format($profileCount) }}</strong><small>{{ $coveragePercent }}% coverage</small></div></article>
        <article class="health-summary-card amber"><b><x-heroicon-o-calendar-days /></b><div><span>Due for Checkup</span><strong>{{ number_format($dueCount) }}</strong><small>Over six months or no date</small></div></article>
        <article class="health-summary-card violet"><b><x-heroicon-o-scale /></b><div><span>Nutrition This Month</span><strong>{{ number_format($nutritionMonth) }}</strong><small>Measurements recorded</small></div></article>
    </section>

    <div class="health-workspace">
        <aside class="panel health-resident-panel">
            <div class="health-resident-head">
                <div><strong>Resident Directory</strong><span>{{ $residents->count() }} matching residents</span></div>
                @if($search || $filter !== 'all')<button wire:click="resetFilters" class="health-clear-filter">Clear</button>@endif
            </div>
            <div class="health-resident-tools">
                <label><x-heroicon-o-magnifying-glass /><input wire:model.live.debounce.300ms="search" placeholder="Search name or resident no."></label>
                <div class="health-filter-tabs">
                    <button wire:click="$set('filter','all')" class="{{ $filter === 'all' ? 'active' : '' }}">All</button>
                    <button wire:click="$set('filter','unprofiled')" class="{{ $filter === 'unprofiled' ? 'active' : '' }}">No profile</button>
                    <button wire:click="$set('filter','due')" class="{{ $filter === 'due' ? 'active' : '' }}">Due</button>
                </div>
            </div>
            <div class="health-resident-list">
                @forelse($residents as $resident)
                    @php($isDue = $resident->healthProfile && (!$resident->healthProfile->last_checkup_at || $resident->healthProfile->last_checkup_at->lt(today()->subMonths(6))))
                    <button wire:click="selectResident({{ $resident->id }})" @click="healthTab='profile'" class="health-resident-item {{ $selectedResidentId === $resident->id ? 'selected' : '' }}">
                        <span class="health-resident-avatar">{{ strtoupper(substr($resident->first_name,0,1).substr($resident->last_name,0,1)) }}</span>
                        <span class="health-resident-copy"><strong>{{ $resident->full_name }}</strong><small>{{ $resident->resident_no }} · {{ $resident->purok }}</small><em>{{ $resident->nutrition_records_max_measured_at ? 'Last nutrition: '.\Carbon\Carbon::parse($resident->nutrition_records_max_measured_at)->format('M d, Y') : 'No nutrition record' }}</em></span>
                        @if(!$resident->healthProfile)<i class="health-state missing" title="No health profile"></i>@elseif($isDue)<i class="health-state due" title="Checkup due"></i>@else<i class="health-state current" title="Profile current"></i>@endif
                    </button>
                @empty
                    <div class="health-list-empty"><x-heroicon-o-user-group /><strong>No residents found</strong><span>Try another search or filter.</span></div>
                @endforelse
            </div>
        </aside>

        <main class="panel health-record-panel">
            @if($selected)
                <header class="health-patient-header">
                    <span class="health-patient-avatar">{{ strtoupper(substr($selected->first_name,0,1).substr($selected->last_name,0,1)) }}</span>
                    <div><span>Resident health record</span><h2>{{ $selected->full_name }}</h2><p>{{ $selected->resident_no }} · {{ $selected->sex }} · Age {{ $selected->birth_date->age }} · {{ $selected->purok }}</p></div>
                    <div class="health-patient-status">
                        @if($selected->healthProfile)<span class="profile-complete"><x-heroicon-o-check-circle /> Profile available</span>@else<span class="profile-missing"><x-heroicon-o-exclamation-circle /> New profile</span>@endif
                        <button wire:click="clearSelection" aria-label="Close resident record"><x-heroicon-o-x-mark /></button>
                    </div>
                </header>

                <nav class="health-record-tabs">
                    <button @click="healthTab='profile'" :class="healthTab==='profile' && 'active'"><x-heroicon-o-clipboard-document-list /> Health Profile</button>
                    <button @click="healthTab='nutrition'" :class="healthTab==='nutrition' && 'active'"><x-heroicon-o-scale /> Nutrition <span>{{ $selected->nutritionRecords->count() }}</span></button>
                </nav>

                <section x-show="healthTab==='profile'" x-cloak class="health-tab-content">
                    @if(session('profile_success'))<div class="alert">✓ {{ session('profile_success') }}</div>@endif
                    <div class="health-section-heading"><div><span>Clinical profile</span><h3>Health Information</h3><p>Record only verified information provided during barangay health services.</p></div><span class="health-secure-label"><x-heroicon-o-lock-closed /> Encrypted</span></div>
                    <form wire:submit="saveProfile" class="form-grid health-profile-form">
                        <label><span>Blood type</span><select wire:model="profile.blood_type"><option value="">Not recorded</option>@foreach($bloodTypes as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('profile.blood_type')<em>{{ $message }}</em>@enderror</label>
                        <label><span>Last checkup date</span><input type="date" max="{{ today()->format('Y-m-d') }}" wire:model="profile.last_checkup_at">@error('profile.last_checkup_at')<em>{{ $message }}</em>@enderror</label>
                        <label><span>Pregnancy status</span><select wire:model="profile.pregnancy_status"><option value="">Not recorded</option>@foreach($pregnancyStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('profile.pregnancy_status')<em>{{ $message }}</em>@enderror</label>
                        <label><span>Immunization status</span><select wire:model="profile.immunization_status"><option value="">Not recorded</option>@foreach($immunizationStatuses as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('profile.immunization_status')<em>{{ $message }}</em>@enderror</label>
                        <label class="wide"><span>Known medical conditions</span><textarea wire:model="profile.medical_conditions" rows="3" placeholder="Record verified conditions, or leave blank"></textarea>@error('profile.medical_conditions')<em>{{ $message }}</em>@enderror</label>
                        <label class="wide"><span>Known allergies</span><textarea wire:model="profile.allergies" rows="2" placeholder="Medicine, food, or environmental allergies"></textarea>@error('profile.allergies')<em>{{ $message }}</em>@enderror</label>
                        <label class="wide"><span>Health worker notes</span><textarea wire:model="profile.medical_notes" rows="3" placeholder="Follow-up instructions or relevant observations"></textarea>@error('profile.medical_notes')<em>{{ $message }}</em>@enderror</label>
                        <div class="wide health-form-footer"><span><x-heroicon-o-shield-check /> Changes are logged in the administrative audit trail.</span><button class="primary-button"><x-heroicon-o-check class="button-icon" /> Save Health Profile</button></div>
                    </form>
                </section>

                <section x-show="healthTab==='nutrition'" x-cloak class="health-tab-content">
                    @if(session('nutrition_success'))<div class="alert">✓ {{ session('nutrition_success') }}</div>@endif
                    <div class="health-section-heading"><div><span>Nutrition monitoring</span><h3>New Measurement</h3><p>BMI is calculated automatically. Classification remains a health-worker assessment.</p></div>@if($bmiPreview)<div class="bmi-preview"><span>Calculated BMI</span><strong>{{ number_format($bmiPreview,2) }}</strong></div>@endif</div>
                    <form wire:submit="addNutrition" class="form-grid nutrition-entry-form">
                        <label><span>Measurement date</span><input type="date" max="{{ today()->format('Y-m-d') }}" wire:model="nutrition.measured_at">@error('nutrition.measured_at')<em>{{ $message }}</em>@enderror</label>
                        <label><span>Weight (kg)</span><input type="number" min="1" max="500" step="0.01" wire:model.live.debounce.300ms="nutrition.weight_kg" placeholder="0.00">@error('nutrition.weight_kg')<em>{{ $message }}</em>@enderror</label>
                        <label><span>Height (cm)</span><input type="number" min="30" max="250" step="0.01" wire:model.live.debounce.300ms="nutrition.height_cm" placeholder="0.00">@error('nutrition.height_cm')<em>{{ $message }}</em>@enderror</label>
                        <label><span>Assessment</span><select wire:model="nutrition.classification">@foreach($nutritionClassifications as $option)<option value="{{ $option->value }}">{{ $option->label }}</option>@endforeach</select>@error('nutrition.classification')<em>{{ $message }}</em>@enderror</label>
                        <label class="wide"><span>Measurement notes</span><textarea wire:model="nutrition.notes" rows="2" placeholder="Optional observations or follow-up details"></textarea>@error('nutrition.notes')<em>{{ $message }}</em>@enderror</label>
                        <div class="wide health-form-footer"><span>BMI supports monitoring and is not a diagnosis.</span><button class="secondary-button"><x-heroicon-o-plus class="button-icon" /> Record Measurement</button></div>
                    </form>

                    <div class="nutrition-history">
                        <div class="health-section-heading compact"><div><span>Longitudinal record</span><h3>Measurement History</h3></div><strong>{{ $selected->nutritionRecords->count() }} entries</strong></div>
                        <div class="table-wrap"><table class="nutrition-table"><thead><tr><th>Date</th><th>Weight</th><th>Height</th><th>BMI</th><th>Assessment</th><th>Recorded by</th></tr></thead><tbody>@forelse($selected->nutritionRecords as $record)<tr><td><strong>{{ $record->measured_at->format('M d, Y') }}</strong><small>{{ $record->measured_at->diffForHumans() }}</small></td><td>{{ number_format((float)$record->weight_kg,2) }} kg</td><td>{{ number_format((float)$record->height_cm,2) }} cm</td><td><strong>{{ number_format((float)$record->bmi,2) }}</strong></td><td><span class="nutrition-classification">{{ $record->classification }}</span>@if($record->notes)<small title="{{ $record->notes }}">{{ \Illuminate\Support\Str::limit($record->notes,45) }}</small>@endif</td><td>{{ $record->recorder?->name ?? 'System' }}</td></tr>@empty<tr><td colspan="6" class="dashboard-empty">No nutrition measurements recorded for this resident.</td></tr>@endforelse</tbody></table></div>
                    </div>
                </section>
            @else
                <div class="health-empty-state"><span><x-heroicon-o-heart /></span><h2>Select a resident</h2><p>Choose a resident from the directory to view their encrypted health profile and nutrition history.</p><div><i class="current"></i> Current profile <i class="due"></i> Checkup due <i class="missing"></i> No profile</div></div>
            @endif
        </main>
    </div>
</div>
