{{-- BIOGRAPHY FORM (ENGLISH) — 1-to-1 dengan Formulir Web Publik /daftar/biography-en --}}
<div class="space-y-6">

    {{-- CARD 1: DECLARATION OF AUTHENTICITY --}}
    @include('components.client-forms.partials.honesty-consent-card', ['lang' => 'en'])

    {{-- CARD 2: PERSONAL INFORMATION --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Personal Information</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Requested Service <span class="text-red-500">*</span></label>
                <select name="service_interest" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Select Service --</option>
                    <option value="Counseling" {{ old('service_interest') === 'Counseling' ? 'selected' : '' }}>Counseling</option>
                    <option value="Psychotest" {{ old('service_interest') === 'Psychotest' ? 'selected' : '' }}>Psychotest</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Full Name <span class="text-red-500">*</span></label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="Your complete legal name..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Gender <span class="text-red-500">*</span></label>
                <select name="gender" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Select Gender --</option>
                    @foreach(config('form_options.en.gender') as $opt)
                        <option value="{{ $opt }}" {{ old('gender') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Place of Birth <span class="text-red-500">*</span></label>
                    <input type="text" name="birth_place" value="{{ old('birth_place') }}" required placeholder="City of birth"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Date of Birth <span class="text-red-500">*</span></label>
                    <input type="date" name="birth_date" value="{{ old('birth_date') }}" required
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Birth Order (Optional)</label>
                <input type="text" name="birth_order" value="{{ old('birth_order') }}" placeholder="e.g. 1st child of 3 siblings"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">City of Origin (Optional)</label>
                <input type="text" name="city_of_origin" value="{{ old('city_of_origin') }}" placeholder="e.g. Surabaya"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Current Address <span class="text-red-500">*</span></label>
                <textarea name="current_address" rows="3" required placeholder="Current residential address..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old('current_address') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Mobile / WhatsApp Number <span class="text-red-500">*</span></label>
                <x-ui.phone-input name="phone" :value="old('phone')" :required="true" lang="en" placeholder="81234567890" />
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Active Email Address <span class="text-red-500">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="email@example.com"
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Religion / Faith <span class="text-red-500">*</span></label>
                <select name="religion" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Select Religion / Faith --</option>
                    @foreach(config('form_options.en.religion') as $rel)
                        <option value="{{ $rel }}" {{ old('religion') === $rel ? 'selected' : '' }}>{{ $rel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Ethnicity (Optional)</label>
                <input type="text" name="ethnicity" value="{{ old('ethnicity') }}" placeholder="e.g. Javanese, Chinese, etc."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Last Certified Education <span class="text-red-500">*</span></label>
                <select name="last_education" required class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                    <option value="">-- Select Education --</option>
                    @foreach(config('form_options.en.education') as $edu)
                        <option value="{{ $edu }}" {{ old('last_education') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- CARD 3: FAMILY INFORMATION --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Family Information</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Information about parents and siblings (optional).</p>
            </div>
        </div>

        <div class="p-6 space-y-5">
            {{-- Father --}}
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Father's Information</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Father's Name</label>
                    <input type="text" name="father_name" value="{{ old('father_name') }}" placeholder="Father's full name" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Gender</label>
                    <select name="father_gender" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Select Gender --</option>
                        @foreach(config('form_options.en.gender') as $opt)
                            <option value="{{ $opt }}" {{ old('father_gender') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Age</label>
                    <input type="text" name="father_age" value="{{ old('father_age') }}" placeholder="e.g. 55" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Education</label>
                    <select name="father_education" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Select Education --</option>
                        @foreach(config('form_options.en.education') as $edu)
                            <option value="{{ $edu }}" {{ old('father_education') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Occupation</label>
                    <input type="text" name="father_occupation" value="{{ old('father_occupation') }}" placeholder="e.g. Entrepreneur" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
            </div>

            {{-- Mother --}}
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Mother's Information</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Mother's Name</label>
                    <input type="text" name="mother_name" value="{{ old('mother_name') }}" placeholder="Mother's full name" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Gender</label>
                    <select name="mother_gender" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Select Gender --</option>
                        @foreach(config('form_options.en.gender') as $opt)
                            <option value="{{ $opt }}" {{ old('mother_gender') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Age</label>
                    <input type="text" name="mother_age" value="{{ old('mother_age') }}" placeholder="e.g. 52" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Education</label>
                    <select name="mother_education" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                        <option value="">-- Select Education --</option>
                        @foreach(config('form_options.en.education') as $edu)
                            <option value="{{ $edu }}" {{ old('mother_education') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Occupation</label>
                    <input type="text" name="mother_occupation" value="{{ old('mother_occupation') }}" placeholder="e.g. Homemaker" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
            </div>

            {{-- Siblings 1 to 5 --}}
            <div class="space-y-3">
                <span class="block text-xs font-medium text-slate-500">Siblings Information (1 to 5)</span>
                @for($s = 1; $s <= 5; $s++)
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                    <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Sibling {{ $s }} (Optional)</span>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Sibling {{ $s }} Name</label>
                        <input type="text" name="sibling_{{ $s }}_name" value="{{ old('sibling_' . $s . '_name') }}" placeholder="Sibling name" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Gender</label>
                        <select name="sibling_{{ $s }}_gender" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                            <option value="">-- Select Gender --</option>
                            @foreach(config('form_options.en.gender') as $opt)
                                <option value="{{ $opt }}" {{ old('sibling_' . $s . '_gender') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Age</label>
                        <input type="text" name="sibling_{{ $s }}_age" value="{{ old('sibling_' . $s . '_age') }}" placeholder="Age" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Education</label>
                        <select name="sibling_{{ $s }}_education" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                            <option value="">-- Select Education --</option>
                            @foreach(config('form_options.en.education') as $edu)
                                <option value="{{ $edu }}" {{ old('sibling_' . $s . '_education') === $edu ? 'selected' : '' }}>{{ $edu }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Occupation</label>
                        <input type="text" name="sibling_{{ $s }}_occupation" value="{{ old('sibling_' . $s . '_occupation') }}" placeholder="Occupation" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                </div>
                @endfor
            </div>
        </div>
    </div>

    {{-- CARD 4: FORMAL EDUCATION HISTORY --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Formal Education History</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">List from the most recent (optional).</p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            @for($e = 1; $e <= 5; $e++)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">School {{ $e }} {{ $e === 1 ? '(Most Recent)' : '(Optional)' }}</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">School {{ $e }} Name</label>
                    <input type="text" name="school_{{ $e }}_name" value="{{ old('school_' . $e . '_name') }}" placeholder="School / University name" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">City</label>
                    <input type="text" name="school_{{ $e }}_city" value="{{ old('school_' . $e . '_city') }}" placeholder="City" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Year of Entry</label>
                        <input type="text" name="school_{{ $e }}_year_entry" value="{{ old('school_' . $e . '_year_entry') }}" placeholder="Entry year" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Year of Graduation</label>
                        <input type="text" name="school_{{ $e }}_year_graduation" value="{{ old('school_' . $e . '_year_graduation') }}" placeholder="Graduation year" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px]">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Additional Info / Major</label>
                    <textarea name="school_{{ $e }}_info" rows="2" placeholder="Major / specialization (if any)" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('school_' . $e . '_info') }}</textarea>
                </div>
            </div>
            @endfor

            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Have you ever failed a grade? If yes, which grade and why? (Optional)</label>
                <textarea name="failed_grade_reason" rows="2" placeholder="e.g. Never / Yes, in grade ..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('failed_grade_reason') }}</textarea>
            </div>
        </div>
    </div>

    {{-- CARD 5: NON-FORMAL EDUCATION HISTORY --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Non-Formal Education History</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">Courses or trainings from the most recent (optional).</p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            @for($c = 1; $c <= 3; $c++)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Course / Training {{ $c }}</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Type of Course {{ $c }}</label>
                    <textarea name="non_formal_{{ $c }}_type" rows="2" placeholder="e.g. English Course / Coding Bootcamp" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('non_formal_' . $c . '_type') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Organizer / Place</label>
                    <textarea name="non_formal_{{ $c }}_organizer" rows="2" placeholder="Institution / City" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('non_formal_' . $c . '_organizer') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Duration</label>
                    <textarea name="non_formal_{{ $c }}_duration" rows="2" placeholder="e.g. 6 Months" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('non_formal_' . $c . '_duration') }}</textarea>
                </div>
            </div>
            @endfor
        </div>
    </div>

    {{-- CARD 6: ORGANIZATIONAL EXPERIENCE --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-white">Organizational Experience</h3>
                <p class="text-xs text-white/80 font-medium mt-0.5">List from the most recent (optional).</p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            @for($o = 1; $o <= 3; $o++)
            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-3">
                <span class="block text-xs font-medium text-slate-500 border-b border-slate-200/70 pb-1.5">Organization {{ $o }}</span>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Organization {{ $o }} Name</label>
                    <textarea name="org_{{ $o }}_name" rows="2" placeholder="Organization name" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('org_' . $o . '_name') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Position / Role</label>
                    <textarea name="org_{{ $o }}_position" rows="2" placeholder="Position" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('org_' . $o . '_position') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Period / Duration</label>
                    <textarea name="org_{{ $o }}_period" rows="2" placeholder="e.g. 2023 - 2024" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('org_' . $o . '_period') }}</textarea>
                </div>
            </div>
            @endfor
        </div>
    </div>

    {{-- CARD 7: ACHIEVEMENT --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Achievement</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Academic or non-academic achievements (Optional)</label>
                <textarea name="achievements" rows="3" placeholder="List your achievements..."
                    class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('achievements') }}</textarea>
            </div>
        </div>
    </div>

    {{-- CARD 8: PERSONAL DESCRIPTION --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Personal Description</h3>
        </div>

        <div class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Traumatic Life Experiences (Optional)</label>
                <textarea name="traumatic_experience" rows="2" placeholder="Describe any traumatic experiences if applicable..." class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('traumatic_experience') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">History of Serious Illness Requiring Hospitalization (Optional)</label>
                <textarea name="serious_illness" rows="2" placeholder="Describe if applicable..." class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('serious_illness') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Previous Psychological Consultation (Type &amp; Purpose) (Optional)</label>
                <textarea name="psychological_consultation" rows="2" placeholder="Describe if applicable..." class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('psychological_consultation') }}</textarea>
            </div>

            @for($i = 1; $i <= 3; $i++)
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Personal Strength {{ $i }} (Optional)</label>
                <textarea name="strength_{{ $i }}" rows="2" placeholder="Strength {{ $i }}" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('strength_' . $i) }}</textarea>
            </div>
            @endfor

            @for($i = 1; $i <= 3; $i++)
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Personal Weakness {{ $i }} (Optional)</label>
                <textarea name="weakness_{{ $i }}" rows="2" placeholder="Weakness {{ $i }}" class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black">{{ old('weakness_' . $i) }}</textarea>
            </div>
            @endfor
        </div>
    </div>

    {{-- CARD 9: OTHER INFORMATION --}}
    <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
        <div class="bg-purple-deep/95 px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Other Information</h3>
        </div>

        <div class="p-6 space-y-4">
            @php
                $enOtherQuestions = [
                    ['name' => 'highest_score_subject', 'label' => 'Subject with Highest Score', 'desc' => 'If already enrolled in college/university, please list the courses taken.', 'type' => 'text', 'ph' => 'e.g. Mathematics / English'],
                    ['name' => 'lowest_score_subject', 'label' => 'Subject with Lowest Score', 'desc' => 'If already enrolled in college/university, please list the courses taken.', 'type' => 'text', 'ph' => 'e.g. Physics / History'],
                    ['name' => 'favorite_subject', 'label' => 'Subject that You Like', 'desc' => 'If already enrolled in college/university, please list the courses taken.', 'type' => 'text', 'ph' => 'e.g. Art / Biology'],
                    ['name' => 'disliked_subject', 'label' => 'Subject That You Dislike', 'desc' => 'If already enrolled in college/university, please list the courses taken.', 'type' => 'text', 'ph' => 'e.g. Chemistry'],
                    ['name' => 'learning_style', 'label' => 'Learning Style', 'desc' => 'For example, taking notes, memorizing, having your own time to study, studying while listening to music, doing exercises, or just listening during class, etc.', 'type' => 'textarea', 'ph' => 'Describe your learning style...'],
                    ['name' => 'liked_activities', 'label' => 'Things/Activities that You Like', 'type' => 'textarea', 'ph' => 'e.g. Reading, designing, sports'],
                    ['name' => 'disliked_activities', 'label' => 'Things/Activities that You Dislike', 'type' => 'textarea', 'ph' => 'e.g. Repetitive memorization'],
                    ['name' => 'dream_job', 'label' => 'Dream Job', 'type' => 'text', 'ph' => 'e.g. Software Engineer / Psychologist'],
                    ['name' => 'dream_job_done', 'label' => 'What You Have Done Related to Achieving Your Dream Job', 'type' => 'textarea', 'ph' => 'Describe what steps you have taken so far...'],
                    ['name' => 'dream_job_future', 'label' => 'What Will You Do to Achieve Your Dream Job', 'type' => 'textarea', 'ph' => 'Describe your future plans to achieve your dream job...'],
                    ['name' => 'liked_field', 'label' => 'Field of Work that You Like', 'type' => 'textarea', 'ph' => 'e.g. Creative Industry, Technology, Education'],
                    ['name' => 'disliked_field', 'label' => 'Field of Work that You Dislike', 'type' => 'textarea', 'ph' => 'e.g. Routine clerical work'],
                    ['name' => 'liked_unskilled_activity', 'label' => "Activities that You Like but aren't Skilled at", 'type' => 'textarea', 'ph' => 'e.g. Playing musical instruments'],
                    ['name' => 'disliked_skilled_activity', 'label' => 'Activities that You Dislike but Quite Skilled at', 'type' => 'textarea', 'ph' => 'e.g. Data entry / bookkeeping'],
                    ['name' => 'self_description_essay', 'label' => 'Describe yourself freely in 1-2 paragraphs.', 'type' => 'textarea', 'ph' => 'Write a brief description of yourself in 1-2 paragraphs...'],
                ];
            @endphp

            @foreach($enOtherQuestions as $q)
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">{{ $q['label'] }} (Optional)</label>
                @if(!empty($q['desc']))
                    <p class="text-xs font-medium text-slate-400 mb-1">{{ $q['desc'] }}</p>
                @endif
                @if($q['type'] === 'textarea')
                    <textarea name="{{ $q['name'] }}" rows="2" placeholder="{{ $q['ph'] }}"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep">{{ old($q['name']) }}</textarea>
                @else
                    <input type="text" name="{{ $q['name'] }}" value="{{ old($q['name']) }}" placeholder="{{ $q['ph'] }}"
                        class="w-full px-3.5 py-2.5 bg-white border border-[#D9C2F0] rounded-lg text-sm font-medium text-black min-h-[42px] focus:outline-none focus:ring-2 focus:ring-purple-deep">
                @endif
            </div>
            @endforeach
        </div>
    </div>

</div>
