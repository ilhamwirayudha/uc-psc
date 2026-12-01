@extends('layouts.dashboard')

@section('title', 'Detail Akun — ' . $staff->name . ' — UC PSC')
@section('page-title', 'Detail Beban Tugas Tim')
@section('breadcrumbs')
    <x-ui.breadcrumbs :items="[
        ['label' => 'Administrasi'],
        ['label' => 'Kelola Akun Tim', 'url' => route('staff-management.index')],
        ['label' => $staff->name],
    ]" />
@endsection

@section('content')
<div class="space-y-6">
    {{-- Kartu Identitas --}}
    <div class="glass-card rounded-2xl p-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <span class="text-xs font-medium text-slate-500 mb-1 block">Nama Lengkap</span>
                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                    {{ $staff->name }}
                </div>
            </div>
            <div>
                <span class="text-xs font-medium text-slate-500 mb-1 block">Email</span>
                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                    {{ $staff->email }}
                </div>
            </div>
            <div>
                <span class="text-xs font-medium text-slate-500 mb-1 block">Peran Akun</span>
                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                    {{ $staff->isPsikolog() ? 'Psikolog' : 'Staff' }}
                </div>
            </div>
            <div>
                <span class="text-xs font-medium text-slate-500 mb-1 block">Google Calendar Pribadi</span>
                <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">
                    {{ $staff->hasGoogleCalendarConnected() ? 'Terhubung (' . ($staff->google_email ?: $staff->email) . ')' : 'Belum Terhubung' }}
                </div>
            </div>
        </div>
    </div>

    @if($staff->isPsikolog())
        {{-- Daftar Tugas Psikotes Psikolog --}}
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between">
                <h3 class="text-base font-bold text-white">Kandidat Psikotes yang Ditangani</h3>
                <a href="{{ route('assignments.index', ['tab' => 'psikolog']) }}" class="text-xs text-white/90 hover:text-white hover:underline font-medium">Kelola Penugasan</a>
            </div>
            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-[13px] font-medium">
                    <thead>
                        <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                            <th class="px-6 py-3.5 text-center font-semibold">Tanggal Tes</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Perusahaan / Klien</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Kandidat</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Prioritas</th>
                            <th class="px-6 py-3.5 text-center font-semibold">Deadline Laporan</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Progres Draft HPP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB]">
                        @forelse($psychotestCandidates ?? [] as $cand)
                            @php $candBkUrl = route('psychotest-bookings.show', $cand->booking_id); @endphp
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0 text-center"><a href="{{ $candBkUrl }}" class="block w-full h-full px-6 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->booking?->tanggal_dijadwalkan ? $cand->booking->tanggal_dijadwalkan->format('d/m/Y') : '-' }}</a></td>
                                <td class="p-0"><a href="{{ $candBkUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->booking?->company?->name ?? $cand->booking?->client?->name ?? '-' }}</a></td>
                                <td class="p-0"><a href="{{ $candBkUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->candidate_name }}</a></td>
                                <td class="p-0"><a href="{{ $candBkUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->is_kilat ? 'KILAT' : 'Reguler' }}</a></td>
                                <td class="p-0 text-center"><a href="{{ $candBkUrl }}" class="block w-full h-full px-6 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->psychologist_deadline_date ? $cand->psychologist_deadline_date->format('d/m/Y') : '-' }}</a></td>
                                <td class="p-0"><a href="{{ $candBkUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->step_draft_hpp_at ? 'Selesai' : ($cand->isAbsent() ? 'Absen' : 'Menunggu') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-8 text-center text-slate-400 text-[13px] font-medium">Belum ada kandidat psikotes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Daftar Sesi Konseling Psikolog --}}
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30">
                <h3 class="text-base font-bold text-white">Jadwal Layanan Konseling</h3>
            </div>
            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-[13px] font-medium">
                    <thead>
                        <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                            <th class="px-6 py-3.5 text-center font-semibold">Tanggal</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Nama Klien</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Media</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Tahap Sesi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB]">
                        @forelse($counselingTasks ?? [] as $booking)
                            @php $cBkUrl = route('bookings.show', $booking); @endphp
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0 text-center"><a href="{{ $cBkUrl }}" class="block w-full h-full px-6 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $booking->tanggal_dijadwalkan ? $booking->tanggal_dijadwalkan->format('d/m/Y') : '-' }}</a></td>
                                <td class="p-0"><a href="{{ $cBkUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $booking->company?->name ?? $booking->client?->name ?? '-' }}</a></td>
                                <td class="p-0"><a href="{{ $cBkUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $booking->session_type === 'online' ? 'Online' : 'Offline' }}</a></td>
                                <td class="p-0"><a href="{{ $cBkUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-400 text-[13px] font-medium">Belum ada sesi konseling.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- Daftar Tugas Staff (Tester/Skorer/Editor) --}}
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between">
                <h3 class="text-base font-bold text-white">Penugasan Batch (Tester &amp; Skorer)</h3>
                <a href="{{ route('assignments.index', ['tab' => 'staff']) }}" class="text-xs text-white/90 hover:text-white hover:underline font-medium">Kelola Penugasan</a>
            </div>
            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-[13px] font-medium">
                    <thead>
                        <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                            <th class="px-6 py-3.5 text-center font-semibold">Tanggal Tes</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Perusahaan / Klien</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Peran</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Progres</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB]">
                        @forelse($batchAssignments ?? [] as $assign)
                            @php $asUrl = route('psychotest-bookings.show', $assign->booking_id); @endphp
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0 text-center"><a href="{{ $asUrl }}" class="block w-full h-full px-6 py-3.5 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $assign->booking?->tanggal_dijadwalkan ? $assign->booking->tanggal_dijadwalkan->format('d/m/Y') : '-' }}</a></td>
                                <td class="p-0"><a href="{{ $asUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $assign->booking?->company?->name ?? $assign->booking?->client?->name ?? '-' }}</a></td>
                                <td class="p-0"><a href="{{ $asUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $assign->role_label }}</a></td>
                                <td class="p-0"><a href="{{ $asUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $assign->batch_completed_at ? 'Selesai' : 'Aktif' }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-400 text-[13px] font-medium">Belum ada penugasan batch.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30">
                <h3 class="text-base font-bold text-white">Penugasan Editor (Per Kandidat)</h3>
            </div>
            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-[13px] font-medium">
                    <thead>
                        <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                            <th class="px-6 py-3.5 text-center font-semibold">Tanggal Tes</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Perusahaan / Klien</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Kandidat</th>
                            <th class="px-6 py-3.5 text-left font-semibold">Progres Editing</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB]">
                        @forelse($editorCandidates ?? [] as $cand)
                            @php $edUrl = route('psychotest-bookings.show', $cand->booking_id); @endphp
                            <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                <td class="p-0"><a href="{{ $edUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->booking?->tanggal_dijadwalkan ? $cand->booking->tanggal_dijadwalkan->format('d/m/Y') : '-' }}</a></td>
                                <td class="p-0"><a href="{{ $edUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->booking?->company?->name ?? $cand->booking?->client?->name ?? '-' }}</a></td>
                                <td class="p-0"><a href="{{ $edUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->candidate_name }}</a></td>
                                <td class="p-0"><a href="{{ $edUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->step_editing_at ? 'Selesai' : 'Menunggu' }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-400 text-[13px] font-medium">Belum ada tugas editor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
