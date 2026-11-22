@php
    $isEn = ($lang ?? 'id') === 'en';
@endphp
<div class="bg-white rounded-xl p-4 border border-[#E2DCF0] shadow-xs flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center min-w-0">
        <span class="text-xs font-bold uppercase tracking-wider text-purple-deep truncate">{{ $formTitle }}</span>
    </div>
    <div class="flex items-center gap-3 ml-auto">
        <span x-show="draftSaved" x-transition x-cloak class="text-xs font-medium text-emerald-600 flex items-center gap-1 whitespace-nowrap">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <span x-text="lastSavedTime ? ({{ $isEn ? "'Draft saved ('" : "'Draf tersimpan ('" }}) + lastSavedTime + ')' : ({{ $isEn ? "'Draft saved'" : "'Draf tersimpan'" }})"></span>
        </span>
        <div class="flex items-center gap-2.5 shrink-0">
            <span class="text-xs font-semibold text-slate-600 whitespace-nowrap"
                  x-text="({{ $isEn ? "'Page '" : "'Halaman '" }}) + page + ({{ $isEn ? "' of '" : "' dari '" }}) + totalPages"></span>
            <div class="w-24 sm:w-32 bg-slate-200/80 rounded-full h-2 overflow-hidden border border-slate-200 shrink-0">
                <div class="bg-purple-deep h-full rounded-full transition-all duration-300" :style="'width: ' + ((page / totalPages) * 100) + '%'"></div>
            </div>
        </div>
    </div>
</div>
