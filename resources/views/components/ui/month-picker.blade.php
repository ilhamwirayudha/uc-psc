@props([
    'name' => 'month',
    'value' => '',
    'autoSubmit' => true,
])

@php
    $initialVal = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $value)
        ? (string) $value
        : now()->format('Y-m');
@endphp

<div class="relative"
     x-data="{
         open: false,
         value: @js($initialVal),
         viewYear: {{ (int) substr($initialVal, 0, 4) }},
         autoSubmit: {{ $autoSubmit ? 'true' : 'false' }},
         monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
         shortMonths: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],

         selectedYear() {
             return Number((this.value || '').slice(0, 4)) || new Date().getFullYear();
         },

         selectedMonthIndex() {
             const m = Number((this.value || '').slice(5, 7));
             return (m >= 1 && m <= 12) ? (m - 1) : new Date().getMonth();
         },

         displayLabel() {
             return `${this.monthNames[this.selectedMonthIndex()]} ${this.selectedYear()}`;
         },

         isSelected(mIdx) {
             return this.viewYear === this.selectedYear() && mIdx === this.selectedMonthIndex();
         },

         isCurrentMonth(mIdx) {
             const now = new Date();
             return this.viewYear === now.getFullYear() && mIdx === now.getMonth();
         },

         toggleOpen() {
             if (!this.open) {
                 this.viewYear = this.selectedYear();
             }
             this.open = !this.open;
         },

         pickMonth(mIdx) {
             const mm = String(mIdx + 1).padStart(2, '0');
             this.value = `${this.viewYear}-${mm}`;
             this.open = false;
             if (this.autoSubmit) {
                 this.$nextTick(() => {
                     const form = this.$el.closest('form');
                     if (form) form.submit();
                 });
             }
         }
     }"
     @click.outside="open = false">

    <input type="hidden" name="{{ $name }}" :value="value">

    <button type="button"
            @click="toggleOpen()"
            :aria-expanded="open.toString()"
            class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer inline-flex items-center justify-between gap-2.5 min-w-[185px] whitespace-nowrap">
        <span class="inline-flex items-center gap-2">
            <svg class="w-4 h-4 text-purple-deep shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
            <span x-text="displayLabel()"></span>
        </span>
        <svg class="w-4 h-4 text-slate-500 shrink-0 transition-transform duration-150"
             :class="open ? 'rotate-180' : ''"
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"/>
        </svg>
    </button>

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-120"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-1"
         class="absolute left-0 mt-1.5 w-[272px] bg-white rounded-xl border border-[#EDE1FA] shadow-[0_20px_50px_rgba(74,35,128,0.16)] z-40 overflow-hidden select-none">

        {{-- Header Tahun --}}
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <button type="button"
                    @click="viewYear--"
                    class="w-7 h-7 rounded-lg hover:bg-purple-50 text-slate-600 hover:text-purple-deep flex items-center justify-center transition cursor-pointer"
                    title="Tahun Sebelumnya">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <span class="text-sm font-semibold text-black" x-text="viewYear"></span>
            <button type="button"
                    @click="viewYear++"
                    class="w-7 h-7 rounded-lg hover:bg-purple-50 text-slate-600 hover:text-purple-deep flex items-center justify-center transition cursor-pointer"
                    title="Tahun Berikutnya">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>

        {{-- Grid 12 Bulan --}}
        <div class="p-3 grid grid-cols-3 gap-1.5">
            <template x-for="(label, idx) in shortMonths" :key="idx">
                <button type="button"
                        @click="pickMonth(idx)"
                        class="h-9 rounded-lg text-xs font-medium transition cursor-pointer flex items-center justify-center"
                        :class="{
                            'bg-purple-deep text-white font-semibold shadow-xs': isSelected(idx),
                            'ring-1 ring-purple-deep/40 text-purple-deep font-semibold hover:bg-purple-50': !isSelected(idx) && isCurrentMonth(idx),
                            'text-black hover:bg-slate-100': !isSelected(idx) && !isCurrentMonth(idx),
                        }"
                        x-text="label">
                </button>
            </template>
        </div>
    </div>
</div>
