{{-- Partial Reusable: Lain-Lain & Preferensi Konseling (1-to-1 dengan Formulir Web Publik) --}}
@php
    $counselorFieldName = $counselorFieldName ?? 'nama_konselor';
    $pernahLabel = $pernahLabel ?? 'Apakah Anda Pernah Mengikuti Sesi Konseling Sebelumnya?';
    $kontakLabel = $kontakLabel ?? 'Kontak Darurat yang Bisa Kami Hubungi Terkait dengan Kondisi Anda';
    $kontakPlaceholder = $kontakPlaceholder ?? 'Contoh: Siti Rahma (Kakak) - 081234567890';
    $oldSumber = old('sumber_info');
    $sumberInit = is_array($oldSumber) ? array_values($oldSumber) : ($oldSumber ? [(string) $oldSumber] : []);
@endphp
<div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden"
     x-data="{
         pernah_konseling: @js(old('pernah_konseling', '')),
         sumber_info: @js($sumberInit),
         sumber_info_lainnya: @js(old('sumber_info_lainnya', '')),
         preferensi_konseling: @js(old('preferensi_konseling', ''))
     }">
    <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
        <h3 class="text-base font-semibold text-white">Lain-Lain &amp; Preferensi</h3>
    </div>

    <div class="p-6 space-y-5">
        {{-- 1. Pernah Mengikuti Sesi Konseling Sebelumnya? (Radio Cards) --}}
        <div>
            <span class="block text-xs font-medium text-slate-500 mb-1.5">{{ $pernahLabel }} (Opsional)</span>
            <div class="grid grid-cols-2 gap-3">
                <label class="px-3.5 py-2.5 rounded-lg border transition cursor-pointer flex items-center justify-center gap-2 text-sm font-medium min-h-[42px]"
                       :class="pernah_konseling === 'Ya' ? 'border-purple-deep bg-purple-50/70 text-purple-deep ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] bg-white text-black hover:bg-slate-50'">
                    <input type="radio" name="pernah_konseling" value="Ya" x-model="pernah_konseling" class="w-4 h-4 text-purple-deep accent-purple-deep focus:ring-purple-deep">
                    <span>Ya</span>
                </label>
                <label class="px-3.5 py-2.5 rounded-lg border transition cursor-pointer flex items-center justify-center gap-2 text-sm font-medium min-h-[42px]"
                       :class="pernah_konseling === 'Tidak' ? 'border-purple-deep bg-purple-50/70 text-purple-deep ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] bg-white text-black hover:bg-slate-50'">
                    <input type="radio" name="pernah_konseling" value="Tidak" x-model="pernah_konseling" class="w-4 h-4 text-purple-deep accent-purple-deep focus:ring-purple-deep">
                    <span>Tidak</span>
                </label>
            </div>
            @error('pernah_konseling') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- 2. Nama Konselor yang Menangani --}}
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Nama Konselor yang Menangani (Opsional)</label>
            <input type="text" name="{{ $counselorFieldName }}" value="{{ old($counselorFieldName) }}"
                   placeholder="Nama konselor atau lembaga sebelumnya (kosongkan bila belum pernah)"
                   class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
        </div>

        {{-- 3. Kontak Darurat (Textarea sesuai Formulir Web) --}}
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">{{ $kontakLabel }} (Opsional)</label>
            <p class="text-xs font-medium text-slate-400 mb-1.5">Tuliskan pula relasinya dengan Anda.</p>
            <textarea name="kontak_darurat" rows="2"
                      placeholder="{{ $kontakPlaceholder }}"
                      class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('kontak_darurat') }}</textarea>
            @error('kontak_darurat') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- 4. Bagaimana Anda Mengetahui Tentang UCPSC? (Checkboxes 1-to-1 dengan Formulir Web) --}}
        <div>
            <span class="block text-xs font-medium text-slate-500 mb-1">Bagaimana Anda Mengetahui Tentang UCPSC? (Opsional)</span>
            <p class="text-xs font-medium text-slate-400 mb-2">Anda dapat memilih lebih dari satu jawaban.</p>
            <div class="space-y-2">
                @foreach(config('form_options.id.info_source') as $opt)
                <label class="px-3.5 py-2.5 rounded-lg border transition cursor-pointer flex items-center gap-3 text-sm font-medium min-h-[42px]"
                       :class="Array.isArray(sumber_info) && sumber_info.includes(@js($opt)) ? 'border-purple-deep bg-purple-50/70 text-purple-deep ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] bg-white text-black hover:bg-slate-50'">
                    <input type="checkbox"
                           name="sumber_info[]"
                           value="{{ $opt }}"
                           x-model="sumber_info"
                           class="w-4 h-4 rounded text-purple-deep accent-purple-deep focus:ring-purple-deep border-[#D9C2F0]">
                    <span>{{ $opt }}</span>
                </label>
                @endforeach

                <div class="px-3.5 py-2.5 rounded-lg border transition space-y-2"
                     :class="Array.isArray(sumber_info) && sumber_info.includes('Yang lain') ? 'border-purple-deep bg-purple-50/40 ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] bg-white hover:bg-slate-50'">
                    <label class="cursor-pointer flex items-center gap-3 text-sm font-medium"
                           :class="Array.isArray(sumber_info) && sumber_info.includes('Yang lain') ? 'text-purple-deep' : 'text-black'">
                        <input type="checkbox"
                               name="sumber_info[]"
                               value="Yang lain"
                               x-model="sumber_info"
                               @change="if (!sumber_info.includes('Yang lain')) { sumber_info_lainnya = ''; }"
                               class="w-4 h-4 rounded text-purple-deep accent-purple-deep focus:ring-purple-deep border-[#D9C2F0]">
                        <span>Yang lain:</span>
                    </label>
                    <input type="text"
                           name="sumber_info_lainnya"
                           x-model="sumber_info_lainnya"
                           @focus="if (Array.isArray(sumber_info) && !sumber_info.includes('Yang lain')) { sumber_info.push('Yang lain'); }"
                           @input="if ($el.value.trim() && Array.isArray(sumber_info) && !sumber_info.includes('Yang lain')) { sumber_info.push('Yang lain'); }"
                           placeholder="Tuliskan sumber informasi lainnya..."
                           class="w-full px-3.5 py-2 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
            </div>
            @error('sumber_info') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
            @error('sumber_info_lainnya') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- 5. Preferensi Proses Konseling (Radio Cards 1-to-1 dengan Formulir Web) --}}
        <div>
            <span class="block text-xs font-medium text-slate-500 mb-1.5">
                Preferensi Proses Konseling <span class="text-red-500">*</span>
            </span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="p-3.5 rounded-lg border transition cursor-pointer flex items-start gap-3"
                       :class="preferensi_konseling === 'Online melalui Zoom' ? 'border-purple-deep bg-purple-50/70 ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] bg-white hover:bg-slate-50'">
                    <input type="radio" name="preferensi_konseling" value="Online melalui Zoom" x-model="preferensi_konseling" required
                           class="mt-1 w-4 h-4 text-purple-deep accent-purple-deep focus:ring-purple-deep">
                    <div>
                        <span class="block text-sm font-medium text-black">Online melalui Zoom</span>
                        <span class="block text-xs font-medium text-slate-500 mt-0.5">Sesi tatap maya interaktif melalui Zoom Meeting.</span>
                    </div>
                </label>
                <label class="p-3.5 rounded-lg border transition cursor-pointer flex items-start gap-3"
                       :class="preferensi_konseling === 'Offline di UCPSC' ? 'border-purple-deep bg-purple-50/70 ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] bg-white hover:bg-slate-50'">
                    <input type="radio" name="preferensi_konseling" value="Offline di UCPSC" x-model="preferensi_konseling" required
                           class="mt-1 w-4 h-4 text-purple-deep accent-purple-deep focus:ring-purple-deep">
                    <div>
                        <span class="block text-sm font-medium text-black">Offline di UCPSC</span>
                        <span class="block text-xs font-medium text-slate-500 mt-0.5">Sesi offline langsung di Ruang Konseling UC PSC Kampus Universitas Ciputra Surabaya.</span>
                    </div>
                </label>
            </div>
            @error('preferensi_konseling') <p class="text-red-500 text-xs font-medium mt-1">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
