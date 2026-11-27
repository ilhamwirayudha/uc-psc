@extends('layouts.dashboard')

@section('title', 'Log Formulir Masuk — UC PSC')
@section('page-title', 'Log Formulir Masuk')
@section('page-subtitle', 'Kotak masuk seluruh formulir pendaftaran klien dan status pengiriman notifikasi email')

@section('content')
@php
    $buildCleanUrl = function (array $overrides = []) {
        $params = array_merge(
            request()->only(['search', 'form_type', 'followup_status', 'sort', 'dir']),
            $overrides
        );
        $params = array_filter($params, fn ($v) => $v !== null && $v !== '');
        return route('incoming-forms.index', $params);
    };

    $getNextSortUrl = function (string $column) use ($sort, $dir, $buildCleanUrl) {
        if ($sort !== $column) {
            return $buildCleanUrl(['sort' => $column, 'dir' => 'asc']);
        }
        if ($dir === 'asc') {
            return $buildCleanUrl(['sort' => $column, 'dir' => 'desc']);
        }
        return $buildCleanUrl(['sort' => null, 'dir' => null]);
    };
@endphp

<div class="space-y-5"
     x-data="{
         payloads: @js($modalPayloads),
         statsBaru: {{ (int) $stats['baru'] }},
         statsDibaca: {{ (int) $stats['sudah_dibaca'] }},
         selectedForm: null,
         showDossierModal: false,
         isPrintingPdf: false,
         canEditClientDossier: false,
         editingFormCard: null,
         editFormAnswers: {},
         isSavingFormCard: false,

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
                 if (this.statsBaru > 0) this.statsBaru--;
                 this.statsDibaca++;
             }

             if (!shouldSyncServer || !item.update_status_url) return;

             item.is_unread_for_me = false;
             const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
             fetch(item.update_status_url, {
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
             }).catch(() => {});
         },

         closeDossierModal() {
             const closingItem = this.selectedForm;
             this.showDossierModal = false;
             this.selectedForm = null;
             if (closingItem) {
                 this.markFormAsRead(closingItem);
             }
         },

         handleCreateBooking() {
             const item = this.selectedForm;
             if (!item || !item.can_create_booking) return;

             if (item.is_counseling_form && item.client_id) {
                 const clientId = item.client_id;
                 this.closeDossierModal();
                 this.$nextTick(() => {
                     this.$dispatch('open-booking-modal', { client_id: clientId, category: 'konseling' });
                 });
                 return;
             }

             this.markFormAsRead(item);
             if (item.booking_url) {
                 window.location.href = item.booking_url;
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
             const day = String(d.getDate()).padStart(2, '0');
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
             const seconds = String(d.getSeconds()).padStart(2, '0');
             return `${hours}:${minutes}:${seconds} WIB`;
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

    {{-- Ringkasan Hitungan Inbox Formulir Masuk (3 Kartu Netral: Total, Baru, Sudah Dibaca) --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('incoming-forms.index', request()->only(['search', 'form_type'])) }}"
           class="bg-white rounded-2xl border border-[#EDE1FA] p-4 shadow-xs hover:border-purple-deep/60 transition block">
            <span class="text-xs font-medium text-slate-500 block">Total Formulir Masuk</span>
            <span class="text-2xl font-medium text-black block mt-1">{{ $stats['total'] }}</span>
        </a>
        <a href="{{ route('incoming-forms.index', request('followup_status') === 'baru' ? request()->only(['search', 'form_type']) : array_merge(request()->only(['search', 'form_type']), ['followup_status' => 'baru'])) }}"
           class="bg-white rounded-2xl border {{ request('followup_status') === 'baru' ? 'border-purple-deep' : 'border-[#EDE1FA]' }} p-4 shadow-xs hover:border-purple-deep/60 transition block">
            <span class="text-xs font-medium text-slate-500 block">Baru</span>
            <span class="text-2xl font-medium text-black block mt-1" x-text="statsBaru">{{ $stats['baru'] }}</span>
        </a>
        <a href="{{ route('incoming-forms.index', request('followup_status') === 'sudah_dibaca' ? request()->only(['search', 'form_type']) : array_merge(request()->only(['search', 'form_type']), ['followup_status' => 'sudah_dibaca'])) }}"
           class="bg-white rounded-2xl border {{ request('followup_status') === 'sudah_dibaca' ? 'border-purple-deep' : 'border-[#EDE1FA]' }} p-4 shadow-xs hover:border-purple-deep/60 transition block">
            <span class="text-xs font-medium text-slate-500 block">Sudah Dibaca</span>
            <span class="text-2xl font-medium text-black block mt-1" x-text="statsDibaca">{{ $stats['sudah_dibaca'] }}</span>
        </a>
    </div>

    {{-- Toolbar Pencarian & Filter (Standar Global: h-[42px], sm:w-96, text-sm, glass-input) --}}
    <form method="GET" action="{{ route('incoming-forms.index') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        @if($sort && $dir)
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $dir }}">
        @endif

        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
            <div class="relative w-full sm:w-96">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari nama klien, nomor tiket, no. HP, atau perusahaan..."
                       class="w-full h-[42px] pl-10 pr-8 glass-input rounded-lg text-sm font-medium text-black placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-deep">
                @if(request('search'))
                    <a href="{{ $buildCleanUrl(['search' => null]) }}"
                       class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 transition cursor-pointer"
                       title="Hapus pencarian">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </a>
                @endif
            </div>

            <select name="form_type" onchange="this.form.submit()"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Jenis Formulir</option>
                @foreach($formTypeOptions as $ftKey => $ftLabel)
                    <option value="{{ $ftKey }}" {{ request('form_type') === $ftKey ? 'selected' : '' }}>{{ $ftLabel }}</option>
                @endforeach
            </select>

            <select name="followup_status" onchange="this.form.submit()"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Status</option>
                @foreach($followupStatuses as $stKey => $stLabel)
                    <option value="{{ $stKey }}" {{ request('followup_status') === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                @endforeach
            </select>

            @if(request()->hasAny(['search', 'form_type', 'followup_status', 'sort']))
                <a href="{{ route('incoming-forms.index') }}"
                   class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel 1-Head (Ungu -> Putih/Abu-abu Inbox), Pure Text, 3-Mode Sorting --}}
    <div class="glass-card rounded-2xl overflow-hidden">
        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-[13px] font-medium">
                <thead>
                    <tr class="bg-purple-deep/95 text-white font-semibold select-none border-b border-purple-900/30">
                        <th class="px-4 py-3.5 text-center font-semibold w-12">No.</th>
                        @php
                            $sortableCols = [
                                'created_at' => 'Waktu Masuk',
                                'ticket_number' => 'No. Tiket',
                                'client_name' => 'Nama Pendaftar',
                                'form_type' => 'Jenis Formulir',
                            ];
                        @endphp
                        @foreach($sortableCols as $colKey => $colLabel)
                        <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">
                            <a href="{{ $getNextSortUrl($colKey) }}" class="inline-flex items-center gap-1.5 text-white hover:text-purple-100 group transition cursor-pointer">
                                <span>{{ $colLabel }}</span>
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md transition {{ $sort === $colKey ? 'bg-white/20 text-white font-bold' : 'text-white/70 group-hover:text-white group-hover:bg-white/10' }}">
                                    @if($sort === $colKey)
                                        @if($dir === 'asc')
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                        @else
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                        @endif
                                    @else
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                    @endif
                                </span>
                            </a>
                        </th>
                        @endforeach
                        <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Preferensi</th>
                        <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">
                            <a href="{{ $getNextSortUrl('followup_status') }}" class="inline-flex items-center gap-1.5 text-white hover:text-purple-100 group transition cursor-pointer">
                                <span>Status</span>
                                <span class="inline-flex items-center justify-center w-5 h-5 rounded-md transition {{ $sort === 'followup_status' ? 'bg-white/20 text-white font-bold' : 'text-white/70 group-hover:text-white group-hover:bg-white/10' }}">
                                    @if($sort === 'followup_status')
                                        @if($dir === 'asc')
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                        @else
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                        @endif
                                    @else
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                    @endif
                                </span>
                            </a>
                        </th>
                        <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Status Email</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F3EAFB] bg-white">
                    @forelse($forms as $form)
                        @php
                            $rowMeta = $modalPayloads[$form->id] ?? null;
                            $isRowRead = (bool) ($rowMeta['is_read'] ?? false);
                        @endphp
                        <tr class="table-row-clickable transition-colors duration-150 cursor-pointer {{ $isRowRead ? 'table-row-read' : 'bg-white' }}"
                            :class="isRowRead({{ $form->id }}) ? 'table-row-read' : 'bg-white'"
                            @click="openDossier({{ $form->id }})">
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">
                                {{ ($forms->currentPage() - 1) * $forms->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">
                                {{ $form->created_at ? $form->created_at->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">
                                {{ $form->ticket_number }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium">
                                {{ $form->client_name ?: ($form->client?->name ?? '-') }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">
                                {{ $form->form_type_label }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">
                                {{ ucfirst((string) ($form->service_preference ?: 'Offline')) }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap"
                                x-text="payloads[{{ $form->id }}]?.inbox_status_label || @js($rowMeta['inbox_status_label'] ?? 'Baru')">
                                {{ $rowMeta['inbox_status_label'] ?? 'Baru' }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">
                                {{ $rowMeta['email_summary'] ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400 text-[13px] font-medium bg-white">
                                Belum ada formulir masuk yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($forms->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-white">
                {{ $forms->links() }}
            </div>
        @endif
    </div>

    {{-- ======================================================================= --}}
    {{-- MODAL DETAIL FORMULIR KLIEN 1-TO-1 (IDENTIK DETAIL KLIEN + HEADER AKSI) --}}
    {{-- STRICT: TANPA BACKDROP CLOSE & TANPA BORDER PUTIH                       --}}
    {{-- ======================================================================= --}}
    <template x-teleport="body">
        <div x-show="showDossierModal" x-cloak
             class="fixed inset-0 z-[100] overflow-y-auto"
             role="dialog" aria-modal="true">

            {{-- Backdrop Overlay (Tidak menutup modal saat diklik) --}}
            <div x-show="showDossierModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-[#160B29]/70 backdrop-blur-md transition-opacity"></div>

            {{-- Dialog Wrapper --}}
            <div class="min-h-full flex items-center justify-center p-3 sm:p-5 lg:p-6 text-left">
                <div x-show="showDossierModal"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative bg-white rounded-2xl w-full max-w-4xl max-h-[calc(92vh/0.765)] flex flex-col shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden">

                    {{-- Modal Header (Nama Formulir + Tombol Aksi Cepat + Download PDF + Tutup) --}}
                    <div class="px-6 sm:px-7 py-5 bg-purple-deep/95 text-white flex flex-wrap items-center justify-between gap-3 shrink-0">
                        <div class="min-w-0">
                            <h3 class="text-xl sm:text-2xl font-bold text-white tracking-tight truncate" x-text="getFormTitle(selectedForm)"></h3>
                            <p class="text-xs text-purple-100 font-medium mt-0.5 truncate"
                               x-text="selectedForm ? ('No. Tiket: ' + selectedForm.ticket_number) : ''"></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            {{-- Tombol Hubungi WA --}}
                            <template x-if="selectedForm?.client_whatsapp_url">
                                <a :href="selectedForm.client_whatsapp_url"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none whitespace-nowrap"
                                   title="Hubungi Klien melalui WhatsApp">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 16 16" fill="currentColor"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326z"/></svg>
                                    <span>Hubungi WA</span>
                                </a>
                            </template>

                            {{-- Tombol Buat Booking (hanya tampil jika formulir belum dibooking & akun Admin) --}}
                            <template x-if="selectedForm?.can_create_booking">
                                <button type="button"
                                        @click="handleCreateBooking()"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-orange hover:bg-orange/90 text-white text-xs font-semibold transition cursor-pointer shadow-xs select-none whitespace-nowrap"
                                        title="Buat Booking Layanan">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                    <span>Buat Booking</span>
                                </button>
                            </template>

                            {{-- Tombol Profil Klien --}}
                            <template x-if="selectedForm?.client_url">
                                <a :href="selectedForm.client_url"
                                   @click="markFormAsRead(selectedForm)"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none whitespace-nowrap"
                                   title="Buka Halaman Detail Klien">
                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    <span>Profil Klien</span>
                                </a>
                            </template>

                            {{-- Tombol Download Laporan PDF --}}
                            <button type="button"
                                    @click="printPdf(selectedForm)"
                                    :disabled="isPrintingPdf || !selectedForm"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-semibold transition cursor-pointer shadow-xs backdrop-blur-xs select-none disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap"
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

                            {{-- Tombol Tutup (X) --}}
                            <button type="button"
                                    @click="closeDossierModal()"
                                    class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer shrink-0 text-xl font-bold"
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
