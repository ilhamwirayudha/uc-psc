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
    } else {
        $pages[] = 1;
        if ($currentPage > 3) {
            $pages[] = '...';
        }
        $start = max(2, $currentPage - 1);
        $end = min($lastPage - 1, $currentPage + 1);
        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }
        if ($currentPage < $lastPage - 2) {
            $pages[] = '...';
        }
        $pages[] = $lastPage;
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
            <span class="h-[34px] px-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-300 text-xs font-semibold inline-flex items-center justify-center cursor-not-allowed whitespace-nowrap">
                Sebelumnya
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}"
               @if($ajax) @click.prevent="goToUrl($event.currentTarget.href)" @endif
               class="h-[34px] px-3 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center justify-center cursor-pointer whitespace-nowrap">
                Sebelumnya
            </a>
        @endif

        @foreach($pages as $pageItem)
            @if($pageItem === '...')
                <span class="h-[34px] px-2 text-xs font-medium text-slate-400 inline-flex items-center justify-center">&hellip;</span>
            @elseif((int) $pageItem === $currentPage)
                <span aria-current="page"
                      class="h-[34px] min-w-[34px] px-2.5 rounded-lg bg-purple-deep border border-purple-deep text-white text-xs font-semibold shadow-xs inline-flex items-center justify-center">
                    {{ $pageItem }}
                </span>
            @else
                <a href="{{ $paginator->url((int) $pageItem) }}"
                   @if($ajax) @click.prevent="goToUrl($event.currentTarget.href)" @endif
                   class="h-[34px] min-w-[34px] px-2.5 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center justify-center cursor-pointer">
                    {{ $pageItem }}
                </a>
            @endif
        @endforeach

        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}"
               @if($ajax) @click.prevent="goToUrl($event.currentTarget.href)" @endif
               class="h-[34px] px-3 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center justify-center cursor-pointer whitespace-nowrap">
                Berikutnya
            </a>
        @else
            <span class="h-[34px] px-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-300 text-xs font-semibold inline-flex items-center justify-center cursor-not-allowed whitespace-nowrap">
                Berikutnya
            </span>
        @endif
    </nav>
    @endif
</div>
@endif
