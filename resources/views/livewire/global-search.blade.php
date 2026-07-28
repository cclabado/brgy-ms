<div class="global-search-shell"
     x-data="{ focused: false }"
     @click.outside="focused = false"
     @keydown.window.ctrl.k.prevent="$refs.globalSearch.focus()"
     @keydown.window.meta.k.prevent="$refs.globalSearch.focus()">
    <div class="global-search">
        <x-heroicon-o-magnifying-glass class="search-icon" aria-hidden="true" />
        <input x-ref="globalSearch"
               wire:model.live.debounce.250ms="query"
               @focus="focused = true"
               @keydown.escape="focused = false; $el.blur()"
               type="search"
               placeholder="Search residents, cases, certificates..."
               aria-label="Search barangay records"
               autocomplete="off">
        <span class="search-spinner" wire:loading wire:target="query"></span>
        @if($query !== '')
            <button type="button" class="search-clear" wire:click="clear" aria-label="Clear search">×</button>
        @else
            <kbd>Ctrl K</kbd>
        @endif
    </div>

    @if(mb_strlen(trim($query)) >= 2)
        <div class="search-results" x-show="focused" x-cloak>
            <div class="search-results-head">
                <strong>Search results</strong>
                <span>{{ $this->results->count() }} found</span>
            </div>
            @forelse($this->results as $result)
                <a href="{{ $result['url'] }}" class="search-result-item">
                    <span class="search-result-icon">
                        @switch($result['type'])
                            @case('Resident') <x-heroicon-o-user class="result-icon" /> @break
                            @case('Household') <x-heroicon-o-home-modern class="result-icon" /> @break
                            @case('Official') <x-heroicon-o-identification class="result-icon" /> @break
                            @case('Health Profile') <x-heroicon-o-heart class="result-icon" /> @break
                            @case('Blotter') <x-heroicon-o-scale class="result-icon" /> @break
                            @case('Incident') <x-heroicon-o-exclamation-triangle class="result-icon" /> @break
                            @case('Complaint') <x-heroicon-o-chat-bubble-left-right class="result-icon" /> @break
                            @case('Certificate') <x-heroicon-o-document-check class="result-icon" /> @break
                            @case('Clearance') <x-heroicon-o-shield-check class="result-icon" /> @break
                            @case('Business Permit') <x-heroicon-o-briefcase class="result-icon" /> @break
                            @default <x-heroicon-o-banknotes class="result-icon" />
                        @endswitch
                    </span>
                    <span class="search-result-copy">
                        <strong>{{ $result['title'] }}</strong>
                        <small>{{ $result['subtitle'] }}</small>
                    </span>
                    <span class="search-result-type">{{ $result['type'] }}</span>
                    <x-heroicon-o-chevron-right class="search-result-arrow" aria-hidden="true" />
                </a>
            @empty
                <div class="search-empty">
                    <x-heroicon-o-magnifying-glass class="search-empty-icon" />
                    <strong>No matching records</strong>
                    <span>Try a name, record number, case number, or receipt.</span>
                </div>
            @endforelse
        </div>
    @endif
</div>
