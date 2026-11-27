@extends('layouts.dashboard')

@section('title', 'Layanan Konseling — UC PSC')
@section('page-title', 'Layanan Konseling')
@section('page-subtitle', 'Kelola jadwal sesi dan reservasi klien konseling')

@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $isAdminOrStaff = $isAdmin || auth()->user()->isStaff();

    $getNextCounselingSortUrl = function (string $column) use ($cSort, $cDir) {
        if ($cSort !== $column) {
            return request()->fullUrlWithQuery(['c_sort' => $column, 'c_dir' => 'asc']);
        }
        if ($cDir === 'asc') {
            return request()->fullUrlWithQuery(['c_sort' => $column, 'c_dir' => 'desc']);
        }
        return request()->fullUrlWithQuery(['c_sort' => null, 'c_dir' => null]);
    };

    $nowServerMs = (int) (now('Asia/Jakarta')->getTimestamp() * 1000);
    $overtimeToleranceMinutes = 30;
    $waitingStatuses = ['data_masuk', 'waiting_list', 'menunggu_konfirmasi'];

    $preparedRows = $counselingBookings->map(function ($booking) use ($statusLabels, $waitingStatuses, $overtimeToleranceMinutes, $nowServerMs) {
        $jamRange = null;
        if ($booking->session_start && $booking->session_end) {
            $jamRange = substr($booking->session_start, 0, 5) . '–' . substr($booking->session_end, 0, 5);
        } elseif ($booking->session_start) {
            $jamRange = substr($booking->session_start, 0, 5);
        }

        $jadwalText = $booking->tanggal_dijadwalkan
            ? ($booking->tanggal_dijadwalkan->format('d/m/Y') . ($jamRange ? ' ' . $jamRange : ''))
            : '-';

        $startTs = null;
        $toleranceEndTs = null;
        if ($booking->tanggal_dijadwalkan) {
            $dateStr = $booking->tanggal_dijadwalkan->format('Y-m-d');
            $startTimeStr = $booking->session_start ? substr((string) $booking->session_start, 0, 5) : '00:00';
            $startCarbon = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$startTimeStr}", 'Asia/Jakarta');
            $startTs = (int) ($startCarbon->getTimestamp() * 1000);

            if ($booking->session_end) {
                $endTimeStr = substr((string) $booking->session_end, 0, 5);
                $endCarbon = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$endTimeStr}", 'Asia/Jakarta');
                if ($endCarbon->lessThan($startCarbon)) {
                    $endCarbon->addDay();
                }
            } else {
                $endCarbon = $startCarbon->copy()->addMinutes(60);
            }
            $toleranceEndTs = (int) ($endCarbon->copy()->addMinutes($overtimeToleranceMinutes)->getTimestamp() * 1000);
        }

        $rawPackage = trim((string) ($booking->service_package_name ?: ($booking->client?->counseling_type ?? '')));
        $rawLower = strtolower($rawPackage);
        $modeKey = str_contains($rawLower, 'online')
            ? 'online'
            : (str_contains($rawLower, 'offline') ? 'offline' : '');

        if ($booking->service_package_name) {
            $paketText = $booking->service_package_name;
        } elseif ($rawPackage !== '' && !in_array($rawLower, ['offline', 'online'], true)) {
            $method = str_contains($rawLower, 'online') ? 'Online' : 'Offline';
            $cleanCat = trim(preg_replace('/\s+/', ' ', str_ireplace(['Konseling', 'Offline', 'Online', 'WNI', 'WNA', '-'], ' ', $rawPackage)));
            $paketText = trim($method . ' · ' . ($cleanCat ?: 'Reguler Umum'), ' ·');
        } elseif ($modeKey !== '') {
            $paketText = ucfirst($modeKey);
        } else {
            $paketText = '-';
        }

        $statusKey = (string) ($booking->status ?: 'data_masuk');
        $statusLabel = $statusLabels[$statusKey] ?? ucfirst(str_replace('_', ' ', $statusKey));

        $scheme = $booking->billing_scheme ?: 'v';
        $isBasePaid = in_array($booking->payment_workflow_status, ['lunas', 'lunas_overtime'], true);
        $isOtUnpaid = (bool) $booking->is_overtime && $booking->overtime_payment_status !== 'lunas';

        if ($statusKey === 'batal') {
            $paymentLabel = 'Dibatalkan';
            $isUnpaidDirect = false;
        } elseif ($scheme === '-') {
            $paymentLabel = 'Gratis';
            $isUnpaidDirect = false;
        } elseif ($scheme === 'I') {
            $paymentLabel = 'Rekap Internal (I)';
            $isUnpaidDirect = false;
        } elseif ($scheme === 'R') {
            $paymentLabel = 'Rekap Perusahaan (R)';
            $isUnpaidDirect = false;
        } elseif ($isOtUnpaid) {
            $paymentLabel = 'Overtime Belum Lunas';
            $isUnpaidDirect = true;
        } elseif ($isBasePaid) {
            $paymentLabel = 'Lunas';
            $isUnpaidDirect = false;
        } elseif ($booking->payment_workflow_status === 'menunggu_bayar') {
            $paymentLabel = 'Menunggu Pembayaran';
            $isUnpaidDirect = true;
        } elseif ($booking->payment_workflow_status === 'draft_ke_finance') {
            $paymentLabel = 'Diajukan ke Finance';
            $isUnpaidDirect = true;
        } else {
            $paymentLabel = 'Belum Bayar';
            $isUnpaidDirect = true;
        }

        $hasSchedulePairing = !empty($booking->tanggal_dijadwalkan) && !empty($booking->counselor_id);
        $isWaitingBooking = !$hasSchedulePairing || in_array($statusKey, $waitingStatuses, true);

        if ($statusKey === 'batal') {
            $initialStage = 'batal';
        } elseif ($isWaitingBooking) {
            $initialStage = 'menunggu_jadwal';
        } else {
            $started = $startTs !== null && $nowServerMs >= $startTs;
            $passedTolerance = $toleranceEndTs !== null && $nowServerMs > $toleranceEndTs;
            if (($statusKey === 'selesai' || $passedTolerance) && !$isUnpaidDirect) {
                $initialStage = 'selesai';
            } elseif ($started || in_array($statusKey, ['selesai', 'perlu_bayar_overtime', 'perlu_sesi_lanjutan'], true)) {
                $initialStage = 'sedang_berjalan';
            } else {
                $initialStage = 'terbooking';
            }
        }

        $counselorName = $booking->counselor ? $booking->counselor->name : '-';
        $searchHaystack = mb_strtolower(implode(' ', [
            $booking->id,
            $booking->display_client_name,
            $counselorName,
            $paketText,
            $statusLabel,
            $paymentLabel,
            $jadwalText,
        ]));

        return [
            'booking' => $booking,
            'url' => route('bookings.show', $booking),
            'jadwal_text' => $jadwalText,
            'client_name' => $booking->display_client_name,
            'counselor_id' => $booking->counselor_id ? (string) $booking->counselor_id : '',
            'counselor_name' => $counselorName,
            'paket_text' => $paketText,
            'mode_key' => $modeKey,
            'status_key' => $statusKey,
            'status_label' => $statusLabel,
            'payment_label' => $paymentLabel,
            'is_waiting' => $isWaitingBooking,
            'is_unpaid' => $isUnpaidDirect,
            'start_ts' => $startTs,
            'tolerance_end_ts' => $toleranceEndTs,
            'initial_stage' => $initialStage,
            'haystack' => $searchHaystack,
        ];
    });

    $preparedUnbookedForms = $unbookedCounselingForms->map(function ($uf) {
        $prefRaw = trim((string) ($uf->service_preference ?? ''));
        $prefLower = strtolower($prefRaw);
        $modeKey = str_contains($prefLower, 'online')
            ? 'online'
            : (str_contains($prefLower, 'offline') ? 'offline' : '');
        $prefLabel = $prefRaw !== '' ? $prefRaw : '-';
        $createdText = $uf->created_at ? $uf->created_at->format('d/m/Y H:i') : '-';

        $haystack = mb_strtolower(implode(' ', [
            $uf->client_name,
            $uf->form_type_label,
            $prefLabel,
            $uf->ticket_number,
            $createdText,
        ]));

        return [
            'id' => $uf->id,
            'client_id' => (int) $uf->client_id,
            'client_name' => $uf->client_name,
            'form_type_label' => $uf->form_type_label,
            'pref_label' => $prefLabel,
            'mode_key' => $modeKey,
            'created_text' => $createdText,
            'created_ts' => $uf->created_at ? (int) $uf->created_at->getTimestamp() : 0,
            'staff_url' => route('incoming-forms.index', ['search' => $uf->ticket_number, 'open' => $uf->id]),
            'haystack' => $haystack,
        ];
    })->values();

    $initialStageCounts = [
        'belum_dibooking' => $preparedUnbookedForms->count(),
        'menunggu_jadwal' => $preparedRows->where('initial_stage', 'menunggu_jadwal')->count(),
        'terbooking' => $preparedRows->where('initial_stage', 'terbooking')->count(),
        'sedang_berjalan' => $preparedRows->where('initial_stage', 'sedang_berjalan')->count(),
        'selesai' => $preparedRows->where('initial_stage', 'selesai')->count(),
        'belum_bayar' => $preparedRows->where('is_unpaid', true)->count(),
    ];

    $alpineRowsMeta = $preparedRows->map(fn ($r) => [
        'h' => $r['haystack'],
        's' => $r['status_key'],
        'w' => $r['is_waiting'],
        'u' => $r['is_unpaid'],
        'st' => $r['start_ts'],
        'te' => $r['tolerance_end_ts'],
        'c' => $r['counselor_id'],
        'md' => $r['mode_key'],
    ])->values();

    $alpineUnbookedMeta = $preparedUnbookedForms->map(fn ($r) => [
        'h' => $r['haystack'],
        'md' => $r['mode_key'],
    ])->values();

    $kpiColClass = $isAdmin
        ? 'grid-cols-2 md:grid-cols-3 xl:grid-cols-6'
        : ($isAdminOrStaff ? 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5' : 'grid-cols-2 sm:grid-cols-4');

    $sortableColumns = [
        'tanggal' => 'Jadwal Sesi',
        'klien' => 'Nama Klien',
        'psikolog' => 'Psikolog',
        'tipe' => 'Paket / Mode',
        'status' => 'Status Sesi',
    ];
    if ($isAdmin) {
        $sortableColumns['pembayaran'] = 'Status Pembayaran';
    }

    $bookingStageSections = [
        ['key' => 'menunggu_jadwal', 'title' => 'Menunggu Jadwal', 'empty' => 'Belum ada sesi konseling yang menunggu penjadwalan.'],
        ['key' => 'terbooking', 'title' => 'Terbooking', 'empty' => 'Belum ada sesi konseling terbooking yang menunggu waktu pelaksanaan.'],
        ['key' => 'sedang_berjalan', 'title' => 'Layanan Sedang Berjalan', 'empty' => 'Tidak ada sesi konseling yang sedang berjalan saat ini.'],
        ['key' => 'selesai', 'title' => 'Konseling Selesai', 'empty' => 'Belum ada sesi konseling yang berstatus selesai & lunas.'],
    ];
    if ($isAdmin) {
        $bookingStageSections[] = ['key' => 'belum_bayar', 'title' => 'Belum Bayar', 'empty' => 'Seluruh tagihan layanan konseling reguler dan overtime telah lunas.'];
    }
    $stageFilterOptions = [];
    if ($isAdminOrStaff) {
        $stageFilterOptions[] = ['key' => 'belum_dibooking', 'label' => 'Formulir Belum Dibooking'];
    }
    $stageFilterOptions[] = ['key' => 'menunggu_jadwal', 'label' => 'Menunggu Jadwal'];
    $stageFilterOptions[] = ['key' => 'terbooking', 'label' => 'Terbooking'];
    $stageFilterOptions[] = ['key' => 'sedang_berjalan', 'label' => 'Layanan Sedang Berjalan'];
    $stageFilterOptions[] = ['key' => 'selesai', 'label' => 'Konseling Selesai'];
    if ($isAdmin) {
        $stageFilterOptions[] = ['key' => 'belum_bayar', 'label' => 'Belum Bayar'];
    }
    $availableStageKeys = array_column($stageFilterOptions, 'key');
    $initialSelectedStages = array_values(array_intersect((array) request('stages', []), $availableStageKeys));
@endphp

<div class="space-y-4 pb-8"
     x-data="{
         search: @js((string) request('search', '')),
         selectedStages: @js($initialSelectedStages),
         stageMenuOpen: false,
         stageOptions: @js($stageFilterOptions),
         counselorFilter: @js((string) request('counselor', '')),
         modeFilter: @js((string) request('mode', '')),
         canSeeUnbooked: {{ $isAdminOrStaff ? 'true' : 'false' }},
         canSeeBilling: {{ $isAdmin ? 'true' : 'false' }},
         nowMs: Date.now(),
         rowsMeta: @js($alpineRowsMeta),
         unbookedMeta: @js($alpineUnbookedMeta),
         unbookedRows: @js($preparedUnbookedForms),
         unbookedSortCol: null,
         unbookedSortDir: 'asc',
         init() {
             setInterval(() => { this.nowMs = Date.now(); }, 30000);
         },
         toggleUnbookedSort(col) {
             if (this.unbookedSortCol !== col) {
                 this.unbookedSortCol = col;
                 this.unbookedSortDir = 'asc';
             } else if (this.unbookedSortDir === 'asc') {
                 this.unbookedSortDir = 'desc';
             } else {
                 this.unbookedSortCol = null;
                 this.unbookedSortDir = 'asc';
             }
         },
         sortedFilteredUnbooked() {
             const list = this.unbookedRows.filter(r => this.matchesUnbooked(r.haystack, r.mode_key));
             if (!this.unbookedSortCol) return list;
             const col = this.unbookedSortCol;
             const dir = this.unbookedSortDir === 'asc' ? 1 : -1;
             return [...list].sort((a, b) => {
                 if (col === 'created_ts') {
                     return ((a.created_ts || 0) - (b.created_ts || 0)) * dir;
                 }
                 const av = String(a[col] ?? '').trim();
                 const bv = String(b[col] ?? '').trim();
                 const aEmpty = av === '' || av === '-';
                 const bEmpty = bv === '' || bv === '-';
                 if (aEmpty !== bEmpty) return aEmpty ? 1 : -1;
                 return av.localeCompare(bv, 'id', { sensitivity: 'base' }) * dir;
             });
         },
         toggleStageFilter(key) {
             if (this.selectedStages.includes(key)) {
                 this.selectedStages = this.selectedStages.filter(k => k !== key);
             } else {
                 this.selectedStages = [...this.selectedStages, key];
             }
         },
         selectAllStages() {
             this.selectedStages = this.stageOptions.map(o => o.key);
         },
         stageFilterLabel() {
             if (this.selectedStages.length === 0) return 'Semua Status';
             if (this.selectedStages.length === 1) {
                 const found = this.stageOptions.find(o => o.key === this.selectedStages[0]);
                 return found ? found.label : '1 Status Dipilih';
             }
             return `${this.selectedStages.length} Status Dipilih`;
         },
         allSectionKeys() {
             return this.stageOptions.map(o => o.key);
         },
         hasContentFilters() {
             return this.search.trim() !== '' || this.counselorFilter !== '' || this.modeFilter !== '';
         },
         visibleSectionKeys() {
             const all = this.allSectionKeys();
             const scoped = this.selectedStages.length > 0
                 ? all.filter(k => this.selectedStages.includes(k))
                 : all;
             if (!this.hasContentFilters()) {
                 return scoped;
             }
             const eligible = scoped.filter(k => {
                 if (k === 'belum_dibooking' && this.counselorFilter !== '') return false;
                 return true;
             });
             const matched = eligible.filter(k => this.filteredSectionCount(k) > 0);
             if (matched.length > 0) return matched;
             return [];
         },
         isSectionVisible(key) {
             return this.visibleSectionKeys().includes(key);
         },
         showGlobalEmptyCard() {
             return this.hasActiveFilters() && this.visibleSectionKeys().length === 0;
         },
         evaluateStage(r) {
             if (r.s === 'batal') return 'batal';
             if (r.w) return 'menunggu_jadwal';
             const started = r.st !== null && this.nowMs >= r.st;
             const passedTolerance = r.te !== null && this.nowMs > r.te;
             if ((r.s === 'selesai' || passedTolerance) && !r.u) {
                 return 'selesai';
             }
             if (started || r.s === 'selesai' || r.s === 'perlu_bayar_overtime' || r.s === 'perlu_sesi_lanjutan') {
                 return 'sedang_berjalan';
             }
             return 'terbooking';
         },
         matchesGlobalBookingFilter(r) {
             const q = this.search.trim().toLowerCase();
             if (q && !r.h.includes(q)) return false;
             if (this.counselorFilter && r.c !== this.counselorFilter) return false;
             if (this.modeFilter && r.md !== this.modeFilter) return false;
             return true;
         },
         matchesSectionRow(sectionKey, idx) {
             const r = this.rowsMeta[idx];
             if (!r || !this.matchesGlobalBookingFilter(r)) return false;
             if (sectionKey === 'belum_bayar') return r.u;
             return this.evaluateStage(r) === sectionKey;
         },
         matchesUnbooked(haystack, modeKey) {
             const q = this.search.trim().toLowerCase();
             if (q && !haystack.includes(q)) return false;
             if (this.modeFilter && modeKey !== this.modeFilter) return false;
             return true;
         },
         stageCount(stage) {
             if (stage === 'belum_dibooking') return this.unbookedMeta.length;
             if (stage === 'belum_bayar') return this.rowsMeta.filter(r => r.u).length;
             return this.rowsMeta.filter(r => this.evaluateStage(r) === stage).length;
         },
         filteredSectionCount(sectionKey) {
             if (sectionKey === 'belum_dibooking') {
                 return this.unbookedMeta.filter(r => this.matchesUnbooked(r.h, r.md)).length;
             }
             let count = 0;
             for (let i = 0; i < this.rowsMeta.length; i++) {
                 if (this.matchesSectionRow(sectionKey, i)) count++;
             }
             return count;
         },
         rowNumberInSection(sectionKey, idx) {
             let num = 0;
             for (let i = 0; i <= idx; i++) {
                 if (this.matchesSectionRow(sectionKey, i)) num++;
             }
             return num || 1;
         },
         unbookedRowNumber(idx) {
             let num = 0;
             for (let i = 0; i <= idx; i++) {
                 const r = this.unbookedMeta[i];
                 if (r && this.matchesUnbooked(r.h, r.md)) num++;
             }
             return num || 1;
         },
         hasActiveFilters() {
             return this.search.trim() !== '' || this.selectedStages.length > 0 || this.counselorFilter !== '' || this.modeFilter !== '';
         },
         resetFilters() {
             this.search = '';
             this.selectedStages = [];
             this.stageMenuOpen = false;
             this.counselorFilter = '';
             this.modeFilter = '';
             this.unbookedSortCol = null;
             this.unbookedSortDir = 'asc';
         }
     }">

    {{-- 1. 6 KPI CARDS (Display Ringkasan Hulu -> Hilir, View-Only dengan Hover Tooltip — Sinkron Dashboard) --}}
    <div class="grid {{ $kpiColClass }} gap-3 shrink-0">
        @if($isAdminOrStaff)
        {{-- KPI 1: Warm Ochre (#D4942A) = Belum Dibooking --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#D4942A] border border-[#B47A1D]/30 text-white rounded-2xl p-4 shadow-xs flex items-center justify-between gap-2.5 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Belum Dibooking</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('belum_dibooking')">{{ $initialStageCounts['belum_dibooking'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Formulir Belum Dibooking</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Seluruh formulir konseling yang sudah diisi klien namun belum dibuatkan jadwal booking oleh Admin.</p>
            </div>
        </div>
        @endif

        {{-- KPI 2: Burnt Terracotta (#D46B34) = Menunggu Jadwal --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#D46B34] border border-[#AE5323]/30 text-white rounded-2xl p-4 shadow-xs flex items-center justify-between gap-2.5 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Menunggu Jadwal</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('menunggu_jadwal')">{{ $initialStageCounts['menunggu_jadwal'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute {{ $isAdminOrStaff ? 'left-1/2 -translate-x-1/2' : 'left-0' }} top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 {{ $isAdminOrStaff ? 'left-1/2 -translate-x-1/2' : 'left-6' }} w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Menunggu Jadwal</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Booking konseling yang masih dalam proses penentuan jadwal, waiting list, konfirmasi, atau belum dipasangkan dengan psikolog.</p>
            </div>
        </div>

        {{-- KPI 3: Slate Steel (#566A82) = Terbooking --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#566A82] border border-[#3E4F63]/30 text-white rounded-2xl p-4 shadow-xs flex items-center justify-between gap-2.5 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Terbooking</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('terbooking')">{{ $initialStageCounts['terbooking'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Terbooking</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Jadwal tanggal/jam serta pairing psikolog sudah ditetapkan, menunggu waktu pelaksanaan sesi tiba.</p>
            </div>
        </div>

        {{-- KPI 4: Cerulean Steel (#3A82B8) = Sedang Berjalan --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#3A82B8] border border-[#296390]/30 text-white rounded-2xl p-4 shadow-xs flex items-center justify-between gap-2.5 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Sedang Berjalan</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('sedang_berjalan')">{{ $initialStageCounts['sedang_berjalan'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Layanan Sedang Berjalan</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Waktu device sudah memasuki jadwal konseling (termasuk masa toleransi overtime 30 menit, atau masih menunggu pelunasan konseling/overtime).</p>
            </div>
        </div>

        {{-- KPI 5: Muted Emerald (#2E8B6E) = Selesai --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#2E8B6E] border border-[#1F6A53]/30 text-white rounded-2xl p-4 shadow-xs flex items-center justify-between gap-2.5 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Selesai</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('selesai')">{{ $initialStageCounts['selesai'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute {{ $isAdmin ? 'left-1/2 -translate-x-1/2' : 'right-0' }} top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 {{ $isAdmin ? 'left-1/2 -translate-x-1/2' : 'right-6' }} w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Konseling Selesai</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Sesi konseling telah melewati batas toleransi 30 menit (atau ditandai selesai) dan seluruh biaya konseling maupun overtime sudah lunas.</p>
            </div>
        </div>

        @if($isAdmin)
        {{-- KPI 6 (Admin): Muted Crimson (#C44952) = Belum Bayar --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#C44952] border border-[#9E353D]/30 text-white rounded-2xl p-4 shadow-xs flex items-center justify-between gap-2.5 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Belum Bayar</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('belum_bayar')">{{ $initialStageCounts['belum_bayar'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute right-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 right-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Belum Bayar</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Seluruh tagihan layanan konseling reguler maupun biaya overtime yang masih menunggu pelunasan klien.</p>
            </div>
        </div>
        @endif
    </div>

    {{-- Banner Pending Biography Form (jika ada & Admin) --}}
    @if(!empty($pendingBiographyCount) && $pendingBiographyCount > 0)
    <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <p class="text-xs font-medium text-black">
            Terdapat {{ $pendingBiographyCount }} booking masuk dari Biography Form (English) yang belum diklasifikasikan ke Layanan Konseling atau Psikotes.
        </p>
        <a href="{{ route('bookings.index', ['kategori' => 'pending']) }}" class="text-xs font-semibold text-purple-deep hover:underline whitespace-nowrap">
            Tentukan Layanan &rarr;
        </a>
    </div>
    @endif

    {{-- 2. TOOLBAR PENCARIAN, FILTER & TOMBOL TAMBAH (Tinggi Seragam 42px) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
            <div class="relative w-full sm:w-96">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="text"
                       x-model="search"
                       placeholder="Cari klien, psikolog, paket, atau ID..."
                       class="w-full h-[42px] pl-10 pr-8 glass-input rounded-lg text-sm font-medium text-black placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-deep">
                <button type="button" x-show="search.trim() !== ''" x-cloak @click="search = ''"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 transition cursor-pointer" title="Hapus pencarian">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            {{-- Multi-Select Checkbox Filter Status / Tabel --}}
            <div class="relative" @click.outside="stageMenuOpen = false" @keydown.escape.window="stageMenuOpen = false">
                <button type="button"
                        @click="stageMenuOpen = !stageMenuOpen"
                        :aria-expanded="stageMenuOpen.toString()"
                        aria-haspopup="listbox"
                        class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer inline-flex items-center justify-between gap-2.5 min-w-[168px]">
                    <span class="truncate" x-text="stageFilterLabel()">Semua Status</span>
                    <svg class="w-4 h-4 text-slate-500 shrink-0 transition-transform duration-150" :class="stageMenuOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>

                <div x-show="stageMenuOpen" x-cloak
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute left-0 top-full mt-1.5 min-w-[290px] w-max bg-white rounded-xl border border-[#EDE1FA] shadow-lg z-40 overflow-hidden">
                    <div class="p-1.5 space-y-0.5 max-h-80 overflow-y-auto custom-scrollbar">
                        <template x-for="opt in stageOptions" :key="opt.key">
                            <label class="flex items-center justify-between gap-4 px-3 py-2 rounded-lg hover:bg-purple-50/70 transition cursor-pointer select-none">
                                <span class="flex items-center gap-2.5">
                                    <input type="checkbox"
                                           :checked="selectedStages.includes(opt.key)"
                                           @change="toggleStageFilter(opt.key)"
                                           class="w-4 h-4 rounded border-[#D9C2F0] accent-purple-deep cursor-pointer shrink-0">
                                    <span class="text-sm font-medium text-black whitespace-nowrap" x-text="opt.label"></span>
                                </span>
                                <span class="text-xs font-medium text-slate-400 shrink-0" x-text="stageCount(opt.key)"></span>
                            </label>
                        </template>
                    </div>
                    <div class="px-3 py-2 bg-slate-50/80 border-t border-[#F3EAFB] flex items-center justify-between gap-2 text-xs font-medium">
                        <button type="button" @click="selectAllStages()"
                                class="text-purple-deep hover:underline cursor-pointer">
                            Pilih Semua
                        </button>
                        <button type="button" x-show="selectedStages.length > 0" @click="selectedStages = []"
                                class="text-slate-500 hover:text-purple-deep cursor-pointer">
                            Hapus Pilihan
                        </button>
                    </div>
                </div>
            </div>

            @if($isAdminOrStaff && !empty($counselorFilterOptions))
            <select x-model="counselorFilter" aria-label="Filter Psikolog"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Psikolog</option>
                @foreach($counselorFilterOptions as $cid => $cname)
                    <option value="{{ $cid }}">{{ $cname }}</option>
                @endforeach
            </select>
            @endif

            <select x-model="modeFilter" aria-label="Filter Mode Layanan"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Mode</option>
                <option value="online">Online</option>
                <option value="offline">Offline</option>
            </select>

            <button type="button" x-show="hasActiveFilters()" x-cloak @click="resetFilters()"
                    class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                Reset
            </button>
        </div>
    </div>

    {{-- 3. TABEL TERPISAH PER TAHAP (Pola 2-Head: Ungu -> Abu-abu -> Putih, Default Maks. 5 / Filter Maks. 10) --}}
    <div class="space-y-4">
        {{-- FALLBACK 0 HASIL FILTER LINTAS TABEL --}}
        <section x-show="showGlobalEmptyCard()" x-cloak
                 class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-white tracking-tight">Hasil Filter Layanan Konseling</h2>
                <span class="text-xs font-medium text-white/90 whitespace-nowrap">0 Data</span>
            </div>
            <div class="px-6 py-10 text-center bg-white">
                <p class="text-xs font-medium text-slate-400">
                    Tidak ada data layanan konseling yang sesuai dengan filter atau pencarian saat ini.
                </p>
            </div>
        </section>

        {{-- SEKSI 1: FORMULIR BELUM DIBOOKING (ADMIN & STAF) --}}
        @if($isAdminOrStaff)
        <section id="konseling-sec-belum_dibooking"
                 x-show="isSectionVisible('belum_dibooking')"
                 class="scroll-mt-24 bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-white tracking-tight">Formulir Belum Dibooking</h2>
                <span class="text-xs font-medium text-white/90 whitespace-nowrap" x-text="filteredSectionCount('belum_dibooking') + ' Formulir'">{{ $initialStageCounts['belum_dibooking'] }} Formulir</span>
            </div>

            <div :class="hasActiveFilters() ? 'max-h-[560px]' : 'max-h-[315px]'"
                 class="overflow-auto custom-scrollbar bg-white">
                <table class="w-full text-[13px] font-medium">
                    <thead class="sticky top-0 z-10 bg-slate-100">
                        <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                            <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                            @foreach([
                                'client_name' => 'Nama Klien',
                                'form_type_label' => 'Jenis Formulir',
                                'pref_label' => 'Media Konseling',
                                'created_ts' => 'Waktu Masuk',
                            ] as $ufColKey => $ufColLabel)
                            <th class="px-4 py-3 text-left whitespace-nowrap">
                                <button type="button"
                                        @click="toggleUnbookedSort('{{ $ufColKey }}')"
                                        :class="unbookedSortCol === '{{ $ufColKey }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                    <span>{{ $ufColLabel }}</span>
                                    <span :class="unbookedSortCol === '{{ $ufColKey }}' ? 'text-purple-deep' : 'text-slate-400'"
                                          x-text="unbookedSortCol === '{{ $ufColKey }}' ? (unbookedSortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                </button>
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB] bg-white">
                        @if($preparedUnbookedForms->isEmpty())
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs font-medium bg-white">
                                    Semua formulir pendaftaran Konseling sudah dibuatkan booking.
                                </td>
                            </tr>
                        @else
                            <template x-for="(uf, idx) in sortedFilteredUnbooked()" :key="uf.id">
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer"
                                    @if($isAdmin)
                                        @click="$dispatch('open-booking-modal', { client_id: uf.client_id, category: 'konseling' })"
                                    @else
                                        @click="window.location = uf.staff_url"
                                    @endif>
                                    <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="idx + 1"></td>
                                    <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.client_name"></td>
                                    <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.form_type_label"></td>
                                    <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.pref_label"></td>
                                    <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.created_text"></td>
                                </tr>
                            </template>
                            <tr x-show="filteredSectionCount('belum_dibooking') === 0" x-cloak>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs font-medium bg-white">
                                    Tidak ada formulir belum dibooking yang sesuai dengan filter atau pencarian.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>
        @endif

        {{-- SEKSI 2–6: TABEL BOOKING PER TAHAP LAYANAN KONSELING --}}
        @foreach($bookingStageSections as $sec)
        <section id="konseling-sec-{{ $sec['key'] }}"
                 x-show="isSectionVisible('{{ $sec['key'] }}')"
                 class="scroll-mt-24 bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-white tracking-tight">{{ $sec['title'] }}</h2>
                <span class="text-xs font-medium text-white/90 whitespace-nowrap" x-text="filteredSectionCount('{{ $sec['key'] }}') + ' Sesi'">{{ $initialStageCounts[$sec['key']] }} Sesi</span>
            </div>

            <div :class="hasActiveFilters() ? 'max-h-[560px]' : 'max-h-[315px]'"
                 class="overflow-auto custom-scrollbar bg-white">
                <table class="w-full text-[13px] font-medium">
                    <thead class="sticky top-0 z-10 bg-slate-100">
                        <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                            <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                            @foreach($sortableColumns as $colKey => $colLabel)
                            <th class="px-4 py-3 text-left whitespace-nowrap">
                                <a href="{{ $getNextCounselingSortUrl($colKey) }}"
                                   class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer {{ $cSort === $colKey ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold' }}">
                                    <span>{{ $colLabel }}</span>
                                    <span class="{{ $cSort === $colKey ? 'text-purple-deep' : 'text-slate-400' }}">
                                        @if($cSort === $colKey)
                                            {{ $cDir === 'asc' ? '↑' : '↓' }}
                                        @else
                                            ↕
                                        @endif
                                    </span>
                                </a>
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB] bg-white">
                        @foreach($preparedRows as $idx => $row)
                            <tr x-show="matchesSectionRow('{{ $sec['key'] }}', {{ $idx }})"
                                class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer"
                                onclick="window.location='{{ $row['url'] }}'">
                                <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="rowNumberInSection('{{ $sec['key'] }}', {{ $idx }})">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $row['jadwal_text'] }}</td>
                                <td class="px-4 py-3.5 text-black text-[13px] font-medium">{{ $row['client_name'] }}</td>
                                <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $row['counselor_name'] }}</td>
                                <td class="px-4 py-3.5 text-black text-[13px] font-medium">{{ $row['paket_text'] }}</td>
                                <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $row['status_label'] }}</td>
                                @if($isAdmin)
                                <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $row['payment_label'] }}</td>
                                @endif
                            </tr>
                        @endforeach
                        <tr x-show="filteredSectionCount('{{ $sec['key'] }}') === 0" x-cloak>
                            <td colspan="{{ $isAdmin ? 7 : 6 }}" class="px-4 py-8 text-center text-slate-400 text-xs font-medium bg-white">
                                {{ $sec['empty'] }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        @endforeach
    </div>
</div>
@endsection
