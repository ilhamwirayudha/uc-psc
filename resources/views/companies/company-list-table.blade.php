@extends('layouts.dashboard')

@section('title', 'Daftar Perusahaan — UC PSC')
@section('page-title', 'Daftar Perusahaan')
@section('page-subtitle', 'Master data perusahaan pemesan layanan psikotes industri UC PSC')
@section('lock_viewport', '1')

@section('content')
<div class="lg:flex-1 lg:flex lg:flex-col lg:min-h-0" x-data="{
    search: @js(request('search', '')),
    category: @js(request('category', '')),
    sort: @js(request('sort', '')),
    direction: @js(request('direction', 'desc')),
    loading: false,
    timer: null,

    // Modal Tambah Perusahaan + Proteksi Unsaved Changes
    showCreateModal: @js($errors->any()),
    showUnsavedModal: false,
    isSubmittingCreate: false,
    createForm: {
        name: @js(old('name', '')),
        category: @js(old('category', 'umum')),
        email: @js(old('email', '')),
        phone: @js(old('phone', '')),
        address: @js(old('address', '')),
        nib: @js(old('nib', '')),
        npwp: @js(old('npwp', '')),
        notes: @js(old('notes', '')),
        pic_name: @js(old('pic_name', '')),
        pic_phone: @js(old('pic_phone', '')),
        pic_email: @js(old('pic_email', '')),
        pic_notes: @js(old('pic_notes', '')),
    },
    initialCreateForm: null,

    init() {
        this.initialCreateForm = JSON.parse(JSON.stringify(this.emptyCreateForm()));
        if (this.showCreateModal) {
            this.initialCreateForm = JSON.parse(JSON.stringify(this.emptyCreateForm()));
        }
        window.addEventListener('popstate', () => window.location.reload());
    },

    emptyCreateForm() {
        return {
            name: '',
            category: 'umum',
            email: '',
            phone: '',
            address: '',
            nib: '',
            npwp: '',
            notes: '',
            pic_name: '',
            pic_phone: '',
            pic_email: '',
            pic_notes: '',
        };
    },

    openCreateModal() {
        this.createForm = this.emptyCreateForm();
        this.initialCreateForm = JSON.parse(JSON.stringify(this.createForm));
        this.showCreateModal = true;
    },

    isCreateDirty() {
        if (!this.showCreateModal || !this.initialCreateForm) return false;
        return JSON.stringify(this.createForm) !== JSON.stringify(this.initialCreateForm);
    },

    requestCloseCreateModal() {
        if (this.isCreateDirty()) {
            this.showUnsavedModal = true;
            return;
        }
        this.showCreateModal = false;
    },

    confirmDiscardCreate() {
        this.showUnsavedModal = false;
        this.showCreateModal = false;
        this.createForm = this.emptyCreateForm();
        this.initialCreateForm = JSON.parse(JSON.stringify(this.createForm));
    },

    onSearch() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.fetchResults(), 300);
    },

    clearSearch() {
        this.search = '';
        this.fetchResults();
    },

    async goToUrl(url) {
        this.loading = true;
        try {
            window.history.pushState({}, '', url);
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('Fetch failed');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const newContent = doc.getElementById('company-data-container');
            const target = document.getElementById('company-data-container');
            if (newContent && target) {
                target.innerHTML = newContent.innerHTML;
            }
            const parsedUrl = new URL(url, window.location.origin);
            this.sort = parsedUrl.searchParams.get('sort') || '';
            this.direction = parsedUrl.searchParams.get('direction') || 'desc';
        } catch (e) {
            window.location.href = url;
        } finally {
            this.loading = false;
        }
    },

    async fetchResults() {
        this.loading = true;
        try {
            const params = new URLSearchParams();
            if (this.search && this.search.trim() !== '') params.set('search', this.search.trim());
            if (this.category) params.set('category', this.category);
            if (this.sort) params.set('sort', this.sort);
            if (this.sort && this.direction) params.set('direction', this.direction);
            const qs = params.toString();
            const url = '{{ route('companies.index') }}' + (qs ? '?' + qs : '');
            window.history.pushState({}, '', url);
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('Fetch failed');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const newContent = doc.getElementById('company-data-container');
            const target = document.getElementById('company-data-container');
            if (newContent && target) {
                target.innerHTML = newContent.innerHTML;
            }
        } catch (e) {
            console.error('Error fetching companies:', e);
        } finally {
            this.loading = false;
        }
    }
}">
    {{-- Header Filter & Action Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 shrink-0">
        <form @submit.prevent="fetchResults()" method="GET" class="flex flex-wrap items-center gap-3 flex-1 max-w-3xl">
            <div class="relative flex-1 min-w-[220px] sm:min-w-[280px]">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#6B5B85]" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text"
                    name="search"
                    x-model="search"
                    @input="onSearch()"
                    @keydown.enter.prevent="fetchResults()"
                    placeholder="Cari nama perusahaan, PIC, email, telepon, NIB, atau NPWP..."
                    class="w-full pl-10 pr-10 py-2.5 rounded-lg glass-input text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep focus:border-transparent">
                <button type="button"
                    x-show="search.length > 0 && !loading"
                    @click="clearSearch()"
                    x-cloak
                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[#827299] hover:text-purple-deep transition p-0.5 rounded-md hover:bg-purple-deep/10 cursor-pointer"
                    title="Hapus pencarian">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
                <div x-show="loading" x-cloak class="absolute right-3.5 top-1/2 -translate-y-1/2 text-purple-deep flex items-center justify-center">
                    <svg class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </div>
            </div>

            <select name="category" x-model="category" @change="fetchResults()"
                class="px-3.5 py-2.5 rounded-lg bg-white border border-[#D9C2F0] text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep min-h-[42px] cursor-pointer">
                <option value="">Semua Kategori</option>
                <option value="kerja_sama">Kerja Sama</option>
                <option value="umum">Umum</option>
            </select>
        </form>

        <button type="button" @click="openCreateModal()"
            class="px-4 py-2.5 bg-orange hover:bg-orange/90 text-white text-sm font-semibold rounded-lg transition shadow-xs flex-shrink-0 text-center cursor-pointer flex items-center justify-center gap-2">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Tambah Perusahaan</span>
        </button>
    </div>

    {{-- Helper 3-mode sort: netral -> asc -> desc -> netral --}}
    @php
        $getNextSortUrl = function($column) use ($sort, $direction) {
            if ($sort !== $column) {
                return request()->fullUrlWithQuery(['sort' => $column, 'direction' => 'asc', 'page' => 1]);
            }
            if ($direction === 'asc') {
                return request()->fullUrlWithQuery(['sort' => $column, 'direction' => 'desc', 'page' => 1]);
            }
            return request()->fullUrlWithQuery(['sort' => null, 'direction' => null, 'page' => 1]);
        };
    @endphp

    {{-- Dynamic Content Container --}}
    <div id="company-data-container" class="lg:flex-1 lg:flex lg:flex-col lg:min-h-0" :class="{ 'opacity-70 pointer-events-none transition-opacity duration-150': loading }">
        <div class="glass-card rounded-2xl overflow-hidden lg:flex-1 lg:flex lg:flex-col lg:min-h-0">
            <div class="overflow-auto custom-scrollbar lg:flex-1 lg:min-h-0">
                <table class="w-full text-sm font-medium">
                    <thead class="sticky top-0 z-10 bg-white">
                        <tr class="bg-purple-deep/95 text-white font-semibold select-none border-b border-purple-900/30">
                            <th class="text-center align-middle px-3 py-3.5 font-semibold w-16">No.</th>
                            <th class="text-left align-middle px-6 py-3.5 font-semibold">
                                <a href="{{ $getNextSortUrl('name') }}" @click.prevent="goToUrl($event.currentTarget.href)"
                                    class="inline-flex items-center gap-1.5 hover:text-white group transition cursor-pointer whitespace-nowrap"
                                    title="Urutkan nama perusahaan: Ascending → Descending → Default">
                                    <span class="text-white font-semibold">Nama Perusahaan</span>
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md transition {{ $sort === 'name' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                        @if($sort === 'name' && $direction === 'asc')
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                        @elseif($sort === 'name' && $direction === 'desc')
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                        @else
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th class="text-left align-middle px-4 py-3.5 font-semibold">
                                <a href="{{ $getNextSortUrl('pic_name') }}" @click.prevent="goToUrl($event.currentTarget.href)"
                                    class="inline-flex items-center gap-1.5 hover:text-white group transition cursor-pointer whitespace-nowrap">
                                    <span class="text-white font-semibold">Nama PIC</span>
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md transition {{ $sort === 'pic_name' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                        @if($sort === 'pic_name' && $direction === 'asc')
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                        @elseif($sort === 'pic_name' && $direction === 'desc')
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                        @else
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th class="text-left align-middle px-4 py-3.5 font-semibold">
                                <a href="{{ $getNextSortUrl('pic_phone') }}" @click.prevent="goToUrl($event.currentTarget.href)"
                                    class="inline-flex items-center gap-1.5 hover:text-white group transition cursor-pointer whitespace-nowrap">
                                    <span class="text-white font-semibold">No. Telepon PIC</span>
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md transition {{ $sort === 'pic_phone' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                        @if($sort === 'pic_phone' && $direction === 'asc')
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                        @elseif($sort === 'pic_phone' && $direction === 'desc')
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                        @else
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th class="text-left align-middle px-4 py-3.5 font-semibold">
                                <a href="{{ $getNextSortUrl('pic_email') }}" @click.prevent="goToUrl($event.currentTarget.href)"
                                    class="inline-flex items-center gap-1.5 hover:text-white group transition cursor-pointer whitespace-nowrap">
                                    <span class="text-white font-semibold">Email PIC</span>
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md transition {{ $sort === 'pic_email' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                        @if($sort === 'pic_email' && $direction === 'asc')
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                        @elseif($sort === 'pic_email' && $direction === 'desc')
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                        @else
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB] bg-white">
                        @forelse($companies as $company)
                        <tr onclick="window.location='{{ route('companies.show', $company) }}'"
                            class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                            <td class="text-center align-middle px-3 py-3.5 text-black font-medium whitespace-nowrap">
                                {{ $loop->iteration }}
                            </td>
                            <td class="text-left align-middle px-6 py-3.5 text-black font-medium whitespace-nowrap">
                                {{ $company->name }}
                            </td>
                            <td class="text-left align-middle px-4 py-3.5 text-black font-medium whitespace-nowrap">
                                {{ $company->pic_name ?: '-' }}
                            </td>
                            <td class="text-left align-middle px-4 py-3.5 text-black font-medium whitespace-nowrap">
                                {{ $company->pic_phone ?: '-' }}
                            </td>
                            <td class="text-left align-middle px-4 py-3.5 text-black font-medium whitespace-nowrap">
                                {{ $company->pic_email ?: '-' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-black font-medium">
                                Belum ada data perusahaan yang cocok dengan pencarian Anda.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ============================================================== --}}
    {{-- MODAL TAMBAH PERUSAHAAN BARU (STRICT NO BACKDROP CLOSE)        --}}
    {{-- ============================================================== --}}
    <template x-teleport="body">
        <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-[100] overflow-y-auto" role="dialog" aria-modal="true">
            <div x-show="showCreateModal"
                 x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-[#160B29]/65 backdrop-blur-sm transition-opacity"></div>

            <div class="min-h-full flex items-center justify-center p-4">
                <div x-show="showCreateModal"
                     x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                     class="relative bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] flex flex-col shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden">

                    {{-- Header --}}
                    <div class="px-6 py-4 bg-purple-deep/95 text-white flex items-center justify-between shrink-0">
                        <h3 class="text-lg font-bold text-white tracking-tight">Tambah Perusahaan Baru</h3>
                        <button type="button" @click="requestCloseCreateModal()"
                            class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer text-lg font-bold"
                            title="Tutup">&times;</button>
                    </div>

                    {{-- Body --}}
                    <form method="POST" action="{{ route('companies.store') }}" @submit="isSubmittingCreate = true" class="flex flex-col flex-1 min-h-0">
                        @csrf
                        <div class="p-6 overflow-y-auto custom-scrollbar space-y-6 flex-1">
                            @if($errors->any())
                            <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs font-medium text-red-700 space-y-1">
                                @foreach($errors->all() as $err)
                                    <p>{{ $err }}</p>
                                @endforeach
                            </div>
                            @endif

                            {{-- Section: Data Perusahaan --}}
                            <div class="space-y-4">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-purple-deep pb-2 border-b border-[#EDE1FA]">Data Perusahaan</h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Nama Perusahaan <span class="text-rose-500">*</span></label>
                                        <input type="text" name="name" x-model="createForm.name" required placeholder="Contoh: PT Sinar Jaya Manufaktur"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Kategori <span class="text-rose-500">*</span></label>
                                        <select name="category" x-model="createForm.category" required
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                            <option value="umum">Umum (Belum Kerja Sama)</option>
                                            <option value="kerja_sama">Kerja Sama</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon Perusahaan <span class="text-rose-500">*</span></label>
                                        <input type="text" name="phone" x-model="createForm.phone" required placeholder="Contoh: 0315678900"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Email Perusahaan <span class="text-rose-500">*</span></label>
                                        <input type="email" name="email" x-model="createForm.email" required placeholder="Contoh: office@perusahaan.co.id"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Alamat Perusahaan <span class="text-rose-500">*</span></label>
                                        <textarea name="address" x-model="createForm.address" required rows="2" placeholder="Alamat lengkap kantor perusahaan..."
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black bg-white shadow-xs"></textarea>
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">NIB (Opsional)</label>
                                        <input type="text" name="nib" x-model="createForm.nib" placeholder="Nomor Induk Berusaha"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">NPWP (Opsional)</label>
                                        <input type="text" name="npwp" x-model="createForm.npwp" placeholder="Contoh: 01.234.567.8-601.000"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Catatan Perusahaan (Opsional)</label>
                                        <textarea name="notes" x-model="createForm.notes" rows="2" placeholder="Informasi PKS, preferensi faktur/hardcopy, dll..."
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black bg-white shadow-xs"></textarea>
                                    </div>
                                </div>
                            </div>

                            {{-- Section: Data PIC Perusahaan --}}
                            <div class="space-y-4">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-purple-deep pb-2 border-b border-[#EDE1FA]">Data PIC Perusahaan</h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Nama PIC <span class="text-rose-500">*</span></label>
                                        <input type="text" name="pic_name" x-model="createForm.pic_name" required placeholder="Contoh: Ibu Clara Wijaya"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">No. Telepon PIC <span class="text-rose-500">*</span></label>
                                        <input type="text" name="pic_phone" x-model="createForm.pic_phone" required placeholder="Contoh: 081234567890"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Email PIC <span class="text-rose-500">*</span></label>
                                        <input type="email" name="pic_email" x-model="createForm.pic_email" required placeholder="Contoh: clara.hrd@perusahaan.co.id"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-medium text-slate-500 mb-1 block">Catatan PIC (Opsional)</label>
                                        <textarea name="pic_notes" x-model="createForm.pic_notes" rows="2" placeholder="Jabatan PIC atau catatan koordinasi..."
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black bg-white shadow-xs"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Footer --}}
                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5 shrink-0">
                            <button type="button" @click="requestCloseCreateModal()"
                                class="px-4 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm transition cursor-pointer shadow-xs">
                                Batal
                            </button>
                            <button type="submit" :disabled="isSubmittingCreate"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-sm transition cursor-pointer shadow-xs disabled:opacity-60">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                <span x-text="isSubmittingCreate ? 'Menyimpan...' : 'Simpan Perusahaan'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    {{-- Modal Konfirmasi Unsaved Changes (Tanpa Outline Putih & Tanpa Backdrop Close) --}}
    <template x-teleport="body">
        <div x-show="showUnsavedModal" x-cloak class="fixed inset-0 z-[120] overflow-y-auto" role="dialog" aria-modal="true">
            <div x-show="showUnsavedModal" class="fixed inset-0 bg-[#1F0E38]/55 backdrop-blur-sm"></div>
            <div class="flex min-h-full items-center justify-center p-4 text-center">
                <div x-show="showUnsavedModal"
                    class="relative rounded-2xl bg-white text-center shadow-[0_30px_70px_rgba(74,35,128,0.2)] sm:w-full sm:max-w-md p-7 sm:p-9">
                    <div class="mx-auto w-14 h-14 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-600 flex items-center justify-center mb-5">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-extrabold text-purple-deep tracking-tight mb-2">Tinggalkan Formulir?</h3>
                    <p class="text-xs sm:text-sm text-[#6B5B85] leading-relaxed max-w-xs mx-auto mb-7">
                        Data perusahaan yang telah Anda isi belum disimpan. Jika ditutup sekarang, isian akan hilang.
                    </p>
                    <div class="grid grid-cols-2 gap-3.5">
                        <button type="button" @click="showUnsavedModal = false"
                            class="w-full py-3 rounded-lg text-xs sm:text-sm font-semibold text-purple-deep bg-white hover:bg-purple-50 border border-[#D9C2F0] shadow-xs transition cursor-pointer">
                            Lanjut Mengisi
                        </button>
                        <button type="button" @click="confirmDiscardCreate()"
                            class="w-full py-3 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs sm:text-sm font-semibold transition shadow-xs cursor-pointer">
                            Ya, Tinggalkan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection
