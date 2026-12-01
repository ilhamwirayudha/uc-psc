@props([
    'name' => 'phone',
    'value' => '',
    'required' => false,
    'placeholder' => '81234567890',
    'defaultCode' => '+62',
    'lang' => 'id',
    'disabled' => false,
    'variant' => 'default', // 'default' (internal/profile) | 'public' (public form style)
])

@php
    $codes = [
        ['code' => '+62',  'label' => '+62 (ID)'],
        ['code' => '+65',  'label' => '+65 (SG)'],
        ['code' => '+60',  'label' => '+60 (MY)'],
        ['code' => '+61',  'label' => '+61 (AU)'],
        ['code' => '+1',   'label' => '+1 (US/CA)'],
        ['code' => '+44',  'label' => '+44 (UK)'],
        ['code' => '+81',  'label' => '+81 (JP)'],
        ['code' => '+82',  'label' => '+82 (KR)'],
        ['code' => '+86',  'label' => '+86 (CN)'],
        ['code' => '+852', 'label' => '+852 (HK)'],
        ['code' => '+886', 'label' => '+886 (TW)'],
        ['code' => '+66',  'label' => '+66 (TH)'],
        ['code' => '+63',  'label' => '+63 (PH)'],
        ['code' => '+84',  'label' => '+84 (VN)'],
        ['code' => '+91',  'label' => '+91 (IN)'],
        ['code' => '+49',  'label' => '+49 (DE)'],
        ['code' => '+31',  'label' => '+31 (NL)'],
        ['code' => '+33',  'label' => '+33 (FR)'],
        ['code' => '+39',  'label' => '+39 (IT)'],
        ['code' => '+971', 'label' => '+971 (AE)'],
        ['code' => '+966', 'label' => '+966 (SA)'],
    ];
    $knownCodesSorted = collect($codes)->pluck('code')->sortByDesc(fn ($c) => strlen($c))->values()->all();
    $initialVal = (string) ($value ?? '');
    $titleText = $lang === 'en' ? 'Numbers only (0-9)' : 'Hanya boleh diisi angka (0-9)';
    $selectClass = $variant === 'public'
        ? 'w-[126px] sm:w-[138px] shrink-0 px-3 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm font-medium text-black outline-none transition bg-[#FAF9FD]/40 focus:bg-white min-h-[42px]'
        : 'w-[126px] sm:w-[138px] shrink-0 px-3 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep focus:outline-none text-sm font-medium text-black bg-white min-h-[42px]';
    $inputClass = $variant === 'public'
        ? 'flex-1 min-w-0 px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm font-medium text-black outline-none transition bg-[#FAF9FD]/40 focus:bg-white min-h-[42px]'
        : 'flex-1 min-w-0 px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep focus:outline-none text-sm font-medium text-black bg-white min-h-[42px]';
@endphp

<div
    x-data="{
        knownCodes: @js($knownCodesSorted),
        countryCode: @js($defaultCode),
        localNumber: '',
        fullValue: @js($initialVal),
        lastSynced: null,
        init() {
            this.parseExternal(this.fullValue);
            this.$watch('fullValue', (val) => {
                if (val !== this.lastSynced) {
                    this.parseExternal(val);
                }
            });
        },
        parseExternal(raw) {
            const val = String(raw || '').trim();
            this.lastSynced = val;
            if (!val) {
                this.localNumber = '';
                return;
            }
            if (val.startsWith('+')) {
                const matched = this.knownCodes.find(c => val.startsWith(c));
                if (matched) {
                    this.countryCode = matched;
                    this.localNumber = val.slice(matched.length).replace(/[^0-9]/g, '');
                    return;
                }
            }
            const digits = val.replace(/[^0-9]/g, '');
            if (digits.startsWith('0')) {
                this.countryCode = '+62';
                this.localNumber = digits.replace(/^0+/, '');
            } else if (digits.startsWith('62') && digits.length >= 10) {
                this.countryCode = '+62';
                this.localNumber = digits.slice(2);
            } else {
                this.localNumber = digits;
            }
        },
        syncCombined() {
            const rawLocal = String(this.localNumber || '').trim();
            if (rawLocal.startsWith('+')) {
                const matched = this.knownCodes.find(c => rawLocal.startsWith(c));
                if (matched) {
                    this.countryCode = matched;
                    this.localNumber = rawLocal.slice(matched.length).replace(/[^0-9]/g, '');
                }
            }
            const digits = String(this.localNumber || '').replace(/[^0-9]/g, '');
            this.localNumber = digits;
            const cleanLocal = this.countryCode === '+62' ? digits.replace(/^0+/, '') : digits;
            const nextVal = cleanLocal ? (this.countryCode + cleanLocal) : '';
            this.lastSynced = nextVal;
            this.fullValue = nextVal;
            this.$dispatch('phone-input', { value: nextVal });
        }
    }"
    x-modelable="fullValue"
    {{ $attributes->merge(['class' => 'flex items-stretch gap-2']) }}
>
    <input type="hidden" name="{{ $name }}" :value="fullValue">
    <select
        x-model="countryCode"
        @change="syncCombined()"
        aria-label="{{ $lang === 'en' ? 'Country Code' : 'Kode Negara' }}"
        @if($disabled) disabled @endif
        class="{{ $selectClass }}"
    >
        @foreach($codes as $c)
            <option value="{{ $c['code'] }}">{{ $c['label'] }}</option>
        @endforeach
    </select>
    <input
        type="tel"
        x-model="localNumber"
        inputmode="numeric"
        pattern="[0-9]*"
        title="{{ $titleText }}"
        placeholder="{{ $placeholder }}"
        @if($required) required @endif
        @if($disabled) disabled @endif
        @input="syncCombined()"
        @keydown="if (!/[0-9+]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()"
        class="{{ $inputClass }}"
    >
</div>
