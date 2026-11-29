@extends('layouts.dashboard')

@section('title', 'Rekap Bulanan Invoice (I / R) — UC PSC')
@section('page-title', 'Rekap Tagihan Akhir Bulan (I / R)')
@section('page-subtitle', 'Daftar layanan psikotes & konseling skema Rekap Internal UC / HCM (I) dan Rekap Perusahaan Tertentu (R) berdasarkan bulan pelaksanaan layanan')

@section('content')
@php
    $totalBase = $recapBookings->sum(fn ($b) => (float) ($b->price ?? 0));
    $totalFinal = $recapBookings->sum(fn ($b) => (float) ($b->final_price ?? $b->price ?? 0));
@endphp

<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <form method="GET" action="{{ route('psychotest-bookings.monthly-recap') }}" class="flex flex-wrap items-center gap-2.5">
            <div>
                <x-ui.month-picker name="month" :value="$month" />
            </div>
            <div>
                <select name="scheme" onchange="this.form.submit()" class="h-[42px] px-3.5 rounded-lg glass-input text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
                    <option value="">Semua Skema (I &amp; R)</option>
                    <option value="I" {{ $scheme === 'I' ? 'selected' : '' }}>Rekap Internal UC / HCM (I)</option>
                    <option value="R" {{ $scheme === 'R' ? 'selected' : '' }}>Rekap Perusahaan Tertentu (R)</option>
                </select>
            </div>
        </form>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('psychotest-bookings.monthly-recap.export', array_filter(['month' => $month, 'scheme' => $scheme])) }}"
               class="h-[42px] px-4 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-sm font-semibold shadow-xs transition inline-flex items-center justify-center gap-2 whitespace-nowrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Export Excel (.xlsx)</span>
            </a>
            <a href="{{ route('bookings.psychotest') }}" class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap">
                &larr; Kembali ke Layanan Psikotes
            </a>
        </div>
    </div>

    {{-- Ringkasan Total (KPI Cards View-Only + Hover Tooltip) --}}
    <div class="glass-card rounded-2xl p-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="relative group select-none">
            <span class="text-xs font-medium text-slate-500 mb-1 block">Periode Rekap (Berdasarkan Tanggal Layanan)</span>
            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                {{ $start->locale('id')->isoFormat('MMMM Y') }} ({{ $recapBookings->count() }} Order)
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Periode Rekap</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Bulan pelaksanaan layanan dan total jumlah order skema Rekap Internal (I) maupun Rekap Perusahaan (R) pada periode terpilih.</p>
            </div>
        </div>
        <div class="relative group select-none">
            <span class="text-xs font-medium text-slate-500 mb-1 block">Total Harga Dasar Hadir (Sebelum Pajak)</span>
            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                Rp {{ number_format($totalBase, 0, ',', '.') }}
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Total Harga Dasar Hadir</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Akumulasi harga dasar katalog layanan berdasarkan peserta yang hadir (peserta absen tidak dihitung), sebelum penyesuaian pajak UC Finance.</p>
            </div>
        </div>
        <div class="relative group select-none">
            <span class="text-xs font-medium text-slate-500 mb-1 block">Estimasi Total Tagihan Final</span>
            <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                Rp {{ number_format($totalFinal, 0, ',', '.') }}
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute right-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 right-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Estimasi Total Tagihan Final</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Total nominal tagihan akhir sesuai angka final dari UC Finance (termasuk PPN/PPh atau tarif khusus); bila belum diinput, mengacu pada harga dasar.</p>
            </div>
        </div>
    </div>

    <div class="glass-card rounded-2xl overflow-hidden">
        <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between">
            <h3 class="text-base font-bold text-white">Rincian Order Rekap Bulanan</h3>
            <span class="text-xs text-white/80 font-medium">{{ $recapBookings->count() }} Booking</span>
        </div>
        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-[13px] font-medium">
                <thead>
                    <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                        <th class="px-6 py-3.5 text-center font-semibold">Tanggal</th>
                        <th class="px-6 py-3.5 text-left font-semibold">Layanan</th>
                        <th class="px-6 py-3.5 text-left font-semibold">Kode</th>
                        <th class="px-6 py-3.5 text-left font-semibold">Perusahaan / Unit</th>
                        <th class="px-6 py-3.5 text-left font-semibold">Nama Klien / Kandidat</th>
                        <th class="px-6 py-3.5 text-left font-semibold">PIC</th>
                        <th class="px-6 py-3.5 text-left font-semibold">Paket &amp; Peserta Ditagih</th>
                        <th class="px-6 py-3.5 text-left font-semibold">Harga Dasar</th>
                        <th class="px-6 py-3.5 text-left font-semibold">Nominal Final</th>
                        <th class="px-6 py-3.5 text-left font-semibold">Pembayaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F3EAFB]">
                    @forelse($recapBookings as $b)
                        @php
                            $detailUrl = $b->kategori === 'psikotes'
                                ? route('psychotest-bookings.show', $b)
                                : route('bookings.show', $b);
                            $totalCand = $b->candidates->count();
                            $absentCand = $b->candidates->where('attendance_status', 'absen')->count();
                            $billableCand = max(0, $totalCand - $absentCand);
                        @endphp
                        <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                            <td class="p-0 text-center"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $b->tanggal_dijadwalkan ? $b->tanggal_dijadwalkan->format('d/m/Y') : '-' }}</a></td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $b->kategori === 'psikotes' ? 'Psikotes' : 'Konseling' }}</a></td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $b->billing_scheme }}</a></td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $b->company?->name ?? ($b->kategori === 'konseling' ? 'Internal UC / HCM' : ($b->client?->name ?? '-')) }}</a></td>
                            <td class="p-0">
                                <a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium">
                                    @if($b->kategori === 'psikotes' && $b->candidates->isNotEmpty())
                                        <div class="space-y-0.5">
                                            @foreach($b->candidates as $cand)
                                                <span class="block whitespace-nowrap">{{ $cand->candidate_name }}{{ $cand->is_kilat ? ' [KILAT]' : '' }}{{ $cand->isAbsent() ? ' (Absen)' : '' }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="whitespace-nowrap">{{ $b->client?->name ?? '-' }}</span>
                                    @endif
                                </a>
                            </td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $b->pic_name ?? '-' }}</a></td>
                            <td class="p-0">
                                <a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">
                                    @if($b->kategori === 'psikotes')
                                        {{ $b->service_package_name ?: '-' }} ({{ $billableCand }}/{{ $totalCand }} hadir{{ $absentCand > 0 ? ', ' . $absentCand . ' absen' : '' }})
                                    @else
                                        {{ $b->service_package_name ?: 'Konseling' }}
                                    @endif
                                </a>
                            </td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">Rp {{ number_format((float) ($b->price ?? 0), 0, ',', '.') }}</a></td>
                            <td class="p-0"><a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $b->final_price ? 'Rp ' . number_format((float) $b->final_price, 0, ',', '.') : '-' }}</a></td>
                            <td class="p-0">
                                <a href="{{ $detailUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">
                                    {{ $b->billing_scheme === '-' ? 'Gratis / Deal Khusus' : match($b->payment_workflow_status) {
                                        'lunas' => 'Lunas',
                                        'lunas_overtime' => 'Lunas (Overtime)',
                                        'draft_ke_finance' => 'Pengajuan Nota (Finance)',
                                        'menunggu_bayar' => 'Menunggu VA',
                                        default => ($b->isPaid() ? 'Lunas' : 'Belum Ada Tagihan'),
                                    } }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-10 text-center text-slate-400 text-[13px] font-medium">Tidak ada order berkode I atau R pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
