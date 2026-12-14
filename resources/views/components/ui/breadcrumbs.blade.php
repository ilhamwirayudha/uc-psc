@props(['items' => null])

@php
    $routeName = \Illuminate\Support\Facades\Route::currentRouteName();

    if (empty($items)) {
        $routeMap = [
            'dashboard' => [],
            'clients.index' => [
                ['label' => 'Daftar Klien'],
            ],
            'clients.create' => [
                ['label' => 'Daftar Klien', 'url' => route('clients.index')],
                ['label' => 'Tambah Klien'],
            ],
            'clients.show' => [
                ['label' => 'Daftar Klien', 'url' => route('clients.index')],
                ['label' => 'Detail Klien'],
            ],
            'clients.edit' => [
                ['label' => 'Daftar Klien', 'url' => route('clients.index')],
                ['label' => 'Edit Klien'],
            ],
            'companies.index' => [
                ['label' => 'Daftar Perusahaan'],
            ],
            'companies.show' => [
                ['label' => 'Daftar Perusahaan', 'url' => route('companies.index')],
                ['label' => 'Detail Perusahaan'],
            ],
            'client-forms.index' => [
                ['label' => 'Formulir Klien'],
            ],
            'client-forms.results' => [
                ['label' => 'Formulir Klien', 'url' => route('client-forms.index')],
                ['label' => 'Hasil Respon Formulir'],
            ],
            'client-forms.show' => [
                ['label' => 'Formulir Klien', 'url' => route('client-forms.index')],
                ['label' => 'Detail Formulir'],
            ],
            'incoming-forms.index' => [
                ['label' => 'Log Formulir Masuk'],
            ],
            'counselors.index' => [
                ['label' => 'Psikolog'],
            ],
            'counselors.create' => [
                ['label' => 'Psikolog', 'url' => route('counselors.index')],
                ['label' => 'Tambah Psikolog'],
            ],
            'counselors.edit' => [
                ['label' => 'Psikolog', 'url' => route('counselors.index')],
                ['label' => 'Edit Data Psikolog'],
            ],
            'calendar.index' => [
                ['label' => 'Kalender'],
            ],
            'bookings.index' => [
                ['label' => 'Layanan'],
            ],
            'bookings.counseling' => [
                ['label' => 'Layanan Konseling'],
            ],
            'bookings.psychotest' => [
                ['label' => 'Layanan Psikotes'],
            ],
            'psychotest-bookings.create' => [
                ['label' => 'Layanan Psikotes', 'url' => route('bookings.psychotest')],
                ['label' => 'Booking Psikotes'],
            ],
            'psychotest-bookings.show' => [
                ['label' => 'Layanan Psikotes', 'url' => route('bookings.psychotest')],
                ['label' => 'Detail Layanan Psikotes'],
            ],
            'psychotest-bookings.monthly-recap' => [
                ['label' => 'Rekap Bulanan'],
            ],
            'bookings.create' => [
                ['label' => 'Layanan Konseling', 'url' => route('bookings.counseling')],
                ['label' => 'Tambah Layanan'],
            ],
            'bookings.show' => [
                ['label' => 'Layanan Konseling', 'url' => route('bookings.counseling')],
                ['label' => 'Detail Layanan Konseling'],
            ],
            'bookings.edit' => [
                ['label' => 'Layanan Konseling', 'url' => route('bookings.counseling')],
                ['label' => 'Edit Layanan Konseling'],
            ],
            'assignments.index' => [
                ['label' => 'Kelola Penugasan'],
            ],
            'activity-logs.index' => [
                ['label' => 'Log Aktivitas Users'],
            ],
            'staff-management.index' => [
                ['label' => 'Kelola Akun Tim'],
            ],
            'staff-management.create' => [
                ['label' => 'Kelola Akun Tim', 'url' => route('staff-management.index')],
                ['label' => 'Tambah Akun Tim'],
            ],
            'staff-management.show' => [
                ['label' => 'Kelola Akun Tim', 'url' => route('staff-management.index')],
                ['label' => 'Detail Beban Tugas Tim'],
            ],
            'profile.edit' => [
                ['label' => 'Profil Saya'],
            ],
        ];

        $resolvedItems = $routeMap[$routeName] ?? [
            ['label' => 'Halaman'],
        ];
    } else {
        $resolvedItems = array_values($items);
    }

    if ($routeName !== 'dashboard' && count($resolvedItems) > 0 && ($resolvedItems[0]['label'] ?? '') !== 'Dashboard') {
        array_unshift($resolvedItems, [
            'label' => 'Dashboard',
            'url' => route('dashboard'),
            'is_home' => true,
        ]);
    }
@endphp

@if(count($resolvedItems) > 0)
<nav aria-label="Breadcrumb" class="hidden sm:flex items-center gap-1.5 text-[13px] font-medium text-purple-deep/65 mb-1.5 flex-wrap">
    @foreach($resolvedItems as $item)
        @php
            $isFirst = $loop->first;
            $isLast = $loop->last;
            $url = $item['url'] ?? null;
        @endphp

        @if(!$isFirst)
            <span class="text-purple-deep/30 select-none" aria-hidden="true">/</span>
        @endif

        @if($isLast)
            <span aria-current="page" class="text-purple-deep font-semibold truncate max-w-[220px] md:max-w-[320px]">
                {{ $item['label'] }}
            </span>
        @elseif(!empty($url))
            <a href="{{ $url }}" class="inline-flex items-center gap-1.5 hover:text-orange transition-colors truncate max-w-[180px] md:max-w-[240px]">
                @if(!empty($item['is_home']))
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                @endif
                <span>{{ $item['label'] }}</span>
            </a>
        @else
            <span class="text-purple-deep/55 truncate max-w-[160px] md:max-w-[220px]">
                {{ $item['label'] }}
            </span>
        @endif
    @endforeach
</nav>
@endif
