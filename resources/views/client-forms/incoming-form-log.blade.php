@extends('layouts.dashboard')

@section('title', 'Log Formulir Masuk — UC PSC')
@section('page-title', 'Log Formulir Masuk')
@section('page-subtitle', 'Pantau seluruh formulir pendaftaran masuk, tindak lanjut jadwal, dan status pengiriman notifikasi email')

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
         selected: null,
         modalOpen: false,
         unsavedModalOpen: false,
         editStatus: '',
         editNotes: '',
         initialStatus: '',
         initialNotes: '',

         init() {
             const params = new URLSearchParams(window.location.search);
             const openId = params.get('open');
             if (openId && this.payloads[openId]) {
                 this.$nextTick(() => {
                     this.openDetail(openId);
                     params.delete('open');
                     const cleanQs = params.toString();
                     const cleanUrl = window.location.pathname + (cleanQs ? '?' + cleanQs : '');
                     window.history.replaceState({}, '', cleanUrl);
                 });
             }
         },

         openDetail(formId) {
             const item = this.payloads[formId];
             if (!item) return;
             this.selected = item;
             this.editStatus = item.followup_status || 'baru';
             this.editNotes = item.admin_notes || '';
             this.initialStatus = this.editStatus;
             this.initialNotes = this.editNotes;
             this.modalOpen = true;

             if (item.is_unread_for_me && item.mark_read_url) {
                 const wasBaru = (item.followup_status || 'baru') === 'baru';
                 const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                 fetch(item.mark_read_url, {
                     method: 'POST',
                     credentials: 'same-origin',
                     headers: {
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': token,
                         'X-Requested-With': 'XMLHttpRequest'
                     }
                 }).then(res => res.ok ? res.json() : null).then(data => {
                     item.is_unread_for_me = false;
                     if (data) {
                         if (data.followup_status) {
                             const userUntouchedStatus = String(this.editStatus) === String(this.initialStatus);
                             if (wasBaru && data.followup_status === 'sudah_dibaca') {
                                 if (this.statsBaru > 0) this.statsBaru--;
                                 this.statsDibaca++;
                             }
                             item.followup_status = data.followup_status;
                             if (data.followup_status_label) {
                                 item.followup_status_label = data.followup_status_label;
                             }
                             if (data.followed_up_by_name) {
                                 item.followed_up_by_name = data.followed_up_by_name;
                             }
                             if (data.followed_up_at_full) {
                                 item.followed_up_at_full = data.followed_up_at_full;
                             }
                             if (this.selected && this.selected.id === item.id && userUntouchedStatus) {
                                 this.editStatus = data.followup_status;
                                 this.initialStatus = data.followup_status;
                             }
                         }
                         if (typeof data.unread_count !== 'undefined') {
                             window.dispatchEvent(new CustomEvent('ucpsc-notifications-updated', {
                                 detail: { unreadCount: Number(data.unread_count) }
                             }));
                         }
                     }
                 }).catch(() => {});
             }
         },

         isModalDirty() {
             if (!this.modalOpen || !this.selected) return false;
             return String(this.editStatus) !== String(this.initialStatus)
                 || String(this.editNotes) !== String(this.initialNotes);
         },

         attemptCloseModal() {
             if (this.isModalDirty()) {
                 this.unsavedModalOpen = true;
                 return;
             }
             this.closeModalForce();
         },

         closeModalForce() {
             this.unsavedModalOpen = false;
             this.modalOpen = false;
             this.selected = null;
         }
     }">

    {{-- Ringkasan Hitungan Status Tindak Lanjut (5 Kartu Netral, Modern Crisp rounded-2xl) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <a href="{{ route('incoming-forms.index', request()->only(['search', 'form_type'])) }}"
           class="bg-white rounded-2xl border {{ !request('followup_status') ? 'border-purple-deep' : 'border-[#EDE1FA]' }} p-4 shadow-xs hover:border-purple-deep/60 transition block">
            <span class="text-xs font-medium text-slate-500 block">Total Formulir Masuk</span>
            <span class="text-2xl font-medium text-black block mt-1">{{ $stats['total'] }}</span>
        </a>
        <a href="{{ route('incoming-forms.index', array_merge(request()->only(['search', 'form_type']), ['followup_status' => 'baru'])) }}"
           class="bg-white rounded-2xl border {{ request('followup_status') === 'baru' ? 'border-purple-deep' : 'border-[#EDE1FA]' }} p-4 shadow-xs hover:border-purple-deep/60 transition block">
            <span class="text-xs font-medium text-slate-500 block">Status Baru</span>
            <span class="text-2xl font-medium text-black block mt-1" x-text="statsBaru">{{ $stats['baru'] }}</span>
        </a>
        <a href="{{ route('incoming-forms.index', array_merge(request()->only(['search', 'form_type']), ['followup_status' => 'sudah_dibaca'])) }}"
           class="bg-white rounded-2xl border {{ request('followup_status') === 'sudah_dibaca' ? 'border-purple-deep' : 'border-[#EDE1FA]' }} p-4 shadow-xs hover:border-purple-deep/60 transition block">
            <span class="text-xs font-medium text-slate-500 block">Sudah Dibaca</span>
            <span class="text-2xl font-medium text-black block mt-1" x-text="statsDibaca">{{ $stats['sudah_dibaca'] }}</span>
        </a>
        <a href="{{ route('incoming-forms.index', array_merge(request()->only(['search', 'form_type']), ['followup_status' => 'konfirmasi_jadwal'])) }}"
           class="bg-white rounded-2xl border {{ request('followup_status') === 'konfirmasi_jadwal' ? 'border-purple-deep' : 'border-[#EDE1FA]' }} p-4 shadow-xs hover:border-purple-deep/60 transition block">
            <span class="text-xs font-medium text-slate-500 block">Konfirmasi Jadwal</span>
            <span class="text-2xl font-medium text-black block mt-1">{{ $stats['konfirmasi_jadwal'] }}</span>
        </a>
        <a href="{{ route('incoming-forms.index', array_merge(request()->only(['search', 'form_type']), ['followup_status' => 'sudah_dibooking'])) }}"
           class="bg-white rounded-2xl border {{ request('followup_status') === 'sudah_dibooking' ? 'border-purple-deep' : 'border-[#EDE1FA]' }} p-4 shadow-xs hover:border-purple-deep/60 transition block">
            <span class="text-xs font-medium text-slate-500 block">Sudah Dibooking</span>
            <span class="text-2xl font-medium text-black block mt-1">{{ $stats['sudah_dibooking'] }}</span>
        </a>
    </div>

    {{-- Toolbar Pencarian & Filter --}}
    <form method="GET" action="{{ route('incoming-forms.index') }}" class="flex flex-col lg:flex-row lg:items-center gap-3">
        @if($sort && $dir)
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $dir }}">
        @endif

        <div class="relative flex-1 max-w-md">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari nama klien, nomor tiket, no. HP, atau perusahaan..."
                   class="w-full h-[42px] pl-10 {{ request('search') ? 'pr-10' : 'pr-4' }} glass-input rounded-lg text-sm font-medium text-black placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-deep">
            <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            @if(request('search'))
                <a href="{{ $buildCleanUrl(['search' => null]) }}"
                   class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 transition cursor-pointer"
                   title="Hapus pencarian">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </a>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <select name="form_type" onchange="this.form.submit()"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Jenis Formulir</option>
                @foreach($formTypeOptions as $ftKey => $ftLabel)
                    <option value="{{ $ftKey }}" {{ request('form_type') === $ftKey ? 'selected' : '' }}>{{ $ftLabel }}</option>
                @endforeach
            </select>

            <select name="followup_status" onchange="this.form.submit()"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Status Tindak Lanjut</option>
                @foreach($followupStatuses as $stKey => $stLabel)
                    <option value="{{ $stKey }}" {{ request('followup_status') === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                @endforeach
            </select>

            @if(request()->hasAny(['search', 'form_type', 'followup_status', 'sort']))
                <a href="{{ route('incoming-forms.index') }}"
                   class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap">
                    Reset Filter
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel 1-Head (Ungu -> Putih), Pure Text, 3-Mode Sorting --}}
    <div class="glass-card rounded-2xl overflow-hidden">
        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-xs font-medium">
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
                                <span>Status Tindak Lanjut</span>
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
                        @endphp
                        <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer"
                            @click="openDetail({{ $form->id }})">
                            <td class="px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">
                                {{ ($forms->currentPage() - 1) * $forms->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">
                                {{ $form->created_at ? $form->created_at->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">
                                {{ $form->ticket_number }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-xs font-medium">
                                {{ $form->client_name ?: ($form->client?->name ?? '-') }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">
                                {{ $form->form_type_label }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">
                                {{ ucfirst((string) ($form->service_preference ?: 'Offline')) }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap"
                                x-text="payloads[{{ $form->id }}]?.followup_status_label || @js($form->followup_status_label)">
                                {{ $form->followup_status_label }}
                            </td>
                            <td class="px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">
                                {{ $rowMeta['email_summary'] ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400 text-xs font-medium bg-white">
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
    {{-- MODAL TINDAK LANJUT FORMULIR MASUK (STRICT: TANPA BACKDROP CLOSE/WHITE) --}}
    {{-- ======================================================================= --}}
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4"
         role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl w-full max-w-3xl max-h-[calc(92vh/0.765)] flex flex-col shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden">
            {{-- Header Modal (bg-purple-deep/95 text-white) --}}
            <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between gap-4 shrink-0">
                <div class="min-w-0">
                    <h3 class="text-base sm:text-lg font-bold text-white truncate" x-text="selected ? selected.form_type_label : 'Detail Formulir Masuk'"></h3>
                    <p class="text-xs text-purple-100 font-medium mt-0.5" x-text="selected ? ('No. Tiket: ' + selected.ticket_number + ' · Masuk ' + selected.submitted_at_full) : ''"></p>
                </div>
                <button type="button"
                        @click="attemptCloseModal()"
                        class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer shrink-0 text-lg leading-none"
                        title="Tutup">
                    &times;
                </button>
            </div>

            {{-- Body Modal --}}
            <div class="p-6 overflow-y-auto custom-scrollbar space-y-5 flex-1">
                {{-- Ringkasan Data Pendaftar (Mode View Abu-Abu Netral) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Pendaftar</span>
                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selected?.client_name || '-'"></div>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-500 mb-1 block">No. HP / WhatsApp</span>
                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selected?.client_phone || '-'"></div>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-500 mb-1 block">Email Pendaftar</span>
                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all" x-text="selected?.client_email || '-'"></div>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-500 mb-1 block">Preferensi Layanan</span>
                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selected?.service_preference || '-'"></div>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-500 mb-1 block">Perusahaan / Instansi</span>
                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black" x-text="selected?.company_name || '-'"></div>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-500 mb-1 block">Terakhir Ditindaklanjuti</span>
                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                             x-text="selected && selected.followed_up_by_name !== '-' ? (selected.followed_up_by_name + ' (' + selected.followed_up_at_full + ')') : 'Belum ada catatan'"></div>
                    </div>
                </div>

                {{-- Aksi Cepat Koordinasi & Layanan --}}
                <div class="pt-2 border-t border-slate-100 space-y-2">
                    <span class="text-xs font-medium text-slate-500 block">Aksi Cepat Koordinasi &amp; Layanan</span>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <template x-if="selected?.client_whatsapp_url">
                            <a :href="selected.client_whatsapp_url" target="_blank" rel="noopener noreferrer"
                               class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5">
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326z"/></svg>
                                <span>Hubungi Klien (WA)</span>
                            </a>
                        </template>

                        <template x-if="selected?.team_coordination_whatsapp_url">
                            <a :href="selected.team_coordination_whatsapp_url" target="_blank" rel="noopener noreferrer"
                               class="px-3.5 py-2 rounded-lg bg-white border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5">
                                <span>Koordinasi Tim (WA)</span>
                            </a>
                        </template>

                        <template x-if="selected?.booking_url">
                            <a :href="selected.booking_url"
                               class="px-3.5 py-2 rounded-lg bg-white border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5">
                                <span x-text="selected.booking_label"></span>
                            </a>
                        </template>

                        <template x-if="selected?.client_url">
                            <a :href="selected.client_url"
                               class="px-3.5 py-2 rounded-lg bg-white border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5">
                                <span>Buka Profil Klien</span>
                            </a>
                        </template>

                        <template x-if="selected?.pdf_url">
                            <a :href="selected.pdf_url" target="_blank" rel="noopener noreferrer"
                               class="px-3.5 py-2 rounded-lg bg-white border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-semibold shadow-xs transition inline-flex items-center gap-1.5">
                                <span>Cetak / PDF Dossier</span>
                            </a>
                        </template>
                    </div>
                </div>

                {{-- Form Pembaruan Status Tindak Lanjut (Mode Edit Putih Border Ungu) --}}
                <form id="incoming-form-followup-update"
                      method="POST"
                      :action="selected ? selected.update_status_url : '#'"
                      class="pt-3 border-t border-slate-100 space-y-4">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 gap-4">
                        <div>
                            <label class="text-xs font-medium text-slate-500 mb-1 block">Status Tindak Lanjut</label>
                            <select name="followup_status" x-model="editStatus"
                                    class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs">
                                @foreach($followupStatuses as $stKey => $stLabel)
                                    <option value="{{ $stKey }}">{{ $stLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-slate-500 mb-1 block">Catatan Tindak Lanjut Tim (Opsional)</label>
                            <textarea name="admin_notes" rows="2" x-model="editNotes"
                                      placeholder="Misal: Sudah chat klien via WA, menunggu konfirmasi jadwal dari Psikolog Sasa..."
                                      class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black shadow-xs"></textarea>
                        </div>
                    </div>
                </form>

                {{-- Status Pengiriman Email Notifikasi Tim --}}
                <div class="pt-3 border-t border-slate-100 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-500">Status Pengiriman Email Notifikasi Tim</span>
                        <template x-if="selected?.has_failed_email && selected?.resend_email_url">
                            <form method="POST" :action="selected.resend_email_url">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-lg bg-white border border-[#D9C2F0] text-purple-deep hover:bg-purple-50 text-xs font-semibold shadow-xs transition cursor-pointer">
                                    Kirim Ulang Email
                                </button>
                            </form>
                        </template>
                    </div>

                    <div class="bg-slate-50 border border-slate-100 rounded-xl p-3.5 space-y-2">
                        <template x-if="!selected || !selected.email_logs || selected.email_logs.length === 0">
                            <p class="text-xs font-medium text-slate-500">Belum ada riwayat pengiriman email untuk formulir ini.</p>
                        </template>
                        <template x-for="(log, idx) in (selected?.email_logs || [])" :key="idx">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs pb-1.5 border-b border-slate-200/60 last:border-b-0 last:pb-0">
                                <span class="font-medium text-black" x-text="log.recipient_name + ' (' + log.recipient_email + ')'"></span>
                                <span class="font-medium text-slate-600"
                                      x-text="log.status_label + (log.emailed_at !== '-' ? ' · ' + log.emailed_at : '') + (log.error ? ' — ' + log.error : '')"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Footer Modal --}}
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                <button type="button"
                        @click="attemptCloseModal()"
                        class="px-4 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs sm:text-sm shadow-xs transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        form="incoming-form-followup-update"
                        class="px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs sm:text-sm shadow-xs transition inline-flex items-center gap-2 cursor-pointer">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Unsaved Changes (Strict: tanpa backdrop close & tanpa border putih) --}}
    <div x-show="unsavedModalOpen" x-cloak
         class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
         role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl w-full max-w-sm p-6 shadow-[0_30px_70px_rgba(74,35,128,0.2)] text-center relative">
            <button type="button" @click="unsavedModalOpen = false"
                    class="absolute top-4 right-4 text-slate-400 hover:text-purple-deep p-1 rounded-lg hover:bg-purple-50 transition cursor-pointer"
                    aria-label="Tutup">&times;</button>
            <h3 class="text-base font-bold text-purple-deep mb-2 mt-1">Perubahan Belum Disimpan</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-6">
                Perubahan status tindak lanjut atau catatan yang Anda ubah belum disimpan. Yakin ingin menutup tanpa menyimpan?
            </p>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" @click="unsavedModalOpen = false"
                        class="py-2.5 px-4 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs sm:text-sm shadow-xs transition cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="closeModalForce()"
                        class="py-2.5 px-4 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-xs sm:text-sm shadow-xs transition cursor-pointer">
                    Ya, Tinggalkan
                </button>
            </div>
        </div>
    </div>

</div>
@endsection
