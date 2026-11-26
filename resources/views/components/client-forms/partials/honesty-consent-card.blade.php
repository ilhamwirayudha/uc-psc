{{-- Partial Reusable: Pernyataan Kejujuran untuk Non-Industri, Industri, dan Biography EN --}}
@php
    $isEn = ($lang ?? 'id') === 'en';
    $title = $isEn ? 'Declaration of Authenticity' : 'Pernyataan Kejujuran';
    $statement = $isEn
        ? 'All the information I have provided in this Biography Form is true and made in good faith.'
        : 'Semua keterangan yang saya berikan dalam Formulir Riwayat Hidup ini, saya buat dengan jujur dan sungguh-sungguh.';
    $agreeVal = $isEn ? 'Agree' : 'Setuju';
    $disagreeVal = $isEn ? 'Disagree' : 'Tidak Setuju';
    $consentOld = old('consent_agree', '');
@endphp
<div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden"
     x-data="{ consent: @js($consentOld) }">
    <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
        <h3 class="text-base font-semibold text-white">{{ $title }} <span class="text-rose-300">*</span></h3>
    </div>

    <div class="p-6 space-y-4">
        <div class="px-4 py-3 bg-slate-50 rounded-xl border border-slate-100 text-sm font-medium text-black leading-relaxed">
            {{ $statement }}
        </div>

        <div>
            <span class="block text-xs font-medium text-slate-500 mb-1.5">
                {{ $isEn ? 'Confirmation' : 'Konfirmasi Persetujuan' }} <span class="text-red-500">*</span>
            </span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="px-3.5 py-2.5 rounded-lg border transition cursor-pointer flex items-center gap-2.5 text-sm font-medium min-h-[42px]"
                       :class="consent === @js($agreeVal) ? 'border-purple-deep bg-purple-50/70 text-purple-deep ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] bg-white text-black hover:bg-slate-50'">
                    <input type="radio" name="consent_agree" value="{{ $agreeVal }}" x-model="consent" required
                           class="w-4 h-4 text-purple-deep accent-purple-deep focus:ring-purple-deep">
                    <span>{{ $agreeVal }}</span>
                </label>
                <label class="px-3.5 py-2.5 rounded-lg border transition cursor-pointer flex items-center gap-2.5 text-sm font-medium min-h-[42px]"
                       :class="consent === @js($disagreeVal) ? 'border-purple-deep bg-purple-50/70 text-purple-deep ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] bg-white text-black hover:bg-slate-50'">
                    <input type="radio" name="consent_agree" value="{{ $disagreeVal }}" x-model="consent"
                           class="w-4 h-4 text-purple-deep accent-purple-deep focus:ring-purple-deep">
                    <span>{{ $disagreeVal }}</span>
                </label>
            </div>
            @error('consent_agree') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
