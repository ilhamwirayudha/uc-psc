@extends('layouts.dashboard')

@section('title', 'Log Aktivitas Users — UC PSC')
@section('page-title', 'Log Aktivitas Users')
@section('lock_viewport', '1')

@section('content')
<style>
    @keyframes ucpscRowBreatheBg {
        0%, 100% {
            background-color: rgba(251, 191, 36, 0.30);
        }
        50% {
            background-color: rgba(251, 191, 36, 0.08);
        }
    }
    @keyframes ucpscRowBreatheEdge {
        0%, 100% {
            box-shadow: inset 4px 0 0 0 #E38B2C;
        }
        50% {
            box-shadow: inset 4px 0 0 0 rgba(227, 139, 44, 0.35);
        }
    }
    tr.ucpsc-log-row-highlight > td {
        animation: ucpscRowBreatheBg 1.5s ease-in-out infinite;
    }
    tr.ucpsc-log-row-highlight > td:first-child {
        animation: ucpscRowBreatheBg 1.5s ease-in-out infinite, ucpscRowBreatheEdge 1.5s ease-in-out infinite;
    }
    tr.ucpsc-log-row-highlight:hover > td {
        animation: none;
        background-color: rgba(251, 191, 36, 0.38);
    }
    tr.ucpsc-log-row-highlight:hover > td:first-child {
        animation: none;
        box-shadow: inset 4px 0 0 0 #D97706;
    }
</style>
<div class="space-y-4 lg:flex-1 lg:flex lg:flex-col lg:space-y-0 lg:gap-4 lg:min-h-0"
     x-data="{
         search: @js($filters['search']),
         category: @js($filters['category']),
         actor: @js($filters['actor']),
         role: @js($filters['role']),
         dateFrom: @js($filters['date_from']),
         dateTo: @js($filters['date_to']),
         sortCol: null,
         sortDir: 'asc',
         page: 1,
         perPage: 15,
         rows: @js($logs),
         highlightedId: null,
         highlightTimer: null,
         selectedRow: null,
         detailModalOpen: false,
         exportCsvBase: @js(route('activity-logs.export-csv')),
         exportPdfBase: @js(route('activity-logs.export-pdf')),
         init() {
             ['search', 'category', 'actor', 'role', 'dateFrom', 'dateTo', 'sortCol', 'sortDir', 'perPage'].forEach((prop) => {
                 this.$watch(prop, () => {
                     this.page = 1;
                     this.scrollTableTop();
                 });
             });
             const params = new URLSearchParams(window.location.search);
             const targetId = params.get('highlight');
             if (targetId && this.rows.some((r) => r.id === targetId)) {
                 const matchIdx = this.filteredRows.findIndex((r) => r.id === targetId);
                 if (matchIdx >= 0) {
                     this.page = Math.floor(matchIdx / this.perPage) + 1;
                 }
                 this.highlightedId = targetId;
                 params.delete('highlight');
                 const cleanQs = params.toString();
                 const cleanUrl = window.location.pathname + (cleanQs ? '?' + cleanQs : '') + window.location.hash;
                 window.history.replaceState({}, '', cleanUrl);
                 this.$nextTick(() => {
                     setTimeout(() => {
                         const el = document.getElementById('log-row-' + targetId);
                         if (el) {
                             el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                         }
                     }, 80);
                 });
                 this.highlightTimer = setTimeout(() => {
                     if (this.highlightedId === targetId) {
                         this.highlightedId = null;
                     }
                 }, 15000);
             }
         },
         scrollTableTop() {
             if (this.$refs.activityLogScroller) {
                 this.$refs.activityLogScroller.scrollTop = 0;
             }
         },
         openDetail(row) {
             if (this.highlightedId === row.id) {
                 this.highlightedId = null;
                 if (this.highlightTimer) {
                     clearTimeout(this.highlightTimer);
                     this.highlightTimer = null;
                 }
             }
             this.selectedRow = row;
             this.detailModalOpen = true;
         },
         closeDetail() {
             this.detailModalOpen = false;
             this.selectedRow = null;
         },
         buildExportUrl(base) {
             const params = new URLSearchParams();
             if (this.search.trim()) params.set('search', this.search.trim());
             if (this.category) params.set('category', this.category);
             if (this.actor) params.set('actor', this.actor);
             if (this.role) params.set('role', this.role);
             if (this.dateFrom) params.set('date_from', this.dateFrom);
             if (this.dateTo) params.set('date_to', this.dateTo);
             const qs = params.toString();
             return qs ? `${base}?${qs}` : base;
         },
         hasActiveFilters() {
             return this.search !== '' || this.category !== '' || this.actor !== '' || this.role !== '' || this.dateFrom !== '' || this.dateTo !== '';
         },
         resetFilters() {
             this.search = '';
             this.category = '';
             this.actor = '';
             this.role = '';
             this.dateFrom = '';
             this.dateTo = '';
             window.dispatchEvent(new CustomEvent('ucpsc-reset-date-range'));
         },
         toggleSort(col) {
             if (this.sortCol !== col) {
                 this.sortCol = col;
                 this.sortDir = 'asc';
             } else if (this.sortDir === 'asc') {
                 this.sortDir = 'desc';
             } else {
                 this.sortCol = null;
                 this.sortDir = 'asc';
             }
         },
         getDiffEntries(row) {
             if (!row) return [];
             const oldMap = row.old_values || {};
             const newMap = row.new_values || {};
             const keys = [...new Set([...Object.keys(oldMap), ...Object.keys(newMap)])];
             return keys.map((k) => ({
                 label: k,
                 before: oldMap[k] !== undefined ? oldMap[k] : '-',
                 after: newMap[k] !== undefined ? newMap[k] : '-',
             }));
         },
         get filteredRows() {
             const q = this.search.trim().toLowerCase();
             const cat = this.category;
             const act = this.actor;
             const rl = this.role;
             const df = this.dateFrom;
             const dt = this.dateTo;
             let list = this.rows.filter((r) => {
                 if (cat && r.category_key !== cat) return false;
                 if (act && r.actor_key !== act) return false;
                 if (rl && r.actor_role_key !== rl) return false;
                 if (df && r.date_iso && r.date_iso < df) return false;
                 if (dt && r.date_iso && r.date_iso > dt) return false;
                 if (q) {
                     const hay = `${r.actor_name} ${r.actor_role} ${r.category_label} ${r.title} ${r.description} ${r.reason || ''} ${r.ip_address || ''} ${r.action || ''}`.toLowerCase();
                     if (!hay.includes(q)) return false;
                 }
                 return true;
             });
             if (!this.sortCol) return list;
             const col = this.sortCol;
             const dir = this.sortDir === 'asc' ? 1 : -1;
             return [...list].sort((a, b) => {
                 if (col === 'ts') return ((a.ts || 0) - (b.ts || 0)) * dir;
                 const va = String(a[col] || '').toLowerCase();
                 const vb = String(b[col] || '').toLowerCase();
                 return va.localeCompare(vb, 'id') * dir;
             });
         },
         get totalFiltered() {
             return this.filteredRows.length;
         },
         get totalPages() {
             return Math.max(1, Math.ceil(this.totalFiltered / this.perPage));
         },
         get safePage() {
             return Math.min(Math.max(1, this.page), this.totalPages);
         },
         get pagedRows() {
             const start = (this.safePage - 1) * this.perPage;
             return this.filteredRows.slice(start, start + this.perPage);
         },
         get pageStartItem() {
             return this.totalFiltered === 0 ? 0 : ((this.safePage - 1) * this.perPage) + 1;
         },
         get pageEndItem() {
             return Math.min(this.safePage * this.perPage, this.totalFiltered);
         },
         get pageNumbers() {
             const last = this.totalPages;
             const cur = this.safePage;
             if (last <= 7) {
                 return Array.from({ length: last }, (_, i) => i + 1);
             }
             if (cur <= 4) {
                 return [1, 2, 3, 4, 5, '...', last];
             }
             if (cur >= last - 3) {
                 return [1, '...', last - 4, last - 3, last - 2, last - 1, last];
             }
             return [1, '...', cur - 1, cur, cur + 1, '...', last];
         },
         goToPage(p) {
             const target = Math.min(Math.max(1, Number(p) || 1), this.totalPages);
             if (target === this.page) return;
             this.page = target;
             this.$nextTick(() => this.scrollTableTop());
         }
     }">

    {{-- Toolbar Pencarian, Filter Audit, & Ekspor CSV/PDF (Tinggi Seragam 42px, text-sm, glass-input) --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 shrink-0">
        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
            <div class="relative w-full sm:w-96">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="text"
                       x-model="search"
                       placeholder="Cari user, aktivitas, alasan, IP..."
                       class="w-full h-[42px] pl-10 pr-9 glass-input rounded-lg text-sm font-medium text-black placeholder:text-slate-400 text-ellipsis focus:ring-2 focus:ring-purple-deep focus:outline-none">
                <button type="button" x-show="search.trim() !== ''" x-cloak @click="search = ''"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 transition cursor-pointer" title="Hapus pencarian">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <select x-model="category"
                    aria-label="Filter Kategori"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:ring-2 focus:ring-purple-deep focus:outline-none cursor-pointer">
                <option value="">Semua Kategori</option>
                @foreach($categoryLabels as $catKey => $catLabel)
                    <option value="{{ $catKey }}">{{ $catLabel }}</option>
                @endforeach
            </select>

            <select x-model="actor"
                    aria-label="Filter User"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:ring-2 focus:ring-purple-deep focus:outline-none cursor-pointer">
                <option value="">Semua User</option>
                <option value="client">Klien (Formulir Publik)</option>
                <option value="guest">Tamu / Non-Login</option>
                @foreach($users as $u)
                    <option value="user:{{ $u->id }}">{{ $u->name }}{{ $u->trashed() ? ' (Nonaktif)' : '' }}</option>
                @endforeach
            </select>

            <select x-model="role"
                    aria-label="Filter Peran"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:ring-2 focus:ring-purple-deep focus:outline-none cursor-pointer">
                <option value="">Semua Peran</option>
                @foreach($roleLabels as $rk => $rl)
                    <option value="{{ $rk }}">{{ $rl }}</option>
                @endforeach
            </select>

            <div @date-range-changed="dateFrom = $event.detail.from; dateTo = $event.detail.to">
                <x-ui.date-range-picker
                    mode="alpine"
                    :from-value="$filters['date_from']"
                    :to-value="$filters['date_to']"
                    placeholder="Semua Tanggal"
                />
            </div>

            <button type="button"
                    x-show="hasActiveFilters()"
                    x-cloak
                    @click="resetFilters()"
                    class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 text-purple-deep text-sm font-semibold border border-[#D9C2F0] shadow-xs transition cursor-pointer whitespace-nowrap">
                Reset
            </button>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <a :href="buildExportUrl(exportCsvBase)"
               class="h-[42px] px-4 inline-flex items-center justify-center gap-1.5 rounded-lg bg-white hover:bg-purple-50 text-black hover:text-purple-deep text-sm font-semibold border border-[#D9C2F0] shadow-xs transition cursor-pointer whitespace-nowrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Export CSV</span>
            </a>
            <a :href="buildExportUrl(exportPdfBase)"
               target="_blank"
               rel="noopener"
               class="h-[42px] px-4 inline-flex items-center justify-center gap-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-sm font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                <span>Export PDF</span>
            </a>
        </div>
    </div>

    {{-- Tabel Log Aktivitas (1-Head: Ungu -> Putih, Pure Text Cells, 3-Mode Sort, Viewport-Locked) --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col lg:flex-1 lg:min-h-0">
        <div x-ref="activityLogScroller" class="overflow-auto custom-scrollbar flex-1 min-h-0">
            <table class="w-full text-[13px] font-medium">
                <thead class="sticky top-0 z-10 bg-white">
                    <tr class="bg-purple-deep/95 text-white select-none">
                        <th class="px-4 py-3.5 text-center whitespace-nowrap font-semibold">No.</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">
                            <span class="inline-flex items-center justify-center">
                                <span class="w-4 shrink-0" aria-hidden="true"></span>
                                <button type="button" @click="toggleSort('ts')"
                                        :class="sortCol === 'ts' ? 'bg-white/20 text-white font-bold' : 'text-white/95 hover:bg-white/10 font-semibold'"
                                        class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md transition cursor-pointer">
                                    <span>Waktu</span>
                                    <span class="w-2.5 text-center" :class="sortCol === 'ts' ? 'text-white' : 'text-white/70'"
                                          x-text="sortCol === 'ts' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                                </button>
                            </span>
                        </th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap">
                            <button type="button" @click="toggleSort('actor_name')"
                                    :class="sortCol === 'actor_name' ? 'bg-white/20 text-white font-bold' : 'text-white/95 hover:bg-white/10 font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-1 -mx-2 rounded-md transition cursor-pointer">
                                <span>User</span>
                                <span :class="sortCol === 'actor_name' ? 'text-white' : 'text-white/70'"
                                      x-text="sortCol === 'actor_name' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                            </button>
                        </th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap">
                            <button type="button" @click="toggleSort('actor_role')"
                                    :class="sortCol === 'actor_role' ? 'bg-white/20 text-white font-bold' : 'text-white/95 hover:bg-white/10 font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-1 -mx-2 rounded-md transition cursor-pointer">
                                <span>Peran</span>
                                <span :class="sortCol === 'actor_role' ? 'text-white' : 'text-white/70'"
                                      x-text="sortCol === 'actor_role' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                            </button>
                        </th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap">
                            <button type="button" @click="toggleSort('category_label')"
                                    :class="sortCol === 'category_label' ? 'bg-white/20 text-white font-bold' : 'text-white/95 hover:bg-white/10 font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-1 -mx-2 rounded-md transition cursor-pointer">
                                <span>Kategori</span>
                                <span :class="sortCol === 'category_label' ? 'text-white' : 'text-white/70'"
                                      x-text="sortCol === 'category_label' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                            </button>
                        </th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap">
                            <button type="button" @click="toggleSort('title')"
                                    :class="sortCol === 'title' ? 'bg-white/20 text-white font-bold' : 'text-white/95 hover:bg-white/10 font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-1 -mx-2 rounded-md transition cursor-pointer">
                                <span>Aktivitas</span>
                                <span :class="sortCol === 'title' ? 'text-white' : 'text-white/70'"
                                      x-text="sortCol === 'title' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'"></span>
                            </button>
                        </th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap font-semibold">Keterangan</th>
                        <th class="px-4 py-3.5 text-left whitespace-nowrap font-semibold">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F3EAFB] bg-white">
                    <template x-if="filteredRows.length === 0">
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-400 text-[13px] font-medium bg-white">
                                Tidak ada catatan log aktivitas yang sesuai dengan filter.
                            </td>
                        </tr>
                    </template>
                    <template x-for="(row, idx) in pagedRows" :key="row.id">
                        <tr :id="'log-row-' + row.id"
                            :class="highlightedId === row.id ? 'ucpsc-log-row-highlight' : 'hover:bg-slate-100 active:bg-slate-200'"
                            class="table-row-clickable transition-colors duration-150 cursor-pointer"
                            @click="openDetail(row)">
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="((safePage - 1) * perPage) + idx + 1"></td>
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.time_table"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.actor_name"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.actor_role"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.category_label"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.title"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium max-w-md truncate" :title="row.description" x-text="row.description"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.ip_address || '-'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Footer Paginasi Seragam (Default 15 baris/halaman + dropdown pilihan jumlah baris) --}}
        <div x-show="totalFiltered > 0"
             class="shrink-0 px-5 py-3 border-t border-slate-100 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 select-none">
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-xs font-medium text-slate-500">
                    Menampilkan <span class="text-black font-medium" x-text="pageStartItem + '–' + pageEndItem"></span> dari <span class="text-black font-medium" x-text="totalFiltered"></span> aktivitas
                </p>
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-medium text-slate-500">Tampilkan</span>
                    <select x-model.number="perPage"
                            aria-label="Jumlah baris per halaman"
                            class="h-[34px] pl-2.5 rounded-lg border border-[#D9C2F0] bg-white text-xs font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer shadow-xs">
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>
            <nav x-show="totalPages > 1" x-cloak class="flex items-center gap-1 flex-wrap" aria-label="Navigasi Halaman">
                <button type="button"
                        @click="goToPage(safePage - 1)"
                        :disabled="safePage <= 1"
                        aria-label="Sebelumnya" title="Sebelumnya"
                        :class="safePage <= 1 ? 'bg-slate-50 border-slate-200 text-slate-300 cursor-not-allowed' : 'bg-white hover:bg-purple-50 border-[#D9C2F0] text-black hover:text-purple-deep shadow-xs cursor-pointer'"
                        class="h-[34px] w-9 rounded-lg border transition inline-flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <template x-for="(pItem, pIdx) in pageNumbers" :key="pIdx + '-' + pItem">
                    <span class="inline-flex">
                        <template x-if="pItem === '...'">
                            <span class="h-[34px] w-9 text-xs font-medium text-slate-400 inline-flex items-center justify-center shrink-0">&hellip;</span>
                        </template>
                        <template x-if="pItem !== '...'">
                            <button type="button"
                                    @click="goToPage(pItem)"
                                    :aria-current="pItem === safePage ? 'page' : null"
                                    :class="pItem === safePage ? 'bg-purple-deep border-purple-deep text-white' : 'bg-white hover:bg-purple-50 border-[#D9C2F0] text-black hover:text-purple-deep'"
                                    class="h-[34px] min-w-9 px-1.5 rounded-lg border text-xs font-semibold tabular-nums shadow-xs transition inline-flex items-center justify-center cursor-pointer shrink-0"
                                    x-text="pItem"></button>
                        </template>
                    </span>
                </template>
                <button type="button"
                        @click="goToPage(safePage + 1)"
                        :disabled="safePage >= totalPages"
                        aria-label="Berikutnya" title="Berikutnya"
                        :class="safePage >= totalPages ? 'bg-slate-50 border-slate-200 text-slate-300 cursor-not-allowed' : 'bg-white hover:bg-purple-50 border-[#D9C2F0] text-black hover:text-purple-deep shadow-xs cursor-pointer'"
                        class="h-[34px] w-9 rounded-lg border transition inline-flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </nav>
        </div>
    </div>

    {{-- Modal Detail Audit Log (Strict Rule: tidak menutup saat backdrop diklik, tanpa outline putih) --}}
    <template x-teleport="body">
        <div x-show="detailModalOpen" x-cloak class="fixed inset-0 z-[120] overflow-y-auto" role="dialog" aria-modal="true">
            <div x-show="detailModalOpen" class="fixed inset-0 bg-[#1F0E38]/55 backdrop-blur-sm"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div x-show="detailModalOpen && selectedRow"
                     class="relative w-full max-w-2xl rounded-2xl bg-white shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden">
                    <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-white" x-text="selectedRow?.title || 'Detail Log Aktivitas'"></h3>
                            <p class="text-xs text-white/80 font-medium mt-0.5" x-text="selectedRow?.action || ''"></p>
                        </div>
                        <button type="button" @click="closeDetail()" class="p-1.5 rounded-lg hover:bg-white/15 text-white cursor-pointer" aria-label="Tutup">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-3.5 max-h-[75vh] overflow-y-auto custom-scrollbar">
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Waktu Kejadian</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selectedRow?.time_full || '-'"></div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Kategori</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selectedRow?.category_label || '-'"></div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">User</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selectedRow?.actor_name || '-'"></div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Peran</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selectedRow?.actor_role || '-'"></div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Alamat IP</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selectedRow?.ip_address || '-'"></div>
                        </div>
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Entitas Terkait</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selectedRow?.subject_label || '-'"></div>
                        </div>

                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1 block">Keterangan Lengkap</span>
                            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed break-words [overflow-wrap:anywhere]" x-text="selectedRow?.description || '-'"></div>
                        </div>

                        <template x-if="selectedRow?.reason">
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Alasan Audit yang Diisi User</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] text-sm font-medium text-black leading-relaxed break-words [overflow-wrap:anywhere]" x-text="selectedRow.reason"></div>
                            </div>
                        </template>

                        <template x-if="getDiffEntries(selectedRow).length > 0">
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Perbandingan Nilai (Sebelum → Sesudah)</span>
                                <div class="bg-white rounded-xl border border-slate-200/80 divide-y divide-slate-200/70 overflow-hidden">
                                    <template x-for="diff in getDiffEntries(selectedRow)" :key="diff.label">
                                        <div class="p-3.5 space-y-2.5">
                                            <span class="block text-xs font-medium text-slate-500" x-text="diff.label"></span>
                                            <div>
                                                <span class="block text-xs font-medium text-slate-500 mb-1">Sebelum</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black leading-snug break-words [overflow-wrap:anywhere]" x-text="diff.before"></div>
                                            </div>
                                            <div>
                                                <span class="block text-xs font-medium text-slate-500 mb-1">Sesudah</span>
                                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black leading-snug break-words [overflow-wrap:anywhere]" x-text="diff.after"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="selectedRow?.user_agent">
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1 block">Perangkat / Browser</span>
                                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all" x-text="selectedRow.user_agent"></div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection
