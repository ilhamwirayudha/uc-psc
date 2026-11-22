<div id="card_sumber_info" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-3 transition"
     :class="errors['sumber_info'] || errors['sumber_info_lainnya'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
    <label class="block text-sm sm:text-base font-bold text-slate-900">
        Bagaimana Anda Mengetahui Tentang UCPSC? <span class="text-rose-500">*</span>
    </label>
    <p class="text-xs text-slate-500">Anda dapat memilih lebih dari satu jawaban.</p>
    <div class="space-y-2.5 pt-1">
        @foreach(config('form_options.id.info_source') as $opt)
        <label class="p-3.5 rounded-lg border-2 transition cursor-pointer flex items-center gap-3 text-sm font-semibold"
               :class="Array.isArray(sumber_info) && sumber_info.includes(@js($opt)) ? 'border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD] hover:border-purple-light/40'">
            <input type="checkbox"
                   name="sumber_info[]"
                   value="{{ $opt }}"
                   x-model="sumber_info"
                   @change="delete errors['sumber_info']"
                   class="w-4 h-4 rounded text-purple-deep focus:ring-purple-deep border-[#C9B3E8]">
            <span>{{ $opt }}</span>
        </label>
        @endforeach

        {{-- Opsi Yang lain: (sesuai checkbox __OTHER__ GForm asli) --}}
        <div id="card_sumber_info_lainnya" class="p-3.5 rounded-lg border-2 transition space-y-2.5"
             :class="Array.isArray(sumber_info) && sumber_info.includes('Yang lain') ? 'border-purple-deep bg-[#F3EAFB]/60 ring-2 ring-purple-deep/15' : 'border-[#EDE1FA] hover:bg-[#FAF9FD] hover:border-purple-light/40'">
            <label class="cursor-pointer flex items-center gap-3 text-sm font-semibold"
                   :class="Array.isArray(sumber_info) && sumber_info.includes('Yang lain') ? 'text-purple-deep' : 'text-slate-700'">
                <input type="checkbox"
                       name="sumber_info[]"
                       value="Yang lain"
                       x-model="sumber_info"
                       @change="delete errors['sumber_info']; delete errors['sumber_info_lainnya']; if (!sumber_info.includes('Yang lain')) { sumber_info_lainnya = ''; }"
                       class="w-4 h-4 rounded text-purple-deep focus:ring-purple-deep border-[#C9B3E8]">
                <span>Yang lain:</span>
            </label>
            <input type="text"
                   name="sumber_info_lainnya"
                   x-model="sumber_info_lainnya"
                   @focus="if (Array.isArray(sumber_info) && !sumber_info.includes('Yang lain')) { sumber_info.push('Yang lain'); }"
                   @input="if ($el.value.trim() && Array.isArray(sumber_info) && !sumber_info.includes('Yang lain')) { sumber_info.push('Yang lain'); } delete errors['sumber_info']; delete errors['sumber_info_lainnya'];"
                   placeholder="Tuliskan sumber informasi lainnya..."
                   class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-white">
        </div>
    </div>

    <template x-if="errors['sumber_info']">
        <p class="text-xs text-rose-600 font-medium" x-text="errors['sumber_info']"></p>
    </template>
    <template x-if="errors['sumber_info_lainnya']">
        <p class="text-xs text-rose-600 font-medium" x-text="errors['sumber_info_lainnya']"></p>
    </template>
</div>
