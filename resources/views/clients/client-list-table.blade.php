@extends('layouts.dashboard')

@section('title', 'Daftar Klien — UC PSC')
@section('page-title', 'Daftar Klien')
@section('page-subtitle', 'Kelola direktori data klien UC PSC')
@section('lock_viewport', '1')

@section('content')
<div class="lg:flex-1 lg:flex lg:flex-col lg:min-h-0" x-data="{
    search: '{{ addslashes(request('search', '')) }}',
    sort: '{{ request('sort', '') }}',
    direction: '{{ request('direction', 'desc') }}',
    perPage: '{{ request('per_page', '') }}',
    loading: false,
    timer: null,

    init() {
        window.addEventListener('popstate', () => {
            window.location.reload();
        });
    },

    onSearch() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => {
            this.fetchResults();
        }, 300);
    },

    clearSearch() {
        this.search = '';
        this.fetchResults();
    },

    async goToUrl(url) {
        this.loading = true;
        try {
            window.history.pushState({}, '', url);
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) throw new Error('Fetch failed');

            const text = await response.text();
            const doc = new DOMParser().parseFromString(text, 'text/html');

            const newContent = doc.getElementById('client-data-container');
            const target = document.getElementById('client-data-container');

            if (newContent && target) {
                target.innerHTML = newContent.innerHTML;
                const scroller = target.querySelector('.overflow-auto');
                if (scroller) scroller.scrollTop = 0;
            }
            const parsedUrl = new URL(url, window.location.origin);
            this.sort = parsedUrl.searchParams.get('sort') || '';
            this.direction = parsedUrl.searchParams.get('direction') || 'desc';
            this.perPage = parsedUrl.searchParams.get('per_page') || '';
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
            if (this.sort) params.set('sort', this.sort);
            if (this.direction) params.set('direction', this.direction);
            if (this.perPage) params.set('per_page', this.perPage);

            const queryString = params.toString();
            const url = '{{ route('clients.index') }}' + (queryString ? '?' + queryString : '');

            window.history.pushState({}, '', url);

            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) throw new Error('Fetch failed');

            const text = await response.text();
            const doc = new DOMParser().parseFromString(text, 'text/html');

            const newContent = doc.getElementById('client-data-container');
            const target = document.getElementById('client-data-container');

            if (newContent && target) {
                target.innerHTML = newContent.innerHTML;
                const scroller = target.querySelector('.overflow-auto');
                if (scroller) scroller.scrollTop = 0;
            }
            const parsedUrl = new URL(url, window.location.origin);
            this.sort = parsedUrl.searchParams.get('sort') || '';
            this.direction = parsedUrl.searchParams.get('direction') || 'desc';
            this.perPage = parsedUrl.searchParams.get('per_page') || '';
        } catch (e) {
            console.error('Error fetching clients:', e);
        } finally {
            this.loading = false;
        }
    }
}">
    {{-- Header (Toolbar Standar Global: h-[42px], sm:w-96, text-sm, glass-input) --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-5 shrink-0">
        <form @submit.prevent="fetchResults()" method="GET" class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
            <div class="relative w-full sm:w-96">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text"
                    name="search"
                    x-model="search"
                    @input="onSearch()"
                    @keydown.enter.prevent="fetchResults()"
                    placeholder="Cari nama, no. telepon, atau email klien..."
                    class="w-full h-[42px] pl-10 pr-9 rounded-lg glass-input text-sm font-medium text-black placeholder:text-slate-400 text-ellipsis focus:outline-none focus:ring-2 focus:ring-purple-deep">

                {{-- Clear button saat ada teks --}}
                <button type="button"
                    x-show="search.length > 0 && !loading"
                    @click="clearSearch()"
                    x-cloak
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 transition p-0.5 rounded-md cursor-pointer"
                    title="Hapus pencarian">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>

                {{-- Loading spinner saat pencarian --}}
                <div x-show="loading" x-cloak class="absolute right-3.5 top-1/2 -translate-y-1/2 text-purple-deep flex items-center justify-center">
                    <svg class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </div>
            </div>

            <button type="button"
                x-show="search.trim() !== '' || sort !== ''"
                x-cloak
                @click="search = ''; sort = ''; direction = 'desc'; fetchResults()"
                class="h-[42px] px-4 rounded-lg bg-white hover:bg-purple-50 border border-[#D9C2F0] text-purple-deep text-sm font-semibold shadow-xs transition inline-flex items-center justify-center whitespace-nowrap cursor-pointer">
                Reset
            </button>
        </form>

        {{-- Tombol Tambah Klien Baru --}}
        @can('create', \App\Models\Client::class)
        <a href="{{ route('clients.create') }}"
            class="h-[42px] px-4 bg-orange text-white text-sm font-semibold rounded-lg hover:bg-orange/90 transition shadow-xs flex-shrink-0 text-center cursor-pointer inline-flex items-center justify-center gap-2 whitespace-nowrap">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Tambah Klien Baru</span>
        </a>
        @endcan
    </div>


    {{-- Helper fungsi 3-state sort: unselected -> asc -> desc -> unselected (default) --}}
    @php
        $getNextSortUrl = function($column) use ($sort, $direction) {
            if ($sort !== $column) {
                return request()->fullUrlWithQuery(['sort' => $column, 'direction' => 'asc', 'page' => 1]);
            }
            if ($direction === 'asc') {
                return request()->fullUrlWithQuery(['sort' => $column, 'direction' => 'desc', 'page' => 1]);
            }
            // State ke-3: Default (reset sort)
            return request()->fullUrlWithQuery(['sort' => null, 'direction' => null, 'page' => 1]);
        };
    @endphp

    {{-- Dynamic Content Area (Table + Pagination, Viewport-Locked) --}}
    <div id="client-data-container" class="lg:flex-1 lg:flex lg:flex-col lg:min-h-0" :class="{ 'opacity-70 pointer-events-none transition-opacity duration-150': loading }">
        {{-- Table --}}
        <div class="glass-card rounded-2xl overflow-hidden lg:flex-1 lg:flex lg:flex-col lg:min-h-0">
            <div class="overflow-auto custom-scrollbar lg:flex-1 lg:min-h-0">
                <table class="w-full text-[13px] font-medium">
                    <thead class="sticky top-0 z-10 bg-white">
                        <tr class="bg-purple-deep/95 text-white font-semibold select-none border-b border-purple-900/30">
                            {{-- No. Column with Numeric Sort --}}
                            <th class="text-center align-middle px-3 py-3.5 font-semibold w-16">
                                <div class="flex items-center justify-center">
                                    <a href="{{ $getNextSortUrl('id') }}"
                                        @click.prevent="goToUrl($event.currentTarget.href)"
                                        class="inline-flex items-center gap-1 hover:text-white group transition cursor-pointer"
                                        title="Urutkan nomor urut: Ascending → Descending → Default">
                                        <span class="text-white font-semibold">No.</span>
                                        <span class="inline-flex items-center justify-center w-4 h-4 rounded-md transition {{ $sort === 'id' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                            @if($sort === 'id')
                                                 @if($direction === 'asc')
                                                     <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                                 @else
                                                     <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                                 @endif
                                            @else
                                                 <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                            @endif
                                        </span>
                                    </a>
                                </div>
                            </th>
                            
                            {{-- Nama Column with Alphabetical Sort --}}
                            <th class="text-left align-middle px-6 py-3.5 font-semibold">
                                <a href="{{ $getNextSortUrl('name') }}"
                                    @click.prevent="goToUrl($event.currentTarget.href)"
                                    class="inline-flex items-center gap-1.5 hover:text-white group transition cursor-pointer"
                                    title="Urutkan nama klien: Ascending → Descending → Default">
                                    <span class="text-white font-semibold">Nama Klien</span>
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md transition {{ $sort === 'name' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                        @if($sort === 'name')
                                             @if($direction === 'asc')
                                                 <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                             @else
                                                 <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                             @endif
                                        @else
                                             <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                        @endif
                                    </span>
                                </a>
                            </th>

                            {{-- Kolom Industri --}}
                            <th class="text-left align-middle px-4 py-3.5 font-semibold">
                                <a href="{{ $getNextSortUrl('jenis') }}"
                                    @click.prevent="goToUrl($event.currentTarget.href)"
                                    class="inline-flex items-center gap-1.5 hover:text-white group transition cursor-pointer whitespace-nowrap"
                                    title="Urutkan klien industri: Ascending → Descending → Default">
                                    <span class="text-white font-semibold">Industri</span>
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md shrink-0 transition {{ $sort === 'jenis' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                        @if($sort === 'jenis')
                                             @if($direction === 'asc')
                                                 <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                             @else
                                                 <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                             @endif
                                        @else
                                             <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                        @endif
                                    </span>
                                </a>
                            </th>

                            {{-- No. Telepon Column Sort --}}
                            <th class="text-left align-middle px-4 py-3.5 font-semibold">
                                <a href="{{ $getNextSortUrl('phone') }}"
                                    @click.prevent="goToUrl($event.currentTarget.href)"
                                    class="inline-flex items-center gap-1.5 hover:text-white group transition cursor-pointer whitespace-nowrap"
                                    title="Urutkan nomor telepon: Ascending → Descending → Default">
                                    <span class="text-white font-semibold">No. Telepon</span>
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md shrink-0 transition {{ $sort === 'phone' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                        @if($sort === 'phone')
                                             @if($direction === 'asc')
                                                 <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                             @else
                                                 <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                             @endif
                                        @else
                                             <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                        @endif
                                    </span>
                                </a>
                            </th>

                            {{-- Email Column Sort --}}
                            <th class="text-left align-middle px-4 py-3.5 font-semibold">
                                <a href="{{ $getNextSortUrl('email') }}"
                                    @click.prevent="goToUrl($event.currentTarget.href)"
                                    class="inline-flex items-center gap-1.5 hover:text-white group transition cursor-pointer whitespace-nowrap"
                                    title="Urutkan alamat email: Ascending → Descending → Default">
                                    <span class="text-white font-semibold">Email</span>
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md shrink-0 transition {{ $sort === 'email' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                        @if($sort === 'email')
                                             @if($direction === 'asc')
                                                 <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                             @else
                                                 <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                             @endif
                                        @else
                                             <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                        @endif
                                    </span>
                                </a>
                            </th>

                            {{-- Tanggal & Waktu Pendaftaran Column with Oldest/Newest Sort --}}
                            <th class="text-center align-middle px-4 py-3.5 font-semibold">
                                <div class="flex items-center justify-center">
                                    <a href="{{ $getNextSortUrl('created_at') }}"
                                        @click.prevent="goToUrl($event.currentTarget.href)"
                                        class="inline-flex items-center justify-center gap-1.5 hover:text-white group transition cursor-pointer whitespace-nowrap"
                                        title="Urutkan tanggal pendaftaran: Ascending → Descending → Default">
                                        <span class="w-5 shrink-0" aria-hidden="true"></span>
                                        <span class="text-white font-semibold">Tanggal</span>
                                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-md shrink-0 transition {{ $sort === 'created_at' ? 'bg-white/20 text-white' : 'text-purple-200 group-hover:text-white group-hover:bg-white/10' }}">
                                            @if($sort === 'created_at')
                                                 @if($direction === 'asc')
                                                     <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                                 @else
                                                     <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                                 @endif
                                            @else
                                                 <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                                            @endif
                                        </span>
                                    </a>
                                </div>
                            </th>
                            <th class="text-center align-middle px-4 py-3.5 font-semibold">
                                <span class="text-white font-semibold whitespace-nowrap">Waktu</span>
                            </th>

                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3EAFB]">
                        @forelse($clients as $client)
                        @php $clientUrl = route('clients.show', $client); @endphp
                        <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                            <td class="p-0 text-center align-middle">
                                <a href="{{ $clientUrl }}" class="block w-full h-full px-3 py-3.5 text-black font-medium">{{ ($clients->currentPage() - 1) * $clients->perPage() + $loop->iteration }}</a>
                            </td>
                            <td class="p-0 text-left align-middle">
                                <a href="{{ $clientUrl }}" class="block w-full h-full px-6 py-3.5 font-medium text-black hover-orange hover:text-orange transition cursor-pointer">{{ $client->name }}</a>
                            </td>
                            <td class="p-0 text-left align-middle whitespace-nowrap">
                                <a href="{{ $clientUrl }}" class="block w-full h-full px-4 py-3.5 font-medium {{ $client->company_name ? 'text-black' : 'text-gray-400' }}">
                                    {{ $client->company_name ?: '-' }}
                                </a>
                            </td>

                            {{-- No. Telepon --}}
                            <td class="p-0 text-left align-middle whitespace-nowrap">
                                <a href="{{ $clientUrl }}" class="block w-full h-full px-4 py-3.5 font-medium {{ $client->phone ? 'text-black' : 'text-gray-400' }}">
                                    {{ $client->phone ?: '-' }}
                                </a>
                            </td>

                            {{-- Email --}}
                            <td class="p-0 text-left align-middle whitespace-nowrap">
                                <a href="{{ $clientUrl }}" class="block w-full h-full px-4 py-3.5 font-medium {{ $client->email ? 'text-black' : 'text-gray-400' }}">
                                    {{ $client->email ?: '-' }}
                                </a>
                            </td>

                            <td class="p-0 text-center align-middle whitespace-nowrap">
                                <a href="{{ $clientUrl }}" class="block w-full h-full px-4 py-3.5 text-black font-medium">
                                    {{ $client->created_at ? $client->created_at->format('d/m/Y') : '-' }}
                                </a>
                            </td>
                            <td class="p-0 text-center align-middle whitespace-nowrap">
                                <a href="{{ $clientUrl }}" class="block w-full h-full px-4 py-3.5 text-black font-medium">
                                    {{ $client->created_at ? $client->created_at->format('H:i') : '-' }}
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-black font-medium">
                                <svg class="mx-auto mb-3 text-[#D9C2F0]" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                Belum ada data klien.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-ui.table-pagination :paginator="$clients" label="klien" :ajax="true" />
        </div>
    </div>
</div>
@endsection
