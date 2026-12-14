@extends('layouts.dashboard')

@section('title', 'Dashboard — UC PSC')
@section('lock_viewport', '1')

@section('page-header-left')
    <h1 class="text-lg lg:text-2xl font-bold tracking-tight text-purple-deep truncate">
        {{ $greeting }}, {{ auth()->user()->name }}
    </h1>
@endsection

@section('content')
@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $isStaff = $user->isStaff();
    $isPsikolog = $user->isPsikolog();
    $isAdminOrStaff = $isAdmin || $isStaff;
    $unbookedTotal = $unbookedForms->count() + ($pendingBiographyBookings ?? collect())->count();
    $totalKonselingCount = $serviceBreakdown['reguler_v'][0] + $serviceBreakdown['internal_i'][0] + $serviceBreakdown['rekap_r'][0];
    $totalPsikotesCount = $serviceBreakdown['reguler_v'][1] + $serviceBreakdown['internal_i'][1] + $serviceBreakdown['rekap_r'][1];
    $totalPendingBioCount = $serviceBreakdown['reguler_v'][2] + $serviceBreakdown['internal_i'][2] + $serviceBreakdown['rekap_r'][2];
@endphp

<div class="space-y-5 lg:flex-1 lg:flex lg:flex-col lg:space-y-0 lg:gap-5 lg:min-h-0"
     x-data="{
         selectedPeriod: @js($period),
         analyticsByPeriod: @js($analyticsByPeriod),
         get currentAnalytics() {
             return this.analyticsByPeriod[this.selectedPeriod] || this.analyticsByPeriod.bulan_ini;
         },
         trendVisible: { forms: true, konseling: true, psikotes: true },
         activeTab: @js($defaultQueueTab),
         completedScope: 'bulan_ini',
         completedCurrentYm: @js($completedCurrentYm ?? now('Asia/Jakarta')->format('Y-m')),
         completedPrevYm: @js($completedPrevYm ?? now('Asia/Jakarta')->subMonth()->format('Y-m')),
         completedRowYms: @js($completedBookings->map(function ($cb) {
             $ref = $cb->tanggal_dijadwalkan ?? $cb->updated_at ?? $cb->created_at;
             return $ref ? \Carbon\Carbon::parse($ref)->timezone('Asia/Jakarta')->format('Y-m') : '';
         })->values()->all()),
         compTab: 'forms',
         matchesCompletedScope(ym) {
             if (this.completedScope === 'semua') return true;
             if (this.completedScope === 'bulan_lalu') return ym === this.completedPrevYm;
             return ym === this.completedCurrentYm;
         },
         completedScopeCount() {
             return this.completedRowYms.filter(ym => this.matchesCompletedScope(ym)).length;
         },
         selectPeriod(pKey) {
             if (this.selectedPeriod === pKey || !this.analyticsByPeriod[pKey]) return;
             this.selectedPeriod = pKey;
             this.$nextTick(() => {
                 if (window.ucpscDashboardCharts?.setPeriod) {
                     window.ucpscDashboardCharts.setPeriod(pKey, this.compTab, this.trendVisible);
                 }
             });
         },
         toggleTrendSeries(index, key) {
             this.trendVisible[key] = !this.trendVisible[key];
             if (window.ucpscDashboardCharts?.setTrendDatasetVisibility) {
                 window.ucpscDashboardCharts.setTrendDatasetVisibility(index, this.trendVisible[key]);
             }
         },
         switchCompTab(tab) {
             this.compTab = tab;
             this.$nextTick(() => {
                 if (window.ucpscDashboardCharts?.setCompositionMode) {
                     window.ucpscDashboardCharts.setCompositionMode(tab);
                 }
             });
         }
     }">

    {{-- ===================================================================== --}}
    {{-- SECTION ATAS: 7 KPI CARDS — DISPLAY RINGKASAN (HOVER DEFINISI)        --}}
    {{-- ===================================================================== --}}
    @php
        $slaOverdue = (int) ($stats['sla_overdue'] ?? 0);
        $kilatCount = (int) ($stats['kilat_active'] ?? 0);
    @endphp
    <div class="grid grid-cols-2 {{ $isPsikolog ? 'lg:grid-cols-4' : 'sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7' }} gap-3 shrink-0">
        @if($isAdminOrStaff)
            {{-- KPI 1: Warm Ochre (#D4942A) = Belum Terbooking --}}
            <div class="relative group">
                <div class="w-full h-full text-left bg-[#D4942A] border border-[#B47A1D]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none">
                    <div class="min-w-0">
                        <span class="text-xs font-medium text-white/90 block truncate">Belum Terbooking</span>
                        <span class="text-2xl font-semibold text-white block leading-tight mt-1">{{ $stats['unbooked_forms'] }}</span>
                        <span class="text-[11px] font-medium text-white/90 block mt-1 leading-snug">
                            {{ $stats['unbooked_konseling'] }} Konseling · {{ $stats['unbooked_psikotes'] }} Psikotes{{ $stats['pending_biography'] > 0 ? ' · ' . $stats['pending_biography'] . ' Biography' : '' }}
                        </span>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    </div>
                </div>
                <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                    <span class="absolute -top-1 left-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                    <p class="text-xs font-semibold text-white">Belum Terbooking</p>
                    <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Seluruh formulir masuk (Konseling, Psikotes, maupun Biography) yang belum dibuatkan booking oleh Admin.</p>
                </div>
            </div>
        @else
            {{-- KPI 1 (Psikolog): Warm Ochre (#D4942A) = Klien Saya --}}
            <div class="relative group">
                <div class="w-full h-full text-left bg-[#D4942A] border border-[#B47A1D]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none">
                    <div class="min-w-0">
                        <span class="text-xs font-medium text-white/90 block truncate">Klien Saya</span>
                        <span class="text-2xl font-semibold text-white block leading-tight mt-1">{{ $stats['total_clients'] }}</span>
                        <span class="text-[11px] font-medium text-white/90 block mt-1 truncate">{{ $executiveRecap['total_bookings'] }} total sesi</span>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </div>
                </div>
                <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                    <span class="absolute -top-1 left-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                    <p class="text-xs font-semibold text-white">Klien Saya</p>
                    <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Total klien Konseling maupun kandidat Psikotes yang ditugaskan kepada Anda di sistem.</p>
                </div>
            </div>
        @endif

        @if($isAdminOrStaff)
        {{-- KPI 2: Burnt Terracotta (#D46B34) = Menunggu Jadwal --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#D46B34] border border-[#AE5323]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Menunggu Jadwal</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1">{{ $stats['waiting_schedule_total'] }}</span>
                    <span class="text-[11px] font-medium text-white/90 block mt-1 leading-snug">{{ $stats['waiting_schedule_konseling'] }} Konseling · {{ $stats['waiting_schedule_psikotes'] }} Psikotes</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Menunggu Jadwal</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Seluruh booking yang sedang dalam proses pencocokkan jadwal atau konfirmasi pairing psikolog dan staf sebelum layanan dijadwalkan.</p>
            </div>
        </div>
        @endif

        {{-- KPI 3: Slate Steel (#566A82) = Terbooking --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#566A82] border border-[#3E4F63]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Terbooking</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1">{{ $stats['booked_total'] }}</span>
                    <span class="text-[11px] font-medium text-white/90 block mt-1 leading-snug">{{ $stats['booked_konseling'] }} Konseling · {{ $stats['booked_psikotes'] }} Psikotes</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Terbooking</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Jadwal pelaksanaan serta pairing psikolog/staf sudah lengkap dan terkonfirmasi, menunggu waktu mulai layanan.</p>
            </div>
        </div>

        {{-- KPI 4: Cerulean Steel (#3A82B8) = Sedang Berjalan --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#3A82B8] border border-[#296390]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Sedang Berjalan</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1">{{ $stats['active_service_total'] }}</span>
                    <span class="text-[11px] font-medium text-white/90 block mt-1 leading-snug">{{ $stats['active_service_konseling'] }} Konseling · {{ $stats['active_service_psikotes'] }} Psikotes</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Sedang Berjalan</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Layanan yang sudah memasuki waktu pelaksanaan (Konseling berjalan/menunggu pelunasan overtime, atau Psikotes dalam pengerjaan laporan sebelum dikirim).</p>
            </div>
        </div>

        @if($isAdminOrStaff)
        {{-- KPI 5: Berry / Muted Magenta (#A6437A) = Klien Kilat & SLA --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#A6437A] border border-[#7F2F5C]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Klien Kilat &amp; SLA</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1">{{ $stats['kilat_sla_total'] }}</span>
                    <span class="text-[11px] font-medium text-white/90 block mt-1 truncate">{{ $kilatCount }} Kilat · {{ $slaOverdue > 0 ? $slaOverdue . ' telat' : $stats['sla_active'] . ' SLA' }}</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Klien Kilat &amp; SLA</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Kandidat Psikotes jalur kirim cepat Kilat (H+1) serta laporan Draft HPP Psikolog yang sedang dipantau tenggat SLA-nya.</p>
            </div>
        </div>

        {{-- KPI 6: Muted Crimson (#C44952) = Belum Bayar (Admin) / Tugas Psikotes Saya (Staff) --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#C44952] border border-[#9E353D]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">{{ $isAdmin ? 'Belum Bayar' : 'Tugas Psikotes Saya' }}</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1">{{ $isAdmin ? $stats['unpaid_direct_count'] : ($stats['my_staff_tasks_count'] ?? 0) }}</span>
                    <span class="text-[11px] font-medium text-white/90 block mt-1 truncate">
                        @if($isAdmin)
                            {{ $stats['unpaid_direct_amount'] > 0 ? 'Rp ' . number_format($stats['unpaid_direct_amount'], 0, ',', '.') : 'Reguler lunas' }} · {{ $stats['recap_ir_count'] }} I/R
                        @else
                            {{ ($stats['my_staff_tasks_kilat'] ?? 0) > 0 ? ($stats['my_staff_tasks_kilat'] . ' Kilat') : 'Penugasan aktif saya' }}
                        @endif
                    </span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    @if($isAdmin)
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                    @else
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                    @endif
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute left-1/2 -translate-x-1/2 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 left-1/2 -translate-x-1/2 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">{{ $isAdmin ? 'Belum Bayar' : 'Tugas Psikotes Saya' }}</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">
                    @if($isAdmin)
                        Seluruh tagihan layanan langsung yang belum lunas (Reguler, H-1 Konseling, dan Overtime). Order Rekap Bulanan (I/R) dipisahkan dari angka ini.
                    @else
                        Jumlah layanan Psikotes aktif di mana Anda ditugaskan sebagai Tester, Skorer Manual, Skorer Software, atau Editor yang perlu diperbarui di Psikotes Checklist.
                    @endif
                </p>
            </div>
        </div>
        @endif

        {{-- KPI 7: Muted Emerald (#2E8B6E) = Layanan Selesai --}}
        <div class="relative group">
            <div class="w-full h-full text-left bg-[#2E8B6E] border border-[#1F6A53]/30 text-white rounded-2xl p-3.5 shadow-xs flex items-center justify-between gap-2 select-none">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-white/90 block truncate">Selesai ({{ $completedCurrentMonthLabel ?? now('Asia/Jakarta')->locale('id')->isoFormat('MMM Y') }})</span>
                    <span class="text-2xl font-semibold text-white block leading-tight mt-1">{{ $stats['completed_total'] }}</span>
                    <span class="text-[11px] font-medium text-white/90 block mt-1 leading-snug">{{ $stats['completed_konseling'] }} Konseling · {{ $stats['completed_psikotes'] }} Psikotes</span>
                </div>
                <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 text-white flex items-center justify-center shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
            </div>
            <div role="tooltip" class="pointer-events-none opacity-0 invisible translate-y-1 group-hover:opacity-100 group-hover:visible group-hover:translate-y-0 transition-all duration-150 absolute right-0 top-full mt-2 w-72 z-40 rounded-xl bg-slate-900 text-white px-4 py-3 shadow-lg">
                <span class="absolute -top-1 right-6 w-2.5 h-2.5 rotate-45 bg-slate-900"></span>
                <p class="text-xs font-semibold text-white">Layanan Selesai (Bulan Ini)</p>
                <p class="text-xs font-normal text-slate-200 leading-relaxed mt-1">Total layanan Konseling yang telah tuntas &amp; lunas serta Psikotes yang hasilnya telah terkirim pada bulan kalender berjalan (tgl 1 s.d. akhir bulan).</p>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- SECTION TENGAH: RINCIAN STATUS (6/12) + LOG AKTIVITAS (3/12) + AGENDA TERDEKAT (3/12) --}}
    {{-- ===================================================================== --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 lg:flex-[1.05] lg:min-h-0">

        {{-- KARTU TENGAH 1 (6/12 Admin/Staff, 8/12 Psikolog): RINCIAN STATUS & TINDAK LANJUT --}}
        <div id="ucpsc-priority-queue" class="{{ $isPsikolog ? 'xl:col-span-8' : 'xl:col-span-6' }} bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col min-h-[340px] lg:min-h-0">
            {{-- Header Ungu 1-Baris (Sejajar dengan Card Kanan) --}}
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-2 shrink-0">
                <h3 class="text-sm font-bold text-white truncate">{{ $isPsikolog ? 'Jadwal & Peserta Bagian Saya (Lihat-Saja)' : 'Rincian Tahap & Tindak Lanjut' }}</h3>
                <div x-show="activeTab === 'selesai'" x-cloak class="inline-flex items-center rounded-lg bg-white/15 p-0.5 text-[11px] font-medium shrink-0">
                    <button type="button" @click="completedScope = 'bulan_ini'" :class="completedScope === 'bulan_ini' ? 'bg-white text-purple-deep font-semibold' : 'text-white/90 hover:text-white'" class="px-2 py-0.5 rounded-md transition cursor-pointer">Bulan Ini</button>
                    <button type="button" @click="completedScope = 'bulan_lalu'" :class="completedScope === 'bulan_lalu' ? 'bg-white text-purple-deep font-semibold' : 'text-white/90 hover:text-white'" class="px-2 py-0.5 rounded-md transition cursor-pointer">Bulan Lalu</button>
                    <button type="button" @click="completedScope = 'semua'" :class="completedScope === 'semua' ? 'bg-white text-purple-deep font-semibold' : 'text-white/90 hover:text-white'" class="px-2 py-0.5 rounded-md transition cursor-pointer">Semua</button>
                </div>
            </div>

            {{-- Sub-header Tab Switcher (Sinkron dengan KPI Cards) --}}
            @php
                if ($isPsikolog) {
                    $queueTabs = [
                        ['key' => 'klien_saya', 'label' => 'Klien Saya', 'count' => $stats['total_clients'], 'tone' => 'neutral'],
                        ['key' => 'terbooking', 'label' => 'Terbooking', 'count' => $stats['booked_total'], 'tone' => 'neutral'],
                        ['key' => 'sedang_berjalan', 'label' => 'Sedang Berjalan', 'count' => $stats['active_service_total'], 'tone' => 'neutral'],
                        ['key' => 'selesai', 'label' => 'Layanan Selesai', 'count' => $stats['completed_total'], 'tone' => 'neutral'],
                    ];
                } else {
                    $queueTabs = [
                        ['key' => 'antrean', 'label' => 'Belum Terbooking', 'count' => $unbookedTotal, 'tone' => $unbookedTotal > 0 ? 'orange' : 'neutral'],
                        ['key' => 'menunggu_jadwal', 'label' => 'Menunggu Jadwal', 'count' => $stats['waiting_schedule_total'], 'tone' => $stats['waiting_schedule_total'] > 0 ? 'orange' : 'neutral'],
                        ['key' => 'terbooking', 'label' => 'Terbooking', 'count' => $stats['booked_total'], 'tone' => 'neutral'],
                        ['key' => 'sedang_berjalan', 'label' => 'Sedang Berjalan', 'count' => $stats['active_service_total'], 'tone' => 'neutral'],
                        ['key' => 'kilat_sla', 'label' => 'Kilat & SLA', 'count' => $stats['kilat_sla_total'], 'tone' => $slaOverdue > 0 ? 'rose' : ($stats['kilat_sla_total'] > 0 ? 'orange' : 'neutral')],
                        $isAdmin
                            ? ['key' => 'belum_bayar', 'label' => 'Belum Bayar', 'count' => $stats['unpaid_direct_count'], 'tone' => $stats['unpaid_direct_count'] > 0 ? 'rose' : 'neutral']
                            : ['key' => 'tugas_saya', 'label' => 'Tugas Psikotes Saya', 'count' => ($stats['my_staff_tasks_count'] ?? 0), 'tone' => ($stats['my_staff_tasks_count'] ?? 0) > 0 ? 'orange' : 'neutral'],
                        ['key' => 'selesai', 'label' => 'Layanan Selesai', 'count' => $stats['completed_total'], 'tone' => 'neutral'],
                    ];
                }
            @endphp
            <div class="px-5 py-2.5 bg-slate-50/80 border-b border-[#EDE1FA] flex flex-wrap items-center gap-1.5 shrink-0" role="tablist">
                @foreach($queueTabs as $qt)
                    <button type="button" role="tab" @click="activeTab = '{{ $qt['key'] }}'"
                            :aria-selected="(activeTab === '{{ $qt['key'] }}').toString()"
                            :class="activeTab === '{{ $qt['key'] }}' ? 'bg-purple-deep text-white font-semibold shadow-xs border-purple-deep' : 'bg-white text-slate-700 hover:text-purple-deep hover:bg-purple-50/70 font-medium border-[#E5D6F7]'"
                            class="px-2.5 py-1.5 rounded-lg border text-xs transition cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                        <span>{{ $qt['label'] }}</span>
                        @if($qt['key'] === 'selesai')
                            <span :class="activeTab === 'selesai' ? 'bg-white/20 text-white' : (completedScopeCount() > 0 ? 'bg-purple-deep/10 text-purple-deep' : 'bg-slate-100 text-slate-500')"
                                  class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold leading-none tabular-nums"
                                  x-text="completedScopeCount()">{{ $qt['count'] }}</span>
                        @else
                            <span :class="activeTab === '{{ $qt['key'] }}' ? 'bg-white/20 text-white' : '{{ (int) $qt['count'] > 0 ? 'bg-purple-deep/10 text-purple-deep' : 'bg-slate-100 text-slate-500' }}'"
                                  class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold leading-none tabular-nums">{{ $qt['count'] }}</span>
                        @endif
                    </button>
                @endforeach
            </div>

            <div class="overflow-auto custom-scrollbar flex-1 min-h-0">
                <table class="w-full text-xs font-medium">
                    <thead class="sticky top-0 z-20 bg-slate-100">
                        @if($isAdminOrStaff)
                            <tr x-show="activeTab === 'antrean'" class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Nama</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Industri</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Jenis Formulir</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Jenis Layanan</th>
                                <th class="px-4 py-3.5 text-center font-semibold whitespace-nowrap">Waktu Masuk</th>
                            </tr>
                        @else
                            <tr x-show="activeTab === 'klien_saya'" class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Nama Klien</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Instansi / Perusahaan</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Layanan Terakhir</th>
                                <th class="px-4 py-3.5 text-center font-semibold whitespace-nowrap">Tanggal</th>
                            </tr>
                        @endif
                        <tr x-show="activeTab === 'menunggu_jadwal'" x-cloak class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Klien / Perusahaan</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Layanan</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Psikolog / Mode</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Tahap</th>
                            <th class="px-4 py-3.5 text-center font-semibold whitespace-nowrap">Tanggal Masuk</th>
                        </tr>
                        <tr x-show="activeTab === 'terbooking'" x-cloak class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                            <th class="px-4 py-3.5 text-center font-semibold whitespace-nowrap">Jadwal</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Klien / Perusahaan</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Layanan</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Psikolog</th>
                            <th class="px-4 py-3.5 text-right font-semibold whitespace-nowrap">Kalender (GCal)</th>
                        </tr>
                        <tr x-show="activeTab === 'sedang_berjalan'" x-cloak class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                            <th class="px-4 py-3.5 text-center font-semibold whitespace-nowrap">Jadwal</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Klien / Perusahaan</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Layanan</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Psikolog</th>
                            <th class="px-4 py-3.5 text-right font-semibold whitespace-nowrap">Kalender (GCal)</th>
                        </tr>
                        <tr x-show="activeTab === 'kilat_sla'" x-cloak class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Kandidat</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Kategori</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Psikolog</th>
                            <th class="px-4 py-3.5 text-center font-semibold whitespace-nowrap">Deadline</th>
                            <th class="px-4 py-3.5 text-right font-semibold whitespace-nowrap">Progres / Aksi</th>
                        </tr>
                        @if($isAdmin)
                            <tr x-show="activeTab === 'belum_bayar'" x-cloak class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                <th class="px-4 py-3.5 text-center font-semibold whitespace-nowrap">Tanggal</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Klien / Perusahaan</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Layanan</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Nominal</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Keterangan</th>
                            </tr>
                        @elseif($isStaff)
                            <tr x-show="activeTab === 'tugas_saya'" x-cloak class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                <th class="px-4 py-3.5 text-center font-semibold whitespace-nowrap">Tanggal Tes</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Klien / Perusahaan</th>
                                <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Peran Saya</th>
                                <th class="px-4 py-3.5 text-right font-semibold whitespace-nowrap">Progres</th>
                            </tr>
                        @endif
                        <tr x-show="activeTab === 'selesai'" x-cloak class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                            <th class="px-4 py-3.5 text-center font-semibold whitespace-nowrap">Tanggal Selesai</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Klien / Perusahaan</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Layanan</th>
                            <th class="px-4 py-3.5 text-left font-semibold whitespace-nowrap">Psikolog</th>
                        </tr>
                    </thead>

                    {{-- TAB 1: BELUM TERBOOKING (ADMIN/STAFF) ATAU KLIEN SAYA (PSIKOLOG) --}}
                    @if($isAdminOrStaff)
                        <tbody x-show="activeTab === 'antrean'" class="divide-y divide-[#F3EAFB] bg-white">
                            @forelse($unbookedForms as $uf)
                                @php
                                    $isPsychotestForm = in_array($uf->form_type, ['industri', 'non_industri', 'biography_en'], true);
                                    $rowTargetUrl = $isAdmin
                                        ? ($isPsychotestForm
                                            ? route('psychotest-bookings.create')
                                            : route('bookings.counseling', array_filter([
                                                'open_booking' => 1,
                                                'client_id' => $uf->client_id ?: null,
                                            ])))
                                        : route('incoming-forms.index', ['search' => $uf->ticket_number, 'open' => $uf->id]);
                                    $ufCompany = trim((string) ($uf->company_name ?: ($uf->client?->getRawOriginal('company_name') ?? '')));
                                    $ufServiceType = $isPsychotestForm ? 'Psikotes' : 'Konseling';
                                @endphp
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                    <td class="p-0"><a href="{{ $rowTargetUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium">{{ $uf->client_name }}</a></td>
                                    <td class="p-0"><a href="{{ $rowTargetUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $ufCompany !== '' ? $ufCompany : '-' }}</a></td>
                                    <td class="p-0"><a href="{{ $rowTargetUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $uf->form_type_label }}</a></td>
                                    <td class="p-0"><a href="{{ $rowTargetUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $ufServiceType }}</a></td>
                                    <td class="p-0 text-center"><a href="{{ $rowTargetUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $uf->created_at ? $uf->created_at->format('d/m/Y H:i') : '-' }}</a></td>
                                </tr>
                            @empty
                                @if(($pendingBiographyBookings ?? collect())->isEmpty())
                                    <tr>
                                        <td colspan="5" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                            Tidak ada formulir klien yang belum terbooking.
                                        </td>
                                    </tr>
                                @endif
                            @endforelse
                            @foreach(($pendingBiographyBookings ?? collect()) as $pb)
                                @php
                                    $pbUrl = route('bookings.show', $pb);
                                    $pbCompany = trim((string) ($pb->company?->name ?: ($pb->client?->getRawOriginal('company_name') ?? '')));
                                @endphp
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                    <td class="p-0"><a href="{{ $pbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium">{{ $pb->client?->name ?? '-' }}</a></td>
                                    <td class="p-0"><a href="{{ $pbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $pbCompany !== '' ? $pbCompany : '-' }}</a></td>
                                    <td class="p-0"><a href="{{ $pbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">Biography Form (English)</a></td>
                                    <td class="p-0"><a href="{{ $pbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">Perlu Klasifikasi</a></td>
                                    <td class="p-0 text-center"><a href="{{ $pbUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $pb->created_at ? $pb->created_at->format('d/m/Y H:i') : '-' }}</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    @else
                        <tbody x-show="activeTab === 'klien_saya'" class="divide-y divide-[#F3EAFB] bg-white">
                            @forelse($myPeriodClients as $mc)
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                    <td class="p-0"><a href="{{ $mc['url'] }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $mc['name'] }}</a></td>
                                    <td class="p-0"><a href="{{ $mc['url'] }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $mc['company_name'] ?? 'Individu' }}</a></td>
                                    <td class="p-0"><a href="{{ $mc['url'] }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $mc['last_service'] }} ({{ $mc['sessions_count'] }} sesi)</a></td>
                                    <td class="p-0 text-center"><a href="{{ $mc['url'] }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $mc['last_date'] }}</a></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                        Belum ada klien yang ditugaskan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    @endif

                    {{-- TAB 2: MENUNGGU JADWAL --}}
                    <tbody x-show="activeTab === 'menunggu_jadwal'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                        @forelse($waitingScheduleBookings as $wb)
                            @php
                                $wbUrl = $wb->kategori === 'psikotes' ? route('psychotest-bookings.show', $wb) : route('bookings.show', $wb);
                                $wbTarget = $wb->kategori === 'psikotes'
                                    ? ($wb->company?->name ?? $wb->client?->name ?? '-')
                                    : ($wb->display_client_name ?: ($wb->client?->name ?? '-'));
                                $wbModeRaw = strtolower((string) ($wb->delivery_mode ?? $wb->client?->counseling_type ?? ''));
                                $wbMode = str_contains($wbModeRaw, 'online') ? 'Online' : (str_contains($wbModeRaw, 'offline') ? 'Offline' : '');
                                $wbRightInfo = trim(implode(' · ', array_filter([$wb->counselor?->name, $wbMode]))) ?: '-';
                                $wbStatusText = match ($wb->status) {
                                    'data_masuk' => 'Data Masuk',
                                    'waiting_list' => 'Waiting List',
                                    'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
                                    default => is_null($wb->tanggal_dijadwalkan) ? 'Belum Dijadwalkan' : 'Menunggu Pelaksanaan',
                                };
                                $wbDate = $wb->tanggal_dijadwalkan ?? $wb->tanggal_booking_dibuat ?? $wb->created_at;
                            @endphp
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0"><a href="{{ $wbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $wbTarget }}</a></td>
                                <td class="p-0"><a href="{{ $wbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ ucfirst($wb->kategori) }}</a></td>
                                <td class="p-0"><a href="{{ $wbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $wbRightInfo }}</a></td>
                                <td class="p-0"><a href="{{ $wbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $wbStatusText }}</a></td>
                                <td class="p-0 text-center"><a href="{{ $wbUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $wbDate ? \Carbon\Carbon::parse($wbDate)->format('d/m/Y') : '-' }}</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                    Tidak ada layanan yang menunggu penjadwalan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    {{-- TAB 3: TERBOOKING --}}
                    <tbody x-show="activeTab === 'terbooking'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                        @forelse($bookedBookings as $bb)
                            @php
                                $bbUrl = $bb->kategori === 'psikotes' ? route('psychotest-bookings.show', $bb) : route('bookings.show', $bb);
                                $bbTarget = $bb->kategori === 'psikotes'
                                    ? ($bb->company?->name ?? $bb->client?->name ?? '-')
                                    : ($bb->display_client_name ?: ($bb->client?->name ?? '-'));
                                $bbSchedule = ($bb->tanggal_dijadwalkan ? $bb->tanggal_dijadwalkan->format('d/m/Y') : '-')
                                    . ($bb->session_start ? ' ' . substr($bb->session_start, 0, 5) : '');
                                $bbNeedsGcal = in_array($bb->gcal_sync_status, ['pending_auth', 'failed'], true) && !is_null($bb->tanggal_dijadwalkan);
                                $bbStatusText = $bb->status === 'reminder_h1' ? 'Reminder H-1' : 'Terbooking';
                                $bbPsikolog = $bb->dashboard_psychologist_label ?? ($bb->counselor?->name ?? '-');
                            @endphp
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0 text-center"><a href="{{ $bbUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $bbSchedule }}</a></td>
                                <td class="p-0"><a href="{{ $bbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $bbTarget }}</a></td>
                                <td class="p-0"><a href="{{ $bbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ ucfirst($bb->kategori) }}</a></td>
                                <td class="p-0"><a href="{{ $bbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $bbPsikolog }}</a></td>
                                @if($bbNeedsGcal && $isAdminOrStaff)
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('bookings.sync-gcal', $bb) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-white border border-[#D9C2F0] text-purple-deep hover:bg-purple-50 text-xs font-semibold cursor-pointer">
                                                Sync ke GCal
                                            </button>
                                        </form>
                                    </td>
                                @else
                                    <td class="p-0 text-right"><a href="{{ $bbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $bbStatusText }}</a></td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                    Belum ada layanan terbooking yang menunggu waktu pelaksanaan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    {{-- TAB 4: SEDANG BERJALAN --}}
                    <tbody x-show="activeTab === 'sedang_berjalan'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                        @forelse($activeServiceBookings as $ab)
                            @php
                                $abUrl = $ab->kategori === 'psikotes' ? route('psychotest-bookings.show', $ab) : route('bookings.show', $ab);
                                $abTarget = $ab->kategori === 'psikotes'
                                    ? ($ab->company?->name ?? $ab->client?->name ?? '-')
                                    : ($ab->display_client_name ?: ($ab->client?->name ?? '-'));
                                $abSchedule = ($ab->tanggal_dijadwalkan ? $ab->tanggal_dijadwalkan->format('d/m/Y') : '-')
                                    . ($ab->session_start ? ' ' . substr($ab->session_start, 0, 5) : '');
                                $abNeedsGcal = in_array($ab->gcal_sync_status, ['pending_auth', 'failed'], true) && !is_null($ab->tanggal_dijadwalkan);
                                $abIsOtUnpaid = (bool) $ab->is_overtime && $ab->overtime_payment_status !== 'lunas';
                                $abStatusText = match (true) {
                                    $abIsOtUnpaid => 'Overtime Belum Lunas',
                                    $ab->status === 'perlu_bayar_overtime' => 'Bayar Overtime',
                                    $ab->status === 'perlu_sesi_lanjutan' => 'Sesi Lanjutan',
                                    $ab->status === 'selesai' => 'Menunggu Pelunasan',
                                    $ab->kategori === 'psikotes' => 'Proses Pengerjaan',
                                    default => 'Sedang Berjalan',
                                };
                                $abPsikolog = $ab->dashboard_psychologist_label ?? ($ab->counselor?->name ?? '-');
                            @endphp
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0 text-center"><a href="{{ $abUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $abSchedule }}</a></td>
                                <td class="p-0"><a href="{{ $abUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $abTarget }}</a></td>
                                <td class="p-0"><a href="{{ $abUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ ucfirst($ab->kategori) }}</a></td>
                                <td class="p-0"><a href="{{ $abUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $abPsikolog }}</a></td>
                                @if($abNeedsGcal && $isAdminOrStaff)
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('bookings.sync-gcal', $ab) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-white border border-[#D9C2F0] text-purple-deep hover:bg-purple-50 text-xs font-semibold cursor-pointer">
                                                Sync ke GCal
                                            </button>
                                        </form>
                                    </td>
                                @else
                                    <td class="p-0 text-right"><a href="{{ $abUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $abStatusText }}</a></td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                    Tidak ada layanan yang sedang berjalan saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    {{-- TAB 4: KILAT & SLA --}}
                    <tbody x-show="activeTab === 'kilat_sla'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                        @forelse($kilatSlaCandidates as $ksc)
                            @php
                                $kscUrl = route('psychotest-bookings.show', $ksc->booking_id);
                                $isKilatQ = (bool) ($ksc->is_kilat_queue ?? false);
                                $isSlaQ = (bool) ($ksc->is_sla_queue ?? false);
                                $katLabel = ($isKilatQ && $isSlaQ) ? 'Kilat & SLA' : ($isKilatQ ? 'Kilat' : 'SLA');
                                $deadlineDate = $isKilatQ
                                    ? ($ksc->client_deadline_date ?? $ksc->psychologist_deadline_date)
                                    : $ksc->psychologist_deadline_date;
                                $isOverdueSla = $isSlaQ && $ksc->isPsychologistReportOverdue();
                            @endphp
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0"><a href="{{ $kscUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $ksc->candidate_name }}</a></td>
                                <td class="p-0"><a href="{{ $kscUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $katLabel }}</a></td>
                                <td class="p-0"><a href="{{ $kscUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $ksc->assignedPsikolog?->name ?? '-' }}</a></td>
                                <td class="p-0 text-center"><a href="{{ $kscUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $deadlineDate ? $deadlineDate->format('d/m/Y') : '-' }}</a></td>
                                @if($isKilatQ && $isAdmin)
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('psychotest-bookings.candidate.kilat-sent', [$ksc->booking_id, $ksc->id]) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-xs font-semibold shadow-xs cursor-pointer">
                                                Tandai Kilat Terkirim
                                            </button>
                                        </form>
                                    </td>
                                @else
                                    <td class="p-0 text-right">
                                        <a href="{{ $kscUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">
                                            {{ $isOverdueSla ? 'Terlambat (Tagih)' : ($isKilatQ ? 'Menunggu Kirim Admin' : 'Berjalan') }}
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                    Tidak ada antrean Kilat maupun SLA psikolog saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    {{-- TAB 5: BELUM BAYAR (ADMIN) ATAU TUGAS PSIKOTES SAYA (STAFF) --}}
                    @if($isAdmin)
                        <tbody x-show="activeTab === 'belum_bayar'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                            @forelse($unpaidDirectBookings as $ub)
                                @php
                                    $ubUrl = $ub->kategori === 'psikotes' ? route('psychotest-bookings.show', $ub) : route('bookings.show', $ub);
                                    $ubTarget = $ub->kategori === 'psikotes'
                                        ? ($ub->company?->name ?? $ub->client?->name ?? '-')
                                        : ($ub->display_client_name ?: ($ub->client?->name ?? '-'));
                                    $ubDate = $ub->tanggal_dijadwalkan ?? $ub->tanggal_booking_dibuat ?? $ub->created_at;
                                    $ubAmt = (float) ($ub->unpaid_amount_calc ?? 0);
                                @endphp
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                    <td class="p-0 text-center"><a href="{{ $ubUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $ubDate ? \Carbon\Carbon::parse($ubDate)->format('d/m/Y') : '-' }}</a></td>
                                    <td class="p-0"><a href="{{ $ubUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $ubTarget }}</a></td>
                                    <td class="p-0"><a href="{{ $ubUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ ucfirst($ub->kategori) }}</a></td>
                                    <td class="p-0"><a href="{{ $ubUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $ubAmt > 0 ? 'Rp ' . number_format($ubAmt, 0, ',', '.') : '-' }}</a></td>
                                    <td class="p-0"><a href="{{ $ubUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $ub->unpaid_reason_label ?: 'Belum Lunas' }}</a></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                        Tidak ada tagihan layanan reguler yang belum lunas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    @elseif($isStaff)
                        <tbody x-show="activeTab === 'tugas_saya'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                            @forelse($myStaffPsychotestTasks as $stTask)
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                    <td class="p-0 text-center"><a href="{{ $stTask['url'] }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $stTask['date_text'] }}</a></td>
                                    <td class="p-0"><a href="{{ $stTask['url'] }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $stTask['target'] }}{{ $stTask['has_kilat'] ? ' · Kilat' : '' }}</a></td>
                                    <td class="p-0"><a href="{{ $stTask['url'] }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $stTask['roles_label'] }}</a></td>
                                    <td class="p-0 text-right"><a href="{{ $stTask['url'] }}" class="block w-full h-full px-4 py-3.5 text-right text-black text-xs font-medium whitespace-nowrap">{{ $stTask['progress'] }}</a></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                        Tidak ada tugas Psikotes aktif yang ditugaskan kepada Anda saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    @endif

                    {{-- TAB 6: LAYANAN SELESAI (Default Bulan Berjalan, bisa alih ke Bulan Lalu / Semua) --}}
                    <tbody x-show="activeTab === 'selesai'" x-cloak class="divide-y divide-[#F3EAFB] bg-white">
                        @php
                            $completedRowYms = $completedBookings->map(function ($cb) {
                                $ref = $cb->tanggal_dijadwalkan ?? $cb->updated_at ?? $cb->created_at;
                                return $ref ? \Carbon\Carbon::parse($ref)->timezone('Asia/Jakarta')->format('Y-m') : '';
                            })->values()->all();
                        @endphp
                        @forelse($completedBookings as $cbIdx => $cb)
                            @php
                                $cbUrl = $cb->kategori === 'psikotes' ? route('psychotest-bookings.show', $cb) : route('bookings.show', $cb);
                                $cbTarget = $cb->kategori === 'psikotes'
                                    ? ($cb->company?->name ?? $cb->client?->name ?? '-')
                                    : ($cb->display_client_name ?: ($cb->client?->name ?? '-'));
                                $cbDoneAt = $cb->tanggal_dijadwalkan ?? $cb->updated_at ?? $cb->created_at;
                                $cbYm = $completedRowYms[$cbIdx] ?? '';
                            @endphp
                            <tr x-show="matchesCompletedScope(@js($cbYm))" class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0 text-center"><a href="{{ $cbUrl }}" class="block w-full h-full px-4 py-3.5 text-center text-black text-xs font-medium whitespace-nowrap">{{ $cbDoneAt ? \Carbon\Carbon::parse($cbDoneAt)->format('d/m/Y') : '-' }}</a></td>
                                <td class="p-0"><a href="{{ $cbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $cbTarget }}</a></td>
                                <td class="p-0"><a href="{{ $cbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ ucfirst($cb->kategori) }}</a></td>
                                <td class="p-0"><a href="{{ $cbUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-xs font-medium whitespace-nowrap">{{ $cb->dashboard_psychologist_label ?? ($cb->counselor?->name ?? '-') }}</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                    Belum ada layanan yang selesai.
                                </td>
                            </tr>
                        @endforelse
                        @if($completedBookings->isNotEmpty())
                            <tr x-show="@js($completedRowYms).filter(ym => matchesCompletedScope(ym)).length === 0" x-cloak>
                                <td colspan="4" class="px-4 py-10 text-center text-slate-400 text-xs font-medium bg-white">
                                    Belum ada layanan selesai pada periode ini.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- KARTU TENGAH 2 (3/12 — TENGAH): LOG AKTIVITAS (KHUSUS ADMIN & STAFF) --}}
        @if($isAdminOrStaff)
        <div id="ucpsc-activity-log" class="xl:col-span-3 bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col min-h-[340px] lg:min-h-0">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-2 shrink-0">
                <h3 class="text-sm font-bold text-white truncate">Log Aktivitas</h3>
            </div>

            <div class="p-3.5 space-y-2 overflow-y-auto custom-scrollbar flex-1 min-h-0">
                @forelse($recentActivityLogs as $act)
                    <a href="{{ $act['url'] }}"
                       class="flex items-start gap-2.5 px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-100 transition group">
                        <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 bg-amber-400"></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-black truncate">{{ $act['title'] }}</p>
                            <p class="text-[11px] font-medium text-slate-500 truncate mt-0.5">{{ $act['subtitle'] }}</p>
                            <p class="text-[11px] font-medium text-slate-400 mt-1">{{ $act['time_formatted'] }}</p>
                        </div>
                        <svg class="w-3.5 h-3.5 mt-1 text-slate-400 group-hover:text-purple-deep group-hover:translate-x-0.5 transition shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                    </a>
                @empty
                    <div class="h-full flex flex-col items-center justify-center py-10 text-center gap-2">
                        <p class="text-xs font-medium text-slate-400">Belum ada catatan aktivitas.</p>
                    </div>
                @endforelse
            </div>
        </div>
        @endif

        {{-- KARTU TENGAH 3 (3/12 Admin/Staff, 4/12 Psikolog): AGENDA TERDEKAT --}}
        <div id="ucpsc-upcoming-agenda" class="{{ $isPsikolog ? 'xl:col-span-4' : 'xl:col-span-3' }} bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col min-h-[340px] lg:min-h-0">
            <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-2 shrink-0">
                <h3 class="text-sm font-bold text-white truncate">Agenda Terdekat</h3>
                @if($isPsikolog)
                    <a href="{{ route('profile.edit', ['tab' => 'pengaturan']) }}" class="text-[11px] font-medium text-white/90 hover:text-white underline whitespace-nowrap">
                        {{ $user->hasGoogleCalendarConnected() ? 'GCal Terhubung' : 'Hubungkan GCal' }}
                    </a>
                @endif
            </div>

            <div class="p-3.5 space-y-2 overflow-y-auto custom-scrollbar flex-1 min-h-0">
                @forelse($upcomingAgenda as $ag)
                    @php
                        $agDate = $ag->tanggal_dijadwalkan;
                        $agIsToday = $agDate && $agDate->isToday();
                        $agDayText = $agDate ? ($agIsToday ? 'Hari Ini' : $agDate->locale('id')->isoFormat('D MMM')) : '-';
                        $agTime = $ag->session_start ? substr($ag->session_start, 0, 5) : ($ag->kategori === 'psikotes' ? 'Seharian' : 'Tentatif');
                        $agTarget = $ag->kategori === 'psikotes'
                            ? ($ag->company?->name ?? $ag->client?->name ?? '-')
                            : ($ag->display_client_name ?: ($ag->client?->name ?? '-'));
                        $agEventId = $ag->kategori === 'psikotes'
                            ? ('testing-booking-' . $ag->id)
                            : ('counseling-' . $ag->id);
                        $agUrl = $agDate
                            ? route('calendar.index', ['date' => $agDate->format('Y-m-d'), 'event' => $agEventId])
                            : route('calendar.index');
                        $agModeRaw = strtolower((string) ($ag->delivery_mode ?? $ag->client?->counseling_type ?? ''));
                        $agModeLabel = str_contains($agModeRaw, 'online') ? 'Online' : (str_contains($agModeRaw, 'offline') ? 'Offline' : null);
                        $agCounselor = $ag->counselor?->name;
                    @endphp
                    <a href="{{ $agUrl }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-100 transition group">
                        <div class="w-[66px] shrink-0 rounded-lg bg-white border border-slate-200/80 px-2 py-1.5 text-center">
                            <span class="block text-[11px] font-medium text-black leading-tight">{{ $agDayText }}</span>
                            <span class="block text-xs font-medium text-black leading-tight mt-0.5">{{ $agTime }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-black truncate">{{ $agTarget }}</p>
                            <p class="text-[11px] font-medium text-slate-500 truncate mt-0.5">
                                {{ ucfirst($ag->kategori) }}{{ $agModeLabel ? ' · ' . $agModeLabel : '' }}{{ $agCounselor ? ' · ' . $agCounselor : '' }}
                            </p>
                        </div>
                        <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-purple-deep group-hover:translate-x-0.5 transition shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                    </a>
                @empty
                    <div class="h-full flex flex-col items-center justify-center py-10 text-center gap-2.5">
                        <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        </div>
                        <p class="text-xs font-medium text-slate-500">Belum ada sesi terjadwal mendatang.</p>
                        <a href="{{ route('calendar.index') }}" class="text-xs font-medium text-purple-deep hover:underline">
                            Buka Kalender &rarr;
                        </a>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- SECTION BAWAH: ANALYTICAL DATA VISUALIZATION SUITE (ADMIN & STAFF)    --}}
    {{-- ===================================================================== --}}
    @if($isAdminOrStaff)
    @php
        $analyticsPresets = [
            '7_hari' => '7 Hari',
            'bulan_ini' => 'Bulan Ini',
            '3_bulan' => '3 Bulan',
            '6_bulan' => '6 Bulan',
            'semua' => 'Semua',
        ];
        $analyticsFormsTotal = (int) ($analyticsSummary['total_forms'] ?? 0);
        $analyticsBookingsTotal = (int) ($analyticsSummary['total_bookings'] ?? 0);
        $modeOnlineCount = (int) ($analyticsSummary['online_pref'] ?? 0);
        $modeOfflineCount = (int) ($analyticsSummary['offline_pref'] ?? 0);
        $modePrefTotal = $modeOnlineCount + $modeOfflineCount;
        $modePrefItems = [
            [
                'label' => 'Online (Zoom)',
                'count' => $modeOnlineCount,
                'pct' => $modePrefTotal > 0 ? round(($modeOnlineCount / $modePrefTotal) * 100) : 0,
                'color' => '#3A82B8',
            ],
            [
                'label' => 'Offline (UC PSC)',
                'count' => $modeOfflineCount,
                'pct' => $modePrefTotal > 0 ? round(($modeOfflineCount / $modePrefTotal) * 100) : 0,
                'color' => '#2E8B6E',
            ],
        ];
        $serviceCatTotal = $totalKonselingCount + $totalPsikotesCount + $totalPendingBioCount;
        $serviceCatItems = [
            [
                'label' => 'Konseling',
                'count' => $totalKonselingCount,
                'pct' => $serviceCatTotal > 0 ? round(($totalKonselingCount / $serviceCatTotal) * 100) : 0,
                'color' => '#0F766E',
            ],
            [
                'label' => 'Psikotes',
                'count' => $totalPsikotesCount,
                'pct' => $serviceCatTotal > 0 ? round(($totalPsikotesCount / $serviceCatTotal) * 100) : 0,
                'color' => '#3A82B8',
            ],
            [
                'label' => 'Pending Biography',
                'count' => $totalPendingBioCount,
                'pct' => $serviceCatTotal > 0 ? round(($totalPendingBioCount / $serviceCatTotal) * 100) : 0,
                'color' => '#D4942A',
            ],
        ];
        $funnelTotal = array_sum($followupCounts);
        $sourceTotalHits = array_sum($sourceChannels['counts'] ?? []);
    @endphp
    <div id="ucpsc-analytics-section" class="flex flex-col gap-3 lg:flex-1 lg:min-h-0">
        {{-- Compact White Strip: Judul (Kiri) + Preset Periode (Tengah) + Rentang Tanggal (Kanan) --}}
        <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs px-4 py-2 grid grid-cols-1 md:grid-cols-3 items-center gap-2.5 shrink-0">
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-purple-deep truncate">Analitik &amp; Visualisasi</h2>
            </div>

            <div class="flex md:justify-center">
                <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-lg bg-slate-50 border border-slate-200/80" role="group" aria-label="Pilih periode visualisasi data">
                    @foreach($analyticsPresets as $pKey => $pTitle)
                        <button type="button"
                                @click="selectPeriod('{{ $pKey }}')"
                                :aria-pressed="(selectedPeriod === '{{ $pKey }}').toString()"
                                :class="selectedPeriod === '{{ $pKey }}' ? 'bg-purple-deep text-white font-semibold shadow-xs cursor-default' : 'text-slate-600 hover:text-purple-deep hover:bg-white font-medium cursor-pointer'"
                                class="px-2.5 py-1 rounded-md text-xs transition whitespace-nowrap">
                            {{ $pTitle }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex md:justify-end">
                <span class="text-xs font-medium text-slate-500 whitespace-nowrap" x-text="currentAnalytics.range_text">{{ $periodRangeText }}</span>
            </div>
        </div>

        {{-- 2 Card Grafik 50:50 --}}
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 lg:flex-1 lg:min-h-0">

            {{-- CHART 1 (50%): SMOOTH AREA/LINE CHART — TREN AKTIVITAS LAYANAN --}}
            <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col min-h-[290px] lg:min-h-0">
                <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-2 shrink-0">
                    <h3 class="text-sm font-bold text-white truncate">Tren Formulir &amp; Layanan</h3>
                </div>

                <div class="px-5 py-2.5 bg-white border-b border-slate-200 min-h-[46px] flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs font-medium text-slate-600">
                        <button type="button" @click="toggleTrendSeries(0, 'forms')"
                                :class="trendVisible.forms ? 'opacity-100 text-slate-700' : 'opacity-40 line-through text-slate-400'"
                                class="inline-flex items-center gap-1.5 hover:text-black transition cursor-pointer" title="Klik untuk tampilkan / sembunyikan">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: #4F46E5;"></span><span x-text="`Form (${currentAnalytics.summary.total_forms})`">Form ({{ $analyticsFormsTotal }})</span>
                        </button>
                        <button type="button" @click="toggleTrendSeries(1, 'konseling')"
                                :class="trendVisible.konseling ? 'opacity-100 text-slate-700' : 'opacity-40 line-through text-slate-400'"
                                class="inline-flex items-center gap-1.5 hover:text-black transition cursor-pointer" title="Klik untuk tampilkan / sembunyikan">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: #06B6D4;"></span><span x-text="`Konseling (${currentAnalytics.summary.total_konseling})`">Konseling ({{ $totalKonselingCount }})</span>
                        </button>
                        <button type="button" @click="toggleTrendSeries(2, 'psikotes')"
                                :class="trendVisible.psikotes ? 'opacity-100 text-slate-700' : 'opacity-40 line-through text-slate-400'"
                                class="inline-flex items-center gap-1.5 hover:text-black transition cursor-pointer" title="Klik untuk tampilkan / sembunyikan">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: #F59E0B;"></span><span x-text="`Psikotes (${currentAnalytics.summary.total_psikotes})`">Psikotes ({{ $totalPsikotesCount }})</span>
                        </button>
                    </div>
                    <span class="text-xs font-medium text-slate-400 whitespace-nowrap shrink-0" x-text="currentAnalytics.activity_trend.granularity_label">
                        {{ $activityTrend['granularity_label'] ?? 'Per Hari' }}
                    </span>
                </div>

                <div class="p-4 flex-1 flex flex-col min-h-0">
                    <div class="flex-1 min-h-[180px] relative">
                        <canvas id="ucpsc-chart-activity-trend" aria-label="Grafik tren aktivitas formulir dan layanan"></canvas>
                    </div>
                </div>
            </div>

            {{-- CHART 2 (50%): HORIZONTAL BAR CHART — KOMPOSISI JENIS FORMULIR, ONLINE/OFFLINE & SUMBER KLIEN --}}
            <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden flex flex-col min-h-[290px] lg:min-h-0">
                <div class="px-5 py-3.5 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-2 shrink-0">
                    <h3 x-show="compTab === 'forms'" class="text-sm font-bold text-white truncate">Komposisi Jenis Formulir</h3>
                    <h3 x-show="compTab === 'mode'" x-cloak class="text-sm font-bold text-white truncate">Preferensi Mode Layanan</h3>
                    <h3 x-show="compTab === 'sources'" x-cloak class="text-sm font-bold text-white truncate">Kanal Sumber Klien</h3>
                </div>

                <div class="px-5 py-2.5 bg-white border-b border-slate-200 min-h-[46px] flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-1.5" role="tablist">
                        <button type="button" role="tab" @click="switchCompTab('forms')"
                                :aria-selected="(compTab === 'forms').toString()"
                                :class="compTab === 'forms' ? 'bg-purple-deep text-white font-semibold border-purple-deep shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium border-slate-200/80'"
                                class="px-3 py-1.5 rounded-lg border text-xs transition cursor-pointer">
                            7 Formulir
                        </button>
                        <button type="button" role="tab" @click="switchCompTab('mode')"
                                :aria-selected="(compTab === 'mode').toString()"
                                :class="compTab === 'mode' ? 'bg-purple-deep text-white font-semibold border-purple-deep shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium border-slate-200/80'"
                                class="px-3 py-1.5 rounded-lg border text-xs transition cursor-pointer">
                            Online / Offline
                        </button>
                        <button type="button" role="tab" @click="switchCompTab('sources')"
                                :aria-selected="(compTab === 'sources').toString()"
                                :class="compTab === 'sources' ? 'bg-purple-deep text-white font-semibold border-purple-deep shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium border-slate-200/80'"
                                class="px-3 py-1.5 rounded-lg border text-xs transition cursor-pointer">
                            Sumber
                        </button>
                    </div>
                    <span x-show="compTab === 'forms'" class="text-xs font-medium text-slate-500 whitespace-nowrap"
                          x-text="`${currentAnalytics.form_distribution.total} total form`">
                        {{ $formDistribution['total'] }} total form
                    </span>
                    <span x-show="compTab === 'mode'" x-cloak class="text-xs font-medium text-slate-500 whitespace-nowrap"
                          x-text="`${currentAnalytics.summary.mode_pref_total} preferensi`">
                        {{ $modePrefTotal }} preferensi
                    </span>
                    <span x-show="compTab === 'sources'" x-cloak class="text-xs font-medium text-slate-500 whitespace-nowrap"
                          x-text="`${currentAnalytics.summary.source_total_hits} respons`">
                        {{ $sourceTotalHits }} respons
                    </span>
                </div>

                <div class="p-4 flex-1 flex flex-col min-h-0">
                    <div class="flex-1 min-h-[180px] relative">
                        <canvas id="ucpsc-chart-composition" aria-label="Grafik batang komposisi jenis formulir, mode layanan, dan kanal sumber klien"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    (function () {
        if (typeof Chart === 'undefined') return;

        Chart.defaults.font.family = 'Montserrat, sans-serif';
        Chart.defaults.color = '#64748B';

        // Perbaiki kalkulasi koordinat pointer Chart.js saat CSS `html { zoom: 0.765 }` aktif di Chromium
        const zoomPointerFixPlugin = {
            id: 'ucpscZoomPointerFix',
            beforeEvent(chart, args) {
                const ev = args.event;
                if (!ev || !ev.native || ev.type === 'mouseout') return;
                const native = ev.native;
                if (typeof native.clientX !== 'number' || typeof native.clientY !== 'number') return;

                const rect = chart.canvas.getBoundingClientRect();
                if (rect.width <= 0 || rect.height <= 0) return;

                const x = ((native.clientX - rect.left) / rect.width) * chart.width;
                const y = ((native.clientY - rect.top) / rect.height) * chart.height;
                ev.x = x;
                ev.y = y;

                const area = chart.chartArea;
                if (area) {
                    args.inChartArea = x >= area.left && x <= area.right && y >= area.top && y <= area.bottom;
                }
            }
        };
        Chart.register(zoomPointerFixPlugin);

        const tooltipStyle = {
            enabled: true,
            backgroundColor: '#1F0E38',
            titleColor: '#FFFFFF',
            bodyColor: '#F1EDF7',
            titleFont: { family: 'Montserrat', size: 12, weight: '600' },
            bodyFont: { family: 'Montserrat', size: 12, weight: '500' },
            padding: 10,
            cornerRadius: 8,
            displayColors: true,
            boxPadding: 4,
        };

        const pointerOnHover = (event, elements, chart) => {
            if (chart?.canvas) {
                chart.canvas.style.cursor = elements && elements.length > 0 ? 'pointer' : 'default';
            }
        };

        const analyticsByPeriod = @js($analyticsByPeriod);
        let activePeriod = @js($period);
        const getPeriodData = () => analyticsByPeriod[activePeriod] || analyticsByPeriod.bulan_ini || {};
        const activityData = getPeriodData().activity_trend || {};

        let activityChart = null;
        let compositionChart = null;

        // 1. Pure Crisp Line Chart (Otomatis Harian / Bulanan Mengikuti Filter Periode Global)
        const verticalCrosshairPlugin = {
            id: 'ucpscVerticalCrosshair',
            afterDatasetsDraw(chart) {
                const active = chart.tooltip?.getActiveElements?.() || [];
                if (!active.length || !chart.chartArea) return;
                const x = active[0].element?.x;
                if (typeof x !== 'number') return;
                const { ctx, chartArea: { top, bottom } } = chart;
                ctx.save();
                ctx.beginPath();
                ctx.setLineDash([4, 4]);
                ctx.lineWidth = 1;
                ctx.strokeStyle = 'rgba(71, 85, 105, 0.35)';
                ctx.moveTo(x, top);
                ctx.lineTo(x, bottom);
                ctx.stroke();
                ctx.restore();
            }
        };

        const lineDatasetDefaults = {
            fill: false,
            tension: 0,
            borderWidth: 2.25,
            pointRadius: 0,
            pointHitRadius: 10,
            pointHoverRadius: 5,
            pointHoverBorderColor: '#FFFFFF',
            pointHoverBorderWidth: 2,
        };

        const trendLabels = Array.isArray(activityData?.labels) ? activityData.labels : [];
        const activityCtx = document.getElementById('ucpsc-chart-activity-trend');
        if (activityCtx) {
            activityChart = new Chart(activityCtx, {
                type: 'line',
                plugins: [verticalCrosshairPlugin],
                data: {
                    labels: trendLabels,
                    datasets: [
                        {
                            ...lineDatasetDefaults,
                            label: 'Formulir Masuk',
                            data: activityData?.forms || [],
                            borderColor: '#4F46E5',
                            backgroundColor: '#4F46E5',
                            pointHoverBackgroundColor: '#4F46E5',
                        },
                        {
                            ...lineDatasetDefaults,
                            label: 'Konseling',
                            data: activityData?.konseling || [],
                            borderColor: '#06B6D4',
                            backgroundColor: '#06B6D4',
                            pointHoverBackgroundColor: '#06B6D4',
                        },
                        {
                            ...lineDatasetDefaults,
                            label: 'Psikotes',
                            data: activityData?.psikotes || [],
                            borderColor: '#F59E0B',
                            backgroundColor: '#F59E0B',
                            pointHoverBackgroundColor: '#F59E0B',
                        }
                    ]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 8, right: 8, left: 2, bottom: 0 }
                    },
                    onHover: pointerOnHover,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            ...tooltipStyle,
                            callbacks: {
                                label: (ctx) => {
                                    const unit = ctx.datasetIndex === 0 ? 'formulir' : 'sesi';
                                    return ` ${ctx.dataset.label}: ${ctx.raw} ${unit}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: '#E2E8F0' },
                            ticks: {
                                maxRotation: 0,
                                autoSkip: trendLabels.length > 10,
                                maxTicksLimit: 8,
                                font: { size: 11.5, weight: '500' }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: 4,
                            ticks: { precision: 0, padding: 6, font: { size: 11.5, weight: '500' } },
                            grid: { color: '#F1F5F9' },
                            border: { display: false },
                        }
                    }
                }
            });
        }

        // 2. Vertical Bar Chart — Komposisi 7 Jenis Formulir, Mode Online/Offline & Kanal Sumber Klien
        const compCtx = document.getElementById('ucpsc-chart-composition');

        function buildCompositionDataset(mode) {
            const pData = getPeriodData();
            const sourcePalette = ['#4F46E5', '#06B6D4', '#10B981', '#F59E0B', '#EC4899'];

            if (mode === 'mode') {
                const modePrefData = Array.isArray(pData.mode_pref_items) ? pData.mode_pref_items : [];
                const counts = modePrefData.map(i => i.count || 0);
                const sum = counts.reduce((a, b) => a + b, 0);
                return {
                    labels: modePrefData.length > 0 ? modePrefData.map(i => i.label) : ['Online (Zoom)', 'Offline (UC PSC)'],
                    data: counts.length > 0 ? counts : [0, 0],
                    colors: modePrefData.length > 0 ? modePrefData.map(i => i.color) : ['#0EA5E9', '#10B981'],
                    empty: sum === 0,
                    unit: 'preferensi',
                    maxBarThickness: 64,
                };
            }

            if (mode === 'sources') {
                const sourceData = pData.source_channels || {};
                const hasData = Array.isArray(sourceData?.labels) && sourceData.labels.length > 0;
                const srcLabels = hasData ? sourceData.labels : ['Media Sosial', 'Website', 'Referensi Kerabat'];
                const srcCounts = hasData ? sourceData.counts : [0, 0, 0];
                return {
                    labels: srcLabels,
                    data: srcCounts,
                    colors: srcLabels.map((_, idx) => sourcePalette[idx % sourcePalette.length]),
                    empty: !hasData,
                    unit: 'respons',
                    maxBarThickness: 52,
                };
            }

            const items = Array.isArray(pData.form_distribution?.items) ? pData.form_distribution.items : [];
            const sum = items.reduce((a, b) => a + (b.count || 0), 0);
            return {
                labels: items.map(i => i.label),
                data: items.map(i => i.count || 0),
                colors: items.map(i => i.color),
                empty: sum === 0,
                unit: 'formulir',
                maxBarThickness: 44,
            };
        }

        let currentCompEmpty = false;
        let currentCompUnit = 'formulir';

        if (compCtx) {
            const initComp = buildCompositionDataset('forms');
            currentCompEmpty = initComp.empty;
            currentCompUnit = initComp.unit;
            compositionChart = new Chart(compCtx, {
                type: 'bar',
                data: {
                    labels: initComp.labels,
                    datasets: [{
                        data: initComp.data,
                        backgroundColor: initComp.colors,
                        borderRadius: { topLeft: 6, topRight: 6, bottomLeft: 0, bottomRight: 0 },
                        borderSkipped: 'bottom',
                        maxBarThickness: initComp.maxBarThickness,
                    }]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { left: 2, right: 8, top: 8, bottom: 0 }
                    },
                    onHover: pointerOnHover,
                    interaction: { mode: 'index', axis: 'x', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            ...tooltipStyle,
                            callbacks: {
                                label: (ctx) => {
                                    if (currentCompEmpty) return ' Belum ada data pada periode ini';
                                    const total = ctx.dataset.data.reduce((a, b) => a + (Number(b) || 0), 0);
                                    const pct = total > 0 ? Math.round((Number(ctx.raw) / total) * 100) : 0;
                                    return ` ${ctx.raw} ${currentCompUnit} (${pct}%)`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: '#E2E8F0' },
                            ticks: {
                                color: '#334155',
                                maxRotation: 0,
                                autoSkip: false,
                                font: { size: 11.5, weight: '500' }
                            },
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: 4,
                            ticks: { precision: 0, padding: 6, font: { size: 11.5, weight: '500' } },
                            grid: { color: '#F1F5F9' },
                            border: { display: false },
                        }
                    }
                }
            });
        }

        window.ucpscDashboardCharts = {
            setPeriod(pKey, compMode, trendVisible) {
                if (!analyticsByPeriod[pKey]) return;
                activePeriod = pKey;
                const pData = getPeriodData();
                const nextTrend = pData.activity_trend || {};
                const nextLabels = Array.isArray(nextTrend.labels) ? nextTrend.labels : [];

                if (activityChart) {
                    activityChart.data.labels = nextLabels;
                    activityChart.data.datasets[0].data = nextTrend.forms || [];
                    activityChart.data.datasets[1].data = nextTrend.konseling || [];
                    activityChart.data.datasets[2].data = nextTrend.psikotes || [];
                    if (activityChart.options?.scales?.x?.ticks) {
                        activityChart.options.scales.x.ticks.autoSkip = nextLabels.length > 10;
                    }
                    if (trendVisible) {
                        activityChart.setDatasetVisibility(0, !!trendVisible.forms);
                        activityChart.setDatasetVisibility(1, !!trendVisible.konseling);
                        activityChart.setDatasetVisibility(2, !!trendVisible.psikotes);
                    }
                    activityChart.update();
                }

                this.setCompositionMode(compMode || 'forms');
            },
            setTrendDatasetVisibility(index, visible) {
                if (!activityChart) return;
                activityChart.setDatasetVisibility(index, visible);
                activityChart.update();
            },
            setCompositionMode(mode) {
                if (!compositionChart) return;
                const next = buildCompositionDataset(mode);
                currentCompEmpty = next.empty;
                currentCompUnit = next.unit;
                compositionChart.data.labels = next.labels;
                compositionChart.data.datasets[0].data = next.data;
                compositionChart.data.datasets[0].backgroundColor = next.colors;
                compositionChart.data.datasets[0].maxBarThickness = next.maxBarThickness;
                compositionChart.update();
            }
        };
    })();
</script>
@endpush
