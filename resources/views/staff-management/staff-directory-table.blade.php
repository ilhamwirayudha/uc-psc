@extends('layouts.dashboard')

@section('title', 'Kelola Akun Tim — UC PSC')
@section('page-title', 'Kelola Akun Tim')
@section('page-subtitle', 'Kelola akun login Staff (Tester/Skorer/Editor) dan Psikolog UC PSC')

@section('content')
<div x-data="{
    deleteModalOpen: false,
    unsavedDeleteModalOpen: false,
    deleteActionUrl: '',
    deleteTargetName: '',
    deleteReason: '',
    openDeleteModal(url, name) {
        this.deleteActionUrl = url;
        this.deleteTargetName = name;
        this.deleteReason = '';
        this.unsavedDeleteModalOpen = false;
        this.deleteModalOpen = true;
    },
    requestCloseDeleteModal() {
        if ((this.deleteReason || '').trim() !== '') {
            this.unsavedDeleteModalOpen = true;
            return;
        }
        this.closeDeleteModal();
    },
    closeDeleteModal() {
        this.unsavedDeleteModalOpen = false;
        this.deleteModalOpen = false;
        this.deleteActionUrl = '';
        this.deleteTargetName = '';
        this.deleteReason = '';
    }
}">
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-5">
    <form method="GET" class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
        <div class="relative w-full sm:w-96">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau email..."
                class="w-full h-[42px] pl-10 pr-9 rounded-lg glass-input text-sm font-medium text-black placeholder:text-slate-400 text-ellipsis focus:outline-none focus:ring-2 focus:ring-purple-deep">
        </div>
        <select name="role" onchange="this.form.submit()" class="h-[42px] px-3.5 rounded-lg glass-input text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer">
            <option value="">Semua Role</option>
            <option value="staff" {{ $roleFilter === 'staff' ? 'selected' : '' }}>Staff</option>
            <option value="psikolog" {{ $roleFilter === 'psikolog' ? 'selected' : '' }}>Psikolog</option>
        </select>
        <button type="submit" class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-black hover:text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap cursor-pointer">Cari</button>
        @if(request()->hasAny(['search', 'role']))
            <a href="{{ route('staff-management.index') }}"
               class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap">
                Reset
            </a>
        @endif
    </form>

    <a href="{{ route('staff-management.create') }}" class="h-[42px] px-4 bg-orange hover:bg-orange/90 text-white rounded-lg text-sm font-semibold shadow-xs transition inline-flex items-center justify-center gap-2 whitespace-nowrap flex-shrink-0">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        <span>Tambah Akun Tim</span>
    </a>
</div>

<div class="glass-card rounded-2xl overflow-hidden">
    <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between">
        <h3 class="text-base font-bold text-white">Daftar Akun Staff &amp; Psikolog</h3>
        <span class="text-xs text-white/80 font-medium">{{ $staffs->count() }} Akun</span>
    </div>

    <div class="overflow-x-auto custom-scrollbar">
        <table class="w-full text-[13px] font-medium">
            <thead>
                <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                    <th class="text-center px-4 py-3.5 font-semibold w-14">No.</th>
                    <th class="text-left px-6 py-3.5 font-semibold">Nama</th>
                    <th class="text-left px-6 py-3.5 font-semibold">Email</th>
                    <th class="text-left px-6 py-3.5 font-semibold">Role</th>
                    <th class="text-left px-6 py-3.5 font-semibold">Tugas Aktif</th>
                    <th class="text-left px-6 py-3.5 font-semibold">Google Calendar</th>
                    <th class="text-left px-6 py-3.5 font-semibold">Tanggal Dibuat</th>
                    <th class="text-right px-6 py-3.5 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F3EAFB] bg-white">
                @forelse($staffs as $staff)
                    @php $staffUrl = route('staff-management.show', $staff); @endphp
                    <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                        <td class="p-0 text-center"><a href="{{ $staffUrl }}" class="block w-full h-full px-4 py-3.5 text-black text-[13px] font-medium">{{ $loop->iteration }}</a></td>
                        <td class="p-0"><a href="{{ $staffUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $staff->name }}</a></td>
                        <td class="p-0"><a href="{{ $staffUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $staff->email }}</a></td>
                        <td class="p-0"><a href="{{ $staffUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $staff->isPsikolog() ? 'Psikolog' : 'Staff' }}</a></td>
                        <td class="p-0"><a href="{{ $staffUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $taskCounts[$staff->id] ?? 0 }} tugas</a></td>
                        <td class="p-0"><a href="{{ $staffUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $staff->hasGoogleCalendarConnected() ? 'Terhubung' : 'Belum Terhubung' }}</a></td>
                        <td class="p-0"><a href="{{ $staffUrl }}" class="block w-full h-full px-6 py-3.5 text-black text-[13px] font-medium whitespace-nowrap">{{ $staff->created_at ? $staff->created_at->format('d/m/Y H:i') : '-' }}</a></td>
                        <td class="px-6 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('staff-management.show', $staff) }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#D9C2F0] text-black hover:text-purple-deep text-xs font-medium">
                                    Detail
                                </a>
                                <button type="button"
                                    @click="openDeleteModal(@js(route('staff-management.destroy', $staff)), @js($staff->name))"
                                    class="px-3 py-1.5 rounded-lg bg-red-500 hover:bg-red-600 text-white text-xs font-semibold cursor-pointer inline-flex items-center gap-1 shadow-xs">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-slate-400 text-[13px] font-medium bg-white">Belum ada akun Staff atau Psikolog.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Akun (Tanpa backdrop close & tanpa outline putih) --}}
<template x-teleport="body">
    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-[120] overflow-y-auto" role="dialog" aria-modal="true">
        <div x-show="deleteModalOpen" class="fixed inset-0 bg-[#1F0E38]/55 backdrop-blur-sm"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div x-show="deleteModalOpen" class="relative w-full max-w-md rounded-2xl bg-white shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden">
                <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-white">Hapus Akun Tim</h3>
                    <button type="button" @click="requestCloseDeleteModal()" class="p-1 rounded-lg hover:bg-white/15 text-white cursor-pointer" aria-label="Tutup">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <form :action="deleteActionUrl" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('DELETE')
                    <p class="text-xs font-medium text-slate-500 leading-relaxed">
                        Akun <span class="text-black font-medium" x-text="deleteTargetName"></span> akan dinonaktifkan dari akses login. Riwayat log aktivitas akun tetap tersimpan utuh di database audit.
                    </p>
                    <div>
                        <label class="text-xs font-medium text-slate-500 mb-1 block">Alasan Penghapusan Akun (Wajib untuk Audit) *</label>
                        <textarea name="audit_reason" x-model="deleteReason" rows="2" required minlength="5"
                            placeholder="Tulis alasan penghapusan akun ini (minimal 5 karakter)..."
                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black focus:ring-2 focus:ring-purple-deep focus:outline-none"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2.5 pt-1">
                        <button type="button" @click="requestCloseDeleteModal()"
                            class="px-4 py-2 rounded-lg text-xs font-semibold bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] shadow-xs cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-4 py-2 rounded-lg text-xs font-semibold bg-red-500 hover:bg-red-600 text-white shadow-xs cursor-pointer inline-flex items-center gap-1.5">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            <span>Ya, Hapus Akun</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<x-ui.unsaved-changes-modal
    show="unsavedDeleteModalOpen"
    cancel="unsavedDeleteModalOpen = false"
    confirm="closeDeleteModal()"
    z-index="z-[130]"
/>
</div>
@endsection
