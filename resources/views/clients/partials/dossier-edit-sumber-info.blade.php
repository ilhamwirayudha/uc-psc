<div class="space-y-2">
    @foreach(config('form_options.id.info_source') as $opt)
    <label class="px-3.5 py-2.5 rounded-lg border transition cursor-pointer flex items-center gap-3 bg-white text-sm font-medium text-black"
           :class="Array.isArray(sumberInfoSelections) && sumberInfoSelections.includes(@js($opt)) ? 'border-purple-deep ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] hover:border-purple-deep/60'">
        <input type="checkbox"
               value="{{ $opt }}"
               x-model="sumberInfoSelections"
               @change="syncSumberInfoAnswer()"
               class="w-4 h-4 rounded text-purple-deep focus:ring-purple-deep border-[#C9B3E8] shrink-0">
        <span class="text-sm font-medium text-black">{{ $opt }}</span>
    </label>
    @endforeach

    <div class="px-3.5 py-2.5 rounded-lg border transition space-y-2 bg-white"
         :class="Array.isArray(sumberInfoSelections) && sumberInfoSelections.includes('Yang lain') ? 'border-purple-deep ring-1 ring-purple-deep/20' : 'border-[#D9C2F0] hover:border-purple-deep/60'">
        <label class="cursor-pointer flex items-center gap-3 text-sm font-medium text-black">
            <input type="checkbox"
                   value="Yang lain"
                   x-model="sumberInfoSelections"
                   @change="if (!sumberInfoSelections.includes('Yang lain')) { sumberInfoOtherText = ''; } syncSumberInfoAnswer();"
                   class="w-4 h-4 rounded text-purple-deep focus:ring-purple-deep border-[#C9B3E8] shrink-0">
            <span class="text-sm font-medium text-black">Yang lain:</span>
        </label>
        <input type="text"
               x-model="sumberInfoOtherText"
               @focus="if (Array.isArray(sumberInfoSelections) && !sumberInfoSelections.includes('Yang lain')) { sumberInfoSelections.push('Yang lain'); syncSumberInfoAnswer(); }"
               @input="if ($el.value.trim() && Array.isArray(sumberInfoSelections) && !sumberInfoSelections.includes('Yang lain')) { sumberInfoSelections.push('Yang lain'); } syncSumberInfoAnswer();"
               placeholder="Tuliskan sumber informasi lainnya..."
               class="w-full px-3 py-2 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black bg-white shadow-xs">
    </div>
</div>
