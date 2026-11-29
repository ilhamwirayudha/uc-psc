@props([
    'fromName' => 'date_from',
    'toName' => 'date_to',
    'fromValue' => '',
    'toValue' => '',
    'placeholder' => 'Semua Tanggal',
    'mode' => 'form', // 'form' | 'alpine'
    'align' => 'left', // 'left' | 'right'
    'fullWidth' => false,
])

<div class="relative {{ $fullWidth ? 'w-full min-w-0' : 'shrink-0' }}"
     x-data="{
         open: false,
         fromValue: @js((string) $fromValue),
         toValue: @js((string) $toValue),
         draftFrom: @js((string) $fromValue),
         draftTo: @js((string) $toValue),
         hoverDate: '',
         viewYear: 0,
         viewMonth: 0,
         mode: @js($mode),
         monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
         shortMonths: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],

         init() {
             const base = this.parseIso(this.fromValue) || this.parseIso(this.toValue) || new Date();
             this.viewYear = base.getFullYear();
             this.viewMonth = base.getMonth();
         },

         parseIso(str) {
             if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
             const [y, m, d] = str.split('-').map(Number);
             return new Date(y, m - 1, d);
         },

         toIso(date) {
             const y = date.getFullYear();
             const m = String(date.getMonth() + 1).padStart(2, '0');
             const d = String(date.getDate()).padStart(2, '0');
             return `${y}-${m}-${d}`;
         },

         formatShort(iso) {
             const d = this.parseIso(iso);
             if (!d) return '';
             return `${d.getDate()} ${this.shortMonths[d.getMonth()]} ${d.getFullYear()}`;
         },

         displayLabel() {
             if (this.fromValue && this.toValue) {
                 if (this.fromValue === this.toValue) return this.formatShort(this.fromValue);
                 return `${this.formatShort(this.fromValue)} – ${this.formatShort(this.toValue)}`;
             }
             if (this.fromValue) return `Mulai ${this.formatShort(this.fromValue)}`;
             if (this.toValue) return `Sampai ${this.formatShort(this.toValue)}`;
             return @js($placeholder);
         },

         toggleOpen() {
             if (this.open) {
                 this.cancel();
                 return;
             }
             this.draftFrom = this.fromValue;
             this.draftTo = this.toValue;
             this.hoverDate = '';
             const anchor = this.parseIso(this.draftFrom) || this.parseIso(this.draftTo) || new Date();
             this.viewYear = anchor.getFullYear();
             this.viewMonth = anchor.getMonth();
             this.open = true;
         },

         prevMonth() {
             if (this.viewMonth === 0) {
                 this.viewMonth = 11;
                 this.viewYear--;
             } else {
                 this.viewMonth--;
             }
         },

         nextMonth() {
             if (this.viewMonth === 11) {
                 this.viewMonth = 0;
                 this.viewYear++;
             } else {
                 this.viewMonth++;
             }
         },

         get calendarDays() {
             const firstOfMonth = new Date(this.viewYear, this.viewMonth, 1);
             const lastOfMonth = new Date(this.viewYear, this.viewMonth + 1, 0);
             const startWeekday = (firstOfMonth.getDay() + 6) % 7; // Senin = 0
             const todayIso = this.toIso(new Date());
             const days = [];

             for (let i = startWeekday - 1; i >= 0; i--) {
                 const d = new Date(this.viewYear, this.viewMonth, -i);
                 const iso = this.toIso(d);
                 days.push({ iso, day: d.getDate(), inMonth: false, isToday: iso === todayIso });
             }

             for (let day = 1; day <= lastOfMonth.getDate(); day++) {
                 const d = new Date(this.viewYear, this.viewMonth, day);
                 const iso = this.toIso(d);
                 days.push({ iso, day, inMonth: true, isToday: iso === todayIso });
             }

             const trailing = (7 - (days.length % 7)) % 7;
             for (let i = 1; i <= trailing; i++) {
                 const d = new Date(this.viewYear, this.viewMonth + 1, i);
                 const iso = this.toIso(d);
                 days.push({ iso, day: d.getDate(), inMonth: false, isToday: iso === todayIso });
             }

             return days;
         },

         selectDay(iso) {
             if (!this.draftFrom || (this.draftFrom && this.draftTo)) {
                 this.draftFrom = iso;
                 this.draftTo = '';
                 this.hoverDate = '';
                 return;
             }
             if (iso < this.draftFrom) {
                 this.draftTo = this.draftFrom;
                 this.draftFrom = iso;
             } else {
                 this.draftTo = iso;
             }
             this.hoverDate = '';
         },

         effectiveRange() {
             if (this.draftFrom && this.draftTo) {
                 return [this.draftFrom, this.draftTo];
             }
             if (this.draftFrom && this.hoverDate) {
                 return this.hoverDate < this.draftFrom
                     ? [this.hoverDate, this.draftFrom]
                     : [this.draftFrom, this.hoverDate];
             }
             if (this.draftFrom) {
                 return [this.draftFrom, this.draftFrom];
             }
             return ['', ''];
         },

         isRangeStart(iso) {
             const [start] = this.effectiveRange();
             return start !== '' && iso === start;
         },

         isRangeEnd(iso) {
             const [, end] = this.effectiveRange();
             return end !== '' && iso === end;
         },

         isInRange(iso) {
             const [start, end] = this.effectiveRange();
             return start !== '' && end !== '' && iso > start && iso < end;
         },

         hasRangeSpan() {
             const [start, end] = this.effectiveRange();
             return start !== '' && end !== '' && start !== end;
         },

         cancel() {
             this.open = false;
             this.hoverDate = '';
             this.draftFrom = this.fromValue;
             this.draftTo = this.toValue;
         },

         apply() {
             const finalFrom = this.draftFrom || '';
             const finalTo = this.draftTo || this.draftFrom || '';
             this.fromValue = finalFrom;
             this.toValue = finalTo;
             this.open = false;
             this.hoverDate = '';
             this.commit();
         },

         clearAndApply() {
             this.fromValue = '';
             this.toValue = '';
             this.draftFrom = '';
             this.draftTo = '';
             this.hoverDate = '';
             this.open = false;
             this.commit();
         },

         commit() {
             if (this.mode === 'alpine') {
                 this.$dispatch('date-range-changed', { from: this.fromValue, to: this.toValue });
             } else {
                 this.$nextTick(() => {
                     const form = this.$el.closest('form');
                     if (form) form.submit();
                 });
             }
         },

         syncExternal(from, to) {
             this.fromValue = from || '';
             this.toValue = to || '';
             this.draftFrom = this.fromValue;
             this.draftTo = this.toValue;
         }
     }"
     @ucpsc-reset-date-range.window="syncExternal('', '')"
     @click.outside="if (open) cancel()">

    @if($mode === 'form')
        <input type="hidden" name="{{ $fromName }}" :value="fromValue">
        <input type="hidden" name="{{ $toName }}" :value="toValue">
    @endif

    {{-- Trigger Button (Standar Toolbar: h-[42px], glass-input, rounded-lg) --}}
    <button type="button"
            @click="toggleOpen()"
            :aria-expanded="open.toString()"
            class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer inline-flex items-center justify-between gap-2.5 {{ $fullWidth ? 'w-full min-w-0' : 'min-w-[185px]' }} whitespace-nowrap"
            :class="(fromValue || toValue) ? 'text-black' : 'text-black'">
        <span class="inline-flex items-center gap-2 min-w-0">
            <svg class="w-4 h-4 shrink-0" :class="(fromValue || toValue) ? 'text-purple-deep' : 'text-slate-400'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
            <span class="truncate" x-text="displayLabel()">{{ $placeholder }}</span>
        </span>
        <svg class="w-4 h-4 text-slate-500 shrink-0 transition-transform duration-150"
             :class="open ? 'rotate-180' : ''"
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"/>
        </svg>
    </button>

    {{-- Popover Kalender 1 Bulan Tanpa Preset --}}
    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-120"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-1"
         class="absolute {{ $align === 'right' ? 'right-0' : 'left-0' }} mt-1.5 w-[304px] max-w-[92vw] bg-white rounded-xl border border-[#EDE1FA] shadow-[0_20px_50px_rgba(74,35,128,0.16)] z-40 overflow-hidden select-none">

        {{-- Header Bulan & Tahun --}}
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
            <button type="button"
                    @click="prevMonth()"
                    class="w-7 h-7 rounded-lg hover:bg-purple-50 text-slate-600 hover:text-purple-deep flex items-center justify-center transition cursor-pointer"
                    title="Bulan Sebelumnya">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <span class="text-sm font-semibold text-black" x-text="monthNames[viewMonth] + ' ' + viewYear"></span>
            <button type="button"
                    @click="nextMonth()"
                    class="w-7 h-7 rounded-lg hover:bg-purple-50 text-slate-600 hover:text-purple-deep flex items-center justify-center transition cursor-pointer"
                    title="Bulan Berikutnya">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>

        {{-- Grid Kalender --}}
        <div class="p-3.5" @mouseleave="hoverDate = ''">
            <div class="grid grid-cols-7 mb-1.5">
                @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dn)
                    <span class="text-center text-[11px] font-medium {{ $dn === 'Min' ? 'text-rose-500' : 'text-slate-400' }} py-1">{{ $dn }}</span>
                @endforeach
            </div>

            <div class="grid grid-cols-7 gap-y-1">
                <template x-for="cell in calendarDays" :key="cell.iso">
                    <div class="relative h-8 flex items-center justify-center"
                         :class="{
                             'bg-purple-deep/12': isInRange(cell.iso),
                             'bg-purple-deep/12 rounded-l-full': isRangeStart(cell.iso) && hasRangeSpan(),
                             'bg-purple-deep/12 rounded-r-full': isRangeEnd(cell.iso) && hasRangeSpan(),
                         }">
                        <button type="button"
                                @click="selectDay(cell.iso)"
                                @mouseenter="if (draftFrom && !draftTo) hoverDate = cell.iso"
                                class="w-8 h-8 rounded-full text-xs flex items-center justify-center transition cursor-pointer"
                                :class="{
                                    'bg-purple-deep text-white font-semibold shadow-xs': isRangeStart(cell.iso) || isRangeEnd(cell.iso),
                                    'text-purple-deep font-medium hover:bg-purple-deep/20': isInRange(cell.iso) && !isRangeStart(cell.iso) && !isRangeEnd(cell.iso),
                                    'ring-1 ring-purple-deep/50 text-purple-deep font-semibold': cell.isToday && !isRangeStart(cell.iso) && !isRangeEnd(cell.iso) && !isInRange(cell.iso),
                                    'text-black font-medium hover:bg-slate-100': cell.inMonth && !cell.isToday && !isRangeStart(cell.iso) && !isRangeEnd(cell.iso) && !isInRange(cell.iso),
                                    'text-slate-300 font-normal hover:bg-slate-50': !cell.inMonth && !isRangeStart(cell.iso) && !isRangeEnd(cell.iso) && !isInRange(cell.iso),
                                }"
                                x-text="cell.day">
                        </button>
                    </div>
                </template>
            </div>

            {{-- Ringkasan Rentang Terpilih --}}
            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px] font-medium">
                <span class="text-slate-500" x-text="draftFrom ? (draftTo ? (formatShort(draftFrom) + ' – ' + formatShort(draftTo)) : (formatShort(draftFrom) + ' – pilih tanggal akhir')) : 'Pilih tanggal mulai & akhir'"></span>
            </div>
        </div>

        {{-- Footer Aksi --}}
        <div class="px-3.5 py-2.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between gap-2">
            <button type="button"
                    @click="clearAndApply()"
                    x-show="draftFrom || draftTo || fromValue || toValue"
                    class="text-xs font-medium text-purple-deep hover:underline cursor-pointer">
                Reset
            </button>
            <span x-show="!(draftFrom || draftTo || fromValue || toValue)"></span>
            <div class="flex items-center gap-2">
                <button type="button"
                        @click="cancel()"
                        class="px-3 py-1.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] text-xs font-semibold shadow-xs transition cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        @click="apply()"
                        class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                    Terapkan
                </button>
            </div>
        </div>
    </div>
</div>
