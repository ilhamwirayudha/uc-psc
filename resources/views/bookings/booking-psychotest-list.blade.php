@extends('layouts.dashboard')

@section('title', 'Layanan Psikotes — UC PSC')
@section('page-title', 'Layanan Psikotes')
@section('page-subtitle', 'Kelola jadwal asesmen, pelacakan per kandidat, dan progres tim psikotes')

@section('content')
@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $isAdminOrStaff = $isAdmin || $user->isStaff();
    $isPsikolog = $user->isPsikolog();
    $counselorId = (int) ($user->counselor_id ?? 0);

    $getNextPsychotestSortUrl = function (string $column) use ($pSort, $pDir) {
        if ($pSort !== $column) {
            return request()->fullUrlWithQuery(['p_sort' => $column, 'p_dir' => 'asc']);
        }
        if ($pDir === 'asc') {
            return request()->fullUrlWithQuery(['p_sort' => $column, 'p_dir' => 'desc']);
        }
        return request()->fullUrlWithQuery(['p_sort' => null, 'p_dir' => null]);
    };

    $hasActiveFilter = request()->filled('search') || !empty($billingFilter) || !empty($paymentFilter);
    $nowServerMs = (int) (now('Asia/Jakarta')->getTimestamp() * 1000);

    $preparedPsychotestRows = $psikotesBookings->map(function ($booking) use ($isPsikolog, $counselorId, $nowServerMs) {
        $psyUrl = route('psychotest-bookings.show', $booking);
        $clientDisplay = $booking->company?->name ?? $booking->client?->name ?? '-';
        $picDisplay = $booking->pic_name ?? $booking->client?->pic_name ?? '-';

        $dateText = '-';
        $startTs = null;
        if ($booking->tanggal_dijadwalkan) {
            $dateText = $booking->tanggal_dijadwalkan->format('d/m/Y');
            if (!empty($booking->session_start)) {
                $dateText .= ' ' . substr((string) $booking->session_start, 0, 5);
            }
            $dateStr = $booking->tanggal_dijadwalkan->format('Y-m-d');
            $startTimeStr = !empty($booking->session_start) ? substr((string) $booking->session_start, 0, 5) : '00:00';
            $startCarbon = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$startTimeStr}", 'Asia/Jakarta');
            $startTs = (int) ($startCarbon->getTimestamp() * 1000);
        }

        $activeCandidates = $booking->candidates->filter(fn ($c) => !$c->isAbsent());
        $totalCand = $booking->candidates->count();
        $doneCand = $booking->candidates->filter(fn ($c) => $c->isCompletedForDelivery())->count();
        $kilatOpenCount = $activeCandidates->filter(fn ($c) => (bool) $c->is_kilat && is_null($c->kilat_sent_at) && is_null($c->step_kirim_at))->count();
        $progressText = $totalCand > 0
            ? "{$doneCand}/{$totalCand} selesai" . ($kilatOpenCount > 0 ? " · {$kilatOpenCount} KILAT" : '')
            : ucfirst(str_replace('_', ' ', (string) $booking->status));

        // Deadline terdekat (Klien untuk Admin/Staf, SLA Draft HPP untuk Psikolog)
        $deadlineDate = null;
        if ($isPsikolog) {
            $deadlineDate = $activeCandidates
                ->filter(fn ($c) => (int) $c->assigned_psikolog_id === $counselorId && is_null($c->step_draft_hpp_at) && !is_null($c->psychologist_deadline_date))
                ->sortBy('psychologist_deadline_date')
                ->first()?->psychologist_deadline_date;
        } else {
            $deadlineDate = $activeCandidates
                ->filter(fn ($c) => !$c->isCompletedForDelivery() && !is_null($c->client_deadline_date))
                ->sortBy('client_deadline_date')
                ->first()?->client_deadline_date;
        }
        $deadlineText = $deadlineDate ? $deadlineDate->format('d/m/Y') : '-';

        $scheme = $booking->billing_scheme ?: 'v';
        $schemeLabel = match ($scheme) {
            'I' => 'Internal (I)',
            'R' => 'Rekap (R)',
            '-' => 'Gratis (-)',
            default => 'Reguler (v)',
        };

        $paymentLabel = match (true) {
            $scheme === '-' => 'Gratis',
            $booking->isPaid() => 'Lunas',
            in_array($scheme, ['I', 'R'], true) => 'Rekap Bulanan',
            default => 'Belum Lunas',
        };

        $statusKey = (string) ($booking->status ?: 'data_masuk');
        $isCancelled = $statusKey === 'batal';
        $isDelivered = !$isCancelled && (
            $statusKey === 'selesai'
            || ($activeCandidates->isNotEmpty() && $activeCandidates->every(fn ($c) => $c->isCompletedForDelivery()))
        );

        $hasDate = !empty($booking->tanggal_dijadwalkan);
        $hasPsikolog = !empty($booking->counselor_id)
            || $booking->assignees->contains(fn ($a) => $a->role_type === 'psikolog' && (!empty($a->counselor_id) || !empty($a->user_id)))
            || $booking->candidates->contains(fn ($c) => !empty($c->assigned_psikolog_id));
        $hasStaff = !empty($booking->staff_penguji_id)
            || !empty($booking->staff_koreksi_id)
            || !empty($booking->staff_pelapor_id)
            || $booking->assignees->contains(fn ($a) => in_array($a->role_type, ['tester', 'skorer_manual', 'skorer_software', 'editor'], true) && !empty($a->user_id));

        $hasFullPairing = $hasDate && ($booking->isSpecialNonIndustri() ? $hasStaff : $hasPsikolog);
        $isUnpaidDirect = !$isCancelled && !in_array($scheme, ['I', 'R', '-'], true) && !$booking->isPaid();

        if ($isCancelled) {
            $initialStage = 'batal';
        } elseif ($isDelivered) {
            $initialStage = 'terkirim';
        } elseif (!$hasFullPairing) {
            $initialStage = 'menunggu_jadwal';
        } elseif ($startTs !== null && $nowServerMs >= $startTs) {
            $initialStage = 'sedang_berjalan';
        } else {
            $initialStage = 'terbooking';
        }

        return [
            'id' => $booking->id,
            'url' => $psyUrl,
            'date' => $dateText,
            'client' => $clientDisplay,
            'pic' => $picDisplay,
            'package' => $booking->service_package_name ?: '-',
            'psychologist' => $booking->formatPsychologistQuotaSummary(),
            'progress' => $progressText,
            'deadline' => $deadlineText,
            'scheme' => $schemeLabel,
            'payment' => $paymentLabel,
            'is_cancelled' => $isCancelled,
            'is_delivered' => $isDelivered,
            'has_full_pairing' => $hasFullPairing,
            'is_unpaid' => $isUnpaidDirect,
            'start_ts' => $startTs,
            'initial_stage' => $initialStage,
        ];
    });

    $preparedUnbookedForms = $unbookedForms->map(function ($uf) use ($isAdmin) {
        $ufCompany = trim((string) ($uf->company_name ?: ($uf->client?->getRawOriginal('company_name') ?? '')));
        return [
            'id' => $uf->id,
            'client_name' => $uf->client_name,
            'company' => $ufCompany !== '' ? $ufCompany : '-',
            'form_type_label' => $uf->form_type_label,
            'created_text' => $uf->created_at ? $uf->created_at->format('d/m/Y H:i') : '-',
            'created_ts' => $uf->created_at ? (int) $uf->created_at->getTimestamp() : 0,
            'url' => $isAdmin
                ? route('psychotest-bookings.create')
                : route('incoming-forms.index', ['search' => $uf->ticket_number, 'open' => $uf->id]),
        ];
    })->values();

    $initialStageCounts = [
        'belum_dibooking' => $unbookedFormsCount,
        'menunggu_jadwal' => $preparedPsychotestRows->where('initial_stage', 'menunggu_jadwal')->count(),
        'terbooking' => $preparedPsychotestRows->where('initial_stage', 'terbooking')->count(),
        'sedang_berjalan' => $preparedPsychotestRows->where('initial_stage', 'sedang_berjalan')->count(),
        'kilat' => $kilatQueue->count(),
        'terkirim' => $preparedPsychotestRows->where('initial_stage', 'terkirim')->count(),
        'belum_bayar' => $preparedPsychotestRows->where('is_unpaid', true)->count(),
    ];

    $alpinePsychotestMeta = $preparedPsychotestRows->map(fn ($r) => [
        'id' => $r['id'],
        'url' => $r['url'],
        'date' => $r['date'],
        'client' => $r['client'],
        'pic' => $r['pic'],
        'package' => $r['package'],
        'psychologist' => $r['psychologist'],
        'progress' => $r['progress'],
        'deadline' => $r['deadline'],
        'scheme' => $r['scheme'],
        'payment' => $r['payment'],
        'x' => $r['is_cancelled'],
        'd' => $r['is_delivered'],
        'p' => $r['has_full_pairing'],
        'u' => $r['is_unpaid'],
        'st' => $r['start_ts'],
    ])->values();

    $kpiColClass = $isAdmin
        ? 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7'
        : ($isAdminOrStaff ? 'grid-cols-2 md:grid-cols-3 xl:grid-cols-6' : 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5');

    $bookingHeaders = [
        ['key' => 'tanggal', 'label' => 'Tanggal Tes', 'sortable' => true],
        ['key' => 'klien', 'label' => 'Klien / Perusahaan', 'sortable' => true],
        ['key' => 'pic', 'label' => 'PIC', 'sortable' => false],
        ['key' => 'paket', 'label' => 'Jenis Paket', 'sortable' => false],
        ['key' => 'psikolog', 'label' => 'Psikolog', 'sortable' => false],
        ['key' => 'progres', 'label' => 'Progres', 'sortable' => false],
        ['key' => 'deadline', 'label' => $isPsikolog ? 'Deadline SLA' : 'Deadline Klien', 'sortable' => false],
    ];
    if ($isAdminOrStaff) {
        $bookingHeaders[] = ['key' => 'skema', 'label' => 'Skema', 'sortable' => true];
        $bookingHeaders[] = ['key' => 'bayar', 'label' => 'Bayar', 'sortable' => true];
    }

    $preKilatSections = [
        ['key' => 'menunggu_jadwal', 'title' => 'Menunggu Jadwal', 'empty' => 'Tidak ada booking psikotes yang menunggu penjadwalan atau pairing tim.'],
        ['key' => 'terbooking', 'title' => 'Terbooking', 'empty' => 'Tidak ada booking psikotes terbooking yang menunggu waktu pelaksanaan.'],
        ['key' => 'sedang_berjalan', 'title' => 'Layanan Sedang Berjalan', 'empty' => 'Tidak ada layanan psikotes yang sedang berjalan saat ini.'],
    ];

    $postKilatSections = [];
    if ($isAdmin) {
        $postKilatSections[] = ['key' => 'belum_bayar', 'title' => 'Belum Bayar', 'empty' => 'Seluruh tagihan layanan psikotes reguler telah lunas.'];
    }
    $postKilatSections[] = ['key' => 'terkirim', 'title' => 'Terkirim', 'empty' => 'Belum ada layanan psikotes yang tuntas sampai tahap pengiriman hasil.'];

    $stageFilterOptions = [];
    if ($isAdminOrStaff) {
        $stageFilterOptions[] = ['key' => 'belum_dibooking', 'label' => 'Formulir Belum Dibooking'];
    }
    $stageFilterOptions[] = ['key' => 'menunggu_jadwal', 'label' => 'Menunggu Jadwal'];
    $stageFilterOptions[] = ['key' => 'terbooking', 'label' => 'Terbooking'];
    $stageFilterOptions[] = ['key' => 'sedang_berjalan', 'label' => 'Layanan Sedang Berjalan'];
    $stageFilterOptions[] = ['key' => 'kilat', 'label' => 'Klien KILAT'];
    if ($isAdmin) {
        $stageFilterOptions[] = ['key' => 'belum_bayar', 'label' => 'Belum Bayar'];
    }
    $stageFilterOptions[] = ['key' => 'terkirim', 'label' => 'Terkirim'];
    $availableStageKeys = array_column($stageFilterOptions, 'key');
    $initialSelectedStages = array_values(array_intersect((array) request('stages', []), $availableStageKeys));
@endphp

<div class="space-y-4 pb-8"
     x-data="{
         hasActiveFilter: {{ $hasActiveFilter ? 'true' : 'false' }},
         hasBillingOrPaymentFilter: {{ (!empty($billingFilter) || !empty($paymentFilter)) ? 'true' : 'false' }},
         paymentFilter: @js((string) ($paymentFilter ?? '')),
         selectedStages: @js($initialSelectedStages),
         stageMenuOpen: false,
         stageOptions: @js($stageFilterOptions),
         canSeeUnbooked: {{ $isAdminOrStaff ? 'true' : 'false' }},
         canSeeBilling: {{ $isAdmin ? 'true' : 'false' }},
         nowMs: Date.now(),
         rowsMeta: @js($alpinePsychotestMeta),
         unbookedRows: @js($preparedUnbookedForms),
         unbookedSortCol: null,
         unbookedSortDir: 'asc',
         sectionSorts: {},
         kilatCount: {{ $kilatQueue->count() }},
         unbookedCount: {{ $unbookedFormsCount }},
         highlightedSection: null,
         highlightTimer: null,
         init() {
             setInterval(() => { this.nowMs = Date.now(); }, 30000);
             const initialTarget = @js($activeTab);
             if (initialTarget && !this.hasAnyFilter()) {
                 this.$nextTick(() => {
                     const el = document.getElementById('psikotes-sec-' + initialTarget);
                     if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                 });
             }
         },
         scrollToSection(key) {
             if (this.selectedStages.length > 0 && !this.selectedStages.includes(key)) {
                 this.selectedStages = [];
             }
             this.$nextTick(() => {
                 const el = document.getElementById('psikotes-sec-' + key);
                 if (el) {
                     el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                 }
                 this.highlightedSection = null;
                 if (this.highlightTimer) clearTimeout(this.highlightTimer);
                 this.$nextTick(() => {
                     this.highlightedSection = key;
                     this.highlightTimer = setTimeout(() => {
                         this.highlightedSection = null;
                     }, 4300);
                 });
             });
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
         sortedUnbookedRows() {
             if (!this.unbookedSortCol) return this.unbookedRows;
             const col = this.unbookedSortCol;
             const dir = this.unbookedSortDir === 'asc' ? 1 : -1;
             return [...this.unbookedRows].sort((a, b) => {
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
             if (this.selectedStages.length === 0) return 'Semua Tahap';
             if (this.selectedStages.length === 1) {
                 const found = this.stageOptions.find(o => o.key === this.selectedStages[0]);
                 return found ? found.label : '1 Tahap Dipilih';
             }
             return `${this.selectedStages.length} Tahap Dipilih`;
         },
         hasAnyFilter() {
             return this.hasActiveFilter || this.selectedStages.length > 0;
         },
         allSectionKeys() {
             return this.stageOptions.map(o => o.key);
         },
         visibleSectionKeys() {
             const all = this.allSectionKeys();
             const scoped = this.selectedStages.length > 0
                 ? all.filter(k => this.selectedStages.includes(k))
                 : all;
             if (!this.hasActiveFilter) {
                 return scoped;
             }
             const eligible = scoped.filter(k => {
                 if (k === 'belum_dibooking' && this.hasBillingOrPaymentFilter) return false;
                 return true;
             });
             const matched = eligible.filter(k => this.stageCount(k) > 0);
             if (matched.length > 0) return matched;
             if (this.paymentFilter === 'belum' && this.canSeeBilling && eligible.includes('belum_bayar')) return ['belum_bayar'];
             return [];
         },
         isSectionVisible(key) {
             return this.visibleSectionKeys().includes(key);
         },
         showGlobalEmptyCard() {
             return this.hasAnyFilter() && this.visibleSectionKeys().length === 0;
         },
         evaluateStage(r) {
             if (r.x) return 'batal';
             if (r.d) return 'terkirim';
             if (!r.p) return 'menunggu_jadwal';
             if (r.st !== null && this.nowMs >= r.st) return 'sedang_berjalan';
             return 'terbooking';
         },
         stageCount(stage) {
             if (stage === 'belum_dibooking') return this.unbookedCount;
             if (stage === 'kilat') return this.kilatCount;
             if (stage === 'belum_bayar') return this.rowsMeta.filter(r => r.u).length;
             return this.rowsMeta.filter(r => this.evaluateStage(r) === stage).length;
         },
         matchesSectionRow(sectionKey, idx) {
             const r = this.rowsMeta[idx];
             if (!r) return false;
             if (sectionKey === 'belum_bayar') return r.u;
             return this.evaluateStage(r) === sectionKey;
         },
         rowNumberInSection(sectionKey, idx) {
             let num = 0;
             for (let i = 0; i <= idx; i++) {
                 if (this.matchesSectionRow(sectionKey, i)) num++;
             }
             return num || 1;
         },
         toggleSectionSort(secKey, col) {
             const cur = this.sectionSorts[secKey] || { col: null, dir: 'asc' };
             if (cur.col !== col) {
                 this.sectionSorts = { ...this.sectionSorts, [secKey]: { col, dir: 'asc' } };
             } else if (cur.dir === 'asc') {
                 this.sectionSorts = { ...this.sectionSorts, [secKey]: { col, dir: 'desc' } };
             } else {
                 this.sectionSorts = { ...this.sectionSorts, [secKey]: { col: null, dir: 'asc' } };
             }
         },
         sectionSortCol(secKey) {
             return this.sectionSorts[secKey]?.col || null;
         },
         sectionSortDir(secKey) {
             return this.sectionSorts[secKey]?.dir || 'asc';
         },
         sortedSectionRows(secKey) {
             const list = [];
             for (let i = 0; i < this.rowsMeta.length; i++) {
                 if (this.matchesSectionRow(secKey, i)) {
                     list.push(this.rowsMeta[i]);
                 }
             }
             const col = this.sectionSortCol(secKey);
             if (!col) return list;
             const dir = this.sectionSortDir(secKey) === 'asc' ? 1 : -1;
             const fieldMap = {
                 klien: 'client',
                 skema: 'scheme',
                 bayar: 'payment',
             };
             return [...list].sort((a, b) => {
                 if (col === 'tanggal') {
                     const aEmpty = a.st === null || a.st === undefined;
                     const bEmpty = b.st === null || b.st === undefined;
                     if (aEmpty !== bEmpty) return aEmpty ? 1 : -1;
                     return ((a.st || 0) - (b.st || 0)) * dir;
                 }
                 const fk = fieldMap[col] || col;
                 const av = String(a[fk] ?? '').trim();
                 const bv = String(b[fk] ?? '').trim();
                 const aEmpty = av === '' || av === '-';
                 const bEmpty = bv === '' || bv === '-';
                 if (aEmpty !== bEmpty) return aEmpty ? 1 : -1;
                 return av.localeCompare(bv, 'id', { sensitivity: 'base' }) * dir;
             });
         }
     }">

    {{-- 1. 7 KPI CARDS (Pintasan Autoscroll ke Tabel Tahap + Hover Tooltip) --}}
    <div class="grid {{ $kpiColClass }} gap-2.5 shrink-0">
        @if($isAdminOrStaff)
        {{-- KPI 1: Warm Ochre (#D4942A) = Belum Dibooking --}}
        <div class="relative group">
            <button type="button" @click="scrollToSection('belum_dibooking')"
                    class="w-full h-full text-left bg-[#D4942A] border border-[#B47A1D]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none cursor-pointer hover:brightness-95 active:scale-[0.99] transition-all duration-150">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Belum Dibooking</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('belum_dibooking')">{{ $initialStageCounts['belum_dibooking'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </div>
            </button>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Formulir Belum Dibooking</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Seluruh formulir pendaftaran psikotes (Industri, Non-Industri, Biography) yang masuk tetapi belum dibuatkan jadwal booking. Klik untuk menuju tabelnya.</p>
            </div>
        </div>
        @endif

        {{-- KPI 2: Burnt Terracotta (#D46B34) = Menunggu Jadwal --}}
        <div class="relative group">
            <button type="button" @click="scrollToSection('menunggu_jadwal')"
                    class="w-full h-full text-left bg-[#D46B34] border border-[#AE5323]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none cursor-pointer hover:brightness-95 active:scale-[0.99] transition-all duration-150">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Menunggu Jadwal</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('menunggu_jadwal')">{{ $initialStageCounts['menunggu_jadwal'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
            </button>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute {{ $isAdminOrStaff ? 'left-1/2 -translate-x-1/2' : 'left-0' }} top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 {{ $isAdminOrStaff ? 'left-1/2 -translate-x-1/2' : 'left-6' }} w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Menunggu Jadwal</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Booking psikotes yang masih dalam proses penentuan jadwal atau menunggu konfirmasi &amp; pairing lengkap psikolog serta staf penguji. Klik untuk menuju tabelnya.</p>
            </div>
        </div>

        {{-- KPI 3: Slate Steel (#566A82) = Terbooking --}}
        <div class="relative group">
            <button type="button" @click="scrollToSection('terbooking')"
                    class="w-full h-full text-left bg-[#566A82] border border-[#3E4F63]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none cursor-pointer hover:brightness-95 active:scale-[0.99] transition-all duration-150">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Terbooking</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('terbooking')">{{ $initialStageCounts['terbooking'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </div>
            </button>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Terbooking</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Jadwal pelaksanaan serta pairing psikolog dan staf penguji sudah lengkap, menunggu waktu mulai tes. Klik untuk menuju tabelnya.</p>
            </div>
        </div>

        {{-- KPI 4: Cerulean Steel (#3A82B8) = Sedang Berjalan --}}
        <div class="relative group">
            <button type="button" @click="scrollToSection('sedang_berjalan')"
                    class="w-full h-full text-left bg-[#3A82B8] border border-[#296390]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none cursor-pointer hover:brightness-95 active:scale-[0.99] transition-all duration-150">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Sedang Berjalan</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('sedang_berjalan')">{{ $initialStageCounts['sedang_berjalan'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
            </button>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Layanan Sedang Berjalan</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Waktu device sudah memasuki jadwal tes dan pengerjaan psikolog serta staf belum mencapai tahap kirim hasil. Klik untuk menuju tabelnya.</p>
            </div>
        </div>

        {{-- KPI 5: Berry Magenta (#A6437A) = Klien KILAT --}}
        <div class="relative group">
            <button type="button" @click="scrollToSection('kilat')"
                    class="w-full h-full text-left bg-[#A6437A] border border-[#7F2F5C]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none cursor-pointer hover:brightness-95 active:scale-[0.99] transition-all duration-150">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Klien KILAT</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('kilat')">{{ $initialStageCounts['kilat'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                </div>
            </button>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Klien KILAT</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Kandidat psikotes jalur prioritas KILAT (H+1) yang aktif dan masih dalam antrean pengiriman cepat. Klik untuk menuju tabelnya.</p>
            </div>
        </div>

        @if($isAdmin)
        {{-- KPI 6 (Admin): Muted Crimson (#C44952) = Belum Bayar --}}
        <div class="relative group">
            <button type="button" @click="scrollToSection('belum_bayar')"
                    class="w-full h-full text-left bg-[#C44952] border border-[#9E353D]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none cursor-pointer hover:brightness-95 active:scale-[0.99] transition-all duration-150">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Belum Bayar</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('belum_bayar')">{{ $initialStageCounts['belum_bayar'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                </div>
            </button>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Belum Bayar</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Tagihan layanan psikotes reguler yang belum lunas (di luar skema Rekap Bulanan I/R dan Gratis). Klik untuk menuju tabelnya.</p>
            </div>
        </div>
        @endif

        {{-- KPI 7 (Paling Kanan): Muted Emerald (#2E8B6E) = Terkirim --}}
        <div class="relative group">
            <button type="button" @click="scrollToSection('terkirim')"
                    class="w-full h-full text-left bg-[#2E8B6E] border border-[#1F6A53]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none cursor-pointer hover:brightness-95 active:scale-[0.99] transition-all duration-150">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Terkirim</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1" x-text="stageCount('terkirim')">{{ $initialStageCounts['terkirim'] }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
            </button>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute right-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 right-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Hasil Terkirim</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Booking psikotes yang seluruh kandidat aktifnya telah tuntas hingga tahap pengiriman hasil. Klik untuk menuju tabelnya.</p>
            </div>
        </div>
    </div>

    {{-- 2. TOOLBAR PENCARIAN, FILTER & TOMBOL AKSI (Tinggi Seragam 42px) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
        <form method="GET" action="{{ route('bookings.psychotest') }}" class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
            @if($pSort)
                <input type="hidden" name="p_sort" value="{{ $pSort }}">
                <input type="hidden" name="p_dir" value="{{ $pDir }}">
            @endif
            <template x-for="st in selectedStages" :key="st">
                <input type="hidden" name="stages[]" :value="st">
            </template>

            {{-- Search Input --}}
            <div class="relative w-full sm:w-96">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari klien, perusahaan, atau kandidat..."
                    class="w-full h-[42px] pl-10 pr-9 glass-input rounded-lg text-sm font-medium text-black placeholder:text-slate-400 text-ellipsis focus:outline-none focus:ring-2 focus:ring-purple-deep">
                @if(request('search'))
                    <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 transition cursor-pointer" title="Hapus pencarian">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </a>
                @endif
            </div>

            {{-- Multi-Select Checkbox Filter Status / Tabel --}}
            <div class="relative" @click.outside="stageMenuOpen = false" @keydown.escape.window="stageMenuOpen = false">
                <button type="button"
                        @click="stageMenuOpen = !stageMenuOpen"
                        :aria-expanded="stageMenuOpen.toString()"
                        aria-haspopup="listbox"
                        class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer inline-flex items-center justify-between gap-2.5 min-w-[168px]">
                    <span class="truncate" x-text="stageFilterLabel()">Semua Tahap</span>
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

            {{-- Filter Cepat Skema & Bayar (Admin & Staf) --}}
            @if($isAdminOrStaff)
                <select name="billing_scheme" onchange="this.form.submit()" aria-label="Filter Skema Invoice"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                    <option value="">Semua Skema</option>
                    <option value="v" {{ $billingFilter === 'v' ? 'selected' : '' }}>Reguler (v)</option>
                    <option value="I" {{ $billingFilter === 'I' ? 'selected' : '' }}>Internal UCS (I)</option>
                    <option value="R" {{ $billingFilter === 'R' ? 'selected' : '' }}>Rekap Perusahaan (R)</option>
                    <option value="-" {{ $billingFilter === '-' ? 'selected' : '' }}>Gratis (-)</option>
                </select>

                <select name="payment" onchange="this.form.submit()" aria-label="Filter Pembayaran"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                    <option value="">Semua Pembayaran</option>
                    <option value="belum" {{ $paymentFilter === 'belum' ? 'selected' : '' }}>Belum Lunas</option>
                    <option value="rekap" {{ $paymentFilter === 'rekap' ? 'selected' : '' }}>Rekap Bulanan (I/R)</option>
                    <option value="lunas" {{ $paymentFilter === 'lunas' ? 'selected' : '' }}>Lunas / Gratis</option>
                </select>
            @endif

            @if($hasActiveFilter)
                <a href="{{ route('bookings.psychotest') }}"
                   class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap">
                    Reset
                </a>
            @else
                <button type="button" x-show="selectedStages.length > 0" x-cloak @click="selectedStages = []; stageMenuOpen = false"
                        class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap cursor-pointer">
                    Reset
                </button>
            @endif
        </form>

        @if($isAdmin)
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('psychotest-bookings.monthly-recap') }}"
                class="h-[42px] px-4 bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep text-sm font-semibold rounded-lg shadow-xs transition inline-flex items-center justify-center gap-2 whitespace-nowrap">
                <span>Rekap Bulanan (I/R)</span>
            </a>
            <a href="{{ route('psychotest-bookings.create') }}"
                class="h-[42px] px-4 bg-orange hover:bg-orange/90 text-white text-sm font-semibold rounded-lg shadow-xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Buat Booking</span>
            </a>
        </div>
        @endif
    </div>

    {{-- 3. TABEL TERPISAH PER TAHAP (Pola 2-Head: Ungu -> Abu-abu -> Putih, Default Maks. 5 / Filter Maks. 10) --}}
    <div class="space-y-4">
        {{-- FALLBACK 0 HASIL FILTER LINTAS TABEL --}}
        <section x-show="showGlobalEmptyCard()" x-cloak
                 class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-white tracking-tight">Hasil Filter Layanan Psikotes</h2>
                <span class="text-xs font-medium text-white/90 whitespace-nowrap">0 Data</span>
            </div>
            <div class="px-6 py-10 text-center bg-white">
                <p class="text-xs font-medium text-slate-400">
                    Tidak ada data layanan psikotes yang sesuai dengan filter atau pencarian saat ini.
                </p>
            </div>
        </section>

        {{-- SEKSI 1: FORMULIR PSIKOTES BELUM DIBOOKING (ADMIN & STAF) --}}
        @if($isAdminOrStaff)
        <section id="psikotes-sec-belum_dibooking"
                 x-show="isSectionVisible('belum_dibooking')"
                 :class="highlightedSection === 'belum_dibooking' ? 'kpi-target-flash' : ''"
                 class="scroll-mt-24 bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-white tracking-tight">Formulir Belum Dibooking</h2>
                <span class="text-xs font-medium text-white/90 whitespace-nowrap">{{ $unbookedFormsCount }} Formulir</span>
            </div>

            <div :class="hasAnyFilter() ? 'max-h-[560px]' : 'max-h-[315px]'"
                 class="overflow-auto custom-scrollbar bg-white">
                <table class="w-full text-[13px] font-medium">
                    <thead class="sticky top-0 z-10 bg-slate-100">
                        <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                            <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                            @foreach([
                                'client_name' => 'Nama',
                                'company' => 'Industri',
                                'form_type_label' => 'Jenis Formulir',
                                'created_ts' => 'Waktu Masuk',
                            ] as $ufColKey => $ufColLabel)
                            <th class="px-4 py-3 {{ $ufColKey === 'created_ts' ? 'text-center' : 'text-left' }} whitespace-nowrap">
                                @if($ufColKey === 'created_ts')
                                <span class="inline-flex items-center justify-center">
                                    <span class="w-4 shrink-0" aria-hidden="true"></span>
                                    <button type="button"
                                            @click="toggleUnbookedSort('{{ $ufColKey }}')"
                                            :class="unbookedSortCol === '{{ $ufColKey }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                            class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md transition cursor-pointer">
                                        <span>{{ $ufColLabel }}</span>
                                        <span class="w-2.5 text-center" :class="unbookedSortCol === '{{ $ufColKey }}' ? 'text-purple-deep' : 'text-slate-400'"
                                              x-text="unbookedSortCol === '{{ $ufColKey }}' ? (unbookedSortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                    </button>
                                </span>
                                @else
                                <button type="button"
                                        @click="toggleUnbookedSort('{{ $ufColKey }}')"
                                        :class="unbookedSortCol === '{{ $ufColKey }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                    <span>{{ $ufColLabel }}</span>
                                    <span :class="unbookedSortCol === '{{ $ufColKey }}' ? 'text-purple-deep' : 'text-slate-400'"
                                          x-text="unbookedSortCol === '{{ $ufColKey }}' ? (unbookedSortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                </button>
                                @endif
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB] bg-white">
                        @if($preparedUnbookedForms->isEmpty())
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs font-medium bg-white">
                                    Semua formulir pendaftaran Psikotes sudah dibuatkan booking.
                                </td>
                            </tr>
                        @else
                            <template x-for="(uf, idx) in sortedUnbookedRows()" :key="uf.id">
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                    <td class="p-0 text-center"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="idx + 1"></a></td>
                                    <td class="p-0"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.client_name"></a></td>
                                    <td class="p-0"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.company"></a></td>
                                    <td class="p-0"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.form_type_label"></a></td>
                                    <td class="p-0 text-center"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.created_text"></a></td>
                                </tr>
                            </template>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>
        @endif

        {{-- SEKSI 2–4: MENUNGGU JADWAL, TERBOOKING, LAYANAN SEDANG BERJALAN --}}
        @foreach($preKilatSections as $sec)
        <section id="psikotes-sec-{{ $sec['key'] }}"
                 x-show="isSectionVisible('{{ $sec['key'] }}')"
                 :class="highlightedSection === '{{ $sec['key'] }}' ? 'kpi-target-flash' : ''"
                 class="scroll-mt-24 bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-white tracking-tight">{{ $sec['title'] }}</h2>
                <span class="text-xs font-medium text-white/90 whitespace-nowrap" x-text="stageCount('{{ $sec['key'] }}') + ' Booking'">{{ $initialStageCounts[$sec['key']] }} Booking</span>
            </div>

            <div :class="hasAnyFilter() ? 'max-h-[560px]' : 'max-h-[315px]'"
                 class="overflow-auto custom-scrollbar bg-white">
                <table class="w-full text-[13px] font-medium">
                    <thead class="sticky top-0 z-10 bg-slate-100">
                        <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                            <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                            @foreach($bookingHeaders as $col)
                            @php $isDateCol = in_array($col['key'], ['tanggal', 'deadline'], true); @endphp
                            <th class="px-4 py-3 {{ $isDateCol ? 'text-center' : 'text-left' }} whitespace-nowrap font-semibold">
                                @if($col['sortable'])
                                    @if($isDateCol)
                                    <span class="inline-flex items-center justify-center">
                                        <span class="w-4 shrink-0" aria-hidden="true"></span>
                                        <button type="button"
                                                @click="toggleSectionSort('{{ $sec['key'] }}', '{{ $col['key'] }}')"
                                                :class="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md transition cursor-pointer">
                                            <span>{{ $col['label'] }}</span>
                                            <span class="w-2.5 text-center" :class="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                                  x-text="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? (sectionSortDir('{{ $sec['key'] }}') === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                        </button>
                                    </span>
                                    @else
                                    <button type="button"
                                            @click="toggleSectionSort('{{ $sec['key'] }}', '{{ $col['key'] }}')"
                                            :class="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                            class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                        <span>{{ $col['label'] }}</span>
                                        <span :class="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                              x-text="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? (sectionSortDir('{{ $sec['key'] }}') === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                    </button>
                                    @endif
                                @else
                                    {{ $col['label'] }}
                                @endif
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB] bg-white">
                        <template x-for="(row, rIdx) in sortedSectionRows('{{ $sec['key'] }}')" :key="'{{ $sec['key'] }}-' + row.id">
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0 text-center"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="rIdx + 1"></a></td>
                                <td class="p-0 text-center"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.date"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.client"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.pic"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.package"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.psychologist"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.progress"></a></td>
                                <td class="p-0 text-center"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.deadline"></a></td>
                                @if($isAdminOrStaff)
                                    <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.scheme"></a></td>
                                    <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.payment"></a></td>
                                @endif
                            </tr>
                        </template>
                        <tr x-show="stageCount('{{ $sec['key'] }}') === 0" x-cloak>
                            <td colspan="{{ $isAdminOrStaff ? 10 : 8 }}" class="px-4 py-8 text-center text-slate-400 text-xs font-medium bg-white">
                                {{ $sec['empty'] }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        @endforeach

        {{-- SEKSI 5: KLIEN KILAT --}}
        <section id="psikotes-sec-kilat"
                 x-show="isSectionVisible('kilat')"
                 :class="highlightedSection === 'kilat' ? 'kpi-target-flash' : ''"
                 class="scroll-mt-24 bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-white tracking-tight">Klien KILAT</h2>
                <span class="text-xs font-medium text-white/90 whitespace-nowrap">{{ $kilatQueue->count() }} Kandidat</span>
            </div>

            <div :class="hasAnyFilter() ? 'max-h-[560px]' : 'max-h-[315px]'"
                 class="overflow-auto custom-scrollbar bg-white">
                <table class="w-full text-[13px] font-medium">
                    <thead class="sticky top-0 z-10 bg-slate-100">
                        <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                            <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap font-semibold">Kandidat</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap font-semibold">Klien / Perusahaan</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap font-semibold">Psikolog</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap font-semibold">Deadline Klien</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap font-semibold">Sisa Waktu</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB] bg-white">
                        @forelse($kilatQueue as $kcIdx => $kc)
                            @php
                                $kcUrl = route('psychotest-bookings.show', $kc->booking_id);
                                $deadlineKlien = $kc->client_deadline_date;
                                $daysLeft = $deadlineKlien ? now()->startOfDay()->diffInDays($deadlineKlien->startOfDay(), false) : null;
                                $countdownLabel = $daysLeft === null
                                    ? '-'
                                    : ($daysLeft < 0
                                        ? 'Terlambat ' . abs($daysLeft) . ' hari'
                                        : ($daysLeft === 0 ? 'Jatuh Tempo Hari Ini' : 'H-' . $daysLeft));
                                $kcClient = $kc->booking?->company?->name ?? $kc->booking?->client?->name ?? '-';
                            @endphp
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0 text-center"><a href="{{ $kcUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $loop->iteration }}</a></td>
                                <td class="p-0"><a href="{{ $kcUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $kc->candidate_name }}</a></td>
                                <td class="p-0"><a href="{{ $kcUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $kcClient }}</a></td>
                                <td class="p-0"><a href="{{ $kcUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $kc->assignedPsikolog?->name ?? '-' }}</a></td>
                                <td class="p-0 text-center"><a href="{{ $kcUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $deadlineKlien ? $deadlineKlien->format('d/m/Y') : '-' }}</a></td>
                                <td class="p-0 text-center"><a href="{{ $kcUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $countdownLabel }}</a></td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    @if($isAdmin)
                                        <form method="POST" action="{{ route('psychotest-bookings.candidate.kilat-sent', [$kc->booking_id, $kc->id]) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                                                Tandai Terkirim
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ $kcUrl }}" class="text-xs font-medium text-purple-deep hover:underline">Buka Detail</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-400 text-xs font-medium bg-white">
                                    Tidak ada kandidat prioritas KILAT yang aktif saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- SEKSI 6–7: TERKIRIM & BELUM BAYAR --}}
        @foreach($postKilatSections as $sec)
        <section id="psikotes-sec-{{ $sec['key'] }}"
                 x-show="isSectionVisible('{{ $sec['key'] }}')"
                 :class="highlightedSection === '{{ $sec['key'] }}' ? 'kpi-target-flash' : ''"
                 class="scroll-mt-24 bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-white tracking-tight">{{ $sec['title'] }}</h2>
                <span class="text-xs font-medium text-white/90 whitespace-nowrap" x-text="stageCount('{{ $sec['key'] }}') + ' Booking'">{{ $initialStageCounts[$sec['key']] }} Booking</span>
            </div>

            <div :class="hasAnyFilter() ? 'max-h-[560px]' : 'max-h-[315px]'"
                 class="overflow-auto custom-scrollbar bg-white">
                <table class="w-full text-[13px] font-medium">
                    <thead class="sticky top-0 z-10 bg-slate-100">
                        <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                            <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                            @foreach($bookingHeaders as $col)
                            @php $isDateCol = in_array($col['key'], ['tanggal', 'deadline'], true); @endphp
                            <th class="px-4 py-3 {{ $isDateCol ? 'text-center' : 'text-left' }} whitespace-nowrap font-semibold">
                                @if($col['sortable'])
                                    @if($isDateCol)
                                    <span class="inline-flex items-center justify-center">
                                        <span class="w-4 shrink-0" aria-hidden="true"></span>
                                        <button type="button"
                                                @click="toggleSectionSort('{{ $sec['key'] }}', '{{ $col['key'] }}')"
                                                :class="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md transition cursor-pointer">
                                            <span>{{ $col['label'] }}</span>
                                            <span class="w-2.5 text-center" :class="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                                  x-text="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? (sectionSortDir('{{ $sec['key'] }}') === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                        </button>
                                    </span>
                                    @else
                                    <button type="button"
                                            @click="toggleSectionSort('{{ $sec['key'] }}', '{{ $col['key'] }}')"
                                            :class="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                            class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                        <span>{{ $col['label'] }}</span>
                                        <span :class="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                              x-text="sectionSortCol('{{ $sec['key'] }}') === '{{ $col['key'] }}' ? (sectionSortDir('{{ $sec['key'] }}') === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                    </button>
                                    @endif
                                @else
                                    {{ $col['label'] }}
                                @endif
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB] bg-white">
                        <template x-for="(row, rIdx) in sortedSectionRows('{{ $sec['key'] }}')" :key="'{{ $sec['key'] }}-' + row.id">
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0 text-center"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="rIdx + 1"></a></td>
                                <td class="p-0 text-center"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.date"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.client"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.pic"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.package"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.psychologist"></a></td>
                                <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.progress"></a></td>
                                <td class="p-0 text-center"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.deadline"></a></td>
                                @if($isAdminOrStaff)
                                    <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.scheme"></a></td>
                                    <td class="p-0"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.payment"></a></td>
                                @endif
                            </tr>
                        </template>
                        <tr x-show="stageCount('{{ $sec['key'] }}') === 0" x-cloak>
                            <td colspan="{{ $isAdminOrStaff ? 10 : 8 }}" class="px-4 py-8 text-center text-slate-400 text-xs font-medium bg-white">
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
