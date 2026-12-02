<!DOCTYPE html>
<html lang="en" class="h-full bg-[#ECEFF4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Biography Form — UC PSC</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-ucpsc.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS / Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        html { font-size: 100% !important; }
        body {
            font-family: 'Plus Jakarta Sans', 'Montserrat', sans-serif;
            background-color: #ECEFF4;
            font-size: 16px;
        }
        [x-cloak] { display: none !important; }
        label.block.font-bold, label.font-bold {
            font-size: 0.9375rem !important;
            line-height: 1.4 !important;
        }
        @media (min-width: 640px) {
            label.block.font-bold, label.font-bold { font-size: 1rem !important; }
        }
        input[type="text"], input[type="date"], input[type="tel"], input[type="email"], input[type="number"], textarea, select {
            font-size: 0.9rem !important;
            line-height: 1.45 !important;
        }
            textarea {
            field-sizing: content;
            min-height: 4.25rem;
        }
    </style>
</head>
<body class="min-h-full flex flex-col text-slate-800 antialiased selection:bg-purple-deep selection:text-white pb-16 relative">

    {{-- Ambient UC PSC Brand Background Atmosphere --}}
    <div class="fixed inset-0 pointer-events-none -z-10 overflow-hidden">
        <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[1000px] h-[450px] bg-gradient-to-b from-[#E5DCF2]/70 via-[#ECEFF4]/60 to-transparent rounded-full blur-3xl opacity-90"></div>
        <div class="absolute top-48 -right-24 w-96 h-96 bg-purple-200/20 rounded-full blur-3xl"></div>
        <div class="absolute top-96 -left-20 w-80 h-80 bg-orange-100/25 rounded-full blur-3xl"></div>
    </div>

    {{-- Main Container (9 Pages 1-to-1 with Official Google Form Biography Form) --}}
    <main class="flex-1 py-6 sm:py-8 px-4" x-data="{
        page: 1,
        totalPages: 9,
        errors: {},
        draftSaved: false,
        hasRestoredDraft: false,
        hasUserInput: false,
        formSubmitted: false,
        draftTimer: null,
        lastSavedTime: '',

        // Page 1: Honesty Statement & Service Choice
        consent_agree: @js(old('consent_agree', '')),
        service_interest: @js(old('service_interest', '')),

        // Page 2: Personal Information
        full_name: @js(old('full_name', '')),
        gender: @js(old('gender', '')),
        birth_place: @js(old('birth_place', '')),
        birth_date: @js(old('birth_date', '')),
        birth_order: @js(old('birth_order', '')),
        current_address: @js(old('current_address', '')),
        city_of_origin: @js(old('city_of_origin', '')),
        phone: @js(old('phone', '')),
        email: @js(old('email', '')),
        religion: @js(old('religion', '')),
        ethnicity: @js(old('ethnicity', '')),
        last_education: @js(old('last_education', '')),

        // Page 3: Family Information (35 Qs)
        father_name: @js(old('father_name', '')),
        father_gender: @js(old('father_gender', '')),
        father_age: @js(old('father_age', '')),
        father_education: @js(old('father_education', '')),
        father_occupation: @js(old('father_occupation', '')),

        mother_name: @js(old('mother_name', '')),
        mother_gender: @js(old('mother_gender', '')),
        mother_age: @js(old('mother_age', '')),
        mother_education: @js(old('mother_education', '')),
        mother_occupation: @js(old('mother_occupation', '')),

        @for($s = 1; $s <= 5; $s++)
        sibling_{{ $s }}_name: @js(old("sibling_{$s}_name", '')),
        sibling_{{ $s }}_gender: @js(old("sibling_{$s}_gender", '')),
        sibling_{{ $s }}_age: @js(old("sibling_{$s}_age", '')),
        sibling_{{ $s }}_education: @js(old("sibling_{$s}_education", '')),
        sibling_{{ $s }}_occupation: @js(old("sibling_{$s}_occupation", '')),
        @endfor

        // Page 4: Formal Education History (26 Qs)
        @for($e = 1; $e <= 5; $e++)
        school_{{ $e }}_name: @js(old("school_{$e}_name", '')),
        school_{{ $e }}_city: @js(old("school_{$e}_city", '')),
        school_{{ $e }}_year_entry: @js(old("school_{$e}_year_entry", '')),
        school_{{ $e }}_year_graduation: @js(old("school_{$e}_year_graduation", '')),
        school_{{ $e }}_info: @js(old("school_{$e}_info", '')),
        @endfor
        failed_grade_reason: @js(old('failed_grade_reason', '')),

        // Page 5: Non-Formal Education History (9 Qs)
        @for($c = 1; $c <= 3; $c++)
        non_formal_{{ $c }}_type: @js(old("non_formal_{$c}_type", '')),
        non_formal_{{ $c }}_organizer: @js(old("non_formal_{$c}_organizer", '')),
        non_formal_{{ $c }}_duration: @js(old("non_formal_{$c}_duration", '')),
        @endfor

        // Page 6: Organizational Experience (9 Qs)
        @for($o = 1; $o <= 3; $o++)
        org_{{ $o }}_name: @js(old("org_{$o}_name", '')),
        org_{{ $o }}_position: @js(old("org_{$o}_position", '')),
        org_{{ $o }}_period: @js(old("org_{$o}_period", '')),
        @endfor

        // Page 7: Achievement (1 Q)
        achievements: @js(old('achievements', '')),

        // Page 8: Personal Description (9 Qs)
        traumatic_experience: @js(old('traumatic_experience', '')),
        serious_illness: @js(old('serious_illness', '')),
        psychological_consultation: @js(old('psychological_consultation', '')),
        strength_1: @js(old('strength_1', '')),
        strength_2: @js(old('strength_2', '')),
        strength_3: @js(old('strength_3', '')),
        weakness_1: @js(old('weakness_1', '')),
        weakness_2: @js(old('weakness_2', '')),
        weakness_3: @js(old('weakness_3', '')),

        // Page 9: Other Information (15 Qs)
        highest_score_subject: @js(old('highest_score_subject', '')),
        lowest_score_subject: @js(old('lowest_score_subject', '')),
        favorite_subject: @js(old('favorite_subject', '')),
        disliked_subject: @js(old('disliked_subject', '')),
        learning_style: @js(old('learning_style', '')),
        liked_activities: @js(old('liked_activities', '')),
        disliked_activities: @js(old('disliked_activities', '')),
        dream_job: @js(old('dream_job', '')),
        dream_job_done: @js(old('dream_job_done', '')),
        dream_job_future: @js(old('dream_job_future', '')),
        liked_field: @js(old('liked_field', '')),
        disliked_field: @js(old('disliked_field', '')),
        liked_unskilled_activity: @js(old('liked_unskilled_activity', '')),
        disliked_skilled_activity: @js(old('disliked_skilled_activity', '')),
        self_description_essay: @js(old('self_description_essay', '')),

        init() {
            @if(!session('error') && !$errors->any())
                this.restoreDraft();
            this.$nextTick(() => { this.syncDomToState(); });
            @else
                this.$nextTick(() => { this.refreshUserInputState(); });
            @endif
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden' && !this.formSubmitted && this.hasBeyondPageOneInput()) {
                    this.saveDraft(true);
                }
            });
            window.addEventListener('beforeunload', (e) => {
                if (!this.formSubmitted && this.hasBeyondPageOneInput()) {
                    this.saveDraft(true);
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        },

        saveDraft(silent = false) {
            if (this.formSubmitted) return;
            if (!this.hasBeyondPageOneInput()) {
                this.hasUserInput = false;
                this.hasRestoredDraft = false;
                this.draftSaved = false;
                try { localStorage.removeItem('ucpsc_draft_biography_en_v2'); } catch (e) {}
                return;
            }
            this.hasUserInput = true;
            const formEl = document.getElementById('biographyEnUCPSCForm');
            if (!formEl) return;
            this.syncDomToState();

            const draft = {};
            const formData = new FormData(formEl);
            for (const [key, value] of formData.entries()) {
                if (key === '_token' || key === 'website_url') continue;
                draft[key] = value;
            }
            draft['_saved_page'] = this.page;
            draft['_saved_at'] = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            draft['_has_user_input'] = true;

            try {
                localStorage.setItem('ucpsc_draft_biography_en_v2', JSON.stringify(draft));
                this.hasRestoredDraft = true;
                this.lastSavedTime = draft['_saved_at'];
                if (!silent) {
                    this.draftSaved = true;
                    clearTimeout(this.draftTimer);
                    this.draftTimer = setTimeout(() => { this.draftSaved = false; }, 3000);
                }
            } catch (err) {}
        },

        restoreDraft() {
            try {
                const raw = localStorage.getItem('ucpsc_draft_biography_en_v2');
                if (!raw) return;
                const draft = JSON.parse(raw);
                if (!draft || typeof draft !== 'object') return;
                const keys = Object.keys(draft).filter(k => !k.startsWith('_'));
                if (keys.length === 0) return;

                if (!this.hasBeyondPageOneInput(draft)) {
                    try { localStorage.removeItem('ucpsc_draft_biography_en_v2'); } catch (e) {}
                    return;
                }

                keys.forEach(key => {
                    if ((key in this && typeof this[key] !== 'function') && draft[key] !== undefined && draft[key] !== null) {
                        this[key] = String(draft[key]);
                    }
                });
                this.$nextTick(() => {
                    const formEl = document.getElementById('biographyEnUCPSCForm');
                    keys.forEach(key => {
                        if ((key in this && typeof this[key] !== 'function') && draft[key] !== undefined && draft[key] !== null) {
                            this[key] = String(draft[key]);
                        }
                        if (formEl) {
                            const field = formEl.elements[key];
                            if (field && !(field instanceof RadioNodeList) && field.type !== 'radio') {
                                field.value = draft[key];
                            }
                        }
                    });
                });
                if (draft._saved_page && draft._saved_page >= 1 && draft._saved_page <= this.totalPages) {
                    this.page = draft._saved_page;
                }
                this.hasUserInput = true;
                this.hasRestoredDraft = true;
                this.lastSavedTime = draft._saved_at || '';
            } catch (err) {}
        },


        hasBeyondPageOneInput(sourceObj = null) {
            const defaults = {};
            if (sourceObj && typeof sourceObj === 'object') {
                return Object.keys(sourceObj).some(k => {
                    if (k.startsWith('_') || k === 'consent_agree' || k === 'website_url') return false;
                    const v = String(sourceObj[k] ?? '').trim();
                    return v !== '' && defaults[k] !== v;
                });
            }
            const formEl = document.getElementById('biographyEnUCPSCForm');
            if (!formEl) return false;
            const formData = new FormData(formEl);
            for (const [k, value] of formData.entries()) {
                if (k === '_token' || k === 'website_url' || k === 'consent_agree') continue;
                const v = String(value ?? '').trim();
                if (v !== '' && defaults[k] !== v) return true;
            }
            for (const el of formEl.elements) {
                const k = el && el.name;
                if (!k || k === '_token' || k === 'website_url' || k === 'consent_agree') continue;
                if (k in this && typeof this[k] !== 'function') {
                    const v = String(this[k] ?? '').trim();
                    if (v !== '' && defaults[k] !== v) return true;
                }
            }
            return false;
        },

        refreshUserInputState() {
            this.hasUserInput = this.hasBeyondPageOneInput();
            if (!this.hasUserInput) {
                this.draftSaved = false;
                this.hasRestoredDraft = false;
                try { localStorage.removeItem('ucpsc_draft_biography_en_v2'); } catch (e) {}
            }
        },

        clearDraftOnSubmit() {
            this.formSubmitted = true;
            try { localStorage.removeItem('ucpsc_draft_biography_en_v2'); } catch (e) {}
        },

        syncDomToState() {
            const formEl = document.getElementById('biographyEnUCPSCForm');
            if (!formEl) return;
            const formData = new FormData(formEl);
            for (const [key, value] of formData.entries()) {
                if (key === '_token' || key === 'website_url') continue;
                if (key in this && typeof this[key] !== 'function') {
                    const domVal = String(value ?? '');
                    if (domVal !== '' && String(this[key] ?? '').trim() === '') {
                        this[key] = domVal;
                    }
                }
            }
        },

        validateCurrentPage() {
            this.syncDomToState();
            this.errors = {};

            if (this.page === 1) {
                if (!this.consent_agree || this.consent_agree !== 'Agree') {
                    this.errors['consent_agree'] = 'You must select \'Agree\' to proceed.';
                }
                if (!this.service_interest || !['Counseling', 'Psychotest'].includes(this.service_interest)) {
                    this.errors['service_interest'] = 'Please select the service you are registering for.';
                }
            } else if (this.page === 2) {
                if (!this.full_name.trim()) this.errors['full_name'] = 'This field is required';
                if (!this.gender) this.errors['gender'] = 'This field is required';
                if (!this.birth_place.trim()) this.errors['birth_place'] = 'Place of birth is required';
                if (!this.birth_date) this.errors['birth_date'] = 'Date of birth is required';
                if (!this.birth_order.trim()) this.errors['birth_order'] = 'This field is required';
                if (!this.current_address.trim()) this.errors['current_address'] = 'This field is required';
                if (!this.city_of_origin.trim()) this.errors['city_of_origin'] = 'This field is required';
                if (!this.phone.trim()) this.errors['phone'] = 'This field is required';
                if (!this.email.trim()) {
                    this.errors['email'] = 'Active email address is required';
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email.trim())) {
                    this.errors['email'] = 'Please enter a valid email address';
                }
                if (!this.religion.trim()) this.errors['religion'] = 'This field is required';
                if (!this.ethnicity.trim()) this.errors['ethnicity'] = 'This field is required';
                if (!this.last_education.trim()) this.errors['last_education'] = 'This field is required';
            } else if (this.page === 4) {
                if (!this.school_1_name.trim()) this.errors['school_1_name'] = 'This field is required';
                if (!this.school_1_city.trim()) this.errors['school_1_city'] = 'This field is required';
                if (!this.school_1_year_entry.trim()) this.errors['school_1_year_entry'] = 'This field is required';
                if (!this.school_1_year_graduation.trim()) this.errors['school_1_year_graduation'] = 'This field is required';
                if (!this.failed_grade_reason.trim()) this.errors['failed_grade_reason'] = 'This field is required (write \'No\' if never)';
            } else if (this.page === 8) {
                ['strength_1', 'strength_2', 'strength_3', 'weakness_1', 'weakness_2', 'weakness_3'].forEach(k => {
                    if (!String(this[k] || '').trim()) this.errors[k] = 'This field is required';
                });
            } else if (this.page === 9) {
                [
                    'highest_score_subject', 'lowest_score_subject', 'favorite_subject', 'disliked_subject',
                    'learning_style', 'liked_activities', 'disliked_activities',
                    'dream_job', 'dream_job_done', 'dream_job_future',
                    'liked_field', 'disliked_field',
                    'liked_unskilled_activity', 'disliked_skilled_activity', 'self_description_essay'
                ].forEach(k => {
                    if (!String(this[k] || '').trim()) this.errors[k] = 'This field is required';
                });
            }

            if (Object.keys(this.errors).length > 0) {
                let firstKey = Object.keys(this.errors)[0];
                let el = document.getElementById('card_' + firstKey);
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
            return true;
        },

        nextPage() {
            if (this.validateCurrentPage()) {
                this.page++;
                this.saveDraft();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        prevPage() {
            if (this.page > 1) {
                this.page--;
                this.saveDraft();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }
    }">
        <div class="max-w-3xl mx-auto space-y-4">

            @include('public.client-forms.partials.progress-bar', ['formTitle' => 'Biography Form', 'lang' => 'en'])
            @include('public.client-forms.partials.server-errors')

            <form action="{{ route('public.client-form.biography-en.store') }}"
                  method="POST"
                  id="biographyEnUCPSCForm"
                  novalidate
                  @input="refreshUserInputState()"
                  @input.debounce.300ms="saveDraft()"
                  @change="refreshUserInputState(); saveDraft()"
                  @submit="if(formSubmitted || !validateCurrentPage()){ $event.preventDefault(); } else { clearDraftOnSubmit(); }">
                @csrf
                <div class="hidden" aria-hidden="true">
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off" value="">
                </div>

                {{-- ============================================================== --}}
                {{-- PAGE 1 OF 9: HONESTY STATEMENT                                 --}}
                {{-- ============================================================== --}}
                <div x-show="page === 1" class="space-y-4">
                    @include('public.client-forms.partials.hero-card', [
                        'title' => 'Biography Form',
                        'description' => 'This Biography Form is used to provide complete information about yourself. All data you provide in this Biography Form will be kept confidential and will only be used for assessment purposes.',
                        'lang' => 'en',
                    ])

                    <div id="card_consent_agree" class="bg-white rounded-xl border shadow-xs p-6 space-y-4 transition"
                         :class="errors['consent_agree'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900 leading-snug">
                            All the information I have provided in this Biography Form is true and made in a good faith. <span class="text-rose-500">*</span>
                        </label>
                        <div class="space-y-2.5 pt-1">
                            <label class="p-3.5 rounded-lg border-2 transition cursor-pointer flex items-center gap-3 font-semibold text-sm"
                                   :class="consent_agree === 'Agree' ? 'border-2 border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD]'">
                                <input type="radio" name="consent_agree" value="Agree" x-model="consent_agree" @change="delete errors['consent_agree']" class="w-4 h-4 text-purple-deep focus:ring-purple-deep">
                                <span>Agree</span>
                            </label>
                            <label class="p-3.5 rounded-lg border-2 transition cursor-pointer flex items-center gap-3 font-semibold text-sm"
                                   :class="consent_agree === 'Disagree' ? 'border-rose-400 bg-rose-50/70 text-rose-700' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD]'">
                                <input type="radio" name="consent_agree" value="Disagree" x-model="consent_agree" @change="delete errors['consent_agree']" class="w-4 h-4 text-rose-600 focus:ring-rose-500">
                                <span>Disagree</span>
                            </label>
                        </div>
                        <template x-if="errors['consent_agree']">
                            <p class="text-xs text-rose-600 font-medium pt-1" x-text="errors['consent_agree']"></p>
                        </template>
                    </div>

                    <div id="card_service_interest" class="bg-white rounded-xl border shadow-xs p-6 space-y-4 transition"
                         :class="errors['service_interest'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900 leading-snug">
                            Which service are you registering for? <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <label class="p-3.5 rounded-lg border-2 transition cursor-pointer flex items-center gap-3 font-semibold text-sm"
                                   :class="service_interest === 'Counseling' ? 'border-2 border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD]'">
                                <input type="radio" name="service_interest" value="Counseling" x-model="service_interest" @change="delete errors['service_interest']" class="w-4 h-4 text-purple-deep focus:ring-purple-deep">
                                <span>Counseling</span>
                            </label>
                            <label class="p-3.5 rounded-lg border-2 transition cursor-pointer flex items-center gap-3 font-semibold text-sm"
                                   :class="service_interest === 'Psychotest' ? 'border-2 border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD]'">
                                <input type="radio" name="service_interest" value="Psychotest" x-model="service_interest" @change="delete errors['service_interest']" class="w-4 h-4 text-purple-deep focus:ring-purple-deep">
                                <span>Psychotest</span>
                            </label>
                        </div>
                        <template x-if="errors['service_interest']">
                            <p class="text-xs text-rose-600 font-medium pt-1" x-text="errors['service_interest']"></p>
                        </template>
                    </div>

                    <div class="flex items-center justify-end pt-3">
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Next</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- PAGE 2 OF 9: PERSONAL INFORMATION                              --}}
                {{-- ============================================================== --}}
                <div x-show="page === 2" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Personal Information</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Please complete your personal details below.</p>
    </div>
</div>

                    <div id="card_full_name" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['full_name'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Full Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="full_name" x-model="full_name" @input="delete errors['full_name']" placeholder="Your full legal name" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['full_name']"><p class="text-xs text-rose-600 font-medium" x-text="errors['full_name']"></p></template>
                    </div>

                    <div id="card_gender" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['gender'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Gender <span class="text-rose-500">*</span></label>
                        <select name="gender" x-model="gender" @change="delete errors['gender']" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Select Gender --</option>
                            @foreach(config('form_options.en.gender') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['gender']"><p class="text-xs text-rose-600 font-medium" x-text="errors['gender']"></p></template>
                    </div>

                    <div id="card_birth_place" class="bg-white rounded-xl border shadow-xs p-5 space-y-3 transition" :class="errors['birth_place'] || errors['birth_date'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Place and Date of Birth <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <span class="text-xs text-slate-500 block mb-1">Place / City of Birth:</span>
                                <input type="text" name="birth_place" x-model="birth_place" @input="delete errors['birth_place']" placeholder="e.g. Surabaya" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                                <template x-if="errors['birth_place']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['birth_place']"></p></template>
                            </div>
                            <div id="card_birth_date">
                                <span class="text-xs text-slate-500 block mb-1">Date of Birth:</span>
                                <input type="date" name="birth_date" x-model="birth_date" @change="delete errors['birth_date']" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                                <template x-if="errors['birth_date']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['birth_date']"></p></template>
                            </div>
                        </div>
                    </div>

                    <div id="card_birth_order" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['birth_order'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Order of Birth <span class="text-rose-500">*</span></label>
                        <p class="text-xs text-slate-500">_____ out of _____ children</p>
                        <input type="text" name="birth_order" x-model="birth_order" @input="delete errors['birth_order']" placeholder="e.g. 1st out of 2 children" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['birth_order']"><p class="text-xs text-rose-600 font-medium" x-text="errors['birth_order']"></p></template>
                    </div>

                    <div id="card_current_address" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['current_address'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Address <span class="text-rose-500">*</span></label>
                        <textarea name="current_address" rows="2" x-model="current_address" @input="delete errors['current_address']" placeholder="Full current residential address" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['current_address']"><p class="text-xs text-rose-600 font-medium" x-text="errors['current_address']"></p></template>
                    </div>

                    <div id="card_city_of_origin" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['city_of_origin'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">City of Origin <span class="text-rose-500">*</span></label>
                        <input type="text" name="city_of_origin" x-model="city_of_origin" @input="delete errors['city_of_origin']" placeholder="e.g. Surabaya / Jakarta" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['city_of_origin']"><p class="text-xs text-rose-600 font-medium" x-text="errors['city_of_origin']"></p></template>
                    </div>

                    <div id="card_phone" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['phone'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Mobile Number <span class="text-rose-500">*</span></label>
                        <x-ui.phone-input name="phone" x-model="phone" @phone-input="delete errors['phone']" variant="public" lang="en" placeholder="81234567890" />
                        <template x-if="errors['phone']"><p class="text-xs text-rose-600 font-medium" x-text="errors['phone']"></p></template>
                    </div>

                    <div id="card_email" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['email'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Active Email Address <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" x-model="email" @input="delete errors['email']" placeholder="name@email.com" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['email']"><p class="text-xs text-rose-600 font-medium" x-text="errors['email']"></p></template>
                    </div>

                    <div id="card_religion" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['religion'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Religion/Belief <span class="text-rose-500">*</span></label>
                        <select name="religion" x-model="religion" @change="delete errors['religion']" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Select Religion / Belief --</option>
                            @foreach(config('form_options.en.religion') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['religion']"><p class="text-xs text-rose-600 font-medium" x-text="errors['religion']"></p></template>
                    </div>

                    <div id="card_ethnicity" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['ethnicity'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Ethnicity <span class="text-rose-500">*</span></label>
                        <input type="text" name="ethnicity" x-model="ethnicity" @input="delete errors['ethnicity']" placeholder="e.g. Javanese, Chinese-Indonesian, Batak..." class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['ethnicity']"><p class="text-xs text-rose-600 font-medium" x-text="errors['ethnicity']"></p></template>
                    </div>

                    <div id="card_last_education" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['last_education'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Highest Level of Education <span class="text-rose-500">*</span></label>
                        <select name="last_education" x-model="last_education" @change="delete errors['last_education']" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Select Highest Level of Education --</option>
                            @foreach(config('form_options.en.education') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['last_education']"><p class="text-xs text-rose-600 font-medium" x-text="errors['last_education']"></p></template>
                    </div>

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Back</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Next</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- PAGE 3 OF 9: FAMILY INFORMATION (35 GFORM QS)                  --}}
                {{-- ============================================================== --}}
                <div x-show="page === 3" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Family Information</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Information about your parents and siblings (1–5).</p>
    </div>
</div>

                    {{-- Father --}}
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-4">
                        <h3 class="font-bold text-purple-deep text-base border-b border-purple-100 pb-2">Father's Information</h3>
                        <div class="grid sm:grid-cols-2 gap-3.5">
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Father's Full Name</label><input type="text" name="father_name" x-model="father_name" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Father's Gender</label>
                                <select name="father_gender" x-model="father_gender" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Select --</option>
                                    @foreach(config('form_options.en.gender') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Father's Age</label><input type="text" name="father_age" x-model="father_age" placeholder="e.g. 52" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Highest Level of Father's Education</label>
                                <select name="father_education" x-model="father_education" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Select Education --</option>
                                    @foreach(config('form_options.en.education') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-700 mb-1">Father's Occupation</label><input type="text" name="father_occupation" x-model="father_occupation" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                        </div>
                    </div>

                    {{-- Mother --}}
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-4">
                        <h3 class="font-bold text-purple-deep text-base border-b border-purple-100 pb-2">Mother's Information</h3>
                        <div class="grid sm:grid-cols-2 gap-3.5">
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Mother's Full Name</label><input type="text" name="mother_name" x-model="mother_name" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Mother's Gender</label>
                                <select name="mother_gender" x-model="mother_gender" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Select --</option>
                                    @foreach(config('form_options.en.gender') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Mother's Age</label><input type="text" name="mother_age" x-model="mother_age" placeholder="e.g. 49" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Highest Level of Mother's Education</label>
                                <select name="mother_education" x-model="mother_education" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Select Education --</option>
                                    @foreach(config('form_options.en.education') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-700 mb-1">Mother's Occupation</label><input type="text" name="mother_occupation" x-model="mother_occupation" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                        </div>
                    </div>

                    {{-- Siblings 1 to 5 --}}
                    @for($s = 1; $s <= 5; $s++)
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Sibling {{ $s }} <span class="text-xs text-slate-400 font-normal">(Optional)</span></h4>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Full Name of Sibling {{ $s }}</label><input type="text" name="sibling_{{ $s }}_name" x-model="sibling_{{ $s }}_name" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Gender of Sibling {{ $s }}</label>
                                <select name="sibling_{{ $s }}_gender" x-model="sibling_{{ $s }}_gender" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Select --</option>
                                    @foreach(config('form_options.en.gender') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Age of Sibling {{ $s }}</label><input type="text" name="sibling_{{ $s }}_age" x-model="sibling_{{ $s }}_age" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Highest Level of Sibling's Education {{ $s }}</label>
                                <select name="sibling_{{ $s }}_education" x-model="sibling_{{ $s }}_education" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Select Education --</option>
                                    @foreach(config('form_options.en.education') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-700 mb-1">Occupation of Sibling {{ $s }}</label><input type="text" name="sibling_{{ $s }}_occupation" x-model="sibling_{{ $s }}_occupation" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                        </div>
                    </div>
                    @endfor

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Back</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Next</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- PAGE 4 OF 9: FORMAL EDUCATION HISTORY (26 GFORM QS)            --}}
                {{-- ============================================================== --}}
                <div x-show="page === 4" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Formal Education History</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">List your formal educational background starting with the most recent.</p>
    </div>
</div>

                    @for($e = 1; $e <= 5; $e++)
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">School {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@else<span class="text-xs text-slate-400 font-normal">(Optional)</span>@endif</h4>
                        <div class="space-y-3">
                            <div id="card_school_{{ $e }}_name">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Name of School {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@endif</label>
                                <input type="text" name="school_{{ $e }}_name" x-model="school_{{ $e }}_name" @input="delete errors['school_{{ $e }}_name']" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm">
                                <template x-if="errors['school_{{ $e }}_name']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['school_{{ $e }}_name']"></p></template>
                            </div>
                            <div id="card_school_{{ $e }}_city">
                                <label class="block text-xs font-bold text-slate-700 mb-1">City of School {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@endif</label>
                                <input type="text" name="school_{{ $e }}_city" x-model="school_{{ $e }}_city" @input="delete errors['school_{{ $e }}_city']" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm">
                                <template x-if="errors['school_{{ $e }}_city']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['school_{{ $e }}_city']"></p></template>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div id="card_school_{{ $e }}_year_entry">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Year of Entry {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@endif</label>
                                    <input type="text" name="school_{{ $e }}_year_entry" x-model="school_{{ $e }}_year_entry" @input="delete errors['school_{{ $e }}_year_entry']" placeholder="e.g. 2021" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm">
                                    <template x-if="errors['school_{{ $e }}_year_entry']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['school_{{ $e }}_year_entry']"></p></template>
                                </div>
                                <div id="card_school_{{ $e }}_year_graduation">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Year of Graduation {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@endif</label>
                                    <input type="text" name="school_{{ $e }}_year_graduation" x-model="school_{{ $e }}_year_graduation" @input="delete errors['school_{{ $e }}_year_graduation']" placeholder="e.g. 2024 / Present" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm">
                                    <template x-if="errors['school_{{ $e }}_year_graduation']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['school_{{ $e }}_year_graduation']"></p></template>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-0.5">Additional Information {{ $e }}</label>
                                <p class="text-[11px] text-slate-500 mb-1">List your major if applicable.</p>
                                <textarea name="school_{{ $e }}_info" rows="2" x-model="school_{{ $e }}_info" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                        </div>
                    </div>
                    @endfor

                    <div id="card_failed_grade_reason" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['failed_grade_reason'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Have you ever failed a grade? If yes, specify when and the reason for it. <span class="text-rose-500">*</span></label>
                        <textarea name="failed_grade_reason" rows="2" x-model="failed_grade_reason" @input="delete errors['failed_grade_reason']" placeholder="Write 'Never' if not applicable" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['failed_grade_reason']"><p class="text-xs text-rose-600 font-medium" x-text="errors['failed_grade_reason']"></p></template>
                    </div>

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Back</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Next</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- PAGE 5 OF 9: NON-FORMAL EDUCATION HISTORY (9 GFORM QS)         --}}
                {{-- ============================================================== --}}
                <div x-show="page === 5" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Non-Formal Education History</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">List your non-formal educational background starting with the most recent.</p>
    </div>
</div>

                    @for($c = 1; $c <= 3; $c++)
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Course {{ $c }} <span class="text-xs text-slate-400 font-normal">(Optional)</span></h4>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Type of Course {{ $c }}</label>
                                <textarea name="non_formal_{{ $c }}_type" rows="2" x-model="non_formal_{{ $c }}_type" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Course Location {{ $c }}</label>
                                <textarea name="non_formal_{{ $c }}_organizer" rows="2" x-model="non_formal_{{ $c }}_organizer" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Duration of Course {{ $c }}</label>
                                <textarea name="non_formal_{{ $c }}_duration" rows="2" x-model="non_formal_{{ $c }}_duration" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                        </div>
                    </div>
                    @endfor

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Back</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Next</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- PAGE 6 OF 9: ORGANIZATIONAL EXPERIENCE (9 GFORM QS)            --}}
                {{-- ============================================================== --}}
                <div x-show="page === 6" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Organizational Experience</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Write in reverse chronological order.</p>
    </div>
</div>

                    @for($o = 1; $o <= 3; $o++)
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Organization {{ $o }} <span class="text-xs text-slate-400 font-normal">(Optional)</span></h4>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Name of Organization {{ $o }}</label>
                                <textarea name="org_{{ $o }}_name" rows="2" x-model="org_{{ $o }}_name" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Position/Title in the Organization {{ $o }}</label>
                                <textarea name="org_{{ $o }}_position" rows="2" x-model="org_{{ $o }}_position" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Duration of Membership in the Organization {{ $o }}</label>
                                <textarea name="org_{{ $o }}_period" rows="2" x-model="org_{{ $o }}_period" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                        </div>
                    </div>
                    @endfor

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Back</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Next</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- PAGE 7 OF 9: ACHIEVEMENT (1 GFORM Q)                           --}}
                {{-- ============================================================== --}}
                <div x-show="page === 7" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Achievement</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Academic or non-academic accomplishments you have attained.</p>
    </div>
</div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-2">
                        <label class="block text-sm font-bold text-slate-900">If you have achieved any accomplishments, please list any achievements you have attained. These achievements can be academic or non-academic. <span class="text-xs font-normal text-slate-400">(Optional)</span></label>
                        <textarea name="achievements" rows="4" x-model="achievements" placeholder="List your achievements here (leave blank if none)..." class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                    </div>

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Back</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Next</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- PAGE 8 OF 9: PERSONAL DESCRIPTION (9 GFORM QS)                 --}}
                {{-- ============================================================== --}}
                <div x-show="page === 8" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Personal Description</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Life/medical history and personal strengths &amp; weaknesses.</p>
    </div>
</div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-2">
                        <label class="block text-sm font-bold text-slate-900">Please write about any life history that has caused trauma (if any).</label>
                        <textarea name="traumatic_experience" rows="2" x-model="traumatic_experience" placeholder="Optional — leave blank if none" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] text-sm bg-[#FAF9FD]/40 focus:bg-white outline-none"></textarea>
                    </div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-2">
                        <label class="block text-sm font-bold text-slate-900">Please write about any medical history that required hospitalization (if any).</label>
                        <textarea name="serious_illness" rows="2" x-model="serious_illness" placeholder="Optional — leave blank if none" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] text-sm bg-[#FAF9FD]/40 focus:bg-white outline-none"></textarea>
                    </div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-2">
                        <label class="block text-sm font-bold text-slate-900">Have you ever seen a psychologist for a consultation before? If yes, write down the type and purpose of the consultation.</label>
                        <textarea name="psychological_consultation" rows="2" x-model="psychological_consultation" placeholder="Optional — leave blank if never" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] text-sm bg-[#FAF9FD]/40 focus:bg-white outline-none"></textarea>
                    </div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Personal Strengths (3 Required) <span class="text-rose-500">*</span></h4>
                        <div class="space-y-3">
                            @for($i = 1; $i <= 3; $i++)
                            <div id="card_strength_{{ $i }}">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Personal Strength {{ $i }} <span class="text-rose-500">*</span></label>
                                <textarea rows="2" name="strength_{{ $i }}" x-model="strength_{{ $i }}" @input="delete errors['strength_{{ $i }}']" placeholder="Strength {{ $i }}" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></textarea>
                                <template x-if="errors['strength_{{ $i }}']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['strength_{{ $i }}']"></p></template>
                            </div>
                            @endfor
                        </div>
                    </div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Personal Weaknesses (3 Required) <span class="text-rose-500">*</span></h4>
                        <div class="space-y-3">
                            @for($i = 1; $i <= 3; $i++)
                            <div id="card_weakness_{{ $i }}">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Personal Weakness {{ $i }} <span class="text-rose-500">*</span></label>
                                <textarea rows="2" name="weakness_{{ $i }}" x-model="weakness_{{ $i }}" @input="delete errors['weakness_{{ $i }}']" placeholder="Weakness {{ $i }}" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></textarea>
                                <template x-if="errors['weakness_{{ $i }}']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['weakness_{{ $i }}']"></p></template>
                            </div>
                            @endfor
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Back</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Next</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- PAGE 9 OF 9: OTHER INFORMATION (15 GFORM QS)                   --}}
                {{-- ============================================================== --}}
                <div x-show="page === 9" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Other Information</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Academic interests, learning style, career aspirations, and self-description.</p>
    </div>
</div>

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
                            ['name' => 'liked_unskilled_activity', 'label' => 'Activities that You Like but aren\'t Skilled at', 'type' => 'textarea', 'ph' => 'e.g. Playing musical instruments'],
                            ['name' => 'disliked_skilled_activity', 'label' => 'Activities that You Dislike but Quite Skilled at', 'type' => 'textarea', 'ph' => 'e.g. Data entry / bookkeeping'],
                            ['name' => 'self_description_essay', 'label' => 'Describe yourself freely in 1-2 paragraphs.', 'type' => 'textarea', 'ph' => 'Write a brief description of yourself in 1-2 paragraphs...'],
                        ];
                    @endphp

                    @foreach($enOtherQuestions as $q)
                    <div id="card_{{ $q['name'] }}" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition"
                         :class="errors['{{ $q['name'] }}'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">{{ $q['label'] }} <span class="text-rose-500">*</span></label>
                        @if(!empty($q['desc']))
                            <p class="text-xs text-slate-500">{{ $q['desc'] }}</p>
                        @endif
                        @if($q['type'] === 'textarea')
                            <textarea name="{{ $q['name'] }}" rows="{{ $q['name'] === 'self_description_essay' ? 4 : 2 }}" x-model="{{ $q['name'] }}" @input="delete errors['{{ $q['name'] }}']" placeholder="{{ $q['ph'] }}" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        @else
                            <input type="text" name="{{ $q['name'] }}" x-model="{{ $q['name'] }}" @input="delete errors['{{ $q['name'] }}']" placeholder="{{ $q['ph'] }}" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        @endif
                        <template x-if="errors['{{ $q['name'] }}']"><p class="text-xs text-rose-600 font-medium" x-text="errors['{{ $q['name'] }}']"></p></template>
                    </div>
                    @endforeach

                    <div class="flex items-center justify-between pt-4">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Back</button>
                        <button type="submit" :disabled="formSubmitted" :class="formSubmitted ? 'opacity-65 cursor-not-allowed' : 'cursor-pointer'" class="px-7 py-3 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-sm shadow-xs transition flex items-center gap-2">
                            <span x-text="formSubmitted ? 'Submitting...' : 'Submit Biography Form'">Submit Biography Form</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 2 11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        </button>
                    </div>
                </div>
            </form>

            <footer class="pt-6 text-center text-xs text-slate-400">
                Official Registration Form — Universitas Ciputra Psychological Service Center (UC PSC).<br>
                &copy; {{ date('Y') }} Universitas Ciputra Surabaya. All Rights Reserved.
            </footer>
        </div>
    </main>
</body>
</html>
