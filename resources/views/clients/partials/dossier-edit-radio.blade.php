@php
    $gridClass = $gridClass ?? 'grid-cols-1 sm:grid-cols-2';
@endphp
<div class="grid {{ $gridClass }} gap-2">
    @foreach($options as $opt)
    @php
        $optValue = is_array($opt) ? $opt['value'] : $opt;
        $optLabel = is_array($opt) ? $opt['label'] : $opt;
        $optSub = is_array($opt) ? ($opt['sub'] ?? null) : null;
    @endphp
    <label class="px-3.5 py-2.5 rounded-lg border transition cursor-pointer flex items-center gap-2.5 bg-white min-h-[42px]"
           :class="String({{ $model }} ?? '') === @js((string) $optValue) ? 'border-purple-deep ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] hover:border-purple-deep/60'">
        <input type="radio"
               name="{{ $name }}"
               value="{{ $optValue }}"
               x-model="{{ $model }}"
               class="w-4 h-4 text-purple-deep focus:ring-purple-deep border-[#C9B3E8] shrink-0">
        <span class="text-sm font-medium text-black leading-snug">
            {{ $optLabel }}
            @if($optSub)
                <span class="block text-xs font-medium text-slate-500">{{ $optSub }}</span>
            @endif
        </span>
    </label>
    @endforeach
</div>
