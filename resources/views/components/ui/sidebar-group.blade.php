@props([
    'label',
    'collapsible' => false,
    'groupKey' => '',
    'hasActive' => false,
])

@if($collapsible)
    @php $storageKey = 'ucpsc_sb_grp_' . ($groupKey ?: \Illuminate\Support\Str::slug($label)); @endphp
    <div
        x-data="{
            storageKey: @js($storageKey),
            open: @js((bool) $hasActive) || localStorage.getItem(@js($storageKey)) === '1',
            toggle() {
                this.open = !this.open;
                localStorage.setItem(this.storageKey, this.open ? '1' : '0');
            }
        }"
        {{ $attributes->merge(['class' => 'pt-3.5 first:pt-1']) }}
    >
        <button
            type="button"
            @click="toggle()"
            :aria-expanded="open.toString()"
            :class="sidebarCollapsed ? 'lg:hidden' : ''"
            class="w-full px-3 mb-1.5 flex items-center justify-between gap-2 text-[11px] font-semibold uppercase tracking-wider select-none transition-colors cursor-pointer {{ $hasActive ? 'text-white/90' : 'text-white/55 hover:text-white/85' }}"
        >
            <span class="truncate">{{ $label }}</span>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"
                 class="shrink-0 transition-transform duration-150"
                 :class="open ? 'rotate-90 text-white/80' : 'text-white/45'">
                <polyline points="9 18 15 12 9 6"/>
            </svg>
        </button>

        <div class="hidden my-2 mx-2.5 border-t border-white/15"
             :class="sidebarCollapsed ? 'lg:block' : 'lg:hidden'"></div>

        <div class="grid transition-[grid-template-rows,opacity] duration-200 ease-out"
             :class="(open || sidebarCollapsed) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'">
            <div class="overflow-hidden min-h-0">
                <div class="space-y-1">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'pt-4 first:pt-1']) }}>
        <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/50 select-none"
           :class="sidebarCollapsed ? 'lg:hidden' : ''">
            {{ $label }}
        </p>
        <div class="hidden my-2 mx-2.5 border-t border-white/15"
             :class="sidebarCollapsed ? 'lg:block' : 'lg:hidden'"></div>
        <div class="space-y-1">
            {{ $slot }}
        </div>
    </div>
@endif
