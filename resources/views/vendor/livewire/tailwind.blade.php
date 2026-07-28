@if ($paginator->hasPages())
    <div class="bms-pagination" role="navigation" aria-label="Pagination navigation">
        <p class="bms-pagination-summary">
            <span>Showing</span>
            <strong>{{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }}</strong>
            <span>of</span>
            <strong>{{ number_format($paginator->total()) }}</strong>
            <span>records</span>
        </p>

        <div class="bms-pagination-controls">
            @if ($paginator->onFirstPage())
                <span class="bms-page-direction disabled" aria-disabled="true"><x-heroicon-o-chevron-left /><span>Previous</span></span>
            @else
                <button type="button" class="bms-page-direction" wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" aria-label="Previous page"><x-heroicon-o-chevron-left /><span>Previous</span></button>
            @endif

            <div class="bms-page-numbers">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="bms-page-ellipsis" aria-hidden="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="bms-page-number active" aria-current="page" wire:key="paginator-{{ $paginator->getPageName() }}-page-{{ $page }}">{{ $page }}</span>
                            @else
                                <button type="button" class="bms-page-number" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" aria-label="Go to page {{ $page }}" wire:key="paginator-{{ $paginator->getPageName() }}-page-{{ $page }}">{{ $page }}</button>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <button type="button" class="bms-page-direction" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" aria-label="Next page"><span>Next</span><x-heroicon-o-chevron-right /></button>
            @else
                <span class="bms-page-direction disabled" aria-disabled="true"><span>Next</span><x-heroicon-o-chevron-right /></span>
            @endif
        </div>
    </div>
@endif
