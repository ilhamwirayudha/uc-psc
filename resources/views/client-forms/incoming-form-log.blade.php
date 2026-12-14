@extends('layouts.dashboard')

@section('title', 'Log Formulir Masuk — UC PSC')
@section('page-title', 'Log Formulir Masuk')
@section('page-subtitle', 'Kotak masuk seluruh formulir pendaftaran klien dan status pengiriman notifikasi email')
@section('lock_viewport', '1')

@section('content')
@php
    $formTypeCheckboxList = collect($formTypeOptions)->map(fn ($label, $key) => [
        'key' => $key,
        'label' => $label,
        'count' => (int) ($stats['by_type'][$key] ?? 0),
    ])->values()->all();
@endphp

<div class="flex flex-col lg:flex-1 lg:min-h-0 gap-3.5"
     @keydown.escape.window="if (showDossierModal) closeDossierModal()"
     x-data="{
         endpointUrl: @js(route('incoming-forms.index')),
         rows: @js($tableRows),
         payloads: @js($modalPayloads),
         pagination: @js($pagination),
         activeTab: @js((string) request('followup_status', '')),
         searchQuery: @js((string) request('search', '')),
         dateFrom: @js((string) $dateFrom),
         dateTo: @js((string) $dateTo),
         sortCol: @js($sort),
         sortDir: @js($dir),
         perPage: {{ (int) $forms->perPage() }},
         currentPage: {{ (int) $forms->currentPage() }},
         statsTotal: {{ (int) $stats['total'] }},
         statsBaru: {{ (int) $stats['baru'] }},
         statsDibaca: {{ (int) $stats['sudah_dibaca'] }},
         statsKonseling: {{ (int) $stats['konseling_total'] }},
         statsPsikotes: {{ (int) $stats['psikotes_total'] }},
         isLoadingList: false,
         _loadingTimer: null,
         _fetchController: null,
         _pendingMarkRead: null,
         formTypeMenuOpen: false,
         selectedFormTypes: @js($selectedFormTypes),
         initialSelectedFormTypes: @js($selectedFormTypes),
         formTypeOptions: @js($formTypeCheckboxList),
         selectedForm: null,
         showDossierModal: false,
         isPrintingPdf: false,
         canEditClientDossier: false,
         editingFormCard: null,
         editFormAnswers: {},
         isSavingFormCard: false,

         activeTabTitle() {
             if (this.activeTab === 'baru') return 'Formulir Baru (Belum Dibaca)';
             if (this.activeTab === 'sudah_dibaca') return 'Formulir Sudah Dibaca';
             return 'Semua Formulir Masuk';
         },

         hasActiveToolbarFilters() {
             return Boolean(
                 (this.searchQuery || '').trim() !== '' ||
                 this.selectedFormTypes.length > 0 ||
                 (this.dateFrom || '') !== '' ||
                 (this.dateTo || '') !== '' ||
                 this.sortCol
             );
         },

         buildQueryParams(overrides = {}) {
             const params = new URLSearchParams();
             const searchVal = overrides.search !== undefined ? overrides.search : this.searchQuery;
             const tabVal = overrides.followup_status !== undefined ? overrides.followup_status : this.activeTab;
             const typesVal = overrides.form_types !== undefined ? overrides.form_types : this.selectedFormTypes;
             const fromVal = overrides.date_from !== undefined ? overrides.date_from : this.dateFrom;
             const toVal = overrides.date_to !== undefined ? overrides.date_to : this.dateTo;
             const sortVal = overrides.sort !== undefined ? overrides.sort : this.sortCol;
             const dirVal = overrides.dir !== undefined ? overrides.dir : this.sortDir;
             const perPageVal = overrides.per_page !== undefined ? overrides.per_page : this.perPage;
             const pageVal = overrides.page !== undefined ? overrides.page : this.currentPage;

             if (searchVal && String(searchVal).trim() !== '') params.set('search', String(searchVal).trim());
             if (Array.isArray(typesVal) && typesVal.length > 0) {
                 typesVal.forEach(ft => params.append('form_types[]', ft));
             }
             if (tabVal && String(tabVal) !== '') params.set('followup_status', String(tabVal));
             if (fromVal) params.set('date_from', String(fromVal));
             if (toVal) params.set('date_to', String(toVal));
             if (sortVal && dirVal) {
                 params.set('sort', String(sortVal));
                 params.set('dir', String(dirVal));
             }
             if (Number(perPageVal) && Number(perPageVal) !== 12) {
                 params.set('per_page', String(perPageVal));
             }
             if (Number(pageVal) > 1) {
                 params.set('page', String(pageVal));
             }
             return params;
         },

         async fetchTableData(overrides = {}) {
             if (this._pendingMarkRead) {
                 try { await this._pendingMarkRead; } catch (_) {}
             }

             const params = this.buildQueryParams(overrides);
             const cleanQs = params.toString();
             const cleanUrl = this.endpointUrl + (cleanQs ? '?' + cleanQs : '');

             const ajaxParams = new URLSearchParams(params);
             ajaxParams.set('ajax', '1');
             const ajaxUrl = this.endpointUrl + '?' + ajaxParams.toString();

             if (this._fetchController) {
                 this._fetchController.abort();
             }
             this._fetchController = new AbortController();

             clearTimeout(this._loadingTimer);
             this._loadingTimer = setTimeout(() => {
                 this.isLoadingList = true;
             }, 140);

             try {
                 const res = await fetch(ajaxUrl, {
                     method: 'GET',
                     credentials: 'same-origin',
                     signal: this._fetchController.signal,
                     headers: {
                         'Accept': 'application/json',
                         'X-Requested-With': 'XMLHttpRequest'
                     }
                 });
                 if (!res.ok) throw new Error('HTTP ' + res.status);
                 const data = await res.json();

                 this.rows = Array.isArray(data.rows) ? data.rows : [];
                 this.payloads = data.payloads || {};
                 if (data.pagination) {
                     this.pagination = data.pagination;
                     this.currentPage = Number(data.pagination.current_page || 1);
                     this.perPage = Number(data.pagination.per_page || this.perPage);
                 }
                 if (data.stats) {
                     this.statsTotal = Number(data.stats.total ?? this.statsTotal);
                     this.statsBaru = Number(data.stats.baru ?? this.statsBaru);
                     this.statsDibaca = Number(data.stats.sudah_dibaca ?? this.statsDibaca);
                     this.statsKonseling = Number(data.stats.konseling_total ?? this.statsKonseling);
                     this.statsPsikotes = Number(data.stats.psikotes_total ?? this.statsPsikotes);
                 }
                 this.activeTab = typeof data.active_tab === 'string' ? data.active_tab : this.activeTab;
                 this.sortCol = data.sort || null;
                 this.sortDir = data.dir || null;
                 this.initialSelectedFormTypes = [...this.selectedFormTypes];

                 window.history.replaceState({}, '', cleanUrl);
                 if (this.$refs.tableScrollBox) {
                     this.$refs.tableScrollBox.scrollTop = 0;
                 }
             } catch (err) {
                 if (err && err.name === 'AbortError') return;
                 window.location.href = cleanUrl;
             } finally {
                 clearTimeout(this._loadingTimer);
                 this.isLoadingList = false;
             }
         },

         switchTab(tabKey) {
             if (this.activeTab === tabKey && this.currentPage === 1) return;
             this.activeTab = tabKey;
             this.currentPage = 1;
             this.fetchTableData({ followup_status: tabKey, page: 1 });
         },

         toggleSort(column) {
             if (this.sortCol !== column) {
                 this.sortCol = column;
                 this.sortDir = 'asc';
             } else if (this.sortDir === 'asc') {
                 this.sortDir = 'desc';
             } else {
                 this.sortCol = null;
                 this.sortDir = null;
             }
             this.currentPage = 1;
             this.fetchTableData({ sort: this.sortCol, dir: this.sortDir, page: 1 });
         },

         goToPage(page) {
             const p = Number(page);
             if (!p || p < 1 || p > (this.pagination.last_page || 1) || p === this.currentPage) return;
             this.currentPage = p;
             this.fetchTableData({ page: p });
         },

         changePerPage(val) {
             const next = Number(val) || 12;
             this.perPage = next;
             this.currentPage = 1;
             this.fetchTableData({ per_page: next, page: 1 });
         },

         clearSearch() {
             this.searchQuery = '';
             this.currentPage = 1;
             this.fetchTableData({ search: '', page: 1 });
         },

         resetToolbarFilters() {
             const hadDate = Boolean(this.dateFrom || this.dateTo);
             this.searchQuery = '';
             this.selectedFormTypes = [];
             this.initialSelectedFormTypes = [];
             this.dateFrom = '';
             this.dateTo = '';
             this.sortCol = null;
             this.sortDir = null;
             this.currentPage = 1;
             if (hadDate) {
                 const params = this.buildQueryParams({ search: '', form_types: [], date_from: '', date_to: '', sort: null, dir: null, page: 1 });
                 const qs = params.toString();
                 window.location.href = this.endpointUrl + (qs ? '?' + qs : '');
                 return;
             }
             this.fetchTableData({ search: '', form_types: [], date_from: '', date_to: '', sort: null, dir: null, page: 1 });
         },

         paginationPages() {
             const last = Number(this.pagination.last_page || 1);
             const current = Number(this.pagination.current_page || 1);
             if (last <= 7) {
                 return Array.from({ length: last }, (_, i) => i + 1);
             }
             if (current <= 4) {
                 return [1, 2, 3, 4, 5, '...', last];
             }
             if (current >= last - 3) {
                 return [1, '...', last - 4, last - 3, last - 2, last - 1, last];
             }
             return [1, '...', current - 1, current, current + 1, '...', last];
         },

         toggleFormType(key) {
             if (this.selectedFormTypes.includes(key)) {
                 this.selectedFormTypes = this.selectedFormTypes.filter(k => k !== key);
             } else {
                 this.selectedFormTypes = [...this.selectedFormTypes, key];
             }
         },

         selectAllFormTypes() {
             this.selectedFormTypes = this.formTypeOptions.map(o => o.key);
         },

         clearFormTypes() {
             this.selectedFormTypes = [];
         },

         hasFormTypeSelectionChanged() {
             const a = [...this.selectedFormTypes].sort().join(',');
             const b = [...this.initialSelectedFormTypes].sort().join(',');
             return a !== b;
         },

         closeFormTypeMenuAndApply() {
             if (!this.formTypeMenuOpen) return;
             this.formTypeMenuOpen = false;
             if (this.hasFormTypeSelectionChanged()) {
                 this.currentPage = 1;
                 this.fetchTableData({ form_types: this.selectedFormTypes, page: 1 });
             }
         },

         applyFormTypes() {
             this.formTypeMenuOpen = false;
             this.currentPage = 1;
             this.fetchTableData({ form_types: this.selectedFormTypes, page: 1 });
         },

         formTypeFilterLabel() {
             if (this.selectedFormTypes.length === 0) return 'Semua Jenis Formulir';
             if (this.selectedFormTypes.length === 1) {
                 const found = this.formTypeOptions.find(o => o.key === this.selectedFormTypes[0]);
                 return found ? found.label : '1 Jenis Dipilih';
             }
             return `${this.selectedFormTypes.length} Jenis Dipilih`;
         },

         init() {
             const params = new URLSearchParams(window.location.search);
             const openId = params.get('open');
             if (openId && this.payloads[openId]) {
                 this.$nextTick(() => {
                     this.openDossier(openId);
                     params.delete('open');
                     const cleanQs = params.toString();
                     const cleanUrl = window.location.pathname + (cleanQs ? '?' + cleanQs : '');
                     window.history.replaceState({}, '', cleanUrl);
                 });
             }
         },

         isRowRead(formId) {
             const item = this.payloads[formId];
             return item ? Boolean(item.is_read) : false;
         },

         openDossier(formId) {
             const item = this.payloads[formId];
             if (!item) return;
             this.selectedForm = item;
             this.showDossierModal = true;
         },

         markFormAsRead(item) {
             if (!item) return;
             const wasUnread = !item.is_read;
             const shouldSyncServer = wasUnread || item.is_unread_for_me;

             if (wasUnread) {
                 item.is_read = true;
                 item.followup_status = 'sudah_dibaca';
                 item.inbox_status_label = 'Sudah Dibaca';
                 const rowRef = this.rows.find(r => Number(r.id) === Number(item.id));
                 if (rowRef) {
                     rowRef.is_read = true;
                     rowRef.inbox_status_label = 'Sudah Dibaca';
                 }
                 if (this.statsBaru > 0) this.statsBaru--;
                 this.statsDibaca++;
             }

             if (!shouldSyncServer || !item.update_status_url) return;

             item.is_unread_for_me = false;
             const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
             this._pendingMarkRead = fetch(item.update_status_url, {
                 method: 'PATCH',
                 credentials: 'same-origin',
                 keepalive: true,
                 headers: {
                     'Accept': 'application/json',
                     'Content-Type': 'application/json',
                     'X-CSRF-TOKEN': token,
                     'X-Requested-With': 'XMLHttpRequest'
                 },
                 body: JSON.stringify({ followup_status: 'sudah_dibaca' })
             }).then(res => res.ok ? res.json() : null).then(data => {
                 if (data && typeof data.unread_count !== 'undefined') {
                     window.dispatchEvent(new CustomEvent('ucpsc-notifications-updated', {
                         detail: { unreadCount: Number(data.unread_count) }
                     }));
                 }
             }).catch(() => {}).finally(() => {
                 this._pendingMarkRead = null;
             });
         },

         closeDossierModal() {
             const closingItem = this.selectedForm;
             this.showDossierModal = false;
             if (closingItem) {
                 this.markFormAsRead(closingItem);
             }
             setTimeout(() => {
                 if (!this.showDossierModal) {
                     this.selectedForm = null;
                 }
             }, 220);
         },

         handleCreateBooking() {
             const item = this.selectedForm;
             if (!item || !item.can_create_booking) return;

             this.markFormAsRead(item);
             if (item.booking_url) {
                 window.open(item.booking_url, '_blank', 'noopener,noreferrer');
             }
         },

         startEditFormCard() {},
         cancelEditFormCard() {},
         saveFormCard() {},

         getFormTitle(form) {
             if (!form) return 'Detail Formulir';
             if (form.form_type_label) return form.form_type_label;
             const map = {
                 'anak': 'Konseling Anak',
                 'dewasa': 'Konseling Dewasa',
                 'pra_nikah': 'Konseling Pra-Nikah',
                 'pernikahan': 'Konseling Pernikahan',
                 'industri': 'Layanan Industri',
                 'non_industri': 'Layanan Non-Industri',
                 'biography_en': 'Biography Form (English)'
             };
             return map[form.form_type] || (form.form_type ? form.form_type.charAt(0).toUpperCase() + form.form_type.slice(1).replace(/_/g, ' ') : 'Detail Formulir');
         },

         formatBirthPlaceDate(place, date, fallback) {
             let p = (place || '').trim();
             let d = (date || '').trim();

             if (fallback && !p && !d) {
                 let fb = (fallback || '').trim();
                 if (!fb) return '-';
                 if (fb.includes(',')) {
                     let parts = fb.split(',');
                     p = parts[0].trim();
                     d = parts.slice(1).join(',').trim();
                 } else {
                     return fb;
                 }
             }

             let formattedDate = '';
             if (d) {
                 let dateObj = new Date(d.replace(' ', 'T'));
                 if (!isNaN(dateObj.getTime())) {
                     const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                     formattedDate = `${dateObj.getDate()} ${months[dateObj.getMonth()]} ${dateObj.getFullYear()}`;
                 } else {
                     formattedDate = d;
                 }
             }

             if (p && formattedDate) {
                 return `${p}, ${formattedDate}`;
             } else if (p) {
                 return p;
             } else if (formattedDate) {
                 return formattedDate;
             }
             return '-';
         },

         formatFormSubmissionDate(dateStr) {
             if (!dateStr) return '-';
             const d = new Date(String(dateStr).replace(' ', 'T'));
             if (isNaN(d.getTime())) return dateStr;
             const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
             const day = d.getDate();
             const month = months[d.getMonth()];
             const year = d.getFullYear();
             return `${day} ${month} ${year}`;
         },

         formatFormSubmissionTime(dateStr) {
             if (!dateStr) return '';
             const d = new Date(String(dateStr).replace(' ', 'T'));
             if (isNaN(d.getTime())) return '';
             const hours = String(d.getHours()).padStart(2, '0');
             const minutes = String(d.getMinutes()).padStart(2, '0');
             return `${hours}:${minutes}`;
         },

         printPdf(formOrId) {
             const formId = typeof formOrId === 'object' && formOrId !== null ? formOrId.id : (formOrId || (this.selectedForm ? this.selectedForm.id : null));
             if (!formId) return;
             this.isPrintingPdf = true;
             const formObj = typeof formOrId === 'object' && formOrId !== null ? formOrId : this.selectedForm;
             const targetFilename = (formObj && formObj.pdf_filename) ? formObj.pdf_filename : null;
             const existingFrame = document.getElementById('pdf-print-iframe');
             if (existingFrame) {
                 existingFrame.remove();
             }
             const frame = document.createElement('iframe');
             frame.id = 'pdf-print-iframe';
             frame.style.position = 'fixed';
             frame.style.right = '0';
             frame.style.bottom = '0';
             frame.style.width = '0';
             frame.style.height = '0';
             frame.style.border = '0';
             frame.style.visibility = 'hidden';
             document.body.appendChild(frame);
             frame.onload = () => {
                 setTimeout(() => {
                     const originalTitle = document.title;
                     try {
                         const finalTitle = (frame.contentDocument && frame.contentDocument.title)
                             ? frame.contentDocument.title
                             : (targetFilename || originalTitle);
                         document.title = finalTitle;
                         if (frame.contentDocument) {
                             frame.contentDocument.title = finalTitle;
                         }
                         frame.contentWindow.focus();
                         frame.contentWindow.print();
                         const restoreTitle = () => {
                             document.title = originalTitle;
                             window.removeEventListener('afterprint', restoreTitle);
                             if (frame.contentWindow) {
                                 frame.contentWindow.removeEventListener('afterprint', restoreTitle);
                             }
                         };
                         window.addEventListener('afterprint', restoreTitle);
                         if (frame.contentWindow) {
                             frame.contentWindow.addEventListener('afterprint', restoreTitle);
                         }
                         setTimeout(restoreTitle, 3500);
                     } catch (err) {
                         console.error('Gagal mencetak dokumen:', err);
                         document.title = originalTitle;
                     } finally {
                         this.isPrintingPdf = false;
                     }
                 }, 350);
             };
             frame.src = `/formulir-klien/${formId}/pdf`;
         }
     }">

    {{-- Toolbar Pencarian & Filter (Standar Global: h-[42px], sm:w-96, text-sm, glass-input) --}}
    <form x-ref="incomingFilterForm"
          method="GET"
          action="{{ route('incoming-forms.index') }}"
          @submit.prevent="currentPage = 1; fetchTableData({ page: 1 })"
          class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
        <template x-if="activeTab">
            <input type="hidden" name="followup_status" :value="activeTab">
        </template>
        <template x-if="sortCol && sortDir">
            <input type="hidden" name="sort" :value="sortCol">
        </template>
        <template x-if="sortCol && sortDir">
            <input type="hidden" name="dir" :value="sortDir">
        </template>
        <template x-if="perPage && perPage !== 12">
            <input type="hidden" name="per_page" :value="perPage">
        </template>
        <template x-for="ft in selectedFormTypes" :key="ft">
            <input type="hidden" name="form_types[]" :value="ft">
        </template>

        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
            <div class="relative w-full sm:w-96">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="search" x-model="searchQuery"
                       placeholder="Cari nama, no. tiket, HP, atau perusahaan..."
                       class="w-full h-[42px] pl-10 pr-9 glass-input rounded-lg text-sm font-medium text-black placeholder:text-slate-400 text-ellipsis focus:outline-none focus:ring-2 focus:ring-purple-deep">
                <button type="button"
                        x-show="(searchQuery || '').trim() !== ''"
                        x-cloak
                        @click="clearSearch()"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 transition cursor-pointer"
                        title="Hapus pencarian">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            {{-- Multi-Select Checkbox Dropdown Jenis Formulir --}}
            <div class="relative" @click.outside="closeFormTypeMenuAndApply()">
                <button type="button"
                        @click="formTypeMenuOpen ? closeFormTypeMenuAndApply() : (formTypeMenuOpen = true)"
                        :aria-expanded="formTypeMenuOpen.toString()"
                        class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer inline-flex items-center justify-between gap-2.5 min-w-[205px]">
                    <span class="truncate" x-text="formTypeFilterLabel()">Semua Jenis Formulir</span>
                    <svg class="w-4 h-4 text-slate-500 shrink-0 transition-transform duration-150"
                         :class="formTypeMenuOpen ? 'rotate-180' : ''"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>

                <div x-show="formTypeMenuOpen" x-cloak
                     x-transition:enter="transition ease-out duration-120"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="absolute left-0 mt-1.5 min-w-[290px] w-max max-w-[92vw] bg-white rounded-xl border border-[#EDE1FA] shadow-lg z-40 overflow-hidden">
                    <div class="p-2 max-h-80 overflow-y-auto custom-scrollbar space-y-0.5">
                        <template x-for="opt in formTypeOptions" :key="opt.key">
                            <label class="flex items-center justify-between gap-4 px-2.5 py-2 rounded-lg hover:bg-slate-50 cursor-pointer select-none transition">
                                <span class="flex items-center gap-2.5">
                                    <input type="checkbox"
                                           :checked="selectedFormTypes.includes(opt.key)"
                                           @change="toggleFormType(opt.key)"
                                           class="w-4 h-4 rounded border-slate-300 accent-purple-deep cursor-pointer shrink-0">
                                    <span class="text-sm font-medium text-black whitespace-nowrap" x-text="opt.label"></span>
                                </span>
                                <span class="text-xs font-medium text-slate-400 tabular-nums shrink-0" x-text="opt.count"></span>
                            </label>
                        </template>
                    </div>
                    <div class="px-3 py-2 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <button type="button"
                                    @click="selectAllFormTypes()"
                                    class="text-xs font-medium text-purple-deep hover:underline cursor-pointer whitespace-nowrap">
                                Pilih Semua
                            </button>
                            <button type="button"
                                    x-show="selectedFormTypes.length > 0"
                                    @click="clearFormTypes()"
                                    class="text-xs font-medium text-slate-500 hover:text-black hover:underline cursor-pointer whitespace-nowrap">
                                Bersihkan
                            </button>
                        </div>
                        <button type="button"
                                @click="applyFormTypes()"
                                class="px-3 py-1 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                            Terapkan
                        </button>
                    </div>
                </div>
            </div>

            <x-ui.date-range-picker
                from-name="date_from"
                to-name="date_to"
                :from-value="$dateFrom"
                :to-value="$dateTo"
                placeholder="Semua Tanggal"
            />

            <button type="button"
                    x-show="hasActiveToolbarFilters()"
                    x-cloak
                    @click="resetToolbarFilters()"
                    class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap cursor-pointer">
                Reset
            </button>
        </div>
    </form>

    {{-- Ruang Kerja Tabel Utama Konsep A (2-Head: Ungu -> Tab Inbox Tanpa Refresh -> Abu-abu -> Putih, Pure Text, Viewport-Locked) --}}
    <section class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col lg:flex-1 lg:min-h-0">
        {{-- Card Title Bar (Ungu Brand) --}}
        <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3 shrink-0">
            <h2 class="text-sm font-semibold text-white tracking-tight" x-text="activeTabTitle()">Semua Formulir Masuk</h2>
            <span class="text-xs font-medium text-white/90 whitespace-nowrap tabular-nums" x-text="pagination.total + ' Formulir'">{{ $forms->total() }} Formulir</span>
        </div>

        {{-- Segmented Inbox Tab Bar (Instant Switch Tanpa Refresh Halaman) --}}
        <div class="px-4 py-2.5 bg-slate-50/80 border-b border-[#EDE1FA] flex flex-wrap items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-1.5 overflow-x-auto custom-scrollbar">
                <button type="button"
                        @click="switchTab('')"
                        :class="activeTab === '' ? 'bg-purple-deep text-white border-purple-deep shadow-xs' : 'bg-white text-slate-700 hover:text-purple-deep hover:bg-purple-50/70 border-[#E5D6F7]'"
                        class="px-3.5 py-2 rounded-lg border text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap shrink-0">
                    <span>Semua</span>
                    <span x-text="statsTotal"
                          :class="activeTab === '' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
                          class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold leading-none tabular-nums">{{ (int) $stats['total'] }}</span>
                </button>
                <button type="button"
                        @click="switchTab('baru')"
                        :class="activeTab === 'baru' ? 'bg-purple-deep text-white border-purple-deep shadow-xs' : 'bg-white text-slate-700 hover:text-purple-deep hover:bg-purple-50/70 border-[#E5D6F7]'"
                        class="px-3.5 py-2 rounded-lg border text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap shrink-0">
                    <span>Baru</span>
                    <span x-text="statsBaru"
                          :class="activeTab === 'baru' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
                          class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold leading-none tabular-nums">{{ (int) $stats['baru'] }}</span>
                </button>
                <button type="button"
                        @click="switchTab('sudah_dibaca')"
                        :class="activeTab === 'sudah_dibaca' ? 'bg-purple-deep text-white border-purple-deep shadow-xs' : 'bg-white text-slate-700 hover:text-purple-deep hover:bg-purple-50/70 border-[#E5D6F7]'"
                        class="px-3.5 py-2 rounded-lg border text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap shrink-0">
                    <span>Sudah Dibaca</span>
                    <span x-text="statsDibaca"
                          :class="activeTab === 'sudah_dibaca' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
                          class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold leading-none tabular-nums">{{ (int) $stats['sudah_dibaca'] }}</span>
                </button>
            </div>
            <span class="text-xs font-medium text-slate-500 whitespace-nowrap hidden sm:inline tabular-nums"
                  x-text="statsKonseling + ' Konseling · ' + statsPsikotes + ' Psikotes'">
                {{ (int) $stats['konseling_total'] }} Konseling &middot; {{ (int) $stats['psikotes_total'] }} Psikotes
            </span>
        </div>

        <div x-ref="tableScrollBox" class="overflow-auto custom-scrollbar flex-1 min-h-0 bg-white">
            <table class="w-full text-[13px] font-medium">
                <thead class="sticky top-0 z-10 bg-slate-100">
                    <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                        <th class="px-4 py-3 text-center font-semibold w-12">No.</th>
                        @php
                            $sortableCols = [
                                'created_at' => 'Waktu Masuk',
                                'ticket_number' => 'No. Tiket',
                                'client_name' => 'Nama Pendaftar',
                                'form_type' => 'Jenis Formulir',
                            ];
                        @endphp
                        @foreach($sortableCols as $colKey => $colLabel)
                        <th class="px-4 py-3 {{ $colKey === 'created_at' ? 'text-center' : 'text-left' }} whitespace-nowrap">
                            @if($colKey === 'created_at')
                            <span class="inline-flex items-center justify-center">
                                <span class="w-4 shrink-0" aria-hidden="true"></span>
                            @endif
                            <button type="button"
                                    @click="toggleSort('{{ $colKey }}')"
                                    :class="sortCol === '{{ $colKey }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 {{ $colKey === 'created_at' ? '' : '-mx-2' }} rounded-md transition cursor-pointer">
                                <span>{{ $colLabel }}</span>
                                <span class="w-2.5 text-center"
                                      :class="sortCol === '{{ $colKey }}' ? 'text-purple-deep' : 'text-slate-400'"
                                      x-text="sortCol === '{{ $colKey }}' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                            @if($colKey === 'created_at')
                            </span>
                            @endif
                        </th>
                        @endforeach
                        <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">Preferensi</th>
                        <th class="px-4 py-3 text-left whitespace-nowrap">
                            <button type="button"
                                    @click="toggleSort('followup_status')"
                                    :class="sortCol === 'followup_status' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                <span>Tindak Lanjut</span>
                                <span class="w-2.5 text-center"
                                      :class="sortCol === 'followup_status' ? 'text-purple-deep' : 'text-slate-400'"
                                      x-text="sortCol === 'followup_status' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F3EAFB] bg-white transition-opacity duration-150"
                       :class="isLoadingList ? 'opacity-60 pointer-events-none' : 'opacity-100'">
                    <template x-for="row in rows" :key="row.id">
                        <tr class="table-row-clickable transition-colors duration-150 cursor-pointer"
                            :class="(showDossierModal && Number(selectedForm?.id) === Number(row.id)) ? 'bg-purple-50/80' : (isRowRead(row.id) ? 'table-row-read' : 'bg-white')"
                            @click="openDossier(row.id)">
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.row_number"></td>
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.created_at_table"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.ticket_number"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium" x-text="row.client_name"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.form_type_label"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.service_preference"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="payloads[row.id]?.inbox_status_label || row.inbox_status_label"></td>
                        </tr>
                    </template>
                    <tr x-show="rows.length === 0" x-cloak>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-400 text-[13px] font-medium bg-white">
                            Belum ada formulir masuk yang sesuai dengan filter saat ini.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Paginasi Reaktif Tanpa Refresh Halaman --}}
        <div x-show="pagination.total > 0" x-cloak
             class="shrink-0 px-5 py-3 border-t border-slate-100 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 select-none">
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-xs font-medium text-slate-500">
                    Menampilkan <span class="text-black font-medium" x-text="pagination.first + '–' + pagination.last"></span> dari <span class="text-black font-medium" x-text="pagination.total"></span> formulir masuk
                </p>

                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-medium text-slate-500">Tampilkan</span>
                    <select aria-label="Jumlah baris per halaman"
                            :value="String(perPage)"
                            @change="changePerPage($event.target.value)"
                            class="h-[34px] pl-2.5 rounded-lg border border-[#D9C2F0] bg-white text-xs font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer shadow-xs">
                        <option value="12">12</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>

            <nav x-show="pagination.has_pages" class="flex items-center gap-1 flex-wrap" aria-label="Navigasi Halaman">
                <button type="button"
                        :disabled="pagination.current_page <= 1"
                        @click="goToPage(pagination.current_page - 1)"
                        aria-label="Sebelumnya" title="Sebelumnya"
                        :class="pagination.current_page <= 1 ? 'bg-slate-50 border-slate-200 text-slate-300 cursor-not-allowed' : 'bg-white hover:bg-purple-50 border-[#D9C2F0] text-black hover:text-purple-deep shadow-xs cursor-pointer'"
                        class="h-[34px] w-9 rounded-lg border transition inline-flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </button>

                <template x-for="(pageItem, pIdx) in paginationPages()" :key="pIdx + '-' + pageItem">
                    <span class="inline-flex">
                        <span x-show="pageItem === '...'" class="h-[34px] w-9 text-xs font-medium text-slate-400 inline-flex items-center justify-center shrink-0">&hellip;</span>
                        <button type="button"
                                x-show="pageItem !== '...'"
                                @click="goToPage(pageItem)"
                                :aria-current="Number(pageItem) === Number(pagination.current_page) ? 'page' : null"
                                :class="Number(pageItem) === Number(pagination.current_page) ? 'bg-purple-deep border-purple-deep text-white shadow-xs' : 'bg-white hover:bg-purple-50 border-[#D9C2F0] text-black hover:text-purple-deep shadow-xs cursor-pointer'"
                                class="h-[34px] min-w-9 px-1.5 rounded-lg border text-xs font-semibold tabular-nums transition inline-flex items-center justify-center shrink-0"
                                x-text="pageItem"></button>
                    </span>
                </template>

                <button type="button"
                        :disabled="pagination.current_page >= pagination.last_page"
                        @click="goToPage(pagination.current_page + 1)"
                        aria-label="Berikutnya" title="Berikutnya"
                        :class="pagination.current_page >= pagination.last_page ? 'bg-slate-50 border-slate-200 text-slate-300 cursor-not-allowed' : 'bg-white hover:bg-purple-50 border-[#D9C2F0] text-black hover:text-purple-deep shadow-xs cursor-pointer'"
                        class="h-[34px] w-9 rounded-lg border transition inline-flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </nav>
        </div>
    </section>

    {{-- ======================================================================= --}}
    {{-- MODAL POP-UP BERKAS FORMULIR 1-TO-1 (SERAGAM HASIL RESPON & DETAIL)     --}}
    {{-- STRICT: TANPA BACKDROP CLOSE & TANPA BORDER PUTIH                       --}}
    {{-- ======================================================================= --}}
    <template x-teleport="body">
        <div x-show="showDossierModal" x-cloak class="fixed inset-0 z-[100] overflow-y-auto" role="dialog" aria-modal="true">
            {{-- Backdrop (Strict Rule: tidak menutup saat klik luar) --}}
            <div x-show="showDossierModal"
                 x-transition:enter="ease-out duration-250"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-[#160B29]/70 backdrop-blur-md transition-opacity"></div>

            {{-- Dialog Wrapper (Pop-up Tengah Layar) --}}
            <div class="min-h-full flex items-center justify-center p-3 sm:p-5 lg:p-6 text-left">
                <div x-show="showDossierModal"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative bg-white rounded-2xl w-full max-w-4xl max-h-[calc(92vh/0.765)] flex flex-col shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden">

                    {{-- Modal Header (Seragam 1 Baris Stabil: Jadwalkan Booking | Profil Klien | Hubungi Klien | Download PDF | Tutup) --}}
                    <div class="relative z-20 px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between gap-3 shrink-0">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-lg sm:text-xl font-bold text-white tracking-tight truncate" x-text="getFormTitle(selectedForm)"></h3>
                            <p class="text-xs text-purple-100/90 font-medium mt-0.5 truncate"
                               x-text="selectedForm && selectedForm.ticket_number ? ('No. Tiket: ' + selectedForm.ticket_number) : ''"></p>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            {{-- 1A. Tombol Jadwalkan Booking Aktif (buka di tab baru agar konteks modal tetap terjaga) --}}
                            <template x-if="selectedForm?.can_create_booking && selectedForm?.booking_url">
                                <a :href="selectedForm.booking_url"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   @click="markFormAsRead(selectedForm)"
                                   class="h-[34px] inline-flex items-center gap-1.5 px-2.5 rounded-lg bg-orange hover:bg-orange/90 text-white text-xs font-semibold transition cursor-pointer shadow-xs select-none whitespace-nowrap"
                                   title="Jadwalkan Booking Layanan">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                    <span>Jadwalkan Booking</span>
                                </a>
                            </template>

                            {{-- 1B. Tombol Lihat Booking (jika formulir sudah terbooking — buka halaman detail booking di tab baru) --}}
                            <template x-if="selectedForm?.has_booking && selectedForm?.booking_url">
                                <a :href="selectedForm.booking_url"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   @click="markFormAsRead(selectedForm)"
                                   class="h-[34px] inline-flex items-center gap-1.5 px-2.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none whitespace-nowrap"
                                   :title="selectedForm.booking_label || 'Buka Halaman Detail Booking'">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span>Lihat Booking</span>
                                </a>
                            </template>

                            {{-- 2. Tombol Buka Profil Klien --}}
                            <template x-if="selectedForm?.client_url">
                                <a :href="selectedForm.client_url"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   @click="markFormAsRead(selectedForm)"
                                   class="h-[34px] inline-flex items-center gap-1.5 px-2.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none whitespace-nowrap"
                                   title="Buka Halaman Detail Klien">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    <span>Profil Klien</span>
                                </a>
                            </template>

                            {{-- 3. Tombol Hubungi Klien --}}
                            <template x-if="selectedForm?.client_whatsapp_url">
                                <a :href="selectedForm.client_whatsapp_url"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="h-[34px] inline-flex items-center gap-1.5 px-2.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none whitespace-nowrap"
                                   title="Hubungi Klien melalui WhatsApp">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 16 16" fill="currentColor"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/></svg>
                                    <span>Hubungi Klien</span>
                                </a>
                            </template>

                            {{-- 4. Tombol Download Laporan PDF --}}
                            <button type="button"
                                    @click="printPdf(selectedForm)"
                                    :disabled="isPrintingPdf || !selectedForm"
                                    class="h-[34px] inline-flex items-center gap-1.5 px-2.5 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap"
                                    title="Download / Cetak Laporan PDF">
                                <template x-if="!isPrintingPdf">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <polyline points="7 10 12 15 17 10"/>
                                        <line x1="12" y1="15" x2="12" y2="3"/>
                                    </svg>
                                </template>
                                <template x-if="isPrintingPdf">
                                    <svg class="w-3.5 h-3.5 text-white animate-spin shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </template>
                                <span x-text="isPrintingPdf ? 'Menyiapkan...' : 'Download PDF'"></span>
                            </button>

                            {{-- 5. Tombol Tutup (X) --}}
                            <button type="button"
                                    @click="closeDossierModal()"
                                    class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer shrink-0 text-lg font-bold"
                                    title="Tutup">
                                &times;
                            </button>
                        </div>
                    </div>

                    {{-- Modal Body (1-to-1 Identik Detail Klien untuk Seluruh 7 Jenis Formulir) --}}
                    <div class="p-6 sm:p-8 overflow-y-auto custom-scrollbar space-y-6 text-black bg-white flex-1">
                        @include('client-forms.partials.dossier-modal-body')
                    </div>
                </div>
            </div>
        </div>
    </template>

</div>
@endsection
