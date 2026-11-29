@extends('layouts.dashboard')

@section('title', 'Layanan Konseling — UC PSC')
@section('page-title', 'Layanan Konseling')
@section('page-subtitle', 'Kelola antrean formulir, jadwal sesi, dan pembayaran klien konseling dalam satu ruang kerja')
@section('lock_viewport', '1')

@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $isAdminOrStaff = $isAdmin || auth()->user()->isStaff();
    $nowServerMs = (int) (now('Asia/Jakarta')->getTimestamp() * 1000);

    $preparedRows = $counselingBookings->map(function ($booking) use ($statusLabels, $nowServerMs, $isAdmin) {
        $tanggalText = $booking->tanggal_dijadwalkan
            ? $booking->tanggal_dijadwalkan->format('d/m/Y')
            : '-';
        $tanggalTs = $booking->tanggal_dijadwalkan
            ? (int) $booking->tanggal_dijadwalkan->copy()->startOfDay()->getTimestamp()
            : null;
        $jamMulaiText = $booking->session_start ? substr((string) $booking->session_start, 0, 5) : '-';
        $jamSelesaiText = $booking->session_end ? substr((string) $booking->session_end, 0, 5) : '-';

        $startTs = null;
        $endTs = null;
        if ($booking->tanggal_dijadwalkan && $booking->session_start) {
            $dateStr = $booking->tanggal_dijadwalkan->format('Y-m-d');
            $startCarbon = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$jamMulaiText}", 'Asia/Jakarta');
            $startTs = (int) ($startCarbon->getTimestamp() * 1000);

            if ($booking->session_end) {
                $endCarbon = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$jamSelesaiText}", 'Asia/Jakarta');
                if ($endCarbon->lessThan($startCarbon)) {
                    $endCarbon->addDay();
                }
                $endTs = (int) ($endCarbon->getTimestamp() * 1000);
            }
        }

        $rawPackage = trim((string) ($booking->service_package_name ?? ''));
        $rawLower = strtolower($rawPackage);
        $modeKey = str_contains($rawLower, 'online')
            ? 'online'
            : (str_contains($rawLower, 'offline') ? 'offline' : '');

        $paketText = $rawPackage !== '' ? $rawPackage : '-';

        $statusKey = (string) ($booking->status ?: 'data_masuk');
        $statusLabel = $statusLabels[$statusKey] ?? ucfirst(str_replace('_', ' ', $statusKey));

        $scheme = $booking->billing_scheme ?: 'v';
        $isCancelled = $statusKey === 'batal';
        $isRekapScheme = in_array($scheme, ['I', 'R'], true);
        $isFreeScheme = $scheme === '-';
        $isBasePaid = in_array($booking->payment_workflow_status, ['lunas', 'lunas_overtime'], true);
        $hasOvertime = (bool) $booking->is_overtime;
        $isOtPaid = $booking->overtime_payment_status === 'lunas';

        $isRealizedOrCompleted = in_array($statusKey, ['selesai', 'perlu_bayar_overtime', 'perlu_sesi_lanjutan'], true);
        $hasSchedulePairing = !empty($booking->tanggal_dijadwalkan) && !empty($booking->session_start) && !empty($booking->counselor_id);
        $isWaitingBooking = !$isRealizedOrCompleted && !$hasSchedulePairing;

        $isBaseUnpaid = !$isCancelled && !$isFreeScheme && !$isRekapScheme && !$isBasePaid;
        $isOtUnpaid = !$isCancelled && !$isFreeScheme && !$isRekapScheme && $hasOvertime && !$isOtPaid;
        $isUnpaidDirect = (!$isWaitingBooking && $isBaseUnpaid) || $isOtUnpaid;

        if ($isCancelled) {
            $basePaymentLabel = 'Dibatalkan';
        } elseif ($isFreeScheme) {
            $basePaymentLabel = 'Gratis';
        } elseif ($scheme === 'I') {
            $basePaymentLabel = 'Rekap Internal (I)';
        } elseif ($scheme === 'R') {
            $basePaymentLabel = 'Rekap Perusahaan (R)';
        } elseif ($isBasePaid) {
            $basePaymentLabel = 'Lunas';
        } elseif ($booking->payment_workflow_status === 'menunggu_bayar') {
            $basePaymentLabel = 'Menunggu Pembayaran';
        } elseif ($booking->payment_workflow_status === 'draft_ke_finance') {
            $basePaymentLabel = 'Diajukan ke Finance';
        } else {
            $basePaymentLabel = 'Belum Bayar';
        }

        if (!$hasOvertime || $isCancelled) {
            $overtimePaymentLabel = '-';
        } elseif ($isFreeScheme) {
            $overtimePaymentLabel = 'Gratis';
        } elseif ($scheme === 'I') {
            $overtimePaymentLabel = 'Rekap Internal (I)';
        } elseif ($scheme === 'R') {
            $overtimePaymentLabel = 'Rekap Perusahaan (R)';
        } elseif ($isOtPaid) {
            $overtimePaymentLabel = 'Lunas';
        } elseif ($booking->overtime_payment_status === 'menunggu_bayar') {
            $overtimePaymentLabel = 'Menunggu Pembayaran';
        } elseif ($booking->overtime_payment_status === 'menunggu_nota') {
            $overtimePaymentLabel = 'Pengajuan Nota OT';
        } elseif ($booking->overtime_payment_status === 'draft_ke_finance') {
            $overtimePaymentLabel = 'Diajukan ke Finance';
        } else {
            $overtimePaymentLabel = 'Belum Lunas';
        }

        $counselorName = $booking->counselor ? $booking->counselor->name : '-';
        $searchHaystack = mb_strtolower(implode(' ', [
            $booking->id,
            $booking->display_client_name,
            $counselorName,
            $paketText,
            $statusLabel,
            $basePaymentLabel,
            $overtimePaymentLabel,
            $tanggalText,
            $jamMulaiText,
            $jamSelesaiText,
        ]));

        $monthKey = $booking->tanggal_dijadwalkan
            ? $booking->tanggal_dijadwalkan->format('Y-m')
            : ($booking->created_at ? $booking->created_at->format('Y-m') : '');

        return [
            'id' => $booking->id,
            'url' => route('bookings.show', $booking),
            'tanggal_text' => $tanggalText,
            'tanggal_ts' => $tanggalTs,
            'ym' => $monthKey,
            'jam_mulai_text' => $jamMulaiText,
            'jam_selesai_text' => $jamSelesaiText,
            'client_name' => $booking->display_client_name,
            'counselor_id' => $booking->counselor_id ? (string) $booking->counselor_id : '',
            'counselor_name' => $counselorName,
            'paket_text' => $paketText,
            'mode_key' => $modeKey,
            'status_key' => $statusKey,
            'status_label' => $statusLabel,
            'base_payment_label' => $basePaymentLabel,
            'overtime_payment_label' => $overtimePaymentLabel,
            'h' => $searchHaystack,
            's' => $statusKey,
            'w' => $isWaitingBooking,
            'u' => $isUnpaidDirect,
            'ub' => $isBaseUnpaid,
            'uo' => $isOtUnpaid,
            'rk' => $isRekapScheme,
            'st' => $startTs,
            'et' => $endTs,
            'c' => $booking->counselor_id ? (string) $booking->counselor_id : '',
            'md' => $modeKey,
        ];
    })->values();

    $preparedUnbookedForms = $unbookedCounselingForms->map(function ($uf) {
        $prefRaw = trim((string) ($uf->service_preference ?? ''));
        $prefLower = strtolower($prefRaw);
        $modeKey = str_contains($prefLower, 'online')
            ? 'online'
            : (str_contains($prefLower, 'offline') ? 'offline' : '');
        $prefLabel = $prefRaw !== '' ? ucfirst(strtolower($prefRaw)) : '-';
        $createdText = $uf->created_at ? $uf->created_at->format('d/m/Y H:i') : '-';
        $createdFullId = $uf->created_at ? $uf->created_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-';
        $createdIso = $uf->created_at ? $uf->created_at->format('Y-m-d') : now()->toDateString();

        $haystack = mb_strtolower(implode(' ', [
            $uf->client_name,
            $uf->form_type_label,
            $prefLabel,
            $uf->ticket_number,
            $createdText,
        ]));

        $cl = $uf->client;
        $jobTitle = $cl?->occupation;
        if ($jobTitle && str_contains($jobTitle, ' - ')) {
            $jobTitle = trim(explode(' - ', $jobTitle)[0]);
        }
        $formattedDob = trim(
            ($cl?->birth_place ?? '')
            . ($cl?->dob ? (($cl?->birth_place ? ', ' : '') . $cl->dob->locale('id')->isoFormat('D MMMM Y')) : '')
        ) ?: '-';

        return [
            'id' => $uf->id,
            'client_id' => (int) $uf->client_id,
            'client_name' => $uf->client_name,
            'client_phone' => $cl?->phone ?: '-',
            'client_email' => $cl?->email ?: '-',
            'client_gender' => $cl?->gender_label ?: '-',
            'client_birth_place' => $cl?->birth_place ?: '-',
            'client_dob_only' => $cl?->dob ? $cl->dob->locale('id')->isoFormat('D MMMM Y') : '-',
            'client_dob' => $formattedDob,
            'client_education' => $cl?->education_label ?? ($cl?->education ?: '-'),
            'client_religion' => $cl?->religion_label ?: '-',
            'client_company' => $cl?->company_name ?: ($cl?->pic_name ?: '-'),
            'client_occupation' => $jobTitle ?: '-',
            'client_address' => $cl?->address ?: '-',
            'client_profile_url' => $uf->client_id ? route('clients.show', $uf->client_id) : '',
            'client_counseling_type' => (string) ($cl?->counseling_type ?? $prefRaw),
            'form_type_label' => $uf->form_type_label,
            'pref_label' => $prefLabel,
            'mode_key' => $modeKey,
            'created_text' => $createdText,
            'created_full_id' => $createdFullId,
            'created_iso' => $createdIso,
            'ym' => $uf->created_at ? $uf->created_at->format('Y-m') : '',
            'created_ts' => $uf->created_at ? (int) $uf->created_at->getTimestamp() : 0,
            'staff_url' => route('incoming-forms.index', ['search' => $uf->ticket_number, 'open' => $uf->id]),
            'haystack' => $haystack,
        ];
    })->values();

    $monthFilterOptions = [
        '01' => 'Januari',
        '02' => 'Februari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember',
    ];

    $currentYearNow = (int) now('Asia/Jakarta')->format('Y');
    $dataYears = collect([$currentYearNow])
        ->merge($preparedRows->pluck('ym'))
        ->merge($preparedUnbookedForms->pluck('ym'))
        ->map(function ($ym) {
            if (is_int($ym)) return $ym;
            if (is_string($ym) && preg_match('/^(\d{4})/', $ym, $m)) return (int) $m[1];
            return null;
        })
        ->filter()
        ->values();
    $minYear = min(2024, (int) ($dataYears->min() ?? $currentYearNow));
    $maxYear = max($currentYearNow + 1, (int) ($dataYears->max() ?? $currentYearNow));
    $yearFilterOptions = collect(range($minYear, $maxYear))
        ->merge($dataYears)
        ->unique()
        ->sortDesc()
        ->values()
        ->all();

    $rawReqMonth = trim((string) request('month', ''));
    $rawReqYear = trim((string) request('year', ''));
    if (preg_match('/^(\d{4})-(\d{2})$/', $rawReqMonth, $ymMatch)) {
        if ($rawReqYear === '') $rawReqYear = $ymMatch[1];
        $rawReqMonth = $ymMatch[2];
    }
    $initialMonth = array_key_exists($rawReqMonth, $monthFilterOptions) ? $rawReqMonth : '';
    $initialYear = preg_match('/^\d{4}$/', $rawReqYear) ? $rawReqYear : '';

    $rawReqCounselors = (string) request('counselors', request('counselor', ''));
    $initialCounselors = collect(explode(',', $rawReqCounselors))
        ->map(fn ($id) => trim($id))
        ->filter(fn ($id) => $id !== '' && ctype_digit($id))
        ->unique()
        ->values()
        ->all();

    $allCounselorOptions = ($allRegisteredCounselors ?? $activeCounselors)->map(fn ($c) => [
        'id' => (string) $c->id,
        'name' => $c->name,
        'is_active' => ($c->status ?? 'active') === 'active',
    ])->values();

    $stageTabs = [];
    if ($isAdminOrStaff) {
        $stageTabs[] = ['key' => 'belum_dibooking', 'label' => 'Formulir Masuk', 'empty' => 'Semua formulir pendaftaran Konseling sudah dibuatkan booking.'];
    }
    $stageTabs[] = ['key' => 'menunggu_jadwal', 'label' => 'Menunggu Jadwal', 'empty' => 'Tidak ada sesi konseling yang menunggu penjadwalan.'];
    $stageTabs[] = ['key' => 'terbooking', 'label' => 'Terbooking', 'empty' => 'Belum ada sesi konseling terbooking yang menunggu waktu pelaksanaan.'];
    $stageTabs[] = ['key' => 'sedang_berjalan', 'label' => 'Sedang Berjalan', 'empty' => 'Tidak ada sesi konseling yang sedang berjalan saat ini.'];
    if ($isAdmin) {
        $stageTabs[] = ['key' => 'belum_bayar', 'label' => 'Belum Bayar', 'empty' => 'Seluruh tagihan layanan konseling reguler dan overtime telah lunas.'];
    }
    $stageTabs[] = ['key' => 'selesai', 'label' => 'Selesai', 'empty' => 'Belum ada sesi konseling yang berstatus selesai & lunas.'];

    $requestedTab = (string) request('tab', '');
    $validTabKeys = array_column($stageTabs, 'key');
    $fallbackDefaultTab = $isAdminOrStaff ? 'belum_dibooking' : 'menunggu_jadwal';
    $defaultTab = in_array($requestedTab, $validTabKeys, true) ? $requestedTab : $fallbackDefaultTab;
    $defaultTabLabel = collect($stageTabs)->firstWhere('key', $defaultTab)['label'] ?? 'Formulir Masuk';

    $workspaceConfig = [
        'initialTab' => $defaultTab,
        'tabs' => $stageTabs,
        'rows' => $preparedRows,
        'unbookedRows' => $preparedUnbookedForms,
        'counselors' => $activeCounselors->map(fn ($c) => ['id' => (string) $c->id, 'name' => $c->name])->values(),
        'allCounselorOptions' => $allCounselorOptions,
        'isAdmin' => $isAdmin,
        'isAdminOrStaff' => $isAdminOrStaff,
        'initialSearch' => (string) request('search', ''),
        'initialMonth' => $initialMonth,
        'initialYear' => $initialYear,
        'initialCounselors' => $initialCounselors,
        'routes' => [
            'store' => route('bookings.store'),
            'detailJsonTemplate' => route('bookings.detail-json', ['booking' => '__ID__']),
            'quickActionTemplate' => route('bookings.quick-action', ['booking' => '__ID__']),
            'modalData' => route('bookings.modal-data'),
        ],
        'hasValidationErrors' => isset($errors) && $errors->any(),
        'oldEditingBookingId' => (int) old('editing_booking_id', 0),
    ];
@endphp

<div class="flex flex-col lg:flex-1 lg:min-h-0 gap-3.5"
     x-data="counselingWorkspace(@js($workspaceConfig))"
     @keydown.escape.window="handleEscapeKey()">

    {{-- Banner Pending Biography Form (jika ada & Admin) --}}
    @if(!empty($pendingBiographyCount) && $pendingBiographyCount > 0)
    <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shrink-0">
        <p class="text-xs font-medium text-black">
            Terdapat {{ $pendingBiographyCount }} booking masuk dari Biography Form (English) yang belum diklasifikasikan ke Layanan Konseling atau Psikotes.
        </p>
        <a href="{{ route('bookings.index', ['kategori' => 'pending']) }}" class="text-xs font-semibold text-purple-deep hover:underline whitespace-nowrap">
            Tentukan Layanan &rarr;
        </a>
    </div>
    @endif

    {{-- 1. TOOLBAR FILTER SERAGAM (h-[42px]) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
            <div class="relative w-full sm:w-96">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" x-model="search" placeholder="Cari klien, psikolog, paket, atau ID..."
                       class="w-full h-[42px] pl-10 pr-9 glass-input rounded-lg text-sm font-medium text-black placeholder:text-slate-400 text-ellipsis focus:outline-none focus:ring-2 focus:ring-purple-deep">
                <button type="button" x-show="search.length > 0" x-cloak @click="search = ''"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-purple-deep transition cursor-pointer" title="Hapus pencarian">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <select x-model="monthFilter" aria-label="Filter Bulan"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Bulan</option>
                @foreach($monthFilterOptions as $mKey => $mLabel)
                    <option value="{{ $mKey }}">{{ $mLabel }}</option>
                @endforeach
            </select>

            <select x-model="yearFilter" aria-label="Filter Tahun"
                    class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                <option value="">Semua Tahun</option>
                @foreach($yearFilterOptions as $yr)
                    <option value="{{ $yr }}">{{ $yr }}</option>
                @endforeach
            </select>

            @if($isAdminOrStaff && $allCounselorOptions->isNotEmpty())
            <div class="relative" x-show="activeTab !== 'belum_dibooking'" x-cloak
                 @click.outside="counselorMenuOpen = false" @keydown.escape.window="counselorMenuOpen = false">
                <button type="button"
                        @click="counselorMenuOpen = !counselorMenuOpen"
                        :aria-expanded="counselorMenuOpen.toString()"
                        aria-haspopup="listbox"
                        class="h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer inline-flex items-center justify-between gap-2.5 min-w-[178px] max-w-[260px]">
                    <span class="truncate" x-text="counselorFilterLabel()">Semua Psikolog</span>
                    <svg class="w-4 h-4 text-slate-500 shrink-0 transition-transform duration-150" :class="counselorMenuOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>

                <div x-show="counselorMenuOpen" x-cloak
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute left-0 top-full mt-1.5 min-w-[290px] w-max max-w-[360px] bg-white rounded-xl border border-[#EDE1FA] shadow-lg z-40 overflow-hidden">
                    <div class="p-1.5 space-y-0.5 max-h-72 overflow-y-auto custom-scrollbar">
                        <template x-for="opt in allCounselorOptions" :key="opt.id">
                            <label class="flex items-center justify-between gap-3 px-3 py-2 rounded-lg hover:bg-purple-50/70 transition cursor-pointer select-none">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <input type="checkbox"
                                           :checked="selectedCounselors.includes(opt.id)"
                                           @change="toggleCounselorFilter(opt.id)"
                                           class="w-4 h-4 rounded border-[#D9C2F0] accent-purple-deep cursor-pointer shrink-0">
                                    <span class="text-sm font-medium text-black truncate" x-text="opt.name"></span>
                                </span>
                                <span x-show="!opt.is_active" class="text-xs font-medium text-slate-400 shrink-0 whitespace-nowrap">Nonaktif</span>
                            </label>
                        </template>
                    </div>
                    <div class="px-3 py-2 bg-slate-50/80 border-t border-[#F3EAFB] flex items-center justify-between gap-2 text-xs font-medium">
                        <button type="button" @click="selectAllCounselors()"
                                class="text-purple-deep hover:underline cursor-pointer">
                            Pilih Semua
                        </button>
                        <button type="button" x-show="selectedCounselors.length > 0" @click="selectedCounselors = []"
                                class="text-slate-500 hover:text-purple-deep cursor-pointer">
                            Hapus Pilihan
                        </button>
                    </div>
                </div>
            </div>
            @endif

            <button type="button" x-show="hasActiveFilters()" x-cloak @click="resetFilters()"
                    class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition cursor-pointer whitespace-nowrap">
                Reset
            </button>
        </div>
    </div>

    {{-- 2. SATU RUANG KERJA TABEL UTAMA (2-HEAD: UNGU -> TAB TAHAP -> ABU-ABU -> PUTIH, VIEWPORT-LOCKED) --}}
    <section class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col lg:flex-1 lg:min-h-0">
        {{-- Card Title Bar (Ungu Brand) --}}
        <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3 shrink-0">
            <h2 class="text-sm font-semibold text-white tracking-tight" x-text="activeTabTitle()">{{ $defaultTabLabel }}</h2>
            <span class="text-xs font-medium text-white/90 whitespace-nowrap" x-text="activeTabCountLabel()"></span>
        </div>

        {{-- Segmented Stage Tab Bar (Pengganti 6 KPI Cards + 6 Tabel Bertumpuk) --}}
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

        {{-- Tabel Kontekstual Tunggal (1 <table>, 2-Head: Ungu -> Abu-abu -> Putih, Pure Text Cells) --}}
        <div class="overflow-auto custom-scrollbar flex-1 min-h-0 bg-white">
            <table class="w-full text-[13px] font-medium">
                <thead class="sticky top-0 z-10 bg-slate-100">
                    @if($isAdminOrStaff)
                    <tr x-show="activeTab === 'belum_dibooking'" x-cloak class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                        <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                        @foreach([
                            'client_name' => 'Nama Klien',
                            'form_type_label' => 'Jenis Formulir',
                            'pref_label' => 'Media Konseling',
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
                    @endif

                    <tr x-show="activeTab !== 'belum_dibooking'" x-cloak class="bg-slate-100 text-slate-700 border-b border-slate-200 select-none">
                        <th class="px-4 py-3 text-center whitespace-nowrap font-semibold w-12">No.</th>
                        @foreach([
                            ['key' => 'klien', 'label' => 'Nama Klien', 'center' => false, 'cond' => 'true'],
                            ['key' => 'psikolog', 'label' => 'Nama Psikolog', 'center' => false, 'cond' => 'true'],
                            ['key' => 'tanggal', 'label' => 'Tanggal Sesi', 'center' => true, 'cond' => 'true'],
                            ['key' => 'jam_mulai', 'label' => 'Jam Mulai', 'center' => true, 'cond' => 'true'],
                            ['key' => 'jam_selesai', 'label' => 'Jam Selesai', 'center' => true, 'cond' => 'true'],
                            ['key' => 'tipe', 'label' => 'Paket Layanan', 'center' => false, 'cond' => 'true'],
                            ['key' => 'status', 'label' => 'Tahap Sesi', 'center' => false, 'cond' => 'showStageCol()'],
                        ] as $col)
                        <th x-show="{{ $col['cond'] }}" class="px-4 py-3 {{ $col['center'] ? 'text-center' : 'text-left' }} whitespace-nowrap">
                            @if($col['center'])
                            <span class="inline-flex items-center justify-center">
                                <span class="w-4 shrink-0" aria-hidden="true"></span>
                                <button type="button"
                                        @click="toggleSort('{{ $col['key'] }}')"
                                        :class="sortCol === '{{ $col['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md transition cursor-pointer">
                                    <span>{{ $col['label'] }}</span>
                                    <span class="w-2.5 text-center" :class="sortCol === '{{ $col['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                          x-text="sortCol === '{{ $col['key'] }}' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                                </button>
                            </span>
                            @else
                            <button type="button"
                                    @click="toggleSort('{{ $col['key'] }}')"
                                    :class="sortCol === '{{ $col['key'] }}' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                <span>{{ $col['label'] }}</span>
                                <span :class="sortCol === '{{ $col['key'] }}' ? 'text-purple-deep' : 'text-slate-400'"
                                      x-text="sortCol === '{{ $col['key'] }}' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                            @endif
                        </th>
                        @endforeach
                        @if($isAdminOrStaff)
                        <th x-show="showBasePaymentCol()" class="px-4 py-3 text-left whitespace-nowrap">
                            <button type="button"
                                    @click="toggleSort('bayar_konseling')"
                                    :class="sortCol === 'bayar_konseling' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                <span>Bayar Konseling</span>
                                <span :class="sortCol === 'bayar_konseling' ? 'text-purple-deep' : 'text-slate-400'"
                                      x-text="sortCol === 'bayar_konseling' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                        </th>
                        <th x-show="showOvertimePaymentCol()" class="px-4 py-3 text-left whitespace-nowrap">
                            <button type="button"
                                    @click="toggleSort('bayar_overtime')"
                                    :class="sortCol === 'bayar_overtime' ? 'bg-purple-deep/10 text-purple-deep font-bold' : 'text-slate-700 hover:text-purple-deep font-semibold'"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 -mx-2 rounded-md transition cursor-pointer">
                                <span>Bayar Overtime</span>
                                <span :class="sortCol === 'bayar_overtime' ? 'text-purple-deep' : 'text-slate-400'"
                                      x-text="sortCol === 'bayar_overtime' ? (sortDir === 'asc' ? '↑' : '↓') : '↕'">↕</span>
                            </button>
                        </th>
                        @endif
                    </tr>
                </thead>

                {{-- BODY A: FORMULIR MASUK (BELUM DIBOOKING) --}}
                @if($isAdminOrStaff)
                <tbody x-show="activeTab === 'belum_dibooking'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                    <template x-for="(uf, idx) in sortedFilteredUnbooked()" :key="uf.id">
                        <tr @click="openUnbookedDrawer(uf)"
                            :class="(drawerOpen && drawerMode === 'create' && activeFormId === uf.id) ? 'bg-purple-50/80' : 'hover:bg-slate-100 active:bg-slate-200'"
                            class="table-row-clickable transition-colors duration-150 cursor-pointer">
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="idx + 1"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.client_name"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.form_type_label"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.pref_label"></td>
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="uf.created_text"></td>
                        </tr>
                    </template>
                    <tr x-show="sortedFilteredUnbooked().length === 0" x-cloak>
                        <td colspan="5" class="px-4 py-12 text-center text-slate-400 text-xs font-medium bg-white" x-text="activeTabEmptyText()"></td>
                    </tr>
                </tbody>
                @endif

                {{-- BODY B: BOOKING LAYANAN KONSELING --}}
                <tbody x-show="activeTab !== 'belum_dibooking'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                    <template x-for="(row, rIdx) in sortedActiveRows()" :key="row.id">
                        <tr @click="openBookingDrawer(row.id)"
                            :class="(drawerOpen && drawerMode === 'edit' && editingBookingId === row.id) ? 'bg-purple-50/80' : 'hover:bg-slate-100 active:bg-slate-200'"
                            class="table-row-clickable transition-colors duration-150 cursor-pointer">
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="rIdx + 1"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium" x-text="row.client_name"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.counselor_name"></td>
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.tanggal_text"></td>
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.jam_mulai_text"></td>
                            <td class="px-4 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap" x-text="row.jam_selesai_text"></td>
                            <td class="px-4 py-3.5 text-black text-[13px] font-medium" x-text="row.paket_text"></td>
                            <td x-show="showStageCol()" class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="stageDisplayLabel(row)"></td>
                            @if($isAdminOrStaff)
                            <td x-show="showBasePaymentCol()" class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.base_payment_label"></td>
                            <td x-show="showOvertimePaymentCol()" class="px-4 py-3.5 text-black text-[13px] font-medium whitespace-nowrap" x-text="row.overtime_payment_label"></td>
                            @endif
                        </tr>
                    </template>
                    <tr x-show="sortedActiveRows().length === 0" x-cloak>
                        <td colspan="{{ $isAdminOrStaff ? 10 : 8 }}" class="px-4 py-12 text-center text-slate-400 text-xs font-medium bg-white" x-text="activeTabEmptyText()"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- ===================================================================== --}}
    {{-- 3. MODAL TENGAH LANDSCAPE (3 KOLOM KIRI -> KANAN TANPA SCROLL)        --}}
    {{-- STRICT RULE 1: Backdrop TIDAK boleh menutup modal & TANPA border putih--}}
    {{-- ===================================================================== --}}
    <template x-teleport="body">
        <div x-show="drawerOpen" x-cloak
             role="dialog" aria-modal="true"
             class="fixed inset-0 z-[100] bg-[#1E0F3A]/45 backdrop-blur-[2px] flex items-center justify-center p-2 sm:p-2.5"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">

            <div x-show="drawerOpen"
                 x-transition:enter="transition ease-out duration-150 transform"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-100 transform"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 :class="canViewBilling ? 'max-w-[96vw] lg:max-w-[calc(95vw/0.765)]' : 'max-w-[95vw] lg:max-w-[calc(82vw/0.765)]'"
                 class="relative w-full max-h-[95vh] lg:max-h-[calc(94vh/0.765)] bg-white rounded-2xl shadow-[0_30px_70px_rgba(74,35,128,0.22)] flex flex-col overflow-hidden">

                {{-- Notifikasi Peringatan Area Terkunci (Muncul di Dalam Modal) --}}
                <div x-show="lockedHintVisible" x-cloak
                     x-transition:enter="transition ease-out duration-200 transform"
                     x-transition:enter-start="opacity-0 -translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150 transform"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-2"
                     role="alert"
                     class="absolute top-[76px] left-1/2 -translate-x-1/2 z-30 w-[min(92%,640px)] bg-amber-600/95 text-white rounded-xl px-4 py-3 shadow-lg shadow-amber-600/20 backdrop-blur-md flex items-center gap-3 pointer-events-auto">
                    <div class="w-7 h-7 rounded-lg bg-white/20 flex items-center justify-center shrink-0">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </div>
                    <p class="flex-1 text-sm font-medium leading-snug">Lengkapi 4 pilihan Paket Layanan (Jenis, Metode, Klien, Kategori) terlebih dahulu agar Penjadwalan Konseling dan Pembayaran bisa diisi.</p>
                    <button type="button" @click="lockedHintVisible = false" class="text-white/80 hover:text-white p-1 rounded-md hover:bg-white/10 transition cursor-pointer shrink-0" title="Tutup">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                {{-- Modal Header (Tanpa Nama Klien — Sesuai Aksi + Subteks Kontekstual) --}}
                <div class="px-6 py-3.5 bg-purple-deep/95 text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="min-w-0 flex flex-wrap items-baseline gap-x-3 gap-y-0.5">
                        <h3 class="text-lg sm:text-xl font-bold text-white truncate"
                            x-text="drawerMode === 'create' ? 'Buat Booking Konseling' : (canEdit ? 'Detail & Atur Booking Konseling' : 'Detail Booking Konseling')"></h3>
                        <span class="text-xs font-medium text-purple-200 truncate"
                              x-text="drawerMode === 'create'
                                  ? ((form.formTypeLabel && form.formTypeLabel !== '-' ? form.formTypeLabel : 'Formulir Masuk') + (form.servicePreferenceLabel && form.servicePreferenceLabel !== '-' ? ' · Preferensi: ' + form.servicePreferenceLabel : ''))
                                  : (computedDrawerStageLabel() + (form.servicePreferenceLabel && form.servicePreferenceLabel !== '-' ? ' · Preferensi: ' + form.servicePreferenceLabel : ''))"></span>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0">
                        <a x-show="form.clientProfileUrl" x-cloak :href="form.clientProfileUrl"
                           class="h-9 px-4 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-semibold transition inline-flex items-center gap-1.5 whitespace-nowrap">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span>Profil Klien</span>
                        </a>
                        <button type="button" @click="requestCloseDrawer()" aria-label="Tutup modal"
                                class="w-9 h-9 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer shrink-0">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Loading / Error State --}}
                <div x-show="drawerLoading" x-cloak class="flex-1 flex flex-col items-center justify-center p-12 text-center gap-3 min-h-[260px]">
                    <div class="w-8 h-8 border-2 border-purple-deep border-t-transparent rounded-full animate-spin"></div>
                    <p class="text-sm font-medium text-slate-500">Memuat detail booking konseling...</p>
                </div>

                <div x-show="!drawerLoading && drawerError" x-cloak class="flex-1 p-6">
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 flex items-center justify-between gap-4">
                        <p class="text-sm font-medium text-black" x-text="drawerError"></p>
                        <button type="button" @click="closeDrawerForce()"
                                class="px-4 py-2 rounded-lg bg-white border border-[#D9C2F0] text-purple-deep text-xs font-semibold hover:bg-purple-50 cursor-pointer shrink-0">
                            Tutup
                        </button>
                    </div>
                </div>

                {{-- Form Body Landscape (Kiri -> Tengah -> Kanan, Tanpa 3 Sub-Tab) --}}
                <form x-show="!drawerLoading && !drawerError"
                      x-ref="drawerForm"
                      method="POST"
                      :action="drawerMode === 'edit' ? form.updateUrl : routes.store"
                      @submit="if (!isPackageComplete()) { $event.preventDefault(); showLockedHint(); return; }"
                      class="flex-1 min-h-0 flex flex-col overflow-hidden">
                    @csrf
                    <template x-if="drawerMode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <input type="hidden" name="from_modal" value="1">
                    <input type="hidden" name="return_tab" :value="activeTab">
                    <input type="hidden" name="require_counseling_package" value="1">
                    <input type="hidden" name="editing_booking_id" :value="editingBookingId || ''">
                    <input type="hidden" name="client_id" :value="form.clientId">
                    <input type="hidden" name="client_form_id" :value="form.clientFormId || ''">
                    <input type="hidden" name="kategori" value="konseling">
                    <input type="hidden" name="counseling_type" :value="fullCounselingTitle()">
                    <input type="hidden" name="price" :value="resolvedCounselingPrice()">
                    <input type="hidden" name="overtime_price" :value="resolvedCounselingPrice()">
                    <input type="hidden" name="tanggal_booking_dibuat" :value="form.tanggalBookingDibuat">
                    <input type="hidden" name="status" :value="form.bookingStatus">

                    <div class="flex-1 min-h-0 overflow-y-auto custom-scrollbar p-4 sm:p-5 space-y-4 bg-[#FAF8FD]">
                        @if(isset($errors) && $errors->any())
                            <div class="bg-slate-50 border border-red-200 rounded-xl p-4 space-y-1">
                                <p class="text-xs font-semibold text-red-600">Mohon periksa isian berikut:</p>
                                <ul class="list-disc list-inside text-xs font-medium text-black space-y-0.5">
                                    @foreach($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- GRID 4 KOLOM LANDSCAPE: BIODATA KLIEN | PAKET LAYANAN | PENJADWALAN KONSELING | PEMBAYARAN --}}
                        <div class="grid grid-cols-1 gap-4 items-stretch"
                             :class="canViewBilling ? 'lg:grid-cols-2 xl:grid-cols-4' : 'lg:grid-cols-3'">

                            {{-- ================================================= --}}
                            {{-- KOLOM 1: BIODATA KLIEN (1x1, TEMPAT & TGL LAHIR 1x2) --}}
                            {{-- ================================================= --}}
                            <div class="bg-white rounded-xl border border-[#EDE1FA] p-4 flex flex-col gap-2">
                                <div class="pb-2 border-b border-[#F3EAFB] flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-semibold uppercase tracking-wider text-purple-deep">Biodata Klien</h4>
                                    <span x-show="drawerMode === 'edit'" class="text-xs font-medium text-slate-500 truncate" x-text="computedDrawerStageLabel()"></span>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">Tanggal Formulir Masuk</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black"
                                         x-text="form.formSubmittedAtDisplay || '-'"></div>
                                </div>

                                <div class="grid grid-cols-5 gap-2">
                                    <div class="col-span-3">
                                        <label class="block text-xs font-medium text-slate-500 mb-0.5">Jenis Formulir</label>
                                        <div class="px-3 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black truncate"
                                             :title="form.formTypeLabel || ''"
                                             x-text="form.formTypeLabel || '-'"></div>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="block text-xs font-medium text-slate-500 mb-0.5">Preferensi Media</label>
                                        <div class="px-3 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black truncate"
                                             x-text="form.servicePreferenceLabel || '-'"></div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">Nama Lengkap</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black"
                                         x-text="form.clientName || '-'"></div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">Jenis Kelamin</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black"
                                         x-text="form.clientGender || '-'"></div>
                                </div>

                                {{-- Tempat Lahir & Tanggal Lahir (Dipisah 1x2) --}}
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-0.5">Tempat Lahir</label>
                                        <div class="px-3 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black truncate"
                                             :title="form.clientBirthPlace || ''"
                                             x-text="form.clientBirthPlace || '-'"></div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-0.5">Tanggal Lahir</label>
                                        <div class="px-3 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black truncate"
                                             :title="form.clientDobOnly || ''"
                                             x-text="form.clientDobOnly || '-'"></div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">Agama / Kepercayaan</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black"
                                         x-text="form.clientReligion || '-'"></div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">No. Telepon / WhatsApp</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black"
                                         x-text="form.clientPhone || '-'"></div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">Alamat Email</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black break-all"
                                         :title="form.clientEmail || ''"
                                         x-text="form.clientEmail || '-'"></div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">Pendidikan Terakhir</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black"
                                         x-text="form.clientEducation || '-'"></div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">Nama Perusahaan</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black"
                                         x-text="form.clientCompany || '-'"></div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">Pekerjaan / Jabatan Saat Ini</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex items-center text-sm font-medium text-black"
                                         x-text="form.clientOccupation || '-'"></div>
                                </div>

                                <div class="flex-1 flex flex-col">
                                    <label class="block text-xs font-medium text-slate-500 mb-0.5">Alamat Domisili</label>
                                    <div class="px-3.5 py-1.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[38px] flex-1 flex items-start text-sm font-medium text-black leading-snug"
                                         x-text="form.clientAddress || '-'"></div>
                                </div>
                            </div>

                            {{-- ================================================= --}}
                            {{-- KOLOM 2: PAKET LAYANAN                            --}}
                            {{-- ================================================= --}}
                            <div class="bg-white rounded-xl border border-[#EDE1FA] p-4 flex flex-col gap-2.5">
                                <div class="pb-2 border-b border-[#F3EAFB] flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-semibold uppercase tracking-wider text-purple-deep">Paket Layanan</h4>
                                    <button type="button"
                                            x-show="(drawerMode === 'create' || canEdit) && (form.jenis || form.metode || form.klien || form.kategori)"
                                            x-cloak
                                            @click="clearPackageSelection()"
                                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] text-xs font-semibold transition cursor-pointer inline-flex items-center gap-1 whitespace-nowrap"
                                            title="Kosongkan seluruh pilihan paket layanan">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                        <span>Bersihkan</span>
                                    </button>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Layanan</label>
                                    <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black select-none cursor-not-allowed">
                                        Konseling
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Jenis <span x-show="drawerMode === 'create' || canEdit" class="text-red-500">*</span></label>
                                    <select x-model="form.jenis" :disabled="drawerMode === 'edit' && !canEdit"
                                            :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                        <option value="">Pilih...</option>
                                        <option value="Reguler">Reguler</option>
                                        <option value="Pro">Pro</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Metode <span x-show="drawerMode === 'create' || canEdit" class="text-red-500">*</span></label>
                                    <select x-model="form.metode" :disabled="drawerMode === 'edit' && !canEdit"
                                            @change="form.sessionType = (form.metode === 'Offline' ? 'tatap_muka' : (form.metode === 'Online' ? 'online' : form.sessionType))"
                                            :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                        <option value="">Pilih...</option>
                                        <option value="Offline">Offline</option>
                                        <option value="Online">Online</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Klien <span x-show="drawerMode === 'create' || canEdit" class="text-red-500">*</span></label>
                                    <select x-model="form.klien" :disabled="drawerMode === 'edit' && !canEdit"
                                            :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                        <option value="">Pilih...</option>
                                        <option value="WNI">WNI</option>
                                        <option value="WNA">WNA</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Kategori <span x-show="drawerMode === 'create' || canEdit" class="text-red-500">*</span></label>
                                    <select x-model="form.kategori" :disabled="drawerMode === 'edit' && !canEdit"
                                            :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                        <option value="">Pilih...</option>
                                        <option value="Umum">Umum</option>
                                        <option value="Kerja Sama">Kerja Sama</option>
                                    </select>
                                </div>

                                <div class="pt-2.5 border-t border-[#F3EAFB] space-y-3">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Paket Terpilih</label>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black leading-snug"
                                             x-text="fullCounselingTitle() || '-'"></div>
                                    </div>

                                    <div x-show="canViewBilling">
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Tarif / Sesi (OT = 1 Sesi)</label>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                             x-text="formatRupiah(resolvedCounselingPrice())"></div>
                                    </div>
                                </div>
                            </div>

                            {{-- ================================================= --}}
                            {{-- KOLOM 3: PENJADWALAN KONSELING                    --}}
                            {{-- ================================================= --}}
                            <div class="relative bg-white rounded-xl border border-[#EDE1FA] p-4 flex flex-col gap-2.5 transition-opacity"
                                 :class="isScheduleUnlocked() ? '' : 'opacity-50'"
                                 @focusin="if (!isScheduleUnlocked()) { $event.target.blur(); showLockedHint(); }">
                                <div x-show="!isScheduleUnlocked()" x-cloak @click="showLockedHint()"
                                     class="absolute inset-0 z-10 rounded-xl cursor-not-allowed"></div>
                                <div class="pb-2 border-b border-[#F3EAFB]">
                                    <h4 class="text-xs font-semibold uppercase tracking-wider text-purple-deep">Penjadwalan Konseling</h4>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Psikolog Bertugas</label>
                                    <select name="counselor_id" x-model="form.counselorId" @change="syncCounselingAutoStatus()" :disabled="drawerMode === 'edit' && !canEdit"
                                            :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                        <option value="">-- Belum Ditentukan --</option>
                                        <template x-for="c in counselors" :key="c.id">
                                            <option :value="c.id" x-text="c.name"></option>
                                        </template>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Tanggal Sesi</label>
                                    <input type="date" name="tanggal_dijadwalkan" x-model="form.tanggalDijadwalkan" @change="syncCounselingAutoStatus()"
                                           :disabled="drawerMode === 'edit' && !canEdit"
                                           :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                           class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                </div>

                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jam Mulai</label>
                                        <input type="time" name="start_time" x-model="form.startTime" @change="syncCounselingAutoStatus()"
                                               :disabled="drawerMode === 'edit' && !canEdit"
                                               :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                               class="w-full px-3 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Jam Selesai</label>
                                        <input type="time" name="end_time" x-model="form.endTime"
                                               :disabled="drawerMode === 'edit' && !canEdit"
                                               :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                               class="w-full px-3 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                    </div>
                                </div>

                                {{-- Reschedule By (Muncul hanya jika jadwal sesi lunas diubah) --}}
                                <div x-show="drawerMode === 'edit' && canEdit && isScheduleChanged()" x-cloak
                                     class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1">
                                    <label class="block text-xs font-medium text-slate-500">Perubahan Jadwal Atas Permintaan Siapa?</label>
                                    <select name="rescheduled_by" x-model="form.rescheduledBy"
                                            class="w-full px-3 py-2 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                        <option value="client">Permintaan Klien (&lt; 24 jam = bayar H-1 hangus)</option>
                                        <option value="psychologist">Permintaan Psikolog / UC PSC (Tetap aman)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Metode Pertemuan</label>
                                    <select name="session_type" x-model="form.sessionType" :disabled="drawerMode === 'edit' && !canEdit"
                                            :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                        <option value="tatap_muka">Offline (di Ruang PSC)</option>
                                        <option value="online">Online (Zoom / Google Meet)</option>
                                        <option value="whatsapp">WhatsApp Call / Video Call</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Ruangan / Link Meeting</label>
                                    <input type="text" name="location" x-model="form.location" :disabled="drawerMode === 'edit' && !canEdit"
                                           placeholder="Ruang 2133 / link Zoom..."
                                           :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                           class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                </div>

                                <div x-show="drawerMode === 'edit'">
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Tindakan Khusus</label>
                                    <select :value="currentManualStageAction()" @change="applyManualStageAction($event.target.value)" :disabled="!canEdit"
                                            :class="!canEdit ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                            class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                                        <option value="otomatis">Tidak Ada (Otomatis)</option>
                                        <option value="perlu_sesi_lanjutan">Perlu Sesi Lanjutan</option>
                                        <option value="batal">Batalkan Booking</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Catatan Khusus Sesi</label>
                                    <textarea x-ref="notesTextarea"
                                              name="notes" x-model="form.notes" :disabled="drawerMode === 'edit' && !canEdit" rows="2"
                                              @input="autoResizeTextarea($el)"
                                              placeholder="Catatan kebutuhan klien, instruksi ruangan, atau tindak lanjut sesi..."
                                              :class="(drawerMode === 'edit' && !canEdit) ? 'bg-slate-50 border-slate-100 cursor-default' : 'bg-white border-[#D9C2F0]'"
                                              class="w-full px-3.5 py-2.5 border rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep resize-none overflow-y-auto custom-scrollbar min-h-[72px] max-h-[260px]"></textarea>
                                </div>
                            </div>

                            {{-- ================================================= --}}
                            {{-- KOLOM 4: PEMBAYARAN (KHUSUS ADMIN)                --}}
                            {{-- ================================================= --}}
                            <div x-show="canViewBilling" x-cloak class="relative bg-white rounded-xl border border-[#EDE1FA] p-4 flex flex-col gap-2.5 transition-opacity"
                                 :class="isScheduleUnlocked() ? '' : 'opacity-50'"
                                 @focusin="if (!isScheduleUnlocked()) { $event.target.blur(); showLockedHint(); }">
                                <div x-show="!isScheduleUnlocked()" x-cloak @click="showLockedHint()"
                                     class="absolute inset-0 z-10 rounded-xl cursor-not-allowed"></div>
                                <div class="pb-2 border-b border-[#F3EAFB] flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-semibold uppercase tracking-wider text-purple-deep">Pembayaran</h4>
                                    <span x-show="isScheduleUnlocked() && (form.isOvertime || computedDurationMinutes() > 90)" x-cloak
                                          class="text-xs font-medium text-black truncate" x-text="overtimeSummaryText()"></span>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Skema Penagihan</label>
                                    <select name="billing_scheme" x-model="form.billingScheme" :disabled="drawerMode === 'edit' && !canEdit"
                                            class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                        <option value="v">Pribadi (Tagihan H-1)</option>
                                        <option value="I">Internal UC / HCM (Rekap Bulanan — I)</option>
                                        <option value="-">Gratis / Deal Khusus (-)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Pembayaran Konseling</label>
                                    <select name="payment_workflow_status" x-model="form.paymentWorkflowStatus" :disabled="drawerMode === 'edit' && !canEdit"
                                            class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                        <option value="menunggu_sesi_selesai">Belum Bayar</option>
                                        <option value="draft_ke_finance">Pengajuan Nota (Email ke Finance)</option>
                                        <option value="menunggu_bayar">Menunggu Pembayaran (Invoice + VA)</option>
                                        <option value="lunas">Lunas</option>
                                        <option value="lunas_overtime">Lunas (Termasuk Overtime)</option>
                                    </select>
                                </div>

                                <div class="pt-2.5 border-t border-[#F3EAFB] space-y-3">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nominal Final Finance (Rp)</label>
                                        <input type="hidden" name="final_price" :value="form.finalPrice">
                                        <input type="text" inputmode="numeric" autocomplete="off"
                                               :value="formatRupiahInput(form.finalPrice)"
                                               @keydown="handleRupiahKeydown($event)"
                                               @input="form.finalPrice = handleRupiahInput($event)"
                                               :disabled="drawerMode === 'edit' && !canEdit"
                                               placeholder="Opsional (bila beda tarif dasar)"
                                               class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nomor Invoice Finance</label>
                                        <input type="text" name="finance_invoice_number" x-model="form.financeInvoiceNumber" :disabled="drawerMode === 'edit' && !canEdit"
                                               placeholder="No. Invoice UC Finance"
                                               class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nomor Virtual Account (VA)</label>
                                        <input type="text" name="va_number" x-model="form.vaNumber" :disabled="drawerMode === 'edit' && !canEdit"
                                               placeholder="988001234567"
                                               class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Catatan Bukti Transfer</label>
                                        <input type="text" name="payment_proof_notes" x-model="form.paymentProofNotes" :disabled="drawerMode === 'edit' && !canEdit"
                                               placeholder="Ringkasan bukti transfer..."
                                               class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                    </div>
                                </div>

                                {{-- Sub-section Overtime (Otomatis muncul saat durasi > 90 menit) --}}
                                <div x-show="isOvertimeActive()" x-cloak
                                     class="pt-3 border-t border-[#EDE1FA] space-y-2.5">
                                    <span class="block text-xs font-semibold text-purple-deep">Tagihan Overtime (Terpisah)</span>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Estimasi Tarif Overtime</label>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black"
                                             x-text="estimatedOvertimeLabel()"></div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Pembayaran Overtime</label>
                                        <select name="overtime_payment_status" x-model="form.overtimePaymentStatus"
                                                :disabled="(drawerMode === 'edit' && !canEdit) || !isOvertimeActive()"
                                                class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                            <option value="menunggu_nota">Pengajuan Nota OT</option>
                                            <option value="menunggu_bayar">Menunggu Bayar (VA)</option>
                                            <option value="lunas">Lunas</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nominal Final Finance OT (Rp)</label>
                                        <input type="hidden" name="overtime_final_price" :value="isOvertimeActive() ? form.overtimeFinalPrice : ''">
                                        <input type="text" inputmode="numeric" autocomplete="off"
                                               :value="formatRupiahInput(form.overtimeFinalPrice)"
                                               @keydown="handleRupiahKeydown($event)"
                                               @input="form.overtimeFinalPrice = handleRupiahInput($event)"
                                               :disabled="(drawerMode === 'edit' && !canEdit) || !isOvertimeActive()"
                                               placeholder="Opsional (bila beda estimasi)"
                                               class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nomor Invoice Finance OT</label>
                                        <input type="text" name="overtime_finance_invoice_number" x-model="form.overtimeFinanceInvoiceNumber"
                                               :disabled="(drawerMode === 'edit' && !canEdit) || !isOvertimeActive()"
                                               placeholder="No. Invoice UC Finance OT"
                                               class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nomor Virtual Account (VA) OT</label>
                                        <input type="text" name="overtime_va_number" x-model="form.overtimeVaNumber"
                                               :disabled="(drawerMode === 'edit' && !canEdit) || !isOvertimeActive()"
                                               placeholder="988001234567"
                                               class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Alasan Audit (Full-width strip di bawah 3 kolom bila aksi sensitif aktif) --}}
                        <div x-show="drawerMode === 'edit' && canEdit && needsAuditReason()" x-cloak
                             class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-1.5">
                            <label class="block text-xs font-medium text-slate-500">
                                Alasan Perubahan / Audit <span class="text-red-500">*</span> (Minimal 5 karakter — wajib untuk pembatalan, penurunan tarif/gratis, atau perubahan transaksi Lunas)
                            </label>
                            <input type="text" name="audit_reason" x-model="form.auditReason"
                                   :required="drawerMode === 'edit' && canEdit && needsAuditReason()"
                                   :disabled="!(drawerMode === 'edit' && canEdit && needsAuditReason())"
                                   placeholder="Tuliskan alasan singkat yang dapat dipertanggungjawabkan..."
                                   class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                        </div>
                    </div>

                    {{-- Sticky Modal Footer --}}
                    <div class="px-6 py-3 bg-white border-t border-[#EDE1FA] flex items-center justify-between gap-3 shrink-0">
                        <div>
                            <button type="button" x-show="drawerMode === 'edit' && canDelete" x-cloak
                                    @click="deleteModalOpen = true"
                                    class="h-10 px-4 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-sm shadow-xs transition inline-flex items-center gap-2 cursor-pointer">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                <span>Hapus</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <button type="button" @click="requestCloseDrawer()"
                                    class="h-10 px-5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm border border-[#D9C2F0] shadow-xs transition cursor-pointer">
                                <span x-text="(drawerMode === 'edit' && !canEdit) ? 'Tutup' : 'Batal'">Batal</span>
                            </button>
                            <button type="submit" x-show="drawerMode === 'create' || canEdit"
                                    :disabled="!isPackageComplete()"
                                    :class="isPackageComplete() ? 'hover:bg-purple-deep/90 cursor-pointer' : 'opacity-50 cursor-not-allowed'"
                                    :title="isPackageComplete() ? '' : 'Lengkapi 4 pilihan Paket Layanan terlebih dahulu'"
                                    class="h-10 px-5 rounded-lg bg-purple-deep text-white font-semibold text-sm shadow-xs transition inline-flex items-center gap-2">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                <span x-text="drawerMode === 'create' ? 'Simpan Booking' : 'Simpan Perubahan'">Simpan</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- ===================================================================== --}}
    {{-- 4. MODAL KONFIRMASI PERUBAHAN BELUM DISIMPAN (UNSAVED CHANGES GUARD)  --}}
    {{-- ===================================================================== --}}
    <template x-teleport="body">
        <div x-show="unsavedModalOpen" x-cloak
             class="fixed inset-0 z-[120] bg-[#1E0F3A]/55 backdrop-blur-[2px] flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-[0_30px_70px_rgba(74,35,128,0.22)] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between gap-3">
                    <h4 class="text-sm font-bold text-white">Perubahan Belum Disimpan</h4>
                    <button type="button" @click="unsavedModalOpen = false" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div class="p-6 space-y-5">
                    <p class="text-sm font-medium text-black leading-relaxed">
                        Ada perubahan pada modal booking konseling yang belum disimpan. Jika Anda menutup sekarang, perubahan tersebut akan hilang.
                    </p>
                    <div class="flex items-center justify-end gap-2.5">
                        <button type="button" @click="unsavedModalOpen = false"
                                class="h-10 px-4 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm border border-[#D9C2F0] shadow-xs transition cursor-pointer">
                            Lanjut Edit
                        </button>
                        <button type="button" @click="confirmDiscardChanges()"
                                class="h-10 px-4 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-sm shadow-xs transition cursor-pointer">
                            Ya, Tinggalkan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>

    {{-- ===================================================================== --}}
    {{-- 5. MODAL KONFIRMASI HAPUS BOOKING (AUDIT REASON >= 5 KARAKTER)        --}}
    {{-- ===================================================================== --}}
    <template x-teleport="body">
        <div x-show="deleteModalOpen" x-cloak
             class="fixed inset-0 z-[120] bg-[#1E0F3A]/55 backdrop-blur-[2px] flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-[0_30px_70px_rgba(74,35,128,0.22)] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between gap-3">
                    <h4 class="text-sm font-bold text-white">Hapus Data Booking Konseling</h4>
                    <button type="button" @click="deleteModalOpen = false" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <form :action="form.deleteUrl" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="from_modal" value="1">
                    <input type="hidden" name="return_tab" :value="activeTab">
                    <p class="text-sm font-medium text-black leading-relaxed">
                        Yakin ingin menghapus booking konseling milik <span class="underline" x-text="form.clientName"></span>? Formulir klien terkait akan dikembalikan ke antrean Formulir Masuk dan jadwal di Google Calendar akan dihapus.
                    </p>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Alasan Penghapusan (Wajib untuk Audit, min. 5 karakter) <span class="text-red-500">*</span></label>
                        <input type="text" name="audit_reason" x-model="deleteAuditReason" required minlength="5"
                               placeholder="Contoh: Duplikat entri booking oleh admin"
                               class="w-full px-3.5 py-2.5 border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep bg-white">
                    </div>
                    <div class="flex items-center justify-end gap-2.5 pt-1">
                        <button type="button" @click="deleteModalOpen = false"
                                class="h-10 px-4 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm border border-[#D9C2F0] shadow-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="deleteAuditReason.trim().length < 5"
                                :class="deleteAuditReason.trim().length < 5 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'"
                                class="h-10 px-4 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-sm shadow-xs transition inline-flex items-center gap-1.5">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                            <span>Hapus Permanen</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>

<script>
function counselingWorkspace(cfg) {
    const PRICE_MAP = {
        'Pro|Offline|WNI|Umum': 600000,
        'Pro|Offline|WNI|Kerja Sama': 450000,
        'Pro|Offline|WNA|Umum': 1000000,
        'Pro|Offline|WNA|Kerja Sama': 750000,
        'Pro|Online|WNI|Umum': 500000,
        'Pro|Online|WNI|Kerja Sama': 375000,
        'Pro|Online|WNA|Umum': 750000,
        'Pro|Online|WNA|Kerja Sama': 562500,
        'Reguler|Offline|WNI|Umum': 350000,
        'Reguler|Offline|WNI|Kerja Sama': 262500,
        'Reguler|Offline|WNA|Umum': 550000,
        'Reguler|Offline|WNA|Kerja Sama': 412500,
        'Reguler|Online|WNI|Umum': 250000,
        'Reguler|Online|WNI|Kerja Sama': 187500,
        'Reguler|Online|WNA|Umum': 350000,
        'Reguler|Online|WNA|Kerja Sama': 262500,
    };

    const emptyForm = () => ({
        clientId: '',
        clientFormId: '',
        clientName: '',
        clientPhone: '-',
        clientEmail: '-',
        clientGender: '-',
        clientBirthPlace: '-',
        clientDobOnly: '-',
        clientDob: '-',
        clientEducation: '-',
        clientReligion: '-',
        clientCompany: '-',
        clientOccupation: '-',
        clientAddress: '-',
        formTypeLabel: '-',
        servicePreferenceLabel: '-',
        clientProfileUrl: '',
        formSubmittedAtDisplay: '-',
        tanggalBookingDibuat: '',
        counselorId: '',
        jenis: 'Reguler',
        metode: 'Offline',
        klien: 'WNI',
        kategori: 'Umum',
        rawPrice: 0,
        tanggalDijadwalkan: '',
        originalTanggalDijadwalkan: '',
        startTime: '',
        originalStartTime: '',
        endTime: '',
        sessionType: 'tatap_muka',
        location: '',
        rescheduledBy: 'client',
        billingScheme: 'v',
        originalBillingScheme: 'v',
        paymentWorkflowStatus: 'menunggu_sesi_selesai',
        originalPaymentWorkflowStatus: 'menunggu_sesi_selesai',
        finalPrice: '',
        originalFinalPrice: '',
        financeInvoiceNumber: '',
        vaNumber: '',
        paymentProofNotes: '',
        isOvertime: false,
        overtimeMinutes: 0,
        overtimeUnits: 0,
        overtimePaymentStatus: 'tidak_ada',
        originalOvertimePaymentStatus: 'tidak_ada',
        overtimeFinalPrice: '',
        overtimeFinanceInvoiceNumber: '',
        overtimeVaNumber: '',
        bookingStatus: 'data_masuk',
        originalBookingStatus: 'data_masuk',
        notes: '',
        auditReason: '',
        updateUrl: '',
        deleteUrl: '',
    });

    return {
        tabs: cfg.tabs || [],
        activeTab: cfg.initialTab || 'menunggu_jadwal',
        rows: cfg.rows || [],
        unbookedRows: cfg.unbookedRows || [],
        counselors: cfg.counselors || [],
        allCounselorOptions: cfg.allCounselorOptions || [],
        isAdmin: !!cfg.isAdmin,
        isAdminOrStaff: !!cfg.isAdminOrStaff,
        routes: cfg.routes || {},

        search: cfg.initialSearch || '',
        monthFilter: cfg.initialMonth || '',
        yearFilter: cfg.initialYear || '',
        selectedCounselors: Array.isArray(cfg.initialCounselors) ? cfg.initialCounselors : [],
        counselorMenuOpen: false,
        sortCol: null,
        sortDir: 'asc',
        unbookedSortCol: null,
        unbookedSortDir: 'asc',
        nowMs: Date.now(),

        drawerOpen: false,
        drawerMode: 'edit', // 'edit' | 'create'
        drawerTab: 'jadwal', // 'jadwal' | 'pembayaran' | 'catatan'
        drawerLoading: false,
        drawerError: '',
        editingBookingId: null,
        activeFormId: null,
        canEdit: false,
        canDelete: false,
        canViewBilling: !!cfg.isAdmin,
        form: emptyForm(),
        initialSnapshot: '',
        pendingActionAfterDiscard: null,
        unsavedModalOpen: false,
        deleteModalOpen: false,
        deleteAuditReason: '',

        init() {
            setInterval(() => { this.nowMs = Date.now(); }, 10000);

            ['search', 'monthFilter', 'yearFilter', 'selectedCounselors'].forEach((prop) => {
                this.$watch(prop, () => this.syncUrlState());
            });
            this.$watch('form.startTime', () => this.syncOvertimePaymentStatus());
            this.$watch('form.endTime', () => this.syncOvertimePaymentStatus());

            const params = new URLSearchParams(window.location.search);
            if (params.get('open_detail')) {
                const detailId = Number(params.get('open_detail'));
                this.syncUrlState();
                if (detailId > 0) this.openBookingDrawer(detailId);
            } else if (params.get('open_booking') === '1') {
                const cid = Number(params.get('client_id') || 0);
                if (cid > 0) {
                    const matchedForm = this.unbookedRows.find(u => Number(u.client_id) === cid);
                    if (matchedForm) {
                        this.activeTab = 'belum_dibooking';
                        this.openUnbookedDrawer(matchedForm);
                    }
                }
                this.syncUrlState();
            } else if (cfg.hasValidationErrors && cfg.oldEditingBookingId > 0) {
                this.openBookingDrawer(cfg.oldEditingBookingId);
            }
        },

        syncUrlState() {
            if (!window.history || !window.history.replaceState) return;
            const url = new URL(window.location.href);
            url.searchParams.delete('open_detail');
            url.searchParams.delete('open_booking');
            url.searchParams.delete('client_id');
            if (this.activeTab) {
                url.searchParams.set('tab', this.activeTab);
            } else {
                url.searchParams.delete('tab');
            }
            const q = this.search.trim();
            if (q) url.searchParams.set('search', q); else url.searchParams.delete('search');
            if (this.monthFilter) url.searchParams.set('month', this.monthFilter); else url.searchParams.delete('month');
            if (this.yearFilter) url.searchParams.set('year', this.yearFilter); else url.searchParams.delete('year');
            url.searchParams.delete('counselor');
            if (this.selectedCounselors.length > 0) {
                url.searchParams.set('counselors', this.selectedCounselors.join(','));
            } else {
                url.searchParams.delete('counselors');
            }
            url.searchParams.delete('mode');
            url.searchParams.delete('payment');
            window.history.replaceState({}, '', url.toString());
        },

        switchTab(key) {
            this.activeTab = key;
            this.sortCol = null;
            this.sortDir = 'asc';
            this.syncUrlState();
        },

        activeTabObj() {
            return this.tabs.find(t => t.key === this.activeTab) || this.tabs[0] || { key: 'menunggu_jadwal', label: 'Menunggu Jadwal', empty: 'Belum ada data.' };
        },
        activeTabTitle() {
            return this.activeTabObj().label;
        },
        activeTabEmptyText() {
            if (this.hasActiveFilters()) {
                return 'Tidak ada data yang sesuai dengan filter atau pencarian saat ini.';
            }
            return this.activeTabObj().empty;
        },
        activeTabCountLabel() {
            if (this.activeTab === 'belum_dibooking') {
                return this.sortedFilteredUnbooked().length + ' Formulir';
            }
            return this.sortedActiveRows().length + ' Sesi';
        },

        evaluateStage(r) {
            if (r.s === 'batal') return 'batal';
            if (r.w) return 'menunggu_jadwal';
            const started = r.st !== null && this.nowMs >= r.st;
            const hasEndedByTime = r.et !== null && this.nowMs > r.et;
            const isSessionFinished = hasEndedByTime || ['selesai', 'perlu_bayar_overtime', 'perlu_sesi_lanjutan'].includes(r.s);
            if (isSessionFinished) {
                return (!r.u || !this.isAdmin) ? 'selesai' : 'menunggu_bayar';
            }
            if (started) return 'sedang_berjalan';
            return 'terbooking';
        },

        stageDisplayLabel(r) {
            const st = this.evaluateStage(r);
            if (st === 'menunggu_jadwal') return 'Menunggu Jadwal';
            if (st === 'terbooking') return 'Terbooking';
            if (st === 'sedang_berjalan') return 'Sedang Berjalan';
            if (st === 'menunggu_bayar' || st === 'selesai') return 'Sesi Selesai';
            if (st === 'batal') return 'Dibatalkan';
            return r.status_label || '-';
        },

        showStageCol() {
            return this.activeTab === 'belum_bayar';
        },
        showBasePaymentCol() {
            return this.isAdminOrStaff && ['terbooking', 'sedang_berjalan', 'belum_bayar', 'selesai'].includes(this.activeTab);
        },
        showOvertimePaymentCol() {
            return this.isAdminOrStaff && ['belum_bayar', 'selesai'].includes(this.activeTab);
        },

        toggleCounselorFilter(id) {
            const sid = String(id);
            if (this.selectedCounselors.includes(sid)) {
                this.selectedCounselors = this.selectedCounselors.filter(k => k !== sid);
            } else {
                this.selectedCounselors = [...this.selectedCounselors, sid];
            }
        },

        selectAllCounselors() {
            this.selectedCounselors = this.allCounselorOptions.map(o => String(o.id));
        },

        counselorFilterLabel() {
            if (this.selectedCounselors.length === 0) return 'Semua Psikolog';
            if (this.selectedCounselors.length === 1) {
                const match = this.allCounselorOptions.find(o => String(o.id) === String(this.selectedCounselors[0]));
                return match ? match.name : '1 Psikolog Dipilih';
            }
            return `${this.selectedCounselors.length} Psikolog Dipilih`;
        },

        matchesMonthYear(ym) {
            const val = String(ym || '');
            if (this.monthFilter && val.slice(5, 7) !== this.monthFilter) return false;
            if (this.yearFilter && val.slice(0, 4) !== this.yearFilter) return false;
            return true;
        },

        matchesBookingFilters(r) {
            const q = this.search.trim().toLowerCase();
            if (q && !r.h.includes(q)) return false;
            if (!this.matchesMonthYear(r.ym)) return false;
            if (this.selectedCounselors.length > 0 && !this.selectedCounselors.includes(String(r.c || ''))) return false;
            return true;
        },

        matchesUnbookedFilters(uf) {
            const q = this.search.trim().toLowerCase();
            if (q && !uf.haystack.includes(q)) return false;
            if (!this.matchesMonthYear(uf.ym)) return false;
            return true;
        },

        rowBelongsToTab(r, tabKey) {
            if (tabKey === 'belum_bayar') return r.u;
            return this.evaluateStage(r) === tabKey;
        },

        tabCount(tabKey) {
            if (tabKey === 'belum_dibooking') {
                return this.unbookedRows.filter(uf => this.matchesUnbookedFilters(uf)).length;
            }
            return this.rows.filter(r => this.matchesBookingFilters(r) && this.rowBelongsToTab(r, tabKey)).length;
        },

        hasActiveFilters() {
            return this.search.trim() !== '' || this.monthFilter !== '' || this.yearFilter !== '' || this.selectedCounselors.length > 0;
        },

        resetFilters() {
            this.search = '';
            this.monthFilter = '';
            this.yearFilter = '';
            this.selectedCounselors = [];
            this.counselorMenuOpen = false;
            this.sortCol = null;
            this.sortDir = 'asc';
            this.unbookedSortCol = null;
            this.unbookedSortDir = 'asc';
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

        sortedActiveRows() {
            const list = this.rows.filter(r => this.matchesBookingFilters(r) && this.rowBelongsToTab(r, this.activeTab));
            if (!this.sortCol) return list;
            const col = this.sortCol;
            const dir = this.sortDir === 'asc' ? 1 : -1;
            const fieldMap = {
                jam_mulai: 'jam_mulai_text',
                jam_selesai: 'jam_selesai_text',
                klien: 'client_name',
                psikolog: 'counselor_name',
                tipe: 'paket_text',
                bayar_konseling: 'base_payment_label',
                bayar_overtime: 'overtime_payment_label',
            };
            return [...list].sort((a, b) => {
                if (col === 'tanggal') {
                    const aEmpty = a.tanggal_ts === null || a.tanggal_ts === undefined;
                    const bEmpty = b.tanggal_ts === null || b.tanggal_ts === undefined;
                    if (aEmpty !== bEmpty) return aEmpty ? 1 : -1;
                    if ((a.tanggal_ts || 0) !== (b.tanggal_ts || 0)) return ((a.tanggal_ts || 0) - (b.tanggal_ts || 0)) * dir;
                    return ((a.st || 0) - (b.st || 0)) * dir;
                }
                if (col === 'status') {
                    return this.stageDisplayLabel(a).localeCompare(this.stageDisplayLabel(b), 'id', { sensitivity: 'base' }) * dir;
                }
                const fk = fieldMap[col] || col;
                const av = String(a[fk] ?? '').trim();
                const bv = String(b[fk] ?? '').trim();
                const aEmpty = av === '' || av === '-';
                const bEmpty = bv === '' || bv === '-';
                if (aEmpty !== bEmpty) return aEmpty ? 1 : -1;
                return av.localeCompare(bv, 'id', { sensitivity: 'base' }) * dir;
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

        sortedFilteredUnbooked() {
            const list = this.unbookedRows.filter(uf => this.matchesUnbookedFilters(uf));
            if (!this.unbookedSortCol) return list;
            const col = this.unbookedSortCol;
            const dir = this.unbookedSortDir === 'asc' ? 1 : -1;
            return [...list].sort((a, b) => {
                if (col === 'created_ts') return ((a.created_ts || 0) - (b.created_ts || 0)) * dir;
                const av = String(a[col] ?? '').trim();
                const bv = String(b[col] ?? '').trim();
                const aEmpty = av === '' || av === '-';
                const bEmpty = bv === '' || bv === '-';
                if (aEmpty !== bEmpty) return aEmpty ? 1 : -1;
                return av.localeCompare(bv, 'id', { sensitivity: 'base' }) * dir;
            });
        },

        // =========================================================
        // DRAWER OPEN / CLOSE / DIRTY GUARD
        // =========================================================
        snapshotForm() {
            return JSON.stringify({
                counselorId: this.form.counselorId,
                jenis: this.form.jenis,
                metode: this.form.metode,
                klien: this.form.klien,
                kategori: this.form.kategori,
                tanggalDijadwalkan: this.form.tanggalDijadwalkan,
                startTime: this.form.startTime,
                endTime: this.form.endTime,
                sessionType: this.form.sessionType,
                location: this.form.location,
                billingScheme: this.form.billingScheme,
                paymentWorkflowStatus: this.form.paymentWorkflowStatus,
                finalPrice: this.form.finalPrice,
                financeInvoiceNumber: this.form.financeInvoiceNumber,
                vaNumber: this.form.vaNumber,
                paymentProofNotes: this.form.paymentProofNotes,
                overtimePaymentStatus: this.form.overtimePaymentStatus,
                overtimeFinalPrice: this.form.overtimeFinalPrice,
                overtimeFinanceInvoiceNumber: this.form.overtimeFinanceInvoiceNumber,
                overtimeVaNumber: this.form.overtimeVaNumber,
                bookingStatus: this.form.bookingStatus,
                notes: this.form.notes,
                auditReason: this.form.auditReason,
            });
        },

        isDrawerDirty() {
            if (!this.drawerOpen || this.drawerLoading || this.drawerError) return false;
            if (this.drawerMode === 'edit' && !this.canEdit) return false;
            return this.snapshotForm() !== this.initialSnapshot;
        },

        requestCloseDrawer(afterDiscard = null) {
            if (this.isDrawerDirty()) {
                this.pendingActionAfterDiscard = afterDiscard;
                this.unsavedModalOpen = true;
                return;
            }
            this.closeDrawerForce();
            if (typeof afterDiscard === 'function') afterDiscard();
        },

        confirmDiscardChanges() {
            const cb = this.pendingActionAfterDiscard;
            this.pendingActionAfterDiscard = null;
            this.unsavedModalOpen = false;
            this.closeDrawerForce();
            if (typeof cb === 'function') cb();
        },

        closeDrawerForce() {
            this.drawerOpen = false;
            this.lockedHintVisible = false;
            this.drawerLoading = false;
            this.drawerError = '';
            this.editingBookingId = null;
            this.activeFormId = null;
            this.deleteModalOpen = false;
            this.deleteAuditReason = '';
            this.initialSnapshot = '';
        },

        handleEscapeKey() {
            if (this.deleteModalOpen) { this.deleteModalOpen = false; return; }
            if (this.unsavedModalOpen) { this.unsavedModalOpen = false; return; }
            if (this.drawerOpen) { this.requestCloseDrawer(); }
        },

        parsePackageString(raw) {
            const s = String(raw || '').trim().toLowerCase();
            if (!s) {
                return { jenis: '', metode: '', klien: '', kategori: '' };
            }
            return {
                jenis: /\bpro\b/.test(s) ? 'Pro' : (/\breguler\b/.test(s) ? 'Reguler' : ''),
                metode: /\bonline\b/.test(s) ? 'Online' : (/\boffline\b/.test(s) ? 'Offline' : ''),
                klien: /\bwna\b/.test(s) ? 'WNA' : (/\bwni\b/.test(s) ? 'WNI' : ''),
                kategori: (s.includes('kerja sama') || s.includes('kerjasama')) ? 'Kerja Sama' : (/\bumum\b/.test(s) ? 'Umum' : ''),
            };
        },

        openUnbookedDrawer(uf) {
            if (!this.isAdmin) {
                window.location = uf.staff_url;
                return;
            }
            if (this.drawerOpen && this.isDrawerDirty()) {
                this.requestCloseDrawer(() => this.openUnbookedDrawer(uf));
                return;
            }
            const parsed = this.parsePackageString(uf.client_counseling_type || uf.pref_label);
            this.drawerMode = 'create';
            this.drawerTab = 'jadwal';
            this.drawerLoading = false;
            this.drawerError = '';
            this.editingBookingId = null;
            this.activeFormId = uf.id;
            this.canEdit = true;
            this.canDelete = false;
            this.canViewBilling = this.isAdmin;

            const f = emptyForm();
            f.clientId = String(uf.client_id);
            f.clientFormId = String(uf.id);
            f.clientName = uf.client_name;
            f.clientPhone = uf.client_phone || '-';
            f.clientEmail = uf.client_email || '-';
            f.clientGender = uf.client_gender || '-';
            f.clientBirthPlace = uf.client_birth_place || '-';
            f.clientDobOnly = uf.client_dob_only || '-';
            f.clientDob = uf.client_dob || '-';
            f.clientEducation = uf.client_education || '-';
            f.clientReligion = uf.client_religion || '-';
            f.clientCompany = uf.client_company || '-';
            f.clientOccupation = uf.client_occupation || '-';
            f.clientAddress = uf.client_address || '-';
            const prefMetode = uf.mode_key === 'online'
                ? 'Online'
                : (uf.mode_key === 'offline' ? 'Offline' : (parsed.metode || ''));

            f.formTypeLabel = uf.form_type_label || '-';
            f.servicePreferenceLabel = uf.pref_label || '-';
            f.clientProfileUrl = uf.client_profile_url || '';
            f.formSubmittedAtDisplay = uf.created_full_id || uf.created_text || '-';
            f.tanggalBookingDibuat = uf.created_iso || '';
            f.jenis = '';
            f.metode = prefMetode;
            f.klien = '';
            f.kategori = '';
            f.sessionType = prefMetode === 'Online' ? 'online' : 'tatap_muka';
            f.bookingStatus = 'data_masuk';
            f.originalBookingStatus = 'data_masuk';
            this.form = f;
            this.drawerOpen = true;
            this.$nextTick(() => {
                this.initialSnapshot = this.snapshotForm();
                this.autoResizeTextarea(this.$refs.notesTextarea);
            });
        },

        async openBookingDrawer(bookingId) {
            if (this.drawerOpen && this.drawerMode === 'edit' && this.editingBookingId === bookingId) {
                return;
            }
            if (this.drawerOpen && this.isDrawerDirty()) {
                this.requestCloseDrawer(() => this.openBookingDrawer(bookingId));
                return;
            }
            this.drawerMode = 'edit';
            this.drawerTab = 'jadwal';
            this.drawerLoading = true;
            this.drawerError = '';
            this.editingBookingId = bookingId;
            this.activeFormId = null;
            this.drawerOpen = true;

            try {
                const url = this.routes.detailJsonTemplate.replace('__ID__', String(bookingId));
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) {
                    this.drawerError = res.status === 403
                        ? 'Anda tidak memiliki akses untuk melihat detail booking ini.'
                        : 'Data booking konseling tidak ditemukan atau gagal dimuat.';
                    this.drawerLoading = false;
                    return;
                }
                const data = await res.json();
                const b = data.booking || {};
                const cl = data.client || {};
                const p = data.permissions || {};
                const u = data.urls || {};

                this.canEdit = !!(p.can_update ?? p.can_edit);
                this.canDelete = !!p.can_delete;
                this.canViewBilling = !!p.can_view_billing;

                const parsed = this.parsePackageString(b.service_package_name || '');
                const f = emptyForm();
                f.clientId = String(b.client_id || cl.id || '');
                f.clientName = b.display_client_name || cl.name || '-';
                f.clientPhone = cl.phone || '-';
                f.clientEmail = cl.email || '-';
                f.clientGender = cl.gender_display || '-';
                f.clientBirthPlace = cl.birth_place_display || '-';
                f.clientDobOnly = cl.dob_display || '-';
                f.clientDob = cl.formatted_dob || '-';
                f.clientEducation = cl.education_display || '-';
                f.clientReligion = cl.religion_display || '-';
                f.clientCompany = cl.company_name_display || cl.company_name || '-';
                f.clientOccupation = cl.occupation_display || '-';
                f.clientAddress = cl.address_display || '-';
                f.formTypeLabel = b.form_type_label || cl.latest_form_type_label || 'Konseling';
                f.servicePreferenceLabel = b.service_preference_label || '-';
                f.clientProfileUrl = u.client_url || cl.show_url || '';
                f.formSubmittedAtDisplay = b.tanggal_formulir_masuk_label || cl.latest_form_date || b.tanggal_booking_dibuat || '-';
                f.tanggalBookingDibuat = b.tanggal_booking_dibuat || '';
                f.counselorId = b.counselor_id ? String(b.counselor_id) : '';
                f.jenis = b.counseling_jenis || parsed.jenis;
                f.metode = b.counseling_metode || parsed.metode;
                f.klien = b.counseling_klien || parsed.klien;
                f.kategori = b.counseling_kategori || parsed.kategori;
                f.rawPrice = Number(b.price || 0);
                f.tanggalDijadwalkan = b.tanggal_dijadwalkan || '';
                f.originalTanggalDijadwalkan = b.tanggal_dijadwalkan || '';
                f.startTime = b.start_time || b.session_start || '';
                f.originalStartTime = f.startTime;
                f.endTime = b.end_time || b.session_end || '';
                f.sessionType = b.session_type || (f.metode === 'Online' ? 'online' : 'tatap_muka');
                f.location = b.location || '';
                f.rescheduledBy = b.rescheduled_by || 'client';
                f.billingScheme = b.billing_scheme || 'v';
                f.originalBillingScheme = f.billingScheme;
                f.paymentWorkflowStatus = b.payment_workflow_status || 'menunggu_sesi_selesai';
                f.originalPaymentWorkflowStatus = f.paymentWorkflowStatus;
                f.finalPrice = (b.final_price !== null && b.final_price !== undefined && b.final_price !== '') ? String(b.final_price) : '';
                f.originalFinalPrice = f.finalPrice;
                f.financeInvoiceNumber = b.finance_invoice_number || '';
                f.vaNumber = b.va_number || '';
                f.paymentProofNotes = b.payment_proof_notes || '';
                f.isOvertime = !!b.is_overtime;
                f.overtimeMinutes = Number(b.overtime_minutes || 0);
                f.overtimeUnits = Number(b.overtime_units || 0);
                f.overtimePaymentStatus = b.overtime_payment_status || 'tidak_ada';
                f.originalOvertimePaymentStatus = f.overtimePaymentStatus;
                f.overtimeFinalPrice = (b.overtime_final_price !== null && b.overtime_final_price !== undefined && b.overtime_final_price !== '') ? String(b.overtime_final_price) : '';
                f.overtimeFinanceInvoiceNumber = b.overtime_finance_invoice_number || '';
                f.overtimeVaNumber = b.overtime_va_number || '';
                f.bookingStatus = b.status || 'data_masuk';
                f.originalBookingStatus = f.bookingStatus;
                f.notes = b.notes || '';
                f.updateUrl = u.update_url || b.update_url || '';
                f.deleteUrl = u.delete_url || b.delete_url || '';

                this.form = f;
                this.syncOvertimePaymentStatus();
                this.drawerLoading = false;
                this.$nextTick(() => {
                    this.initialSnapshot = this.snapshotForm();
                    this.autoResizeTextarea(this.$refs.notesTextarea);
                });
            } catch (e) {
                this.drawerError = 'Terjadi kesalahan saat memuat data booking konseling.';
                this.drawerLoading = false;
            }
        },

        autoResizeTextarea(el) {
            if (!el) return;
            el.style.height = 'auto';
            el.style.height = Math.min(Math.max(el.scrollHeight, 72), 260) + 'px';
        },

        // =========================================================
        // PRICING, STAGE & GUIDED QUICK ACTION HELPERS
        // =========================================================
        clearPackageSelection() {
            this.form.jenis = '';
            this.form.metode = '';
            this.form.klien = '';
            this.form.kategori = '';
        },

        isPackageComplete() {
            return !!(this.form.jenis && this.form.metode && this.form.klien && this.form.kategori);
        },

        isScheduleUnlocked() {
            return (this.drawerMode === 'edit' && !this.canEdit) || this.isPackageComplete();
        },

        lockedHintVisible: false,
        _lockedHintTimer: null,
        showLockedHint() {
            this.lockedHintVisible = true;
            clearTimeout(this._lockedHintTimer);
            this._lockedHintTimer = setTimeout(() => { this.lockedHintVisible = false; }, 3500);
        },

        fullCounselingTitle() {
            if (!this.form.jenis || !this.form.metode || !this.form.klien || !this.form.kategori) return '';
            return `Konseling ${this.form.jenis} - ${this.form.metode} - ${this.form.klien} - ${this.form.kategori}`;
        },

        resolvedCounselingPrice() {
            if (!this.isPackageComplete()) return 0;
            const key = `${this.form.jenis}|${this.form.metode}|${this.form.klien}|${this.form.kategori}`;
            return PRICE_MAP[key] ?? 0;
        },

        formatRupiah(val) {
            const n = Number(val || 0);
            if (!n) return '-';
            return 'Rp ' + n.toLocaleString('id-ID');
        },

        formatRupiahInput(val) {
            if (window.ucpscRupiah) return window.ucpscRupiah.format(val);
            const digits = String(val ?? '').replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
            return digits ? ('Rp ' + digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.')) : '';
        },

        handleRupiahKeydown(e) {
            if (window.ucpscRupiah) window.ucpscRupiah.handleKeydown(e);
        },

        handleRupiahInput(e) {
            if (window.ucpscRupiah) return window.ucpscRupiah.handleInput(e.target);
            const digits = String(e.target?.value ?? '').replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
            e.target.value = digits ? ('Rp ' + digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.')) : '';
            return digits;
        },

        computedDurationMinutes() {
            if (!this.form.startTime || !this.form.endTime) return 0;
            const [sh, sm] = this.form.startTime.split(':').map(Number);
            const [eh, em] = this.form.endTime.split(':').map(Number);
            let mins = (eh * 60 + em) - (sh * 60 + sm);
            if (mins <= 0) mins += 1440;
            return mins;
        },

        isOvertimeActive() {
            const mins = this.computedDurationMinutes();
            if (mins > 0) return mins > 90;
            return !!this.form.isOvertime;
        },

        computedOvertimeUnits() {
            const mins = this.computedDurationMinutes();
            if (mins > 90) return Math.ceil((mins - 60) / 60);
            if (mins > 0) return 0;
            return this.form.isOvertime ? Math.max(1, Number(this.form.overtimeUnits || 1)) : 0;
        },

        estimatedOvertimeLabel() {
            const units = this.computedOvertimeUnits();
            if (!units) return '-';
            const unitPrice = Number(this.resolvedCounselingPrice() || this.form.rawPrice || 0);
            if (!unitPrice) return `${units} blok OT`;
            return `${this.formatRupiah(units * unitPrice)} (${units} blok OT)`;
        },

        syncOvertimePaymentStatus() {
            if (this.isOvertimeActive()) {
                if (!this.form.overtimePaymentStatus || this.form.overtimePaymentStatus === 'tidak_ada') {
                    this.form.overtimePaymentStatus = 'menunggu_nota';
                }
            } else {
                this.form.overtimePaymentStatus = 'tidak_ada';
            }
        },

        overtimeSummaryText() {
            const mins = this.computedDurationMinutes();
            if (mins > 90) {
                const units = Math.ceil((mins - 60) / 60);
                return `Durasi ${mins} mnt (+${mins - 60} mnt · ${units} blok OT)`;
            }
            if (mins === 0 && this.form.overtimeMinutes > 0) {
                return `Overtime +${this.form.overtimeMinutes} mnt (${this.form.overtimeUnits} blok)`;
            }
            return '';
        },

        syncCounselingAutoStatus() {
            const hasC = !!(this.form.counselorId && String(this.form.counselorId).trim() !== '');
            const hasD = !!(this.form.tanggalDijadwalkan && String(this.form.tanggalDijadwalkan).trim() !== '');
            const hasS = !!(this.form.startTime && String(this.form.startTime).trim() !== '');
            if (hasC && hasD && hasS) {
                if (['data_masuk', 'waiting_list', 'menunggu_konfirmasi'].includes(this.form.bookingStatus)) {
                    this.form.bookingStatus = 'terjadwal_gocal';
                }
            } else if (['terjadwal_gocal', 'reminder_h1'].includes(this.form.bookingStatus)) {
                this.form.bookingStatus = (hasC || hasD) ? 'waiting_list' : 'data_masuk';
            }
        },

        currentManualStageAction() {
            if (this.form.bookingStatus === 'batal') return 'batal';
            if (this.form.bookingStatus === 'perlu_sesi_lanjutan') return 'perlu_sesi_lanjutan';
            return 'otomatis';
        },

        applyManualStageAction(mode) {
            if (mode === 'batal') { this.form.bookingStatus = 'batal'; return; }
            if (mode === 'perlu_sesi_lanjutan') { this.form.bookingStatus = 'perlu_sesi_lanjutan'; return; }
            const hasC = !!(this.form.counselorId && String(this.form.counselorId).trim() !== '');
            const hasD = !!(this.form.tanggalDijadwalkan && String(this.form.tanggalDijadwalkan).trim() !== '');
            const hasS = !!(this.form.startTime && String(this.form.startTime).trim() !== '');
            if (hasC && hasD && hasS) this.form.bookingStatus = 'terjadwal_gocal';
            else if (hasC || hasD) this.form.bookingStatus = 'waiting_list';
            else this.form.bookingStatus = 'data_masuk';
        },

        computedDrawerStageKey() {
            if (this.form.bookingStatus === 'batal') return 'batal';
            const hasC = !!(this.form.counselorId && String(this.form.counselorId).trim() !== '');
            const hasD = !!(this.form.tanggalDijadwalkan && String(this.form.tanggalDijadwalkan).trim() !== '');
            const hasS = !!(this.form.startTime && String(this.form.startTime).trim() !== '');
            const hasE = !!(this.form.endTime && String(this.form.endTime).trim() !== '');
            if (!hasC || !hasD || !hasS) return 'menunggu_jadwal';
            const now = new Date();
            const startDt = new Date(this.form.tanggalDijadwalkan + 'T' + this.form.startTime.substring(0, 5) + ':00');
            let endDt = null;
            if (hasE) {
                endDt = new Date(this.form.tanggalDijadwalkan + 'T' + this.form.endTime.substring(0, 5) + ':00');
                if (endDt < startDt) endDt.setDate(endDt.getDate() + 1);
            }
            const endedByTime = endDt !== null && now > endDt;
            if (endedByTime || ['selesai', 'perlu_bayar_overtime', 'perlu_sesi_lanjutan'].includes(this.form.bookingStatus)) {
                return 'selesai';
            }
            if (now >= startDt) return 'sedang_berjalan';
            return 'terbooking';
        },

        computedDrawerStageLabel() {
            const k = this.computedDrawerStageKey();
            if (k === 'batal') return 'Dibatalkan';
            if (k === 'menunggu_jadwal') return 'Menunggu Jadwal';
            if (k === 'terbooking') return 'Terbooking';
            if (k === 'sedang_berjalan') return 'Sedang Berjalan';
            if (k === 'selesai') {
                return this.form.bookingStatus === 'perlu_sesi_lanjutan' ? 'Sesi Selesai (Perlu Lanjutan)' : 'Sesi Selesai';
            }
            return '-';
        },

        isScheduleChanged() {
            if (this.drawerMode !== 'edit' || !this.form.originalTanggalDijadwalkan) return false;
            return (this.form.tanggalDijadwalkan && this.form.tanggalDijadwalkan !== this.form.originalTanggalDijadwalkan)
                || (this.form.startTime && this.form.originalStartTime && this.form.startTime !== this.form.originalStartTime);
        },

        needsAuditReason() {
            if (this.drawerMode !== 'edit' || !this.canEdit) return false;
            const isCancelling = this.form.bookingStatus === 'batal' && this.form.originalBookingStatus !== 'batal';
            const isSwitchingFree = this.form.billingScheme === '-' && this.form.originalBillingScheme !== '-';
            const wasPaid = ['lunas', 'lunas_overtime'].includes(this.form.originalPaymentWorkflowStatus);
            const resolvedPkgPrice = Number(this.resolvedCounselingPrice() || 0);
            const rawOrigPrice = Number(this.form.rawPrice || 0);
            const modifiedPaid = wasPaid && (
                this.form.paymentWorkflowStatus !== this.form.originalPaymentWorkflowStatus
                || this.form.billingScheme !== this.form.originalBillingScheme
                || this.form.finalPrice !== this.form.originalFinalPrice
                || (resolvedPkgPrice > 0 && resolvedPkgPrice !== rawOrigPrice)
            );
            const basePriceForDiscount = this.form.originalFinalPrice !== ''
                ? Number(this.form.originalFinalPrice)
                : (resolvedPkgPrice > 0 ? resolvedPkgPrice : rawOrigPrice);
            const newPrice = this.form.finalPrice !== '' ? Number(this.form.finalPrice) : null;
            const loweredPrice = newPrice !== null && basePriceForDiscount > 0 && newPrice < basePriceForDiscount;
            return isCancelling || isSwitchingFree || modifiedPaid || loweredPrice;
        },
    };
}
</script>
@endsection
