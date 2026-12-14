@extends('layouts.dashboard')

@section('title', 'Rekap Bulanan — UC PSC')
@section('page-title', 'Rekap Bulanan')
@section('page-subtitle', 'Rekapitulasi seluruh layanan Konseling & Psikotes berdasarkan bulan pelaksanaan beserta ekspor Excel (.xlsx)')
@section('lock_viewport', '1')

@section('content')
@php
    $totalOfficialAmount = $recapBookings->sum(fn ($b) => (float) ($b->price ?? 0) + $b->overtime_recap_base_amount + $b->reschedule_penalty_recap_amount);
    $konselingCount = $recapBookings->where('kategori', 'konseling')->count();
    $psikotesCount = $recapBookings->where('kategori', 'psikotes')->count();
    $thisMonthKey = now('Asia/Jakarta')->format('Y-m');
    $prevMonthKey = now('Asia/Jakarta')->subMonth()->format('Y-m');
    $hasExtraFilter = !empty($service) || !empty($scheme);
@endphp

<div class="flex flex-col lg:flex-1 lg:min-h-0 gap-5">
    {{-- Toolbar Filter Seragam (h-[42px]) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 shrink-0">
        <form method="GET" action="{{ route('psychotest-bookings.monthly-recap') }}" class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
            <div>
                <x-ui.month-picker name="month" :value="$month" />
            </div>
            <a href="{{ route('psychotest-bookings.monthly-recap', array_filter(['month' => $thisMonthKey, 'service' => $service, 'scheme' => $scheme])) }}"
               class="h-[42px] px-3.5 rounded-lg border text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap {{ $month === $thisMonthKey ? 'bg-purple-deep text-white border-purple-deep' : 'bg-white hover:bg-purple-50 border-[#D9C2F0] text-black hover:text-purple-deep' }}">
                Bulan Ini
            </a>
            <a href="{{ route('psychotest-bookings.monthly-recap', array_filter(['month' => $prevMonthKey, 'service' => $service, 'scheme' => $scheme])) }}"
               class="h-[42px] px-3.5 rounded-lg border text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap {{ $month === $prevMonthKey ? 'bg-purple-deep text-white border-purple-deep' : 'bg-white hover:bg-purple-50 border-[#D9C2F0] text-black hover:text-purple-deep' }}">
                Bulan Lalu
            </a>
            <div>
                <select name="service" onchange="this.form.submit()" aria-label="Filter Layanan"
                        class="h-[42px] px-3.5 rounded-lg glass-input text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                    <option value="">Semua Layanan</option>
                    <option value="konseling" {{ $service === 'konseling' ? 'selected' : '' }}>Konseling</option>
                    <option value="psikotes" {{ $service === 'psikotes' ? 'selected' : '' }}>Psikotes</option>
                </select>
            </div>
            <div>
                <select name="scheme" onchange="this.form.submit()" aria-label="Filter Skema Penagihan"
                        class="h-[42px] px-3.5 rounded-lg glass-input text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                    <option value="">Semua Skema</option>
                    <option value="IR" {{ $scheme === 'IR' ? 'selected' : '' }}>Rekap Finance (I &amp; R)</option>
                    <option value="v" {{ $scheme === 'v' ? 'selected' : '' }}>Reguler (v)</option>
                    <option value="I" {{ $scheme === 'I' ? 'selected' : '' }}>Internal UC / HCM (I)</option>
                    <option value="R" {{ $scheme === 'R' ? 'selected' : '' }}>Rekap Perusahaan (R)</option>
                    <option value="-" {{ $scheme === '-' ? 'selected' : '' }}>Tanpa Invoice Finance (-)</option>
                </select>
            </div>
            @if($hasExtraFilter)
                <a href="{{ route('psychotest-bookings.monthly-recap', ['month' => $month]) }}"
                   class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap">
                    Reset
                </a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('psychotest-bookings.monthly-recap.export', array_filter(['month' => $month, 'service' => $service, 'scheme' => $scheme])) }}"
               class="h-[42px] px-4 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-sm font-semibold shadow-xs transition inline-flex items-center justify-center gap-2 whitespace-nowrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Export Excel (.xlsx)</span>
            </a>
        </div>
    </div>

    {{-- Ringkasan Total (KPI Cards View-Only + Hover Tooltip) --}}
    <div class="glass-card rounded-2xl p-5 grid grid-cols-1 sm:grid-cols-3 gap-4 shrink-0">
        <div class="relative group select-none">
            <span class="text-xs font-medium text-slate-500 mb-1 block">Periode Rekap (Berdasarkan Tanggal Layanan)</span>
            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                {{ $start->locale('id')->isoFormat('MMMM Y') }} ({{ $recapBookings->count() }} Order)
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Periode Rekap</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Bulan kalender pelaksanaan layanan (tgl 1 s.d. akhir bulan) dan jumlah order sesuai filter layanan serta skema yang dipilih.</p>
            </div>
        </div>
        <div class="relative group select-none">
            <span class="text-xs font-medium text-slate-500 mb-1 block">Komposisi Layanan</span>
            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                {{ $konselingCount }} Konseling · {{ $psikotesCount }} Psikotes
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Komposisi Layanan</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Perbandingan jumlah order Konseling dan Psikotes yang dilaksanakan pada periode serta filter terpilih.</p>
            </div>
        </div>
        <div class="relative group select-none">
            <span class="text-xs font-medium text-slate-500 mb-1 block">Total Biaya Resmi UC PSC</span>
            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                Rp {{ number_format($totalOfficialAmount, 0, ',', '.') }}
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute right-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 right-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Total Biaya Resmi UC PSC</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Akumulasi tarif resmi katalog UC PSC untuk peserta hadir (peserta absen tidak dihitung), termasuk overtime &amp; penalti reschedule Internal UC.</p>
            </div>
        </div>
    </div>

    {{-- Tabel Rincian Order (2-Head: Ungu -> Abu-abu -> Putih, Internal Scroll Viewport-Locked) --}}
    <div class="glass-card rounded-2xl overflow-hidden flex flex-col lg:flex-1 lg:min-h-0">
        <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between shrink-0">
            <h3 class="text-base font-bold text-white">Rincian Pelayanan Rekap Bulanan</h3>
            <span class="text-xs text-white/80 font-medium">{{ $recapBookings->count() }} Booking</span>
        </div>
        <div class="overflow-auto custom-scrollbar flex-1 min-h-0 bg-white">
            <table class="w-full text-[13px] font-medium">
                <thead class="sticky top-0 z-10 bg-slate-100">
                    <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                        <th class="px-6 py-3.5 text-center font-semibold whitespace-nowrap">Tanggal</th>
                        <th class="px-6 py-3.5 text-left font-semibold whitespace-nowrap">Layanan</th>
                        <th class="px-6 py-3.5 text-left font-semibold whitespace-nowrap">Kode</th>
                        <th class="px-6 py-3.5 text-left font-semibold whitespace-nowrap">Perusahaan / Unit</th>
                        <th class="px-6 py-3.5 text-left font-semibold whitespace-nowrap">Nama Klien / Kandidat</th>
                        <th class="px-6 py-3.5 text-left font-semibold whitespace-nowrap">PIC</th>
                        <th class="px-6 py-3.5 text-left font-semibold whitespace-nowrap">Paket &amp; Peserta Ditagih</th>
                        <th class="px-6 py-3.5 text-left font-semibold whitespace-nowrap">Total Biaya</th>
                        <th class="px-6 py-3.5 text-left font-semibold whitespace-nowrap">Pembayaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F3EAFB] bg-white">
                    @forelse($recapBookings as $b)
                        @php
                            $detailUrl = $b->kategori === 'psikotes'
                                ? route('psychotest-bookings.show', $b)
                                : route('bookings.show', $b);
                            $totalCand = $b->candidates->count();
                            $absentCand = $b->candidates->where('attendance_status', 'absen')->count();
                            $billableCand = max(0, $totalCand - $absentCand);
                            $otBase = $b->overtime_recap_base_amount;
                            $otUnits = max(1, (int) ($b->overtime_units ?: 1));
                            $reschPenalty = $b->reschedule_penalty_recap_amount;
                            $effectiveCode = $b->billing_scheme ?: 'v';
                            $rowOfficialTotal = (float) ($b->price ?? 0) + $otBase + $reschPenalty;
                            $orgLabel = $b->company?->name
                                ?? ($b->kategori === 'konseling'
                                    ? ($effectiveCode === 'I' ? 'Internal UC / HCM' : 'Pribadi')
                                    : ($effectiveCode === 'I' ? 'Internal UC / HCM' : 'Individu'));
                            $counselingPkgLabel = ($b->service_package_name ?: 'Konseling')
                                . ($b->is_overtime && $otBase > 0 ? " + Overtime ({$otUnits} blok)" : '')
                                . ($reschPenalty > 0 ? ' + Reschedule < 24 Jam' : '');
                        @endphp
                        <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                            <td class="p-0 text-center"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $b->tanggal_dijadwalkan ? $b->tanggal_dijadwalkan->format('d/m/Y') : '-' }}</a></td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $b->kategori === 'psikotes' ? 'Psikotes' : 'Konseling' }}</a></td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $effectiveCode }}</a></td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $orgLabel }}</a></td>
                            <td class="p-0">
                                <a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium">
                                    @if($b->kategori === 'psikotes' && $b->candidates->isNotEmpty())
                                        <div class="space-y-0.5">
                                            @foreach($b->candidates as $cand)
                                                <span class="block whitespace-nowrap">{{ $cand->candidate_name }}{{ $cand->is_kilat ? ' [Kilat]' : '' }}{{ $cand->isAbsent() ? ' (Absen)' : '' }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="whitespace-nowrap">{{ $b->display_client_name ?: ($b->client?->name ?? '-') }}</span>
                                    @endif
                                </a>
                            </td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $b->pic_name ?? '-' }}</a></td>
                            <td class="p-0">
                                <a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">
                                    @if($b->kategori === 'psikotes')
                                        @php
                                            $rawPkgLabel = trim((string) ($b->service_package_name ?: '-'));
                                            $cleanPkgLabel = preg_match_all('/\(\d+\)/', $rawPkgLabel) === 1
                                                ? trim((string) preg_replace('/\s*\(\d+\)\s*$/', '', $rawPkgLabel))
                                                : $rawPkgLabel;
                                        @endphp
                                        {{ $cleanPkgLabel }} · {{ $billableCand }}/{{ $totalCand }} hadir{{ $absentCand > 0 ? ', ' . $absentCand . ' absen' : '' }}
                                    @else
                                        {{ $counselingPkgLabel }}
                                    @endif
                                </a>
                            </td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">Rp {{ number_format($rowOfficialTotal, 0, ',', '.') }}</a></td>
                            <td class="p-0">
                                <a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">
                                    {{ match($b->payment_workflow_status) {
                                        'lunas', 'lunas_overtime' => 'Lunas',
                                        'draft_ke_finance', 'menunggu_bayar' => 'Menunggu Bayar',
                                        default => ($b->isPaid() ? 'Lunas' : (in_array($effectiveCode, ['I', 'R'], true) ? 'Rekap Bulanan' : 'Belum Bayar')),
                                    } }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-10 text-center text-slate-400 text-[13px] font-medium bg-white">Tidak ada layanan pada periode dan filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
