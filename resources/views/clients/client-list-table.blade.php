@extends('layouts.dashboard')

@section('title', 'Daftar Klien — UC PSC')
@section('page-title', 'Daftar Klien')
@section('page-subtitle', 'Kelola direktori data klien UC PSC')


@section('content')
<div x-data="{
    search: '{{ addslashes(request('search', '')) }}',
    sort: '{{ request('sort', '') }}',
    direction: '{{ request('direction', 'desc') }}',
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
            }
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
            }
        } catch (e) {
            console.error('Error fetching clients:', e);
        } finally {
            this.loading = false;
        }
    }
}">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <form @submit.prevent="fetchResults()" method="GET" class="flex flex-wrap items-center gap-3 flex-1 max-w-3xl">
            <div class="relative flex-1 min-w-[220px] sm:min-w-[280px]">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#6B5B85]" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text"
                    name="search"
                    x-model="search"
                    @input="onSearch()"
                    @keydown.enter.prevent="fetchResults()"
                    placeholder="Cari nama, no. telepon, atau email klien..."
                    class="w-full pl-10 pr-10 py-2.5 rounded-xl glass-input text-sm focus:outline-none focus:ring-2 focus:ring-purple-deep focus:border-transparent">

                {{-- Clear button saat ada teks --}}
                <button type="button"
                    x-show="search.length > 0 && !loading"
                    @click="clearSearch()"
                    x-cloak
                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[#827299] hover:text-purple-deep transition p-0.5 rounded-md hover:bg-purple-deep/10"
                    title="Hapus pencarian">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>

                {{-- Loading spinner saat pencarian --}}
                <div x-show="loading" x-cloak class="absolute right-3.5 top-1/2 -translate-y-1/2 text-purple-deep flex items-center justify-center">
                    <svg class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </div>
            </div>
        </form>

        {{-- Tombol Tambah Klien Baru --}}
        @can('create', \App\Models\Client::class)
        <a href="{{ route('clients.create') }}"
            class="px-4 py-2.5 bg-orange text-white text-sm font-semibold rounded-xl hover:bg-orange/90 transition shadow-xs flex-shrink-0 text-center cursor-pointer flex items-center justify-center gap-2">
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

    {{-- Dynamic Content Area (Table + Pagination) --}}
    <div id="client-data-container" :class="{ 'opacity-70 pointer-events-none transition-opacity duration-150': loading }">
        {{-- Table --}}
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm font-medium">
                    <thead>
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
                        <tr class="transition-colors duration-150">
                            <td class="text-center align-middle px-3 py-3.5 text-black font-medium">
                                {{ $loop->iteration }}
                            </td>
                            <td class="text-left align-middle px-6 py-3.5">
                                <a href="{{ route('clients.show', $client) }}" class="font-medium text-black hover-orange hover:text-orange transition block cursor-pointer">{{ $client->name }}</a>
                            </td>
                            <td class="text-left align-middle px-4 py-3.5 whitespace-nowrap">
                                @if($client->company_name)
                                    <span class="font-medium text-black block">
                                        {{ $client->company_name }}
                                    </span>
                                @else
                                    <span class="font-medium text-gray-400">-</span>
                                @endif
                            </td>

                            {{-- No. Telepon --}}
                            <td class="text-left align-middle px-4 py-3.5 whitespace-nowrap">
                                @if($client->phone)
                                    <span class="font-medium text-black block">
                                        {{ $client->phone }}
                                    </span>
                                @else
                                    <span class="font-medium text-gray-400">-</span>
                                @endif
                            </td>

                            {{-- Email --}}
                            <td class="text-left align-middle px-4 py-3.5 whitespace-nowrap">
                                @if($client->email)
                                    <span class="font-medium text-black block">
                                        {{ $client->email }}
                                    </span>
                                @else
                                    <span class="font-medium text-gray-400">-</span>
                                @endif
                            </td>

                            <td class="text-center align-middle px-4 py-3.5 text-black font-medium whitespace-nowrap">
                                {{ $client->created_at ? $client->created_at->locale('id')->translatedFormat('d F Y') : '-' }}
                            </td>
                            <td class="text-center align-middle px-4 py-3.5 text-black font-medium whitespace-nowrap">
                                {{ $client->created_at ? $client->created_at->format('H:i:s') : '-' }}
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
        </div>
    </div>
</div>
@endsection
