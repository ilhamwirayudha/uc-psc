@props([
    'show' => 'showUnsavedModal',
    'cancel' => 'showUnsavedModal = false',
    'confirm' => null,
    'confirmHref' => null,
    'title' => 'Perubahan Belum Disimpan',
    'message' => 'Anda memiliki perubahan yang belum disimpan. Jika melanjutkan, perubahan pada formulir akan dibatalkan.',
    'cancelLabel' => 'Batal',
    'confirmLabel' => 'Ya, Tinggalkan',
    'zIndex' => 'z-[120]',
    'teleport' => true,
    'titleId' => null,
])

@php
    $resolvedTitleId = $titleId ?: 'unsaved-modal-title-' . \Illuminate\Support\Str::slug($show);
@endphp

@if($teleport)
<template x-teleport="body">
@endif
<div
    x-show="{{ $show }}"
    x-cloak
    class="fixed inset-0 {{ $zIndex }} overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $resolvedTitleId }}"
>
    {{-- Backdrop blur tanpa @click penutup sesuai aturan modal ketat --}}
    <div
        x-show="{{ $show }}"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-[#1F0E38]/50 backdrop-blur-md transition-opacity"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-left">
        <div
            x-show="{{ $show }}"
            x-transition:enter="ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 sm:translate-y-0 sm:scale-95"
            class="relative w-full max-w-md rounded-2xl bg-white/95 backdrop-blur-xl shadow-[0_30px_70px_rgba(74,35,128,0.2)] overflow-hidden"
            @click.stop
        >
            {{-- Header Ungu Brand UC PSC --}}
            <div class="px-6 py-4 bg-purple-deep/95 flex items-center justify-between text-white">
                <h3 id="{{ $resolvedTitleId }}" class="text-base font-semibold text-white">{{ $title }}</h3>
                <button
                    type="button"
                    @click="{{ $cancel }}"
                    class="p-1 rounded-lg text-white/80 hover:text-white hover:bg-white/15 transition cursor-pointer"
                    title="Tutup"
                    aria-label="Tutup"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            {{-- Body Pesan --}}
            <div class="p-6">
                <div class="p-4 rounded-lg bg-slate-50 border border-slate-100">
                    <p class="text-sm font-medium text-black leading-relaxed">
                        {{ $message }}
                    </p>
                </div>
            </div>

            {{-- Footer Aksi --}}
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                <button
                    type="button"
                    @click="{{ $cancel }}"
                    class="px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs transition cursor-pointer"
                >
                    {{ $cancelLabel }}
                </button>

                @if($confirmHref)
                    <a
                        :href="{{ $confirmHref }}"
                        class="px-5 py-2.5 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-sm shadow-xs transition cursor-pointer inline-flex items-center justify-center"
                    >
                        {{ $confirmLabel }}
                    </a>
                @else
                    <button
                        type="button"
                        @click="{{ $confirm }}"
                        class="px-5 py-2.5 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-sm shadow-xs transition cursor-pointer"
                    >
                        {{ $confirmLabel }}
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
@if($teleport)
</template>
@endif
