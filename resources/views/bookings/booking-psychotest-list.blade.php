@extends('layouts.dashboard')

@section('title', 'Layanan Psikotes — UC PSC')
@section('page-title', 'Layanan Psikotes')
@section('page-subtitle', 'Kelola antrean formulir, jadwal asesmen, pelacakan kandidat, dan progres tim psikotes dalam satu ruang kerja')
@section('lock_viewport', '1')

@section('content')
@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $isAdminOrStaff = $isAdmin || $user->isStaff();
    $isPsikolog = $user->isPsikolog();
    $counselorId = (int) ($user->counselor_id ?? 0);
    $nowServerMs = (int) (now('Asia/Jakarta')->getTimestamp() * 1000);

    $preparedRows = $psikotesBookings->map(function ($booking) use ($isPsikolog, $counselorId, $nowServerMs) {
        $psyUrl = route('psychotest-bookings.show', $booking);
        $clientDisplay = $booking->display_client_name;
        $picDisplay = $booking->pic_name ?? $booking->client?->pic_name ?? '-';

        $dateText = '-';
        $dateIso = '';
        $dateTs = null;
        $startTs = null;
        if ($booking->tanggal_dijadwalkan) {
            $dateText = $booking->tanggal_dijadwalkan->format('d/m/Y');
            $dateIso = $booking->tanggal_dijadwalkan->format('Y-m-d');
            $dateTs = (int) $booking->tanggal_dijadwalkan->copy()->startOfDay()->getTimestamp();
            $startCarbon = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "{$dateIso} 00:00", 'Asia/Jakarta');
            $startTs = (int) ($startCarbon->getTimestamp() * 1000);
        } elseif ($booking->created_at) {
            $dateIso = $booking->created_at->format('Y-m-d');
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
        $deadlineTs = $deadlineDate ? (int) $deadlineDate->copy()->startOfDay()->getTimestamp() : null;

        $scheme = $booking->billing_scheme ?: 'v';
        $schemeLabel = match ($scheme) {
            'I' => 'Internal (I)',
            'R' => 'Rekap (R)',
            '-' => 'Gratis (-)',
            default => 'Reguler (v)',
        };

        $rawPayWorkflow = (string) ($booking->payment_workflow_status ?: 'menunggu_sesi_selesai');
        if ($scheme === '-') {
            $paymentKey = 'lunas';
            $paymentLabel = 'Gratis';
        } elseif (in_array($scheme, ['I', 'R'], true)) {
            $paymentKey = 'rekap';
            $paymentLabel = 'Rekap Bulanan';
        } elseif ($booking->isPaid()) {
            $paymentKey = 'lunas';
            $paymentLabel = 'Lunas';
        } elseif (in_array($rawPayWorkflow, ['menunggu_bayar', 'draft_ke_finance'], true)) {
            $paymentKey = 'menunggu_bayar';
            $paymentLabel = 'Menunggu Bayar';
        } else {
            $paymentKey = 'belum_bayar';
            $paymentLabel = 'Belum Bayar';
        }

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

        $refDateForMonth = $booking->tanggal_dijadwalkan ?? $booking->updated_at ?? $booking->created_at;
        $rowYm = $refDateForMonth ? \Carbon\Carbon::parse($refDateForMonth)->timezone('Asia/Jakarta')->format('Y-m') : '';

        $candidateNamesStr = $booking->candidates->pluck('candidate_name')->filter()->implode(' ');
        $psychSummary = $booking->formatPsychologistQuotaSummary();
        $packageText = $booking->service_package_name ?: '-';

        $haystack = mb_strtolower(implode(' ', [
            $booking->id,
            $clientDisplay,
            $picDisplay,
            $packageText,
            $psychSummary,
            $progressText,
            $schemeLabel,
            $paymentLabel,
            $dateText,
            $deadlineText,
            $candidateNamesStr,
        ]));

        return [
            'id' => $booking->id,
            'url' => $psyUrl,
            'date' => $dateText,
            'date_iso' => $dateIso,
            'date_ts' => $dateTs,
            'ym' => $rowYm,
            'client' => $clientDisplay,
            'pic' => $picDisplay,
            'package' => $packageText,
            'psychologist' => $psychSummary,
            'progress' => $progressText,
            'deadline' => $deadlineText,
            'deadline_ts' => $deadlineTs,
            'scheme_key' => $scheme,
            'scheme' => $schemeLabel,
            'payment_key' => $paymentKey,
            'payment' => $paymentLabel,
            'h' => $haystack,
            'x' => $isCancelled,
            'd' => $isDelivered,
            'p' => $hasFullPairing,
            'u' => $isUnpaidDirect,
            'st' => $startTs,
        ];
    })->values();

    $preparedUnbookedForms = $unbookedForms->map(function ($uf) use ($isAdmin) {
        $ufCompany = trim((string) ($uf->company_name ?: ($uf->client?->getRawOriginal('company_name') ?? '')));
        $companyDisplay = $ufCompany !== '' ? $ufCompany : '-';
        $createdText = $uf->created_at ? $uf->created_at->format('d/m/Y H:i') : '-';
        $createdIso = $uf->created_at ? $uf->created_at->format('Y-m-d') : '';

        $officialFormTitle = match ($uf->form_type) {
            'industri' => 'Formulir Riwayat Hidup - Industri',
            'non_industri' => 'Formulir Riwayat Hidup - Non-Industri',
            'biography_en' => 'Biography Form (English)',
            default => $uf->form_type_label,
        };

        $haystack = mb_strtolower(implode(' ', [
            $uf->client_name,
            $companyDisplay,
            $officialFormTitle,
            $uf->form_type_label,
            $uf->ticket_number,
            $createdText,
        ]));

        return [
            'id' => $uf->id,
            'client_name' => $uf->client_name,
            'company' => $companyDisplay,
            'form_type' => (string) ($uf->form_type ?? ''),
            'form_type_label' => $officialFormTitle,
            'created_text' => $createdText,
            'created_iso' => $createdIso,
            'created_ts' => $uf->created_at ? (int) $uf->created_at->getTimestamp() : 0,
            'url' => $isAdmin
                ? route('psychotest-bookings.create', ['form_id' => $uf->id])
                : route('incoming-forms.index', ['search' => $uf->ticket_number, 'open' => $uf->id]),
            'h' => $haystack,
        ];
    })->values();

    $preparedKilatRows = $kilatQueue->map(function ($kc) {
        $booking = $kc->booking;
        $kcUrl = route('psychotest-bookings.show', $kc->booking_id);
        $deadlineKlien = $kc->client_deadline_date;
        $daysLeft = $deadlineKlien ? now()->startOfDay()->diffInDays($deadlineKlien->startOfDay(), false) : null;
        $countdownLabel = $daysLeft === null
            ? '-'
            : ($daysLeft < 0
                ? 'Terlambat ' . abs($daysLeft) . ' hari'
                : ($daysLeft === 0 ? 'Jatuh Tempo Hari Ini' : 'H-' . $daysLeft));
        $kcClient = $booking?->display_client_name ?? '-';
        $psychName = $kc->assignedPsikolog?->name ?? '-';
        $deadlineText = $deadlineKlien ? $deadlineKlien->format('d/m/Y') : '-';
        $deadlineIso = $deadlineKlien ? $deadlineKlien->format('Y-m-d') : ($booking?->tanggal_dijadwalkan?->format('Y-m-d') ?? '');
        $deadlineTs = $deadlineKlien ? (int) $deadlineKlien->copy()->startOfDay()->getTimestamp() : null;

        $scheme = $booking?->billing_scheme ?: 'v';
        $rawPay = (string) ($booking?->payment_workflow_status ?: 'menunggu_sesi_selesai');
        if ($scheme === '-') {
            $paymentKey = 'lunas';
        } elseif (in_array($scheme, ['I', 'R'], true)) {
            $paymentKey = 'rekap';
        } elseif ($booking?->isPaid()) {
            $paymentKey = 'lunas';
        } elseif (in_array($rawPay, ['menunggu_bayar', 'draft_ke_finance'], true)) {
            $paymentKey = 'menunggu_bayar';
        } else {
            $paymentKey = 'belum_bayar';
        }

        $haystack = mb_strtolower(implode(' ', [
            $kc->candidate_name,
            $kcClient,
            $psychName,
            $deadlineText,
            $countdownLabel,
        ]));

        return [
            'id' => $kc->id,
            'booking_id' => $kc->booking_id,
            'url' => $kcUrl,
            'candidate_name' => $kc->candidate_name,
            'client' => $kcClient,
            'psychologist' => $psychName,
            'deadline' => $deadlineText,
            'deadline_iso' => $deadlineIso,
            'deadline_ts' => $deadlineTs,
            'days_left' => $daysLeft,
            'countdown' => $countdownLabel,
            'scheme_key' => $scheme,
            'payment_key' => $paymentKey,
            'h' => $haystack,
        ];
    })->values();

    // Daily Psikotes (konfirmasi Kak Ayu Gelombang 3 #2: tampilan harian lintas booking, tanpa ekspor Excel / catatan asisten)
    $preparedDailyRows = $psikotesBookings
        ->filter(fn ($b) => (string) ($b->status ?? '') !== 'batal' && !empty($b->tanggal_dijadwalkan))
        ->flatMap(function ($booking) use ($isPsikolog, $counselorId) {
            $psyUrl = route('psychotest-bookings.show', $booking);
            $companyDisplay = $booking->display_client_name;
            $dateText = $booking->tanggal_dijadwalkan->format('d/m/Y');
            $dateIso = $booking->tanggal_dijadwalkan->format('Y-m-d');
            $dateTs = (int) $booking->tanggal_dijadwalkan->copy()->startOfDay()->getTimestamp();

            return $booking->candidates
                ->filter(fn ($c) => !$isPsikolog || (int) $c->assigned_psikolog_id === $counselorId)
                ->map(function ($cand) use ($booking, $psyUrl, $companyDisplay, $dateText, $dateIso, $dateTs) {
                    $candName = trim((string) $cand->candidate_name) . ($cand->is_kilat ? ' · KILAT' : '');
                    $posText = trim((string) ($cand->target_position ?? '')) ?: '-';
                    $psychName = $cand->assignedPsikolog?->name ?? '-';
                    $attendanceLabel = match ($cand->attendance_status) {
                        'hadir' => 'Hadir',
                        'absen' => 'Absen',
                        default => 'Menunggu',
                    };
                    $haystack = mb_strtolower(implode(' ', [
                        $dateText,
                        $companyDisplay,
                        $candName,
                        $posText,
                        $psychName,
                        $attendanceLabel,
                    ]));

                    return [
                        'id' => $cand->id,
                        'booking_id' => $booking->id,
                        'url' => $psyUrl,
                        'date' => $dateText,
                        'date_iso' => $dateIso,
                        'date_ts' => $dateTs,
                        'company' => $companyDisplay,
                        'candidate_name' => $candName,
                        'position' => $posText,
                        'psychologist' => $psychName,
                        'attendance' => $attendanceLabel,
                        'h' => $haystack,
                    ];
                });
        })
        ->sortBy([
            ['date_iso', 'asc'],
            ['company', 'asc'],
            ['candidate_name', 'asc'],
        ])
        ->values();

    $todayIso = now('Asia/Jakarta')->format('Y-m-d');
    $rawDailyDate = trim((string) request('daily_date', ''));
    $initialDailyDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDailyDate) ? $rawDailyDate : $todayIso;

    $formTypeFilterOptions = [
        'industri' => 'Formulir Riwayat Hidup - Industri',
        'non_industri' => 'Formulir Riwayat Hidup - Non-Industri',
        'biography_en' => 'Biography Form (English)',
    ];

    $rawDateFrom = trim((string) request('date_from', ''));
    $rawDateTo = trim((string) request('date_to', ''));
    $initialDateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDateFrom) ? $rawDateFrom : '';
    $initialDateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDateTo) ? $rawDateTo : '';

    $rawFormType = trim((string) request('form_type', ''));
    $initialFormType = array_key_exists($rawFormType, $formTypeFilterOptions) ? $rawFormType : '';

    $initialSearch = (string) request('search', request('q', ''));
    $initialBilling = (string) ($billingFilter ?? '');
    $initialPayment = (string) ($paymentFilter === 'belum' ? 'belum_bayar' : ($paymentFilter ?? ''));

    $stageTabs = [];
    if ($isAdminOrStaff) {
        $stageTabs[] = ['key' => 'belum_dibooking', 'label' => 'Formulir Masuk', 'unit' => 'Formulir', 'empty' => 'Semua formulir pendaftaran Psikotes sudah dibuatkan booking.'];
    }
    $stageTabs[] = ['key' => 'menunggu_jadwal', 'label' => 'Menunggu Jadwal', 'unit' => 'Booking', 'empty' => 'Tidak ada booking psikotes yang menunggu penjadwalan atau pairing tim.'];
    $stageTabs[] = ['key' => 'terbooking', 'label' => 'Terbooking', 'unit' => 'Booking', 'empty' => 'Belum ada booking psikotes terbooking yang menunggu waktu pelaksanaan.'];
    $stageTabs[] = ['key' => 'sedang_berjalan', 'label' => 'Sedang Berjalan', 'unit' => 'Booking', 'empty' => 'Tidak ada layanan psikotes yang sedang berjalan saat ini.'];
    $stageTabs[] = ['key' => 'daily_psikotes', 'label' => 'Daily Psikotes', 'unit' => 'Peserta', 'empty' => 'Tidak ada jadwal peserta psikotes pada tanggal ini.'];
    $stageTabs[] = ['key' => 'kilat', 'label' => 'Klien KILAT', 'unit' => 'Kandidat', 'empty' => 'Tidak ada kandidat prioritas KILAT yang menunggu pengiriman.'];
    if ($isAdmin) {
        $stageTabs[] = ['key' => 'belum_bayar', 'label' => 'Belum Bayar', 'unit' => 'Booking', 'empty' => 'Seluruh tagihan layanan psikotes reguler telah lunas.'];
    }
    $stageTabs[] = ['key' => 'terkirim', 'label' => 'Terkirim', 'unit' => 'Booking', 'empty' => 'Belum ada layanan psikotes yang tuntas sampai tahap pengiriman hasil pada periode ini.'];

    $validTabKeys = array_column($stageTabs, 'key');
    $fallbackDefaultTab = $isAdminOrStaff ? 'belum_dibooking' : 'menunggu_jadwal';
    $defaultTab = in_array($activeTab, $validTabKeys, true) ? $activeTab : $fallbackDefaultTab;
    $defaultTabLabel = collect($stageTabs)->firstWhere('key', $defaultTab)['label'] ?? 'Formulir Masuk';

    $workspaceConfig = [
        'initialTab' => $defaultTab,
        'tabs' => $stageTabs,
        'rows' => $preparedRows,
        'unbookedRows' => $preparedUnbookedForms,
        'kilatRows' => $preparedKilatRows,
        'dailyRows' => $preparedDailyRows,
        'todayIso' => $todayIso,
        'initialDailyDate' => $initialDailyDate,
        'isAdmin' => $isAdmin,
        'isAdminOrStaff' => $isAdminOrStaff,
        'initialSearch' => $initialSearch,
        'initialFormType' => $initialFormType,
        'initialBilling' => $initialBilling,
        'initialPayment' => $initialPayment,
        'initialDateFrom' => $initialDateFrom,
        'initialDateTo' => $initialDateTo,
        'currentMonthYm' => now('Asia/Jakarta')->format('Y-m'),
        'prevMonthYm' => now('Asia/Jakarta')->subMonth()->format('Y-m'),
    ];
@endphp

<div class="flex flex-col lg:flex-1 lg:min-h-0 gap-3.5"
     x-data="psychotestWorkspace(@js($workspaceConfig))">

    {{-- 1. TOOLBAR FILTER SERAGAM (h-[42px] — IDENTIK LAYANAN KONSELING) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
            <div class="relative w-full sm:w-96">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" x-model="search" placeholder="Cari klien, perusahaan, atau kandidat..."
                       class="w-full h-[42px] pl-10 pr-9 glass-input rounded-lg text-sm font-medium text-black placeholder:text-slate-400 text-ellipsis focus:outline-none focus:ring-2 focus:ring-purple-deep">
                <button type="button" x-show="search.length > 0" x-cloak @click="search = ''"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-purple-deep transition cursor-pointer" title="Hapus pencarian">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            @if($isAdminOrStaff)
            <select x-show="activeTab === 'belum_dibooking'" x-cloak
                    x-model="formTypeFilter" aria-label="Filter Jenis Formulir"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Jenis Formulir</option>
                @foreach($formTypeFilterOptions as $ftKey => $ftLabel)
                    <option value="{{ $ftKey }}">{{ $ftLabel }}</option>
                @endforeach
            </select>

            <select x-show="activeTab !== 'belum_dibooking' && activeTab !== 'daily_psikotes'" x-cloak
                    x-model="billingFilter" aria-label="Filter Skema Penagihan"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Skema</option>
                <option value="v">Reguler (v)</option>
                <option value="I">Internal UC (I)</option>
                <option value="R">Rekap Perusahaan (R)</option>
                <option value="-">Gratis (-)</option>
            </select>

            <select x-show="activeTab !== 'belum_dibooking' && activeTab !== 'daily_psikotes'" x-cloak
                    x-model="paymentFilter" aria-label="Filter Status Pembayaran"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Pembayaran</option>
                <option value="belum_bayar">Belum Bayar</option>
                <option value="menunggu_bayar">Menunggu Bayar</option>
                <option value="lunas">Lunas</option>
                <option value="rekap">Rekap Bulanan (I / R)</option>
            </select>
            @endif

            <div x-show="activeTab !== 'daily_psikotes'" @date-range-changed="dateFrom = $event.detail.from; dateTo = $event.detail.to">
                <x-ui.date-range-picker
                    mode="alpine"
                    :from-value="$initialDateFrom"
                    :to-value="$initialDateTo"
                    placeholder="Semua Tanggal"
                />
            </div>

            <div x-show="activeTab === 'daily_psikotes'" x-cloak class="flex items-center gap-2">
                <input type="date" x-model="dailyDate" aria-label="Tanggal Daily Psikotes"
                       class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <button type="button" x-show="dailyDate !== todayIso" x-cloak @click="dailyDate = todayIso"
                        class="h-[42px] px-3.5 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                    Hari Ini
                </button>
            </div>

            <button type="button" x-show="hasActiveFilters()" x-cloak @click="resetFilters()"
                    class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                Reset
            </button>
        </div>

        @if($isAdmin)
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('psychotest-bookings.create') }}"
               class="h-[42px] px-4 rounded-lg bg-orange hover:bg-orange/90 text-white text-sm font-semibold shadow-xs transition inline-flex items-center justify-center gap-2 whitespace-nowrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Buat Booking</span>
            </a>
        </div>
        @endif
    </div>

    {{-- 2. SATU RUANG KERJA TABEL UTAMA (2-HEAD: UNGU -> TAB TAHAP -> ABU-ABU -> PUTIH, VIEWPORT-LOCKED) --}}
    <section class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col lg:flex-1 lg:min-h-0">
        {{-- Card Title Bar (Ungu Brand) --}}
        <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3 shrink-0">
            <h2 class="text-sm font-semibold text-white tracking-tight" x-text="activeTabTitle()">{{ $defaultTabLabel }}</h2>
            <div class="flex items-center gap-3 shrink-0">
                <div x-show="activeTab === 'terkirim' && !dateFrom && !dateTo" x-cloak class="inline-flex items-center rounded-lg bg-white/15 p-0.5 text-[11px] font-medium">
                    <button type="button" @click="deliveredScope = 'bulan_ini'" :class="deliveredScope === 'bulan_ini' ? 'bg-white text-purple-deep font-semibold' : 'text-white/90 hover:text-white'" class="px-2.5 py-0.5 rounded-md transition cursor-pointer">Bulan Ini</button>
                    <button type="button" @click="deliveredScope = 'bulan_lalu'" :class="deliveredScope === 'bulan_lalu' ? 'bg-white text-purple-deep font-semibold' : 'text-white/90 hover:text-white'" class="px-2.5 py-0.5 rounded-md transition cursor-pointer">Bulan Lalu</button>
                    <button type="button" @click="deliveredScope = 'semua'" :class="deliveredScope === 'semua' ? 'bg-white text-purple-deep font-semibold' : 'text-white/90 hover:text-white'" class="px-2.5 py-0.5 rounded-md transition cursor-pointer">Semua</button>
                </div>
                <span class="text-xs font-medium text-white/90 whitespace-nowrap" x-text="activeTabCountLabel()"></span>
            </div>
        </div>

        {{-- Segmented Stage Tab Bar (7 Tab dengan Badge Angka Live) --}}
        <div class="px-4 py-2.5 bg-slate-50/80 border-b border-[#EDE1FA] flex items-center gap-1.5 overflow-x-auto custom-scrollbar shrink-0">
            <template x-for="tab in tabs" :key="tab.key">
                <button type="button"
                        @click="switchTab(tab.key)"
                        :class="activeTab === tab.key
                            ? 'bg-purple-deep text-white border-purple-deep shadow-xs'
                            : 'bg-white text-slate-700 hover:text-purple-deep hover:bg-purple-50/70 border-[#E5D6F7]'"
                        class="px-3.5 py-2 rounded-lg border text-xs font-semibold inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap shrink-0">
                    <span x-text="tab.label"></span>
                    <span :class="activeTab === tab.key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
                          class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold leading-none tabular-nums"
                          x-text="tabCount(tab.key)"></span>
                </button>
            </template>
        </div>

        {{-- Tabel Kontekstual Tunggal (1 <table>, Sticky Header, Pure Text Cells, 3-Mode Sort) --}}
        <div class="overflow-auto custom-scrollbar flex-1 min-h-0 bg-white">
            <table class="w-full text-[13px] font-medium">
                <thead class="sticky top-0 z-10 bg-slate-100">
                    {{-- HEADER A: FORMULIR MASUK --}}
                    @if($isAdminOrStaff)
                    <tr x-show="activeTab === 'belum_dibooking'" x-cloak class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                        <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                        @foreach([
                            ['key' => 'client_name', 'label' => 'Nama', 'center' => false],
                            ['key' => 'company', 'label' => 'Industri / Perusahaan', 'center' => false],
                            ['key' => 'form_type_label', 'label' => 'Jenis Formulir', 'center' => false],
                            ['key' => 'created_ts', 'label' => 'Waktu Masuk', 'center' => true],
                        ] as $ufCol)
                        <th class="px-4 py-3 {{ $ufCol['center'] ? 'text-center' : 'text-left' }} whitespace-nowrap">
                            @if($ufCol['center'])
                            <span class="inline-flex items-center justify-center">
                                <span class="w-4 shrink-0" aria-hidden="true"></span>
                                <button type="button"
                                        @click="toggleUnbookedSort('{{ $ufCol['key'] }}')"
                                        :class="unbookedSortCol === '{{ $ufCol['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md transition cursor-pointer">
                                    <span>{{ $ufCol['label'] }}</span>
                                    <span class="w-2.5 text-center" :class="unbookedSortCol === '{{ $ufCol['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                          x-text="unbookedSortCol === '{{ $ufCol['key'] }}' ? (unbookedSortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                </button>
                            </span>
                            @else
                            <button type="button"
                                    @click="toggleUnbookedSort('{{ $ufCol['key'] }}')"
                                    :class="unbookedSortCol === '{{ $ufCol['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                <span>{{ $ufCol['label'] }}</span>
                                <span :class="unbookedSortCol === '{{ $ufCol['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                      x-text="unbookedSortCol === '{{ $ufCol['key'] }}' ? (unbookedSortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                            @endif
                        </th>
                        @endforeach
                    </tr>
                    @endif

                    {{-- HEADER B: KLIEN KILAT --}}
                    <tr x-show="activeTab === 'kilat'" x-cloak class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                        <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                        @foreach([
                            ['key' => 'candidate_name', 'label' => 'Kandidat', 'center' => false],
                            ['key' => 'client', 'label' => 'Klien / Perusahaan', 'center' => false],
                            ['key' => 'psychologist', 'label' => 'Psikolog', 'center' => false],
                            ['key' => 'deadline_ts', 'label' => 'Deadline Klien', 'center' => true],
                            ['key' => 'days_left', 'label' => 'Sisa Waktu', 'center' => true],
                        ] as $kCol)
                        <th class="px-4 py-3 {{ $kCol['center'] ? 'text-center' : 'text-left' }} whitespace-nowrap">
                            @if($kCol['center'])
                            <span class="inline-flex items-center justify-center">
                                <span class="w-4 shrink-0" aria-hidden="true"></span>
                                <button type="button"
                                        @click="toggleKilatSort('{{ $kCol['key'] }}')"
                                        :class="kilatSortCol === '{{ $kCol['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md transition cursor-pointer">
                                    <span>{{ $kCol['label'] }}</span>
                                    <span class="w-2.5 text-center" :class="kilatSortCol === '{{ $kCol['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                          x-text="kilatSortCol === '{{ $kCol['key'] }}' ? (kilatSortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                </button>
                            </span>
                            @else
                            <button type="button"
                                    @click="toggleKilatSort('{{ $kCol['key'] }}')"
                                    :class="kilatSortCol === '{{ $kCol['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                <span>{{ $kCol['label'] }}</span>
                                <span :class="kilatSortCol === '{{ $kCol['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                      x-text="kilatSortCol === '{{ $kCol['key'] }}' ? (kilatSortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                            @endif
                        </th>
                        @endforeach
                    </tr>

                    {{-- HEADER D: DAILY PSIKOTES (Daftar Peserta Harian Lintas Booking) --}}
                    <tr x-show="activeTab === 'daily_psikotes'" x-cloak class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                        <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                        @foreach([
                            ['key' => 'date_ts', 'label' => 'Tanggal', 'center' => true],
                            ['key' => 'company', 'label' => 'Perusahaan / Klien', 'center' => false],
                            ['key' => 'candidate_name', 'label' => 'Nama Peserta', 'center' => false],
                            ['key' => 'position', 'label' => 'Posisi', 'center' => false],
                            ['key' => 'psychologist', 'label' => 'Psikolog', 'center' => false],
                            ['key' => 'attendance', 'label' => 'Kehadiran', 'center' => true],
                        ] as $dCol)
                        <th class="px-4 py-3 {{ $dCol['center'] ? 'text-center' : 'text-left' }} whitespace-nowrap">
                            @if($dCol['center'])
                            <span class="inline-flex items-center justify-center">
                                <span class="w-4 shrink-0" aria-hidden="true"></span>
                                <button type="button"
                                        @click="toggleDailySort('{{ $dCol['key'] }}')"
                                        :class="dailySortCol === '{{ $dCol['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md transition cursor-pointer">
                                    <span>{{ $dCol['label'] }}</span>
                                    <span class="w-2.5 text-center" :class="dailySortCol === '{{ $dCol['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                          x-text="dailySortCol === '{{ $dCol['key'] }}' ? (dailySortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                </button>
                            </span>
                            @else
                            <button type="button"
                                    @click="toggleDailySort('{{ $dCol['key'] }}')"
                                    :class="dailySortCol === '{{ $dCol['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                <span>{{ $dCol['label'] }}</span>
                                <span :class="dailySortCol === '{{ $dCol['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                      x-text="dailySortCol === '{{ $dCol['key'] }}' ? (dailySortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                            @endif
                        </th>
                        @endforeach
                    </tr>

                    {{-- HEADER C: TAB BOOKING PSIKOTES --}}
                    <tr x-show="activeTab !== 'belum_dibooking' && activeTab !== 'kilat' && activeTab !== 'daily_psikotes'" x-cloak class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                        <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                        @php
                            $bookingCols = [
                                ['key' => 'date_ts', 'label' => 'Tanggal Tes', 'center' => true],
                                ['key' => 'client', 'label' => 'Klien / Perusahaan', 'center' => false],
                                ['key' => 'pic', 'label' => 'PIC', 'center' => false],
                                ['key' => 'package', 'label' => 'Jenis Paket', 'center' => false],
                                ['key' => 'psychologist', 'label' => 'Psikolog', 'center' => false],
                                ['key' => 'progress', 'label' => 'Progres', 'center' => false],
                                ['key' => 'deadline_ts', 'label' => $isPsikolog ? 'Deadline SLA' : 'Deadline Klien', 'center' => true],
                            ];
                            if ($isAdminOrStaff) {
                                $bookingCols[] = ['key' => 'scheme', 'label' => 'Skema', 'center' => false];
                                $bookingCols[] = ['key' => 'payment', 'label' => 'Status Bayar', 'center' => false];
                            }
                        @endphp
                        @foreach($bookingCols as $bCol)
                        <th class="px-4 py-3 {{ $bCol['center'] ? 'text-center' : 'text-left' }} whitespace-nowrap">
                            @if($bCol['center'])
                            <span class="inline-flex items-center justify-center">
                                <span class="w-4 shrink-0" aria-hidden="true"></span>
                                <button type="button"
                                        @click="toggleSort('{{ $bCol['key'] }}')"
                                        :class="sortCol === '{{ $bCol['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md transition cursor-pointer">
                                    <span>{{ $bCol['label'] }}</span>
                                    <span class="w-2.5 text-center" :class="sortCol === '{{ $bCol['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                          x-text="sortCol === '{{ $bCol['key'] }}' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                </button>
                            </span>
                            @else
                            <button type="button"
                                    @click="toggleSort('{{ $bCol['key'] }}')"
                                    :class="sortCol === '{{ $bCol['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                <span>{{ $bCol['label'] }}</span>
                                <span :class="sortCol === '{{ $bCol['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                      x-text="sortCol === '{{ $bCol['key'] }}' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                            @endif
                        </th>
                        @endforeach
                    </tr>
                </thead>

                {{-- BODY A: FORMULIR MASUK (BELUM DIBOOKING) --}}
                @if($isAdminOrStaff)
                <tbody x-show="activeTab === 'belum_dibooking'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                    <template x-for="(uf, idx) in sortedFilteredUnbooked()" :key="'uf-' + uf.id">
                        <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                            <td class="p-0 text-center"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="idx + 1"></a></td>
                            <td class="p-0"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.client_name"></a></td>
                            <td class="p-0"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.company"></a></td>
                            <td class="p-0"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.form_type_label"></a></td>
                            <td class="p-0 text-center"><a :href="uf.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.created_text"></a></td>
                        </tr>
                    </template>
                    <tr x-show="sortedFilteredUnbooked().length === 0" x-cloak>
                        <td colspan="5" class="px-4 py-12 text-center text-slate-400 text-xs font-medium bg-white" x-text="activeTabEmptyText()"></td>
                    </tr>
                </tbody>
                @endif

                {{-- BODY B: KLIEN KILAT --}}
                <tbody x-show="activeTab === 'kilat'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                    <template x-for="(kc, idx) in sortedFilteredKilat()" :key="'kc-' + kc.id">
                        <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                            <td class="p-0 text-center"><a :href="kc.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="idx + 1"></a></td>
                            <td class="p-0"><a :href="kc.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="kc.candidate_name"></a></td>
                            <td class="p-0"><a :href="kc.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="kc.client"></a></td>
                            <td class="p-0"><a :href="kc.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="kc.psychologist"></a></td>
                            <td class="p-0 text-center"><a :href="kc.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="kc.deadline"></a></td>
                            <td class="p-0 text-center"><a :href="kc.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="kc.countdown"></a></td>
                        </tr>
                    </template>
                    <tr x-show="sortedFilteredKilat().length === 0" x-cloak>
                        <td colspan="6" class="px-4 py-12 text-center text-slate-400 text-xs font-medium bg-white" x-text="activeTabEmptyText()"></td>
                    </tr>
                </tbody>

                {{-- BODY D: DAILY PSIKOTES --}}
                <tbody x-show="activeTab === 'daily_psikotes'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                    <template x-for="(dc, idx) in sortedFilteredDaily()" :key="'dc-' + dc.id">
                        <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                            <td class="p-0 text-center"><a :href="dc.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="idx + 1"></a></td>
                            <td class="p-0 text-center"><a :href="dc.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="dc.date"></a></td>
                            <td class="p-0"><a :href="dc.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="dc.company"></a></td>
                            <td class="p-0"><a :href="dc.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="dc.candidate_name"></a></td>
                            <td class="p-0"><a :href="dc.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="dc.position"></a></td>
                            <td class="p-0"><a :href="dc.url" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="dc.psychologist"></a></td>
                            <td class="p-0 text-center"><a :href="dc.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="dc.attendance"></a></td>
                        </tr>
                    </template>
                    <tr x-show="sortedFilteredDaily().length === 0" x-cloak>
                        <td colspan="7" class="px-4 py-12 text-center text-slate-400 text-xs font-medium bg-white" x-text="activeTabEmptyText()"></td>
                    </tr>
                </tbody>

                {{-- BODY C: TAB BOOKING PSIKOTES --}}
                <tbody x-show="activeTab !== 'belum_dibooking' && activeTab !== 'kilat' && activeTab !== 'daily_psikotes'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                    <template x-for="(row, idx) in sortedFilteredRows()" :key="'psy-' + activeTab + '-' + row.id">
                        <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                            <td class="p-0 text-center"><a :href="row.url" class="block w-full h-full px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="idx + 1"></a></td>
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
                    <tr x-show="sortedFilteredRows().length === 0" x-cloak>
                        <td colspan="{{ $isAdminOrStaff ? 10 : 8 }}" class="px-4 py-12 text-center text-slate-400 text-xs font-medium bg-white" x-text="activeTabEmptyText()"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
function psychotestWorkspace(config) {
    return {
        tabs: config.tabs || [],
        activeTab: config.initialTab || 'menunggu_jadwal',
        rows: config.rows || [],
        unbookedRows: config.unbookedRows || [],
        kilatRows: config.kilatRows || [],
        dailyRows: config.dailyRows || [],
        todayIso: config.todayIso || '',
        dailyDate: config.initialDailyDate || '',
        isAdmin: !!config.isAdmin,
        isAdminOrStaff: !!config.isAdminOrStaff,

        search: config.initialSearch || '',
        formTypeFilter: config.initialFormType || '',
        billingFilter: config.initialBilling || '',
        paymentFilter: config.initialPayment || '',
        dateFrom: config.initialDateFrom || '',
        dateTo: config.initialDateTo || '',
        deliveredScope: 'bulan_ini',
        currentMonthYm: config.currentMonthYm || '',
        prevMonthYm: config.prevMonthYm || '',

        sortCol: null,
        sortDir: 'asc',
        unbookedSortCol: null,
        unbookedSortDir: 'asc',
        kilatSortCol: null,
        kilatSortDir: 'asc',
        dailySortCol: null,
        dailySortDir: 'asc',

        nowMs: Date.now(),

        init() {
            setInterval(() => { this.nowMs = Date.now(); }, 30000);
        },

        switchTab(tabKey) {
            this.activeTab = tabKey;
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabKey);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
        },

        activeTabObj() {
            return this.tabs.find(t => t.key === this.activeTab) || this.tabs[0] || { key: '', label: 'Layanan Psikotes', unit: 'Booking', empty: '' };
        },

        activeTabTitle() {
            return this.activeTabObj().label;
        },

        activeTabEmptyText() {
            if (this.hasActiveFilters()) {
                return 'Tidak ada data yang cocok dengan filter atau pencarian pada tahap ini.';
            }
            return this.activeTabObj().empty || 'Belum ada data pada tahap ini.';
        },

        activeTabCountLabel() {
            const obj = this.activeTabObj();
            const count = this.tabCount(this.activeTab);
            return `${count} ${obj.unit || 'Booking'}`;
        },

        hasActiveFilters() {
            return Boolean(
                (this.search || '').trim()
                || this.formTypeFilter
                || this.billingFilter
                || this.paymentFilter
                || this.dateFrom
                || this.dateTo
            );
        },

        resetFilters() {
            this.search = '';
            this.formTypeFilter = '';
            this.billingFilter = '';
            this.paymentFilter = '';
            this.dateFrom = '';
            this.dateTo = '';
            window.dispatchEvent(new CustomEvent('date-range-reset'));
        },

        matchesDateRange(isoDate) {
            if (!this.dateFrom && !this.dateTo) return true;
            if (!isoDate) return false;
            if (this.dateFrom && isoDate < this.dateFrom) return false;
            if (this.dateTo && isoDate > this.dateTo) return false;
            return true;
        },

        rowStage(row) {
            if (row.x) return 'batal';
            if (row.d) return 'terkirim';
            if (!row.p) return 'menunggu_jadwal';
            if (row.st !== null && row.st !== undefined && this.nowMs >= row.st) return 'sedang_berjalan';
            return 'terbooking';
        },

        matchesBookingFilters(row) {
            const q = (this.search || '').trim().toLowerCase();
            if (q && !(row.h || '').includes(q)) return false;
            if (this.billingFilter && row.scheme_key !== this.billingFilter) return false;
            if (this.paymentFilter && row.payment_key !== this.paymentFilter) return false;
            if (!this.matchesDateRange(row.date_iso)) return false;
            return true;
        },

        filteredUnbooked() {
            const q = (this.search || '').trim().toLowerCase();
            return this.unbookedRows.filter(uf => {
                if (q && !(uf.h || '').includes(q)) return false;
                if (this.formTypeFilter && uf.form_type !== this.formTypeFilter) return false;
                if (!this.matchesDateRange(uf.created_iso)) return false;
                return true;
            });
        },

        filteredKilat() {
            const q = (this.search || '').trim().toLowerCase();
            return this.kilatRows.filter(kc => {
                if (q && !(kc.h || '').includes(q)) return false;
                if (this.billingFilter && kc.scheme_key !== this.billingFilter) return false;
                if (this.paymentFilter && kc.payment_key !== this.paymentFilter) return false;
                if (!this.matchesDateRange(kc.deadline_iso)) return false;
                return true;
            });
        },

        filteredDaily() {
            const q = (this.search || '').trim().toLowerCase();
            return this.dailyRows.filter(dc => {
                if (this.dailyDate && dc.date_iso !== this.dailyDate) return false;
                if (q && !(dc.h || '').includes(q)) return false;
                return true;
            });
        },

        rowsForTab(tabKey) {
            if (tabKey === 'belum_dibooking') return this.filteredUnbooked();
            if (tabKey === 'kilat') return this.filteredKilat();
            if (tabKey === 'daily_psikotes') return this.filteredDaily();
            return this.rows.filter(r => {
                if (!this.matchesBookingFilters(r)) return false;
                if (tabKey === 'belum_bayar') return !!r.u;
                if (this.rowStage(r) !== tabKey) return false;
                if (tabKey === 'terkirim' && !this.dateFrom && !this.dateTo && !(this.search || '').trim()) {
                    if (this.deliveredScope === 'bulan_ini') return r.ym === this.currentMonthYm;
                    if (this.deliveredScope === 'bulan_lalu') return r.ym === this.prevMonthYm;
                }
                return true;
            });
        },

        tabCount(tabKey) {
            return this.rowsForTab(tabKey).length;
        },

        toggleDailySort(col) {
            if (this.dailySortCol !== col) {
                this.dailySortCol = col;
                this.dailySortDir = 'asc';
            } else if (this.dailySortDir === 'asc') {
                this.dailySortDir = 'desc';
            } else {
                this.dailySortCol = null;
                this.dailySortDir = 'asc';
            }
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

        toggleKilatSort(col) {
            if (this.kilatSortCol !== col) {
                this.kilatSortCol = col;
                this.kilatSortDir = 'asc';
            } else if (this.kilatSortDir === 'asc') {
                this.kilatSortDir = 'desc';
            } else {
                this.kilatSortCol = null;
                this.kilatSortDir = 'asc';
            }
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

        compareValues(av, bv, isNumeric, dir) {
            if (isNumeric) {
                const aNull = av === null || av === undefined || av === '';
                const bNull = bv === null || bv === undefined || bv === '';
                if (aNull !== bNull) return aNull ? 1 : -1;
                if (aNull && bNull) return 0;
                return (Number(av) - Number(bv)) * dir;
            }
            const as = String(av ?? '').trim();
            const bs = String(bv ?? '').trim();
            const aEmpty = as === '' || as === '-';
            const bEmpty = bs === '' || bs === '-';
            if (aEmpty !== bEmpty) return aEmpty ? 1 : -1;
            return as.localeCompare(bs, 'id', { sensitivity: 'base' }) * dir;
        },

        sortedFilteredUnbooked() {
            const list = this.filteredUnbooked();
            if (!this.unbookedSortCol) return list;
            const col = this.unbookedSortCol;
            const dir = this.unbookedSortDir === 'asc' ? 1 : -1;
            const isNum = col === 'created_ts';
            return [...list].sort((a, b) => this.compareValues(a[col], b[col], isNum, dir));
        },

        sortedFilteredKilat() {
            const list = this.filteredKilat();
            if (!this.kilatSortCol) return list;
            const col = this.kilatSortCol;
            const dir = this.kilatSortDir === 'asc' ? 1 : -1;
            const isNum = col === 'deadline_ts' || col === 'days_left';
            return [...list].sort((a, b) => this.compareValues(a[col], b[col], isNum, dir));
        },

        sortedFilteredDaily() {
            const list = this.filteredDaily();
            if (!this.dailySortCol) return list;
            const col = this.dailySortCol;
            const dir = this.dailySortDir === 'asc' ? 1 : -1;
            const isNum = col === 'date_ts';
            return [...list].sort((a, b) => this.compareValues(a[col], b[col], isNum, dir));
        },

        sortedFilteredRows() {
            const list = this.rowsForTab(this.activeTab);
            if (!this.sortCol) return list;
            const col = this.sortCol;
            const dir = this.sortDir === 'asc' ? 1 : -1;
            const isNum = col === 'date_ts' || col === 'deadline_ts';
            return [...list].sort((a, b) => this.compareValues(a[col], b[col], isNum, dir));
        },
    };
}
</script>
@endsection
