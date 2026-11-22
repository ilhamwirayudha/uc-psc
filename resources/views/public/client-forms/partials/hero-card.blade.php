@php
    $isEn = ($lang ?? 'id') === 'en';
@endphp
<div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 sm:p-8 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-44 h-44 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-2.5">
        <div class="flex items-center gap-3 mb-2">
            <img src="{{ asset('images/logo-ucpsc-white.png') }}" alt="UC PSC" class="h-11 sm:h-12 w-auto object-contain shrink-0">
            <span class="text-xs font-semibold uppercase tracking-wider text-purple-100 leading-snug">Universitas Ciputra Psychological Service Center</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $title }}</h1>
        <p class="text-white/90 text-sm sm:text-base leading-relaxed">
            {{ $description }}
        </p>
        <div class="pt-3 border-t border-white/20 text-xs sm:text-sm text-rose-200 font-medium">
            {{ $isEn ? '* Indicates required question' : '* Menunjukkan pertanyaan yang wajib diisi' }}
        </div>
    </div>
</div>
