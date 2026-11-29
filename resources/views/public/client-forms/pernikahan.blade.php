<!DOCTYPE html>
<html lang="id" class="h-full bg-[#ECEFF4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Formulir Riwayat Hidup Konseling - Pernikahan — UC PSC</title>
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
        html { 
            font-size: 100% !important;
        }
        body { 
            font-family: 'Plus Jakarta Sans', 'Montserrat', sans-serif; 
            background-color: #ECEFF4;
            font-size: 16px;
        }
        [x-cloak] { display: none !important; }

        /* Typography Sizing for Online Form */
        label.block.font-bold,
        label.font-bold {
            font-size: 0.9375rem !important;
            line-height: 1.4 !important;
        }
        @media (min-width: 640px) {
            label.block.font-bold,
            label.font-bold {
                font-size: 1rem !important;
            }
        }

        p.text-xs.text-slate-500,
        span.text-xs.text-slate-500,
        .text-xs.text-slate-500,
        p.text-slate-500 {
            font-size: 0.8125rem !important;
            line-height: 1.45 !important;
        }

        input[type="text"],
        input[type="date"],
        input[type="tel"],
        input[type="email"],
        input[type="number"],
        textarea,
        select {
            font-size: 0.9rem !important;
            line-height: 1.45 !important;
        }

        label.cursor-pointer,
        label.cursor-pointer span,
        label.cursor-pointer div {
            font-size: 0.875rem !important;
        }

        button[type="submit"],
        button[type="button"] {
            font-size: 0.875rem !important;
        }

        p.text-rose-600 {
            font-size: 0.775rem !important;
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
        <div class="absolute top-96 -left-20 w-80 h-80 bg-red-100/20 rounded-full blur-3xl"></div>
    </div>

    {{-- Main Container (Flow Pengisian Runtut Ala GForm dengan Tema Desain UC PSC) --}}
    <main class="flex-1 py-6 sm:py-8 px-4" x-data="{
        page: 1,
        totalPages: 7,
        errors: {},

        // Safety Draft & Informed Consent State
        draftSaved: false,
        hasRestoredDraft: false,
        hasUserInput: false,
        formSubmitted: false,
        draftTimer: null,
        lastSavedTime: '',
        consentScrolledToBottom: @js(old('consent_agree') === 'Setuju'),

        // Form Fields
        consent_agree: '{{ old('consent_agree', '') }}',
        
        // Halaman 2: Data Diri Anda
        nama_lengkap: '{{ old('nama_lengkap', '') }}',
        jenis_kelamin: '{{ old('jenis_kelamin', '') }}',
        tempat_lahir: '{{ old('tempat_lahir', '') }}',
        tanggal_lahir: '{{ old('tanggal_lahir', '') }}',
        urutan_kelahiran: '{{ old('urutan_kelahiran', '') }}',
        alamat: '{{ old('alamat', '') }}',
        phone: '{{ old('phone', '') }}',
        email: '{{ old('email', '') }}',
        agama: '{{ old('agama', '') }}',
        suku_bangsa: '{{ old('suku_bangsa', '') }}',
        pendidikan_terakhir: '{{ old('pendidikan_terakhir', '') }}',
        pekerjaan: '{{ old('pekerjaan', '') }}',
        pernikahan_ke: '{{ old('pernikahan_ke', '') }}',
        jumlah_anak: '{{ old('jumlah_anak', '') }}',
        alasan_konseling: '{{ old('alasan_konseling', '') }}',

        // Halaman 3: Data Pasangan
        nama_pasangan: '{{ old('nama_pasangan', '') }}',
        jenis_kelamin_pasangan: '{{ old('jenis_kelamin_pasangan', '') }}',
        tempat_lahir_pasangan: '{{ old('tempat_lahir_pasangan', '') }}',
        tanggal_lahir_pasangan: '{{ old('tanggal_lahir_pasangan', '') }}',
        urutan_kelahiran_pasangan: '{{ old('urutan_kelahiran_pasangan', '') }}',
        alamat_pasangan: '{{ old('alamat_pasangan', '') }}',
        phone_pasangan: '{{ old('phone_pasangan', '') }}',
        email_pasangan: '{{ old('email_pasangan', '') }}',
        agama_pasangan: '{{ old('agama_pasangan', '') }}',
        suku_bangsa_pasangan: '{{ old('suku_bangsa_pasangan', '') }}',
        pendidikan_terakhir_pasangan: '{{ old('pendidikan_terakhir_pasangan', '') }}',
        pekerjaan_pasangan: '{{ old('pekerjaan_pasangan', '') }}',
        pernikahan_pasangan_ke: '{{ old('pernikahan_pasangan_ke', '') }}',
        jumlah_anak_pasangan: '{{ old('jumlah_anak_pasangan', '') }}',

        // Halaman 4: Data Pernikahan
        tempat_tanggal_pernikahan: '{{ old('tempat_tanggal_pernikahan', '') }}',
        lama_pernikahan: '{{ old('lama_pernikahan', '') }}',
        lama_berkenalan: '{{ old('lama_berkenalan', '') }}',
        lama_berpacaran: '{{ old('lama_berpacaran', '') }}',

        // Halaman 5: Data Kondisi Pernikahan
        keluhan_utama: '{{ old('keluhan_utama', '') }}',
        kemungkinan_perbaikan: '{{ old('kemungkinan_perbaikan', '') }}',
        hal_ingin_ditingkatkan: '{{ old('hal_ingin_ditingkatkan', '') }}',
        kelebihan_peran: '{{ old('kelebihan_peran', '') }}',
        kekurangan_peran: '{{ old('kekurangan_peran', '') }}',
        riwayat_trauma: '{{ old('riwayat_trauma', '') }}',
        riwayat_kesehatan: '{{ old('riwayat_kesehatan', '') }}',

        // Halaman 6: Data Anak 1-3 (Opsional — 1-to-1 GForm Asli)
        @for($c = 1; $c <= 3; $c++)
        anak_{{ $c }}_jenis_kelamin: @js(old("anak_{$c}_jenis_kelamin", '')),
        anak_{{ $c }}_usia: @js(old("anak_{$c}_usia", '')),
        anak_{{ $c }}_alamat: @js(old("anak_{$c}_alamat", '')),
        anak_{{ $c }}_pendidikan: @js(old("anak_{$c}_pendidikan", '')),
        @endfor

        // Halaman 7: Lain-Lain
        pernah_konseling: @js(old('pernah_konseling', '')),
        nama_konselor: @js(old('nama_konselor', '')),
        kontak_darurat: @js(old('kontak_darurat', '')),
        sumber_info: @js(is_array(old('sumber_info')) ? old('sumber_info') : (old('sumber_info') ? [old('sumber_info')] : [])),
        sumber_info_lainnya: @js(old('sumber_info_lainnya', '')),
        preferensi_konseling: @js(old('preferensi_konseling', '')),

        init() {
            @if(!session('error') && !$errors->any())
                this.restoreDraft();
            this.$nextTick(() => { this.syncDomToState(); });
            @else
                this.$nextTick(() => { this.refreshUserInputState(); });
            @endif
            this.checkConsentOverflow();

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

        handleConsentScroll(el) {
            if (!el) return;
            if (el.scrollTop + el.clientHeight >= el.scrollHeight - 16) {
                this.consentScrolledToBottom = true;
                if (this.errors['consent_agree'] && this.errors['consent_agree'].includes('scroll')) {
                    delete this.errors['consent_agree'];
                }
            }
        },

        checkConsentOverflow() {
            this.$nextTick(() => {
                const el = this.$refs.consentBox;
                if (el && el.scrollHeight > 0 && el.scrollHeight <= el.clientHeight + 8) {
                    this.consentScrolledToBottom = true;
                }
            });
        },

        saveDraft(silent = false) {
            if (this.formSubmitted) return;
            if (!this.hasBeyondPageOneInput()) {
                this.hasUserInput = false;
                this.hasRestoredDraft = false;
                this.draftSaved = false;
                try { localStorage.removeItem('ucpsc_draft_pernikahan'); } catch (e) {}
                return;
            }
            this.hasUserInput = true;
            const formEl = document.getElementById('pernikahanUCPSCForm');
            if (!formEl) return;
            this.syncDomToState();

            const draft = {};
            const formData = new FormData(formEl);
            for (const [key, value] of formData.entries()) {
                if (key === '_token' || key === 'website_url' || key === 'sumber_info[]') continue;
                draft[key] = value;
            }

            const fieldKeys = [
                'consent_agree', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
                'urutan_kelahiran', 'alamat', 'phone', 'email', 'agama', 'suku_bangsa',
                'pendidikan_terakhir', 'pekerjaan', 'pernikahan_ke', 'jumlah_anak', 'alasan_konseling',
                'nama_pasangan', 'jenis_kelamin_pasangan', 'tempat_lahir_pasangan', 'tanggal_lahir_pasangan',
                'urutan_kelahiran_pasangan', 'alamat_pasangan', 'phone_pasangan', 'email_pasangan',
                'agama_pasangan', 'suku_bangsa_pasangan', 'pendidikan_terakhir_pasangan',
                'pekerjaan_pasangan', 'pernikahan_pasangan_ke', 'jumlah_anak_pasangan',
                'tempat_tanggal_pernikahan', 'lama_pernikahan', 'lama_berkenalan', 'lama_berpacaran',
                'keluhan_utama', 'kemungkinan_perbaikan', 'hal_ingin_ditingkatkan', 'kelebihan_peran',
                'kekurangan_peran', 'riwayat_trauma', 'riwayat_kesehatan',
                'anak_1_jenis_kelamin', 'anak_1_usia', 'anak_1_alamat', 'anak_1_pendidikan',
                'anak_2_jenis_kelamin', 'anak_2_usia', 'anak_2_alamat', 'anak_2_pendidikan',
                'anak_3_jenis_kelamin', 'anak_3_usia', 'anak_3_alamat', 'anak_3_pendidikan',
                'pernah_konseling',
                'nama_konselor', 'kontak_darurat', 'sumber_info', 'sumber_info_lainnya', 'preferensi_konseling'
            ];

            fieldKeys.forEach(k => {
                if (Array.isArray(this[k])) {
                    if (this[k].length > 0) draft[k] = [...this[k]];
                } else if (this[k] !== undefined && this[k] !== null && this[k] !== '') {
                    draft[k] = this[k];
                }
            });

            draft['_saved_page'] = this.page;
            draft['_saved_at'] = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            draft['_has_user_input'] = true;
            draft['_consent_read'] = this.consentScrolledToBottom;

            try {
                localStorage.setItem('ucpsc_draft_pernikahan', JSON.stringify(draft));
                this.hasRestoredDraft = true;
                this.lastSavedTime = draft['_saved_at'];
                if (!silent) {
                    this.draftSaved = true;
                    clearTimeout(this.draftTimer);
                    this.draftTimer = setTimeout(() => {
                        this.draftSaved = false;
                    }, 3000);
                }
            } catch (err) {
                console.warn('Gagal menyimpan draf:', err);
            }
        },

        restoreDraft() {
            try {
                const raw = localStorage.getItem('ucpsc_draft_pernikahan');
                if (!raw) return;
                const draft = JSON.parse(raw);
                if (!draft || typeof draft !== 'object') return;

                const keys = Object.keys(draft).filter(k => !k.startsWith('_'));
                if (keys.length === 0) return;

                if (!this.hasBeyondPageOneInput(draft)) {
                    try { localStorage.removeItem('ucpsc_draft_pernikahan'); } catch (e) {}
                    return;
                }

                keys.forEach(key => {
                    if ((key in this && typeof this[key] !== 'function')) {
                        if (draft[key] !== undefined && draft[key] !== null) {
                            if (key === 'sumber_info') {
                                this[key] = Array.isArray(draft[key]) ? [...draft[key]] : (String(draft[key]).trim() ? [String(draft[key]).trim()] : []);
                            } else {
                                this[key] = String(draft[key]);
                            }
                        }
                    }
                });

                this.$nextTick(() => {
                    const formEl = document.getElementById('pernikahanUCPSCForm');
                    keys.forEach(key => {
                        if ((key in this && typeof this[key] !== 'function') && draft[key] !== undefined && draft[key] !== null) {
                            if (key === 'sumber_info') {
                                this[key] = Array.isArray(draft[key]) ? [...draft[key]] : (String(draft[key]).trim() ? [String(draft[key]).trim()] : []);
                            } else {
                                this[key] = String(draft[key]);
                            }
                        }
                        if (formEl && key !== 'sumber_info') {
                            const field = formEl.elements[key];
                            if (field && !(field instanceof RadioNodeList) && field.type !== 'radio' && field.type !== 'checkbox') {
                                field.value = draft[key];
                            }
                        }
                    });
                });

                if (draft._consent_read === true || draft.consent_agree === 'Setuju') {
                    this.consentScrolledToBottom = true;
                }

                if (draft._saved_page && draft._saved_page >= 1 && draft._saved_page <= this.totalPages) {
                    this.page = draft._saved_page;
                }

                this.hasUserInput = true;
                this.hasRestoredDraft = true;
                this.lastSavedTime = draft._saved_at || '';
            } catch (err) {
                console.warn('Gagal memulihkan draf:', err);
            }
        },


        hasBeyondPageOneInput(sourceObj = null) {
            const defaults = {};
            if (sourceObj && typeof sourceObj === 'object') {
                return Object.keys(sourceObj).some(k => {
                    if (k.startsWith('_') || k === 'consent_agree' || k === 'website_url') return false;
                    if (Array.isArray(sourceObj[k])) return sourceObj[k].length > 0;
                    const v = String(sourceObj[k] ?? '').trim();
                    return v !== '' && defaults[k] !== v;
                });
            }
            if (Array.isArray(this.sumber_info) && this.sumber_info.length > 0) return true;
            const formEl = document.getElementById('pernikahanUCPSCForm');
            if (!formEl) return false;
            const formData = new FormData(formEl);
            for (const [k, value] of formData.entries()) {
                if (k === '_token' || k === 'website_url' || k === 'consent_agree') continue;
                const v = String(value ?? '').trim();
                if (v !== '' && defaults[k] !== v) return true;
            }
            for (const el of formEl.elements) {
                const k = el && el.name;
                if (!k || k === '_token' || k === 'website_url' || k === 'consent_agree' || k.endsWith('[]')) continue;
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
                try { localStorage.removeItem('ucpsc_draft_pernikahan'); } catch (e) {}
            }
        },

        clearDraftOnSubmit() {
            this.formSubmitted = true;
            try {
                localStorage.removeItem('ucpsc_draft_pernikahan');
            } catch (e) {}
        },

        syncDomToState() {
            const formEl = document.getElementById('pernikahanUCPSCForm');
            if (!formEl) return;
            const formData = new FormData(formEl);
            for (const [key, value] of formData.entries()) {
                if (key === '_token' || key === 'website_url' || key.endsWith('[]')) continue;
                if (key in this && typeof this[key] !== 'function' && !Array.isArray(this[key])) {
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
                if (!this.consentScrolledToBottom) {
                    this.errors['consent_agree'] = 'Silakan baca dan scroll teks INFORMED CONSENT di atas hingga bagian paling bawah terlebih dahulu sebelum memilih Setuju.';
                } else if (!this.consent_agree) {
                    this.errors['consent_agree'] = 'Anda wajib menyetujui Lembar Persetujuan untuk melanjutkan.';
                } else if (this.consent_agree === 'Tidak Setuju') {
                    this.errors['consent_agree'] = 'Anda harus menyetujui Lembar Persetujuan untuk dapat menggunakan layanan konseling.';
                }
            } else if (this.page === 2) {
                if (!this.nama_lengkap.trim()) this.errors['nama_lengkap'] = 'Pertanyaan ini wajib diisi';
                if (!this.jenis_kelamin) this.errors['jenis_kelamin'] = 'Pertanyaan ini wajib diisi';
                if (!this.tempat_lahir.trim()) this.errors['tempat_lahir'] = 'Pertanyaan ini wajib diisi';
                if (!this.tanggal_lahir) this.errors['tanggal_lahir'] = 'Pertanyaan ini wajib diisi';
                if (!this.urutan_kelahiran.trim()) this.errors['urutan_kelahiran'] = 'Pertanyaan ini wajib diisi';
                if (!this.alamat.trim()) this.errors['alamat'] = 'Pertanyaan ini wajib diisi';
                if (!this.phone.trim()) this.errors['phone'] = 'Pertanyaan ini wajib diisi';
                if (!this.email.trim()) {
                    this.errors['email'] = 'Alamat email aktif wajib diisi';
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email.trim())) {
                    this.errors['email'] = 'Format alamat email tidak valid';
                }
                if (!this.agama.trim()) this.errors['agama'] = 'Pertanyaan ini wajib diisi';
                if (!this.suku_bangsa.trim()) this.errors['suku_bangsa'] = 'Pertanyaan ini wajib diisi';
                if (!this.pendidikan_terakhir.trim()) this.errors['pendidikan_terakhir'] = 'Pertanyaan ini wajib diisi';
                if (!this.pekerjaan.trim()) this.errors['pekerjaan'] = 'Pertanyaan ini wajib diisi';
                if (!this.pernikahan_ke.trim()) this.errors['pernikahan_ke'] = 'Pertanyaan ini wajib diisi';
                if (!this.alasan_konseling.trim()) this.errors['alasan_konseling'] = 'Pertanyaan ini wajib diisi';
            } else if (this.page === 3) {
                if (!this.nama_pasangan.trim()) this.errors['nama_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.jenis_kelamin_pasangan) this.errors['jenis_kelamin_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.tempat_lahir_pasangan.trim()) this.errors['tempat_lahir_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.tanggal_lahir_pasangan) this.errors['tanggal_lahir_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.urutan_kelahiran_pasangan.trim()) this.errors['urutan_kelahiran_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.alamat_pasangan.trim()) this.errors['alamat_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.phone_pasangan.trim()) this.errors['phone_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.email_pasangan.trim()) {
                    this.errors['email_pasangan'] = 'Alamat email pasangan wajib diisi';
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email_pasangan.trim())) {
                    this.errors['email_pasangan'] = 'Format alamat email pasangan tidak valid';
                }
                if (!this.agama_pasangan.trim()) this.errors['agama_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.suku_bangsa_pasangan.trim()) this.errors['suku_bangsa_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.pendidikan_terakhir_pasangan.trim()) this.errors['pendidikan_terakhir_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.pekerjaan_pasangan.trim()) this.errors['pekerjaan_pasangan'] = 'Pertanyaan ini wajib diisi';
                if (!this.pernikahan_pasangan_ke.trim()) this.errors['pernikahan_pasangan_ke'] = 'Pertanyaan ini wajib diisi';
            } else if (this.page === 4) {
                if (!this.tempat_tanggal_pernikahan.trim()) this.errors['tempat_tanggal_pernikahan'] = 'Pertanyaan ini wajib diisi';
                if (!this.lama_pernikahan.trim()) this.errors['lama_pernikahan'] = 'Pertanyaan ini wajib diisi';
                if (!this.lama_berkenalan.trim()) this.errors['lama_berkenalan'] = 'Pertanyaan ini wajib diisi';
                if (!this.lama_berpacaran.trim()) this.errors['lama_berpacaran'] = 'Pertanyaan ini wajib diisi';
            } else if (this.page === 5) {
                if (!this.keluhan_utama.trim()) this.errors['keluhan_utama'] = 'Pertanyaan ini wajib diisi';
                if (!this.kemungkinan_perbaikan.trim()) this.errors['kemungkinan_perbaikan'] = 'Pertanyaan ini wajib diisi';
                if (!this.hal_ingin_ditingkatkan.trim()) this.errors['hal_ingin_ditingkatkan'] = 'Pertanyaan ini wajib diisi';
                if (!this.kelebihan_peran.trim()) this.errors['kelebihan_peran'] = 'Pertanyaan ini wajib diisi';
                if (!this.kekurangan_peran.trim()) this.errors['kekurangan_peran'] = 'Pertanyaan ini wajib diisi';
            } else if (this.page === 6) {
                // Data Anak 1-3 opsional (boleh dikosongkan bila belum memiliki anak)
            } else if (this.page === 7) {
                if (!this.pernah_konseling) this.errors['pernah_konseling'] = 'Pertanyaan ini wajib diisi';
                if (!this.kontak_darurat.trim()) this.errors['kontak_darurat'] = 'Pertanyaan ini wajib diisi';
                if (!Array.isArray(this.sumber_info) || this.sumber_info.length === 0) {
                    this.errors['sumber_info'] = 'Pertanyaan ini wajib diisi';
                } else if (this.sumber_info.includes('Yang lain') && !this.sumber_info_lainnya.trim()) {
                    this.errors['sumber_info_lainnya'] = 'Mohon tuliskan keterangan pada kolom Yang lain';
                }
                if (!this.preferensi_konseling) this.errors['preferensi_konseling'] = 'Pertanyaan ini wajib diisi';
            }

            if (Object.keys(this.errors).length > 0) {
                let firstKey = Object.keys(this.errors)[0];
                let el = document.getElementById('card_' + firstKey);
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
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

            @include('public.client-forms.partials.progress-bar', ['formTitle' => 'Formulir Riwayat Hidup Konseling - Pernikahan'])
            @include('public.client-forms.partials.server-errors')

            {{-- FORM START --}}
            <form action="{{ route('public.client-form.pernikahan.store') }}" 
                  method="POST" 
                  id="pernikahanUCPSCForm" 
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
                {{-- HALAMAN 1 DARI 7: INFORMED CONSENT                             --}}
                {{-- ============================================================== --}}
                <div x-show="page === 1" class="space-y-4">
                    @include('public.client-forms.partials.hero-card', [
                        'title' => 'Formulir Riwayat Hidup Konseling - Pernikahan',
                        'description' => 'Formulir Riwayat Hidup ini digunakan untuk memberikan informasi lengkap tentang diri Anda. Segala data yang Anda berikan dalam Formulir Riwayat Hidup ini akan terjamin kerahasiaannya dan hanya akan digunakan untuk keperluan konseling semata.',
                    ])

                    {{-- Kartu Teks Lembar Persetujuan --}}
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-6 space-y-4">
                        <div class="pb-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-lg sm:text-xl font-bold text-slate-900">INFORMED CONSENT</h2>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Lembar Persetujuan Layanan Konseling Universitas Ciputra PSC</p>
                            </div>
                            <span x-show="!consentScrolledToBottom"
                                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 text-xs font-medium">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
                                <span>Scroll ke bawah untuk membaca</span>
                            </span>
                            <span x-show="consentScrolledToBottom" x-cloak
                                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Selesai dibaca</span>
                            </span>
                        </div>

                        <div x-ref="consentBox" @scroll="handleConsentScroll($event.target)"
                             class="text-sm sm:text-base text-slate-700 leading-relaxed space-y-4 max-h-[220px] sm:max-h-[240px] overflow-y-auto pr-3 custom-scrollbar border border-slate-100 rounded-lg p-4 sm:p-5 bg-slate-50/50">
                            @include('public.client-forms.partials.informed-consent-7points')
                        </div>

                        <div x-show="!consentScrolledToBottom" class="flex items-center gap-2 text-xs font-medium text-slate-500">
                            <span class="flex items-center gap-1.5">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                                <span>Silakan scroll teks INFORMED CONSENT di atas sampai bagian paling bawah untuk mengaktifkan tombol Setuju.</span>
                            </span>
                        </div>
                    </div>

                    {{-- Kartu Pertanyaan Persetujuan --}}
                    <div id="card_consent_agree" class="bg-white rounded-xl border shadow-xs p-6 space-y-3 transition-colors"
                         :class="errors['consent_agree'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-base sm:text-lg font-bold text-slate-900 leading-snug">
                            Dengan menyetujui formulir ini, Anda menyatakan: <span class="text-rose-500">*</span>
                        </label>
                        <ul class="text-sm sm:text-base text-slate-600 leading-relaxed space-y-1.5 list-disc list-inside pl-1">
                            <li>Telah membaca, memahami, dan menerima poin-poin yang tertera di atas.</li>
                            <li>Menyetujui untuk berpartisipasi dalam layanan konseling dengan sadar dan sukarela.</li>
                        </ul>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            <label class="p-3.5 rounded-lg border-2 transition flex items-center gap-3 font-semibold text-base"
                                   @click="if(!consentScrolledToBottom){ $event.preventDefault(); errors['consent_agree'] = 'Silakan baca dan scroll teks INFORMED CONSENT di atas hingga bagian paling bawah terlebih dahulu sebelum memilih Setuju.'; $refs.consentBox?.scrollIntoView({ behavior: 'smooth', block: 'center' }); }"
                                   :class="!consentScrolledToBottom ? 'border-slate-200 bg-slate-100/80 text-slate-400 cursor-not-allowed opacity-70 select-none' : (consent_agree === 'Setuju' ? 'border-2 border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15 font-semibold cursor-pointer' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD] hover:border-purple-light/40 cursor-pointer')">
                                <input type="radio" name="consent_agree" value="Setuju" x-model="consent_agree" :disabled="!consentScrolledToBottom" @change="delete errors['consent_agree']"
                                       class="w-4 h-4 text-purple-deep focus:ring-purple-deep disabled:cursor-not-allowed">
                                <span>Setuju</span>
                            </label>
                            <label class="p-3.5 rounded-lg border-2 transition cursor-pointer flex items-center gap-3 font-semibold text-base"
                                   :class="consent_agree === 'Tidak Setuju' ? 'border-rose-400 bg-rose-50/70 text-rose-700' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD] hover:border-purple-light/40'">
                                <input type="radio" name="consent_agree" value="Tidak Setuju" x-model="consent_agree" @change="delete errors['consent_agree']"
                                       class="w-4 h-4 text-rose-600 focus:ring-rose-500">
                                <span>Tidak Setuju</span>
                            </label>
                        </div>

                        <template x-if="errors['consent_agree']">
                            <p class="text-xs sm:text-sm text-rose-600 font-medium pt-1 flex items-center gap-1.5" x-text="errors['consent_agree']"></p>
                        </template>
                    </div>

                    {{-- Navigation Bottom Bar --}}
                    <div class="flex items-center justify-between pt-3">
                        <div></div>
                        <button type="button" @click="nextPage()" class="px-5 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-md shadow-purple-deep/20 transition flex items-center gap-2">
                            <span>Berikutnya</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 2 DARI 6: DATA DIRI ANDA                               --}}
                {{-- ============================================================== --}}
                <div x-show="page === 2" x-cloak class="space-y-4">
                    {{-- Section Header Card --}}
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">DATA DIRI ANDA</h2>
                        <p class="text-sm text-white/90 mt-1">Silakan lengkapi informasi identitas diri Anda di bawah ini.</p>
    </div>
</div>

                    {{-- 1. Nama Lengkap --}}
                    <div id="card_nama_lengkap" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['nama_lengkap'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nama_lengkap" x-model="nama_lengkap" @input="delete errors['nama_lengkap']"
                               placeholder="Nama lengkap sesuai identitas" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['nama_lengkap']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['nama_lengkap']"></p>
                        </template>
                    </div>

                    {{-- 2. Jenis Kelamin --}}
                    <div id="card_jenis_kelamin" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['jenis_kelamin'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Jenis Kelamin <span class="text-rose-500">*</span>
                        </label>
                        <select name="jenis_kelamin" x-model="jenis_kelamin" @change="delete errors['jenis_kelamin']"
                                class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            @foreach(config('form_options.id.gender') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['jenis_kelamin']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['jenis_kelamin']"></p>
                        </template>
                    </div>

                    {{-- 3. Tempat, Tanggal Lahir --}}
                    <div id="card_tempat_lahir" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-3 transition"
                         :class="errors['tempat_lahir'] || errors['tanggal_lahir'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Tempat, Tanggal Lahir <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <span class="text-xs text-slate-500 block mb-1">Kota / Tempat Lahir:</span>
                                <input type="text" name="tempat_lahir" x-model="tempat_lahir" @input="delete errors['tempat_lahir']"
                                       placeholder="Contoh: Surabaya" 
                                       class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                                <template x-if="errors['tempat_lahir']">
                                    <p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['tempat_lahir']"></p>
                                </template>
                            </div>
                            <div id="card_tanggal_lahir">
                                <span class="text-xs text-slate-500 block mb-1">Tanggal Lahir:</span>
                                <input type="date" name="tanggal_lahir" x-model="tanggal_lahir" @change="delete errors['tanggal_lahir']"
                                       class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                                <template x-if="errors['tanggal_lahir']">
                                    <p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['tanggal_lahir']"></p>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Urutan Kelahiran --}}
                    <div id="card_urutan_kelahiran" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['urutan_kelahiran'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Urutan Kelahiran <span class="text-rose-500">*</span>
                        </label>
                        <p class="text-xs text-slate-500">Anak ke _____ dari _____ bersaudara</p>
                        <input type="text" name="urutan_kelahiran" x-model="urutan_kelahiran" @input="delete errors['urutan_kelahiran']"
                               placeholder="Contoh: Anak ke-1 dari 3 bersaudara" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['urutan_kelahiran']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['urutan_kelahiran']"></p>
                        </template>
                    </div>

                    {{-- 5. Alamat Sekarang --}}
                    <div id="card_alamat" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['alamat'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Alamat Sekarang <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="alamat" x-model="alamat" @input="delete errors['alamat']" rows="2"
                                  placeholder="Alamat domisili lengkap beserta kota" 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['alamat']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['alamat']"></p>
                        </template>
                    </div>

                    {{-- 6. No. Telp/HP --}}
                    <div id="card_phone" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['phone'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            No. Telp/HP <span class="text-rose-500">*</span>
                        </label>
                        <input type="tel" name="phone" x-model="phone" inputmode="numeric" pattern="[0-9]+" title="Hanya boleh diisi angka (0-9)" @input="phone = $el.value.replace(/[^0-9]/g, ''); $el.value = phone; delete errors['phone']" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()"
                               placeholder="Contoh: 081234567890" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['phone']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['phone']"></p>
                        </template>
                    </div>

                    {{-- 7. Email --}}
                    <div id="card_email" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['email'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Email <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" x-model="email" @input="delete errors['email']"
                               placeholder="nama@email.com" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['email']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['email']"></p>
                        </template>
                    </div>

                    {{-- 8. Agama/Kepercayaan --}}
                    <div id="card_agama" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['agama'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Agama/Kepercayaan <span class="text-rose-500">*</span>
                        </label>
                        <select name="agama" x-model="agama" @change="delete errors['agama']"
                                class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Pilih Agama --</option>
                            @foreach(config('form_options.id.religion') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['agama']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['agama']"></p>
                        </template>
                    </div>

                    {{-- 9. Suku Bangsa --}}
                    <div id="card_suku_bangsa" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['suku_bangsa'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Suku Bangsa <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="suku_bangsa" x-model="suku_bangsa" @input="delete errors['suku_bangsa']"
                               placeholder="Contoh: Jawa, Tionghoa, Batak, dll" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['suku_bangsa']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['suku_bangsa']"></p>
                        </template>
                    </div>

                    {{-- 10. Pendidikan Terakhir --}}
                    <div id="card_pendidikan_terakhir" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['pendidikan_terakhir'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Pendidikan Terakhir <span class="text-rose-500">*</span>
                        </label>
                        <select name="pendidikan_terakhir" x-model="pendidikan_terakhir" @change="delete errors['pendidikan_terakhir']"
                                class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Pilih Pendidikan Terakhir --</option>
                            @foreach(config('form_options.id.education_adult') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['pendidikan_terakhir']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['pendidikan_terakhir']"></p>
                        </template>
                    </div>

                    {{-- 11. Pekerjaan --}}
                    <div id="card_pekerjaan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['pekerjaan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Pekerjaan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="pekerjaan" x-model="pekerjaan" @input="delete errors['pekerjaan']"
                               placeholder="Contoh: Karyawan Swasta, Profesional, dll" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['pekerjaan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['pekerjaan']"></p>
                        </template>
                    </div>

                    {{-- 12. Pernikahan ke- --}}
                    <div id="card_pernikahan_ke" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['pernikahan_ke'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Pernikahan ke- <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="pernikahan_ke" x-model="pernikahan_ke" @input="delete errors['pernikahan_ke']"
                               placeholder="Contoh: 1" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['pernikahan_ke']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['pernikahan_ke']"></p>
                        </template>
                    </div>

                    {{-- 13. Jumlah Anak (Opsional) --}}
                    <div id="card_jumlah_anak" class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 sm:p-6 space-y-2 transition">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Jumlah Anak
                        </label>
                        <input type="text" name="jumlah_anak" x-model="jumlah_anak"
                               placeholder="Contoh: 2 (kosongkan bila belum memiliki anak)" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                    </div>

                    {{-- 14. Alasan Anda Ingin Melakukan Konseling --}}
                    <div id="card_alasan_konseling" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['alasan_konseling'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Alasan Anda Ingin Melakukan Konseling <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="alasan_konseling" x-model="alasan_konseling" @input="delete errors['alasan_konseling']" rows="3"
                                  placeholder="Ceritakan latar belakang utama mengapa Anda dan pasangan membutuhkan konseling saat ini..." 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['alasan_konseling']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['alasan_konseling']"></p>
                        </template>
                    </div>

                    {{-- Navigation Bottom Bar --}}
                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#EDE1FA] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition">
                            Kembali
                        </button>
                        <button type="button" @click="nextPage()" class="px-5 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-md shadow-purple-deep/20 transition flex items-center gap-2">
                            <span>Berikutnya</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 3 DARI 7: DATA DIRI PASANGAN                           --}}
                {{-- ============================================================== --}}
                <div x-show="page === 3" x-cloak class="space-y-4">
                    {{-- Section Header Card --}}
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">DATA DIRI PASANGAN</h2>
                        <p class="text-sm text-white/90 mt-1">Silakan lengkapi informasi identitas pasangan Anda di bawah ini.</p>
    </div>
</div>

                    {{-- 1. Nama Pasangan --}}
                    <div id="card_nama_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['nama_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Nama Lengkap Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nama_pasangan" x-model="nama_pasangan" @input="delete errors['nama_pasangan']"
                               placeholder="Nama lengkap pasangan Anda" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['nama_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['nama_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 2. Jenis Kelamin Pasangan --}}
                    <div id="card_jenis_kelamin_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['jenis_kelamin_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Jenis Kelamin Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <select name="jenis_kelamin_pasangan" x-model="jenis_kelamin_pasangan" @change="delete errors['jenis_kelamin_pasangan']"
                                class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Pilih Jenis Kelamin Pasangan --</option>
                            @foreach(config('form_options.id.gender') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['jenis_kelamin_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['jenis_kelamin_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 3. Tempat, Tanggal Lahir Pasangan --}}
                    <div id="card_tempat_lahir_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-3 transition"
                         :class="errors['tempat_lahir_pasangan'] || errors['tanggal_lahir_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Tempat, Tanggal Lahir Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <span class="text-xs text-slate-500 block mb-1">Kota / Tempat Lahir:</span>
                                <input type="text" name="tempat_lahir_pasangan" x-model="tempat_lahir_pasangan" @input="delete errors['tempat_lahir_pasangan']"
                                       placeholder="Contoh: Surabaya" 
                                       class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                                <template x-if="errors['tempat_lahir_pasangan']">
                                    <p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['tempat_lahir_pasangan']"></p>
                                </template>
                            </div>
                            <div id="card_tanggal_lahir_pasangan">
                                <span class="text-xs text-slate-500 block mb-1">Tanggal Lahir:</span>
                                <input type="date" name="tanggal_lahir_pasangan" x-model="tanggal_lahir_pasangan" @change="delete errors['tanggal_lahir_pasangan']"
                                       class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                                <template x-if="errors['tanggal_lahir_pasangan']">
                                    <p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['tanggal_lahir_pasangan']"></p>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Urutan Kelahiran Pasangan --}}
                    <div id="card_urutan_kelahiran_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['urutan_kelahiran_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Urutan Kelahiran Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <p class="text-xs text-slate-500">Anak ke _____ dari _____ bersaudara</p>
                        <input type="text" name="urutan_kelahiran_pasangan" x-model="urutan_kelahiran_pasangan" @input="delete errors['urutan_kelahiran_pasangan']"
                               placeholder="Contoh: Anak ke-2 dari 4 bersaudara" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['urutan_kelahiran_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['urutan_kelahiran_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 5. Alamat Pasangan Sekarang --}}
                    <div id="card_alamat_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['alamat_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Alamat Pasangan Sekarang <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="alamat_pasangan" x-model="alamat_pasangan" @input="delete errors['alamat_pasangan']" rows="2"
                                  placeholder="Alamat domisili pasangan jika terpisah, atau tulis sama dengan Anda" 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['alamat_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['alamat_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 6. No. Telp/HP Pasangan --}}
                    <div id="card_phone_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['phone_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            No. Telp/HP Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <input type="tel" name="phone_pasangan" x-model="phone_pasangan" inputmode="numeric" pattern="[0-9]+" title="Hanya boleh diisi angka (0-9)" @input="phone_pasangan = $el.value.replace(/[^0-9]/g, ''); $el.value = phone_pasangan; delete errors['phone_pasangan']" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()"
                               placeholder="Contoh: 081234567890" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['phone_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['phone_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 7. Email Pasangan --}}
                    <div id="card_email_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['email_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Email Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email_pasangan" x-model="email_pasangan" @input="delete errors['email_pasangan']"
                               placeholder="email@pasangan.com" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['email_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['email_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 8. Agama/Kepercayaan Pasangan --}}
                    <div id="card_agama_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['agama_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Agama/Kepercayaan Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <select name="agama_pasangan" x-model="agama_pasangan" @change="delete errors['agama_pasangan']"
                                class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Pilih Agama --</option>
                            @foreach(config('form_options.id.religion') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['agama_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['agama_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 9. Suku Bangsa Pasangan --}}
                    <div id="card_suku_bangsa_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['suku_bangsa_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Suku Bangsa Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="suku_bangsa_pasangan" x-model="suku_bangsa_pasangan" @input="delete errors['suku_bangsa_pasangan']"
                               placeholder="Contoh: Jawa, Tionghoa, dll" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['suku_bangsa_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['suku_bangsa_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 10. Pendidikan Terakhir Pasangan --}}
                    <div id="card_pendidikan_terakhir_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['pendidikan_terakhir_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Pendidikan Terakhir Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <select name="pendidikan_terakhir_pasangan" x-model="pendidikan_terakhir_pasangan" @change="delete errors['pendidikan_terakhir_pasangan']"
                                class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Pilih Pendidikan Terakhir --</option>
                            @foreach(config('form_options.id.education_adult') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['pendidikan_terakhir_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['pendidikan_terakhir_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 11. Pekerjaan Pasangan --}}
                    <div id="card_pekerjaan_pasangan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['pekerjaan_pasangan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Pekerjaan Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="pekerjaan_pasangan" x-model="pekerjaan_pasangan" @input="delete errors['pekerjaan_pasangan']"
                               placeholder="Contoh: Pegawai BUMN, Wirausaha, dll" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['pekerjaan_pasangan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['pekerjaan_pasangan']"></p>
                        </template>
                    </div>

                    {{-- 12. Pernikahan Pasangan ke- --}}
                    <div id="card_pernikahan_pasangan_ke" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['pernikahan_pasangan_ke'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Pernikahan Pasangan ke- <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="pernikahan_pasangan_ke" x-model="pernikahan_pasangan_ke" @input="delete errors['pernikahan_pasangan_ke']"
                               placeholder="Contoh: 1" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['pernikahan_pasangan_ke']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['pernikahan_pasangan_ke']"></p>
                        </template>
                    </div>

                    {{-- 13. Jumlah Anak Pasangan (Opsional) --}}
                    <div id="card_jumlah_anak_pasangan" class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 sm:p-6 space-y-2 transition">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Jumlah Anak Pasangan
                        </label>
                        <input type="text" name="jumlah_anak_pasangan" x-model="jumlah_anak_pasangan"
                               placeholder="Contoh: 2 (kosongkan bila belum memiliki anak)" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                    </div>

                    {{-- Navigation Bottom Bar --}}
                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#EDE1FA] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition">
                            Kembali
                        </button>
                        <button type="button" @click="nextPage()" class="px-5 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-md shadow-purple-deep/20 transition flex items-center gap-2">
                            <span>Berikutnya</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 4 DARI 7: DATA PERNIKAHAN                              --}}
                {{-- ============================================================== --}}
                <div x-show="page === 4" x-cloak class="space-y-4">
                    {{-- Section Header Card --}}
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">DATA PERNIKAHAN</h2>
                        <p class="text-sm text-white/90 mt-1">Informasi tanggal pernikahan, masa perkenalan, dan usia pernikahan Anda saat ini.</p>
    </div>
</div>

                    {{-- 1. Tempat, Tanggal Pernikahan --}}
                    <div id="card_tempat_tanggal_pernikahan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['tempat_tanggal_pernikahan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Tempat, Tanggal Pernikahan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="tempat_tanggal_pernikahan" x-model="tempat_tanggal_pernikahan" @input="delete errors['tempat_tanggal_pernikahan']"
                               placeholder="Contoh: Surabaya, 10 Oktober 2018" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['tempat_tanggal_pernikahan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['tempat_tanggal_pernikahan']"></p>
                        </template>
                    </div>

                    {{-- 2. Lama Pernikahan --}}
                    <div id="card_lama_pernikahan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['lama_pernikahan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Lama Pernikahan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="lama_pernikahan" x-model="lama_pernikahan" @input="delete errors['lama_pernikahan']"
                               placeholder="Contoh: 5 Tahun 6 Bulan" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['lama_pernikahan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['lama_pernikahan']"></p>
                        </template>
                    </div>

                    {{-- 3. Lama Berkenalan Sebelum Berpacaran --}}
                    <div id="card_lama_berkenalan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['lama_berkenalan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Lama Berkenalan Sebelum Berpacaran <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="lama_berkenalan" x-model="lama_berkenalan" @input="delete errors['lama_berkenalan']"
                               placeholder="Contoh: 3 Tahun" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['lama_berkenalan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['lama_berkenalan']"></p>
                        </template>
                    </div>

                    {{-- 4. Lama Berpacaran Sebelum Menikah --}}
                    <div id="card_lama_berpacaran" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['lama_berpacaran'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Lama Berpacaran Sebelum Menikah <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="lama_berpacaran" x-model="lama_berpacaran" @input="delete errors['lama_berpacaran']"
                               placeholder="Contoh: 2 Tahun" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['lama_berpacaran']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['lama_berpacaran']"></p>
                        </template>
                    </div>

                    {{-- Navigation Bottom Bar --}}
                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#EDE1FA] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition">
                            Kembali
                        </button>
                        <button type="button" @click="nextPage()" class="px-5 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-md shadow-purple-deep/20 transition flex items-center gap-2">
                            <span>Berikutnya</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 5 DARI 7: DATA KONDISI PERNIKAHAN                      --}}
                {{-- ============================================================== --}}
                <div x-show="page === 5" x-cloak class="space-y-4">
                    {{-- Section Header Card --}}
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">DATA KONDISI PERNIKAHAN</h2>
                        <p class="text-sm text-white/90 mt-1">Uraian mengenai dinamika konflik, keluhan hubungan, dan harapan pemulihan.</p>
    </div>
</div>

                    {{-- 1. Keluhan Utama dalam Pernikahan --}}
                    <div id="card_keluhan_utama" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['keluhan_utama'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Keluhan Utama dalam Pernikahan <span class="text-rose-500">*</span>
                        </label>
                        <p class="text-xs text-slate-500">Deskripsikan dengan lengkap apa yang menjadi keluhan utama Anda di dalam pernikahan.</p>
                        <textarea name="keluhan_utama" x-model="keluhan_utama" @input="delete errors['keluhan_utama']" rows="3"
                                  placeholder="Ceritakan konflik atau tantangan relasi apa yang paling berat dihadapi saat ini..." 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['keluhan_utama']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['keluhan_utama']"></p>
                        </template>
                    </div>

                    {{-- 2. Kemungkinan Perbaikan Pernikahan --}}
                    <div id="card_kemungkinan_perbaikan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['kemungkinan_perbaikan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Kemungkinan Perbaikan Pernikahan <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="kemungkinan_perbaikan" x-model="kemungkinan_perbaikan" @input="delete errors['kemungkinan_perbaikan']" rows="2"
                                  placeholder="Tuliskan penilaian Anda mengenai kemungkinan perbaikan pernikahan Anda..." 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['kemungkinan_perbaikan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['kemungkinan_perbaikan']"></p>
                        </template>
                    </div>

                    {{-- 3. Hal-Hal dalam Pernikahan Anda yang Ingin Anda Tingkatkan --}}
                    <div id="card_hal_ingin_ditingkatkan" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['hal_ingin_ditingkatkan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Hal-Hal dalam Pernikahan Anda yang Ingin Anda Tingkatkan <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="hal_ingin_ditingkatkan" x-model="hal_ingin_ditingkatkan" @input="delete errors['hal_ingin_ditingkatkan']" rows="3"
                                  placeholder="Contoh: Kepercayaan, keintiman emosional, komunikasi tanpa emosi berlebih, pola asuh anak bersama..." 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['hal_ingin_ditingkatkan']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['hal_ingin_ditingkatkan']"></p>
                        </template>
                    </div>

                    {{-- 4. Kelebihan-Kelebihan dalam Peran Anda sebagai Suami/Istri --}}
                    <div id="card_kelebihan_peran" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['kelebihan_peran'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Kelebihan-Kelebihan dalam Peran Anda sebagai Suami/Istri <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="kelebihan_peran" x-model="kelebihan_peran" @input="delete errors['kelebihan_peran']" rows="2"
                                  placeholder="Kelebihan atau hal positif yang Anda berikan bagi pasangan dan keluarga..." 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['kelebihan_peran']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['kelebihan_peran']"></p>
                        </template>
                    </div>

                    {{-- 5. Kekurangan-Kekurangan dalam Peran Anda sebagai Suami/Istri --}}
                    <div id="card_kekurangan_peran" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['kekurangan_peran'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Kekurangan-Kekurangan dalam Peran Anda sebagai Suami/Istri <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="kekurangan_peran" x-model="kekurangan_peran" @input="delete errors['kekurangan_peran']" rows="2"
                                  placeholder="Sikap, cara komunikasi, atau reaksi Anda yang mungkin perlu diperbaiki..." 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['kekurangan_peran']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['kekurangan_peran']"></p>
                        </template>
                    </div>

                    {{-- 6. Riwayat Hidup Anda yang Menimbulkan Trauma (Opsional) --}}
                    <div id="card_riwayat_trauma" class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 sm:p-6 space-y-2">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Riwayat Hidup Anda yang Menimbulkan Trauma
                        </label>
                        <textarea name="riwayat_trauma" x-model="riwayat_trauma" rows="2"
                                  placeholder="Pengalaman berat di masa lalu atau dalam pernikahan (jika ada)..." 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                    </div>

                    {{-- 7. Riwayat Kesehatan Anda (Opsional) --}}
                    <div id="card_riwayat_kesehatan" class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 sm:p-6 space-y-2">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Riwayat Kesehatan Anda
                        </label>
                        <textarea name="riwayat_kesehatan" x-model="riwayat_kesehatan" rows="2"
                                  placeholder="Kondisi fisik, keluhan penyakit kronis, atau perawatan saat ini (jika ada)..." 
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                    </div>

                    {{-- Navigation Bottom Bar --}}
                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#EDE1FA] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition">
                            Kembali
                        </button>
                        <button type="button" @click="nextPage()" class="px-5 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-md shadow-purple-deep/20 transition flex items-center gap-2">
                            <span>Berikutnya</span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 6 DARI 7: DATA ANAK 1-3 (OPSIONAL — 1-TO-1 GFORM)      --}}
                {{-- ============================================================== --}}
                <div x-show="page === 6" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">DATA ANAK</h2>
                        <p class="text-sm text-white/90 mt-1">Opsional — silakan dikosongkan apabila Anda dan pasangan belum memiliki anak.</p>
    </div>
</div>

                    @for($c = 1; $c <= 3; $c++)
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 sm:p-6 space-y-3.5">
                        <h3 class="font-bold text-purple-deep text-base border-b border-purple-100 pb-2">Data Anak {{ $c }} <span class="text-xs font-normal text-slate-400">(Opsional)</span></h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kelamin Anak {{ $c }}</label>
                                <select name="anak_{{ $c }}_jenis_kelamin" x-model="anak_{{ $c }}_jenis_kelamin"
                                        class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                    @foreach(config('form_options.id.gender') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Usia Anak {{ $c }}</label>
                                <input type="text" name="anak_{{ $c }}_usia" x-model="anak_{{ $c }}_usia"
                                       placeholder="Contoh: 7 Tahun"
                                       class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Anak {{ $c }}</label>
                                <textarea name="anak_{{ $c }}_alamat" x-model="anak_{{ $c }}_alamat" rows="2"
                                          placeholder="Tuliskan alamat atau 'Tinggal bersama orang tua'"
                                          class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Pendidikan/Pekerjaan Anak {{ $c }}</label>
                                <input type="text" name="anak_{{ $c }}_pendidikan" x-model="anak_{{ $c }}_pendidikan"
                                       placeholder="Contoh: SD Kelas 2 / Kuliah S1 / Bekerja"
                                       class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            </div>
                        </div>
                    </div>
                    @endfor

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">
                            Kembali
                        </button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Berikutnya</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 7 DARI 7: LAIN-LAIN                                    --}}
                {{-- ============================================================== --}}
                <div x-show="page === 7" x-cloak class="space-y-4">
                    {{-- Section Header Card --}}
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">LAIN-LAIN</h2>
                        <p class="text-sm text-white/90 mt-1">Langkah terakhir untuk menentukan preferensi sesi dan kontak darurat keluarga.</p>
    </div>
</div>

                    {{-- 1. Pernah Konseling Sebelumnya --}}
                    <div id="card_pernah_konseling" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-3 transition"
                         :class="errors['pernah_konseling'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Apakah Anda Pernah Mengikuti Sesi Konseling Pernikahan Sebelumnya? <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="p-3 rounded-lg border-2 transition cursor-pointer font-semibold text-sm flex items-center justify-center gap-2"
                                   :class="pernah_konseling === 'Ya' ? 'border-2 border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15 font-semibold' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD] hover:border-purple-light/40'">
                                <input type="radio" name="pernah_konseling" value="Ya" x-model="pernah_konseling" @change="delete errors['pernah_konseling']" class="sr-only">
                                <span>Ya</span>
                            </label>
                            <label class="p-3 rounded-lg border-2 transition cursor-pointer font-semibold text-sm flex items-center justify-center gap-2"
                                   :class="pernah_konseling === 'Tidak' ? 'border-2 border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15 font-semibold' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD] hover:border-purple-light/40'">
                                <input type="radio" name="pernah_konseling" value="Tidak" x-model="pernah_konseling" @change="delete errors['pernah_konseling']" class="sr-only">
                                <span>Tidak</span>
                            </label>
                        </div>
                        <template x-if="errors['pernah_konseling']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['pernah_konseling']"></p>
                        </template>
                    </div>

                    {{-- 1b. Nama Konselor yang Menangani (Selalu tampil 1-to-1 GForm Asli) --}}
                    <div id="card_nama_konselor" class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 sm:p-6 space-y-2">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Nama Konselor yang Menangani
                        </label>
                        <input type="text" name="nama_konselor" x-model="nama_konselor"
                               placeholder="Contoh: Bapak Hendra, M.Psi (kosongkan bila belum pernah)" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                    </div>

                    {{-- 2. Kontak Darurat --}}
                    <div id="card_kontak_darurat" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-2 transition"
                         :class="errors['kontak_darurat'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Kontak Darurat yang Bisa Kami Hubungi Terkait dengan Kondisi Anda <span class="text-rose-500">*</span>
                        </label>
                        <p class="text-xs text-slate-500">Tuliskan pula relasinya dengan Anda</p>
                        <textarea rows="2" name="kontak_darurat" x-model="kontak_darurat" @input="delete errors['kontak_darurat']"
                               placeholder="Nama, Hubungan Relasi, dan Nomor HP (Contoh: Hendro - Adik Kandung - 08123456789)" 
                               class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['kontak_darurat']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['kontak_darurat']"></p>
                        </template>
                    </div>

                    {{-- 3. Sumber Informasi (Checkbox 1-to-1 GForm Asli) --}}
                    @include('public.client-forms.partials.sumber-info-checkbox')

                    {{-- 4. Preferensi Proses Konseling --}}
                    <div id="card_preferensi_konseling" class="bg-white rounded-xl border shadow-xs p-5 sm:p-6 space-y-3 transition"
                         :class="errors['preferensi_konseling'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900">
                            Preferensi Proses Konseling <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <label class="p-4 rounded-lg border-2 transition cursor-pointer flex items-start gap-3 hover:bg-slate-50"
                                   :class="preferensi_konseling === 'Online melalui Zoom' ? 'border-2 border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15 font-semibold' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD] hover:border-purple-light/40'">
                                <input type="radio" name="preferensi_konseling" value="Online melalui Zoom" x-model="preferensi_konseling" @change="delete errors['preferensi_konseling']" class="mt-1 text-purple-deep focus:ring-purple-deep">
                                <div>
                                    <p class="font-bold text-sm">Online melalui Zoom</p>
                                    <p class="text-xs text-slate-500 mt-0.5">Sesi tatap maya interaktif melalui Zoom Meeting.</p>
                                </div>
                            </label>
                            <label class="p-4 rounded-lg border-2 transition cursor-pointer flex items-start gap-3 hover:bg-slate-50"
                                   :class="preferensi_konseling === 'Offline di UCPSC' ? 'border-2 border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15 font-semibold' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD] hover:border-purple-light/40'">
                                <input type="radio" name="preferensi_konseling" value="Offline di UCPSC" x-model="preferensi_konseling" @change="delete errors['preferensi_konseling']" class="mt-1 text-purple-deep focus:ring-purple-deep">
                                <div>
                                    <p class="font-bold text-sm">Offline di UCPSC</p>
                                    <p class="text-xs text-slate-500 mt-0.5">Sesi offline langsung di Ruang Konseling UC PSC Kampus Universitas Ciputra Surabaya.</p>
                                </div>
                            </label>
                        </div>
                        <template x-if="errors['preferensi_konseling']">
                            <p class="text-xs text-rose-600 font-medium" x-text="errors['preferensi_konseling']"></p>
                        </template>
                    </div>

                    {{-- Navigation Bottom Bar (Final Submit) --}}
                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#EDE1FA] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition">
                            Kembali
                        </button>
                        <button type="submit" :disabled="formSubmitted" :class="formSubmitted ? 'opacity-65 cursor-not-allowed' : 'cursor-pointer'" class="px-5 py-3 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-sm shadow-md shadow-purple-deep/20 transition flex items-center gap-2">
                            <span x-text="formSubmitted ? 'Mengirim...' : 'Kirim Formulir Pendaftaran'">Kirim Formulir Pendaftaran</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        </button>
                    </div>
                </div>
            </form>

            {{-- Footer Branding Resmi --}}
            <footer class="pt-6 text-center text-xs text-slate-500 space-y-1">
                <p>Formulir Pendaftaran Resmi Universitas Ciputra Psychological Service Center (UC PSC).</p>
                <p>&copy; {{ date('Y') }} Universitas Ciputra Surabaya. Seluruh Hak Cipta Dilindungi.</p>
            </footer>

        </div>
    </main>

</body>
</html>
