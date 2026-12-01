@props([
    'paginator',
    'label' => 'data',
    'ajax' => false,
    'perPageOptions' => [15, 25, 50, 100],
])

@php
    $total = $paginator->total();
    $first = $paginator->firstItem() ?? 0;
    $last = $paginator->lastItem() ?? 0;
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $currentPerPage = (int) $paginator->perPage();
    $baseQuery = collect(request()->query())->except(['page', 'open'])->all();

    $pages = [];
    if ($lastPage <= 7) {
        $pages = range(1, $lastPage);
    } elseif ($currentPage <= 4) {
        $pages = [1, 2, 3, 4, 5, '...', $lastPage];
    } elseif ($currentPage >= $lastPage - 3) {
        $pages = [1, '...', $lastPage - 4, $lastPage - 3, $lastPage - 2, $lastPage - 1, $lastPage];
    } else {
        $pages = [1, '...', $currentPage - 1, $currentPage, $currentPage + 1, '...', $lastPage];
    }
@endphp

@if($total > 0)
<div class="shrink-0 px-5 py-3 border-t border-slate-100 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 select-none">
    <div class="flex flex-wrap items-center gap-3">
        <p class="text-xs font-medium text-slate-500">
            Menampilkan <span class="text-black font-medium">{{ $first }}–{{ $last }}</span> dari <span class="text-black font-medium">{{ $total }}</span> {{ $label }}
        </p>

        <div class="flex items-center gap-1.5">
            <span class="text-xs font-medium text-slate-500">Tampilkan</span>
            <select aria-label="Jumlah baris per halaman"
                    @if($ajax)
                        @change="goToUrl($event.target.value)"
                    @else
                        onchange="window.location.href = this.value"
                    @endif
                    class="h-[34px] pl-2.5 rounded-lg border border-[#D9C2F0] bg-white text-xs font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer shadow-xs">
                @foreach($perPageOptions as $opt)
                    @php
                        $optUrl = url()->current() . '?' . http_build_query(array_merge($baseQuery, ['per_page' => (int) $opt, 'page' => 1]));
                    @endphp
                    <option value="{{ $optUrl }}" {{ $currentPerPage === (int) $opt ? 'selected' : '' }}>
                        {{ (int) $opt }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    @if($paginator->hasPages())
    <nav class="flex items-center gap-1 flex-wrap" aria-label="Navigasi Halaman">
        @if($paginator->onFirstPage())
            <span aria-label="Sebelumnya" title="Sebelumnya" aria-disabled="true"
                  class="h-[34px] w-9 rounded-lg bg-slate-50 border border-slate-200 text-slate-300 inline-flex items-center justify-center cursor-not-allowed shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}"
               @if($ajax) @click.prevent="goToUrl($event.currentTarget.href)" @endif
               aria-label="Sebelumnya" title="Sebelumnya"
               class="h-[34px] w-9 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep shadow-xs transition inline-flex items-center justify-center cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
        @endif

        @foreach($pages as $pageItem)
            @if($pageItem === '...')
                <span class="h-[34px] w-9 text-xs font-medium text-slate-400 inline-flex items-center justify-center shrink-0">&hellip;</span>
            @elseif((int) $pageItem === $currentPage)
                <span aria-current="page"
                      class="h-[34px] min-w-9 px-1.5 rounded-lg bg-purple-deep border border-purple-deep text-white text-xs font-semibold tabular-nums shadow-xs inline-flex items-center justify-center shrink-0">
                    {{ $pageItem }}
                </span>
            @else
                <a href="{{ $paginator->url((int) $pageItem) }}"
                   @if($ajax) @click.prevent="goToUrl($event.currentTarget.href)" @endif
                   class="h-[34px] min-w-9 px-1.5 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold tabular-nums shadow-xs transition inline-flex items-center justify-center cursor-pointer shrink-0">
                    {{ $pageItem }}
                </a>
            @endif
        @endforeach

        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}"
               @if($ajax) @click.prevent="goToUrl($event.currentTarget.href)" @endif
               aria-label="Berikutnya" title="Berikutnya"
               class="h-[34px] w-9 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep shadow-xs transition inline-flex items-center justify-center cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </a>
        @else
            <span aria-label="Berikutnya" title="Berikutnya" aria-disabled="true"
                  class="h-[34px] w-9 rounded-lg bg-slate-50 border border-slate-200 text-slate-300 inline-flex items-center justify-center cursor-not-allowed shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </span>
        @endif
    </nav>
    @endif
</div>
@endif
