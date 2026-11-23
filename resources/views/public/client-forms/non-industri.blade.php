<!DOCTYPE html>
<html lang="id" class="h-full bg-[#ECEFF4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Formulir Riwayat Hidup - Non-Industri — UC PSC</title>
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

    {{-- Main Container (8 Halaman 1-to-1 dengan GForm Non-Industri Asli) --}}
    <main class="flex-1 py-6 sm:py-8 px-4" x-data="{
        page: 1,
        totalPages: 8,
        errors: {},
        draftSaved: false,
        hasRestoredDraft: false,
        hasUserInput: false,
        formSubmitted: false,
        draftTimer: null,
        lastSavedTime: '',

        // Halaman 1: Pernyataan Kejujuran
        consent_agree: @js(old('consent_agree', '')),

        // Halaman 2: Data Diri
        nama_lengkap: @js(old('nama_lengkap', '')),
        jenis_kelamin: @js(old('jenis_kelamin', '')),
        tempat_lahir: @js(old('tempat_lahir', '')),
        tanggal_lahir: @js(old('tanggal_lahir', '')),
        urutan_kelahiran: @js(old('urutan_kelahiran', '')),
        alamat_sekarang: @js(old('alamat_sekarang', '')),
        asal_kota: @js(old('asal_kota', '')),
        phone: @js(old('phone', '')),
        email: @js(old('email', '')),
        agama: @js(old('agama', '')),
        suku_bangsa: @js(old('suku_bangsa', '')),
        pendidikan_terakhir: @js(old('pendidikan_terakhir', '')),

        // Halaman 3: Data Keluarga
        ayah_nama: @js(old('ayah_nama', '')),
        ayah_jenis_kelamin: @js(old('ayah_jenis_kelamin', '')),
        ayah_usia: @js(old('ayah_usia', '')),
        ayah_pendidikan: @js(old('ayah_pendidikan', '')),
        ayah_pekerjaan: @js(old('ayah_pekerjaan', '')),

        ibu_nama: @js(old('ibu_nama', '')),
        ibu_jenis_kelamin: @js(old('ibu_jenis_kelamin', '')),
        ibu_usia: @js(old('ibu_usia', '')),
        ibu_pendidikan: @js(old('ibu_pendidikan', '')),
        ibu_pekerjaan: @js(old('ibu_pekerjaan', '')),

        @for($s = 1; $s <= 5; $s++)
        saudara_{{ $s }}_nama: @js(old("saudara_{$s}_nama", '')),
        saudara_{{ $s }}_jenis_kelamin: @js(old("saudara_{$s}_jenis_kelamin", '')),
        saudara_{{ $s }}_usia: @js(old("saudara_{$s}_usia", '')),
        saudara_{{ $s }}_pendidikan: @js(old("saudara_{$s}_pendidikan", '')),
        saudara_{{ $s }}_pekerjaan: @js(old("saudara_{$s}_pekerjaan", '')),
        @endfor

        // Halaman 4: Riwayat Pendidikan Formal
        @for($e = 1; $e <= 5; $e++)
        nama_sekolah_{{ $e }}: @js(old("nama_sekolah_{$e}", '')),
        kota_sekolah_{{ $e }}: @js(old("kota_sekolah_{$e}", '')),
        tahun_masuk_sekolah_{{ $e }}: @js(old("tahun_masuk_sekolah_{$e}", '')),
        tahun_keluar_sekolah_{{ $e }}: @js(old("tahun_keluar_sekolah_{$e}", '')),
        keterangan_sekolah_{{ $e }}: @js(old("keterangan_sekolah_{$e}", '')),
        @endfor
        tidak_naik_kelas_alasan: @js(old('tidak_naik_kelas_alasan', '')),

        // Halaman 5: Pendidikan Non Formal
        @for($k = 1; $k <= 3; $k++)
        jenis_kursus_{{ $k }}: @js(old("jenis_kursus_{$k}", '')),
        tempat_kursus_{{ $k }}: @js(old("tempat_kursus_{$k}", '')),
        lama_kursus_{{ $k }}: @js(old("lama_kursus_{$k}", '')),
        @endfor

        // Halaman 6: Pengalaman Organisasi
        @for($o = 1; $o <= 3; $o++)
        organisasi_{{ $o }}_nama: @js(old("organisasi_{$o}_nama", '')),
        organisasi_{{ $o }}_jabatan: @js(old("organisasi_{$o}_jabatan", '')),
        organisasi_{{ $o }}_lama: @js(old("organisasi_{$o}_lama", '')),
        @endfor

        // Halaman 7: Prestasi
        prestasi: @js(old('prestasi', '')),

        // Halaman 8: Deskripsi Diri (24 Soal GForm Asli)
        riwayat_trauma: @js(old('riwayat_trauma', '')),
        riwayat_penyakit_opname: @js(old('riwayat_penyakit_opname', '')),
        konsultasi_psikolog: @js(old('konsultasi_psikolog', '')),
        kelebihan_1: @js(old('kelebihan_1', '')),
        kelebihan_2: @js(old('kelebihan_2', '')),
        kelebihan_3: @js(old('kelebihan_3', '')),
        kelemahan_1: @js(old('kelemahan_1', '')),
        kelemahan_2: @js(old('kelemahan_2', '')),
        kelemahan_3: @js(old('kelemahan_3', '')),
        mapel_nilai_tertinggi: @js(old('mapel_nilai_tertinggi', '')),
        mapel_nilai_terendah: @js(old('mapel_nilai_terendah', '')),
        mata_pelajaran_disukai: @js(old('mata_pelajaran_disukai', '')),
        mata_pelajaran_tidak_disukai: @js(old('mata_pelajaran_tidak_disukai', '')),
        gaya_belajar: @js(old('gaya_belajar', '')),
        kegiatan_disenangi: @js(old('kegiatan_disenangi', '')),
        kegiatan_tidak_disenangi: @js(old('kegiatan_tidak_disenangi', '')),
        cita_cita: @js(old('cita_cita', '')),
        usaha_cita_cita: @js(old('usaha_cita_cita', '')),
        rencana_cita_cita: @js(old('rencana_cita_cita', '')),
        bidang_pekerjaan_disukai: @js(old('bidang_pekerjaan_disukai', '')),
        bidang_pekerjaan_tidak_disukai: @js(old('bidang_pekerjaan_tidak_disukai', '')),
        aktivitas_disukai_kurang_mahir: @js(old('aktivitas_disukai_kurang_mahir', '')),
        aktivitas_tidak_disukai_cukup_mahir: @js(old('aktivitas_tidak_disukai_cukup_mahir', '')),
        deskripsi_diri_bebas: @js(old('deskripsi_diri_bebas', '')),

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
                try { localStorage.removeItem('ucpsc_draft_non_industri_v2'); } catch (e) {}
                return;
            }
            this.hasUserInput = true;
            const formEl = document.getElementById('nonIndustriUCPSCForm');
            if (!formEl) return;
            this.syncDomToState();

            const draft = {};
            const formData = new FormData(formEl);
            for (const [key, value] of formData.entries()) {
                if (key === '_token' || key === 'website_url') continue;
                draft[key] = value;
            }
            draft['_saved_page'] = this.page;
            draft['_saved_at'] = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            draft['_has_user_input'] = true;

            try {
                localStorage.setItem('ucpsc_draft_non_industri_v2', JSON.stringify(draft));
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
                const raw = localStorage.getItem('ucpsc_draft_non_industri_v2');
                if (!raw) return;
                const draft = JSON.parse(raw);
                if (!draft || typeof draft !== 'object') return;
                const keys = Object.keys(draft).filter(k => !k.startsWith('_'));
                if (keys.length === 0) return;

                if (!this.hasBeyondPageOneInput(draft)) {
                    try { localStorage.removeItem('ucpsc_draft_non_industri_v2'); } catch (e) {}
                    return;
                }

                keys.forEach(key => {
                    if ((key in this && typeof this[key] !== 'function') && draft[key] !== undefined && draft[key] !== null) {
                        this[key] = String(draft[key]);
                    }
                });
                this.$nextTick(() => {
                    const formEl = document.getElementById('nonIndustriUCPSCForm');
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
            const formEl = document.getElementById('nonIndustriUCPSCForm');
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
                try { localStorage.removeItem('ucpsc_draft_non_industri_v2'); } catch (e) {}
            }
        },

        clearDraftOnSubmit() {
            this.formSubmitted = true;
            try { localStorage.removeItem('ucpsc_draft_non_industri_v2'); } catch (e) {}
        },

        syncDomToState() {
            const formEl = document.getElementById('nonIndustriUCPSCForm');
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
                if (!this.consent_agree || this.consent_agree !== 'Setuju') {
                    this.errors['consent_agree'] = 'Anda wajib memilih opsi \'Setuju\' untuk melanjutkan.';
                }
            } else if (this.page === 2) {
                if (!this.nama_lengkap.trim()) this.errors['nama_lengkap'] = 'Pertanyaan ini wajib diisi';
                if (!this.jenis_kelamin) this.errors['jenis_kelamin'] = 'Pertanyaan ini wajib diisi';
                if (!this.tempat_lahir.trim()) this.errors['tempat_lahir'] = 'Tempat lahir wajib diisi';
                if (!this.tanggal_lahir) this.errors['tanggal_lahir'] = 'Tanggal lahir wajib diisi';
                if (!this.urutan_kelahiran.trim()) this.errors['urutan_kelahiran'] = 'Pertanyaan ini wajib diisi';
                if (!this.alamat_sekarang.trim()) this.errors['alamat_sekarang'] = 'Pertanyaan ini wajib diisi';
                if (!this.asal_kota.trim()) this.errors['asal_kota'] = 'Pertanyaan ini wajib diisi';
                if (!this.phone.trim()) this.errors['phone'] = 'Pertanyaan ini wajib diisi';
                if (!this.email.trim()) {
                    this.errors['email'] = 'Alamat email aktif wajib diisi';
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email.trim())) {
                    this.errors['email'] = 'Format alamat email tidak valid';
                }
                if (!this.agama.trim()) this.errors['agama'] = 'Pertanyaan ini wajib diisi';
                if (!this.suku_bangsa.trim()) this.errors['suku_bangsa'] = 'Pertanyaan ini wajib diisi';
                if (!this.pendidikan_terakhir.trim()) this.errors['pendidikan_terakhir'] = 'Pertanyaan ini wajib diisi';
            } else if (this.page === 4) {
                if (!this.nama_sekolah_1.trim()) this.errors['nama_sekolah_1'] = 'Pertanyaan ini wajib diisi';
                if (!this.kota_sekolah_1.trim()) this.errors['kota_sekolah_1'] = 'Pertanyaan ini wajib diisi';
                if (!this.tahun_masuk_sekolah_1.trim()) this.errors['tahun_masuk_sekolah_1'] = 'Pertanyaan ini wajib diisi';
                if (!this.tahun_keluar_sekolah_1.trim()) this.errors['tahun_keluar_sekolah_1'] = 'Pertanyaan ini wajib diisi';
                if (!this.tidak_naik_kelas_alasan.trim()) this.errors['tidak_naik_kelas_alasan'] = 'Pertanyaan ini wajib diisi (tulis \'Tidak pernah\' bila tidak pernah)';
            } else if (this.page === 8) {
                const req8 = [
                    'kelebihan_1', 'kelebihan_2', 'kelebihan_3',
                    'kelemahan_1', 'kelemahan_2', 'kelemahan_3',
                    'mapel_nilai_tertinggi', 'mapel_nilai_terendah',
                    'mata_pelajaran_disukai', 'mata_pelajaran_tidak_disukai',
                    'gaya_belajar', 'kegiatan_disenangi', 'kegiatan_tidak_disenangi',
                    'cita_cita', 'usaha_cita_cita', 'rencana_cita_cita',
                    'bidang_pekerjaan_disukai', 'bidang_pekerjaan_tidak_disukai',
                    'aktivitas_disukai_kurang_mahir', 'aktivitas_tidak_disukai_cukup_mahir',
                    'deskripsi_diri_bebas'
                ];
                req8.forEach(k => {
                    if (!String(this[k] || '').trim()) {
                        this.errors[k] = 'Pertanyaan ini wajib diisi';
                    }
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

            @include('public.client-forms.partials.progress-bar', ['formTitle' => 'Formulir Riwayat Hidup - Non-Industri'])
            @include('public.client-forms.partials.server-errors')

            <form action="{{ route('public.client-form.non-industri.store') }}"
                  method="POST"
                  id="nonIndustriUCPSCForm"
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
                {{-- HALAMAN 1 DARI 8: PERNYATAAN KEJUJURAN                         --}}
                {{-- ============================================================== --}}
                <div x-show="page === 1" class="space-y-4">
                    @include('public.client-forms.partials.hero-card', [
                        'title' => 'Formulir Riwayat Hidup - Non-Industri',
                        'description' => 'Formulir Riwayat Hidup ini digunakan untuk memberikan informasi lengkap tentang diri Anda. Segala data yang Anda berikan dalam Formulir Riwayat Hidup ini akan terjamin kerahasiaannya dan hanya akan digunakan untuk keperluan psikotes semata.',
                    ])

                    <div id="card_consent_agree" class="bg-white rounded-xl border shadow-xs p-6 space-y-4 transition"
                         :class="errors['consent_agree'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm sm:text-base font-bold text-slate-900 leading-snug">
                            Semua keterangan yang saya berikan dalam Formulir Riwayat Hidup ini, saya buat dengan jujur dan sungguh-sungguh. <span class="text-rose-500">*</span>
                        </label>
                        <div class="space-y-2.5 pt-1">
                            <label class="p-3.5 rounded-lg border-2 transition cursor-pointer flex items-center gap-3 font-semibold text-sm"
                                   :class="consent_agree === 'Setuju' ? 'border-2 border-purple-deep bg-[#F3EAFB] text-purple-deep ring-2 ring-purple-deep/15' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD]'">
                                <input type="radio" name="consent_agree" value="Setuju" x-model="consent_agree" @change="delete errors['consent_agree']" class="w-4 h-4 text-purple-deep focus:ring-purple-deep">
                                <span>Setuju</span>
                            </label>
                            <label class="p-3.5 rounded-lg border-2 transition cursor-pointer flex items-center gap-3 font-semibold text-sm"
                                   :class="consent_agree === 'Tidak Setuju' ? 'border-rose-400 bg-rose-50/70 text-rose-700' : 'border-[#EDE1FA] text-slate-700 hover:bg-[#FAF9FD]'">
                                <input type="radio" name="consent_agree" value="Tidak Setuju" x-model="consent_agree" @change="delete errors['consent_agree']" class="w-4 h-4 text-rose-600 focus:ring-rose-500">
                                <span>Tidak Setuju</span>
                            </label>
                        </div>
                        <template x-if="errors['consent_agree']">
                            <p class="text-xs text-rose-600 font-medium pt-1" x-text="errors['consent_agree']"></p>
                        </template>
                    </div>

                    <div class="flex items-center justify-end pt-3">
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Berikutnya</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 2 DARI 8: DATA DIRI                                    --}}
                {{-- ============================================================== --}}
                <div x-show="page === 2" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Data Diri</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Silakan lengkapi informasi identitas diri Anda.</p>
    </div>
</div>

                    <div id="card_nama_lengkap" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['nama_lengkap'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_lengkap" x-model="nama_lengkap" @input="delete errors['nama_lengkap']" placeholder="Nama lengkap sesuai identitas" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['nama_lengkap']"><p class="text-xs text-rose-600 font-medium" x-text="errors['nama_lengkap']"></p></template>
                    </div>

                    <div id="card_jenis_kelamin" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['jenis_kelamin'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Jenis Kelamin <span class="text-rose-500">*</span></label>
                        <select name="jenis_kelamin" x-model="jenis_kelamin" @change="delete errors['jenis_kelamin']" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            @foreach(config('form_options.id.gender') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['jenis_kelamin']"><p class="text-xs text-rose-600 font-medium" x-text="errors['jenis_kelamin']"></p></template>
                    </div>

                    <div id="card_tempat_lahir" class="bg-white rounded-xl border shadow-xs p-5 space-y-3 transition" :class="errors['tempat_lahir'] || errors['tanggal_lahir'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Tempat, Tanggal Lahir <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <span class="text-xs text-slate-500 block mb-1">Kota / Tempat Lahir:</span>
                                <input type="text" name="tempat_lahir" x-model="tempat_lahir" @input="delete errors['tempat_lahir']" placeholder="Contoh: Surabaya" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                                <template x-if="errors['tempat_lahir']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['tempat_lahir']"></p></template>
                            </div>
                            <div id="card_tanggal_lahir">
                                <span class="text-xs text-slate-500 block mb-1">Tanggal Lahir:</span>
                                <input type="date" name="tanggal_lahir" x-model="tanggal_lahir" @change="delete errors['tanggal_lahir']" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                                <template x-if="errors['tanggal_lahir']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['tanggal_lahir']"></p></template>
                            </div>
                        </div>
                    </div>

                    <div id="card_urutan_kelahiran" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['urutan_kelahiran'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Urutan Kelahiran <span class="text-rose-500">*</span></label>
                        <p class="text-xs text-slate-500">Anak ke _____ dari _____ bersaudara</p>
                        <input type="text" name="urutan_kelahiran" x-model="urutan_kelahiran" @input="delete errors['urutan_kelahiran']" placeholder="Contoh: Anak ke 1 dari 2 bersaudara" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['urutan_kelahiran']"><p class="text-xs text-rose-600 font-medium" x-text="errors['urutan_kelahiran']"></p></template>
                    </div>

                    <div id="card_alamat_sekarang" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['alamat_sekarang'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Alamat Sekarang <span class="text-rose-500">*</span></label>
                        <textarea name="alamat_sekarang" rows="2" x-model="alamat_sekarang" @input="delete errors['alamat_sekarang']" placeholder="Alamat domisili saat ini..." class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['alamat_sekarang']"><p class="text-xs text-rose-600 font-medium" x-text="errors['alamat_sekarang']"></p></template>
                    </div>

                    <div id="card_asal_kota" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['asal_kota'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Asal Kota <span class="text-rose-500">*</span></label>
                        <input type="text" name="asal_kota" x-model="asal_kota" @input="delete errors['asal_kota']" placeholder="Contoh: Surabaya" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['asal_kota']"><p class="text-xs text-rose-600 font-medium" x-text="errors['asal_kota']"></p></template>
                    </div>

                    <div id="card_phone" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['phone'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">No. Telp/HP <span class="text-rose-500">*</span></label>
                        <input type="tel" name="phone" x-model="phone" inputmode="numeric" pattern="[0-9]+" title="Hanya boleh diisi angka (0-9)" @input="phone = $el.value.replace(/[^0-9]/g, ''); $el.value = phone; delete errors['phone']" @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()" placeholder="Contoh: 081234567890" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['phone']"><p class="text-xs text-rose-600 font-medium" x-text="errors['phone']"></p></template>
                    </div>

                    <div id="card_email" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['email'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Alamat Email Aktif <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" x-model="email" @input="delete errors['email']" placeholder="nama@email.com" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['email']"><p class="text-xs text-rose-600 font-medium" x-text="errors['email']"></p></template>
                    </div>

                    <div id="card_agama" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['agama'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Agama/Kepercayaan <span class="text-rose-500">*</span></label>
                        <select name="agama" x-model="agama" @change="delete errors['agama']" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Pilih Agama / Kepercayaan --</option>
                            @foreach(config('form_options.id.religion') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['agama']"><p class="text-xs text-rose-600 font-medium" x-text="errors['agama']"></p></template>
                    </div>

                    <div id="card_suku_bangsa" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['suku_bangsa'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Suku Bangsa <span class="text-rose-500">*</span></label>
                        <input type="text" name="suku_bangsa" x-model="suku_bangsa" @input="delete errors['suku_bangsa']" placeholder="Contoh: Jawa / Tionghoa / Batak / Sunda" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        <template x-if="errors['suku_bangsa']"><p class="text-xs text-rose-600 font-medium" x-text="errors['suku_bangsa']"></p></template>
                    </div>

                    <div id="card_pendidikan_terakhir" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['pendidikan_terakhir'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Pendidikan Terakhir yang Berijazah <span class="text-rose-500">*</span></label>
                        <select name="pendidikan_terakhir" x-model="pendidikan_terakhir" @change="delete errors['pendidikan_terakhir']" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                            <option value="">-- Pilih Pendidikan Terakhir --</option>
                            @foreach(config('form_options.id.education_child') as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <template x-if="errors['pendidikan_terakhir']"><p class="text-xs text-rose-600 font-medium" x-text="errors['pendidikan_terakhir']"></p></template>
                    </div>

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Kembali</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Berikutnya</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 3 DARI 8: DATA KELUARGA (35 SOAL GFORM ASLI)           --}}
                {{-- ============================================================== --}}
                <div x-show="page === 3" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Data Keluarga</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Informasi latar belakang keluarga (ayah, ibu, dan saudara kandung 1–5).</p>
    </div>
</div>

                    {{-- Data Ayah --}}
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-4">
                        <h3 class="font-bold text-purple-deep text-base border-b border-purple-100 pb-2">Data Ayah</h3>
                        <div class="grid sm:grid-cols-2 gap-3.5">
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Nama Ayah</label><input type="text" name="ayah_nama" x-model="ayah_nama" placeholder="Nama ayah" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kelamin Ayah</label>
                                <select name="ayah_jenis_kelamin" x-model="ayah_jenis_kelamin" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Pilih --</option>
                                    @foreach(config('form_options.id.gender') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Usia Ayah</label><input type="text" name="ayah_usia" x-model="ayah_usia" placeholder="Contoh: 50 Tahun" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Pendidikan Ayah</label>
                                <select name="ayah_pendidikan" x-model="ayah_pendidikan" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Pilih Pendidikan --</option>
                                    @foreach(config('form_options.id.education_adult') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-700 mb-1">Pekerjaan Ayah</label><input type="text" name="ayah_pekerjaan" x-model="ayah_pekerjaan" placeholder="Contoh: Wiraswasta / Karyawan Swasta" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                        </div>
                    </div>

                    {{-- Data Ibu --}}
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-4">
                        <h3 class="font-bold text-purple-deep text-base border-b border-purple-100 pb-2">Data Ibu</h3>
                        <div class="grid sm:grid-cols-2 gap-3.5">
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Nama Ibu</label><input type="text" name="ibu_nama" x-model="ibu_nama" placeholder="Nama ibu" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kelamin Ibu</label>
                                <select name="ibu_jenis_kelamin" x-model="ibu_jenis_kelamin" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Pilih --</option>
                                    @foreach(config('form_options.id.gender') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Usia Ibu</label><input type="text" name="ibu_usia" x-model="ibu_usia" placeholder="Contoh: 47 Tahun" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Pendidikan Ibu</label>
                                <select name="ibu_pendidikan" x-model="ibu_pendidikan" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Pilih Pendidikan --</option>
                                    @foreach(config('form_options.id.education_adult') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-700 mb-1">Pekerjaan Ibu</label><input type="text" name="ibu_pekerjaan" x-model="ibu_pekerjaan" placeholder="Contoh: Ibu Rumah Tangga / Guru" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                        </div>
                    </div>

                    {{-- Saudara 1 s.d. 5 --}}
                    @for($s = 1; $s <= 5; $s++)
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Data Saudara {{ $s }} <span class="text-xs text-slate-400 font-normal">(Opsional)</span></h4>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Nama Saudara {{ $s }}</label><input type="text" name="saudara_{{ $s }}_nama" x-model="saudara_{{ $s }}_nama" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kelamin Saudara {{ $s }}</label>
                                <select name="saudara_{{ $s }}_jenis_kelamin" x-model="saudara_{{ $s }}_jenis_kelamin" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Pilih --</option>
                                    @foreach(config('form_options.id.gender') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Usia Saudara {{ $s }}</label><input type="text" name="saudara_{{ $s }}_usia" x-model="saudara_{{ $s }}_usia" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                            <div><label class="block text-xs font-bold text-slate-700 mb-1">Pendidikan Saudara {{ $s }}</label>
                                <select name="saudara_{{ $s }}_pendidikan" x-model="saudara_{{ $s }}_pendidikan" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm bg-white">
                                    <option value="">-- Pilih Pendidikan --</option>
                                    @foreach(config('form_options.id.education_child') as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-700 mb-1">Pekerjaan Saudara {{ $s }}</label><input type="text" name="saudara_{{ $s }}_pekerjaan" x-model="saudara_{{ $s }}_pekerjaan" class="w-full px-3 py-2 rounded-lg border border-[#E4D2F5] text-sm"></div>
                        </div>
                    </div>
                    @endfor

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Kembali</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Berikutnya</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 4 DARI 8: RIWAYAT PENDIDIKAN FORMAL (26 SOAL)          --}}
                {{-- ============================================================== --}}
                <div x-show="page === 4" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Riwayat Pendidikan Formal</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Tuliskan riwayat pendidikan formal dari yang paling akhir</p>
    </div>
</div>

                    @for($e = 1; $e <= 5; $e++)
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Sekolah {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@else<span class="text-xs text-slate-400 font-normal">(Opsional)</span>@endif</h4>
                        <div class="space-y-3">
                            <div id="card_nama_sekolah_{{ $e }}">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Sekolah {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@endif</label>
                                <input type="text" name="nama_sekolah_{{ $e }}" x-model="nama_sekolah_{{ $e }}" @input="delete errors['nama_sekolah_{{ $e }}']" placeholder="Contoh: SMA Negeri 5 Surabaya" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm">
                                <template x-if="errors['nama_sekolah_{{ $e }}']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['nama_sekolah_{{ $e }}']"></p></template>
                            </div>
                            <div id="card_kota_sekolah_{{ $e }}">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Kota Sekolah {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@endif</label>
                                <input type="text" name="kota_sekolah_{{ $e }}" x-model="kota_sekolah_{{ $e }}" @input="delete errors['kota_sekolah_{{ $e }}']" placeholder="Contoh: Surabaya" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm">
                                <template x-if="errors['kota_sekolah_{{ $e }}']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['kota_sekolah_{{ $e }}']"></p></template>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div id="card_tahun_masuk_sekolah_{{ $e }}">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tahun Masuk Sekolah {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@endif</label>
                                    <input type="text" name="tahun_masuk_sekolah_{{ $e }}" x-model="tahun_masuk_sekolah_{{ $e }}" @input="delete errors['tahun_masuk_sekolah_{{ $e }}']" placeholder="Contoh: 2021" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm">
                                    <template x-if="errors['tahun_masuk_sekolah_{{ $e }}']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['tahun_masuk_sekolah_{{ $e }}']"></p></template>
                                </div>
                                <div id="card_tahun_keluar_sekolah_{{ $e }}">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tahun Keluar Sekolah {{ $e }} @if($e === 1)<span class="text-rose-500">*</span>@endif</label>
                                    <input type="text" name="tahun_keluar_sekolah_{{ $e }}" x-model="tahun_keluar_sekolah_{{ $e }}" @input="delete errors['tahun_keluar_sekolah_{{ $e }}']" placeholder="Contoh: 2024 / Sekarang" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm">
                                    <template x-if="errors['tahun_keluar_sekolah_{{ $e }}']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['tahun_keluar_sekolah_{{ $e }}']"></p></template>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-0.5">Keterangan Sekolah {{ $e }}</label>
                                <p class="text-[11px] text-slate-500 mb-1">Tuliskan jurusan jika ada</p>
                                <textarea name="keterangan_sekolah_{{ $e }}" rows="2" x-model="keterangan_sekolah_{{ $e }}" placeholder="Contoh: IPA / Lulus / Kelas XII" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                        </div>
                    </div>
                    @endfor

                    <div id="card_tidak_naik_kelas_alasan" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition" :class="errors['tidak_naik_kelas_alasan'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">Apakah Anda pernah tidak naik kelas? Jika ya, sebutkan kapan dan alasannya. <span class="text-rose-500">*</span></label>
                        <textarea name="tidak_naik_kelas_alasan" rows="2" x-model="tidak_naik_kelas_alasan" @input="delete errors['tidak_naik_kelas_alasan']" placeholder="Tulis 'Tidak pernah' bila tidak pernah tidak naik kelas..." class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        <template x-if="errors['tidak_naik_kelas_alasan']"><p class="text-xs text-rose-600 font-medium" x-text="errors['tidak_naik_kelas_alasan']"></p></template>
                    </div>

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Kembali</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Berikutnya</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 5 DARI 8: PENDIDIKAN NON FORMAL (9 SOAL)               --}}
                {{-- ============================================================== --}}
                <div x-show="page === 5" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Pendidikan Non Formal</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Tuliskan riwayat pendidikan non formal dari yang paling akhir</p>
    </div>
</div>

                    @for($k = 1; $k <= 3; $k++)
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Kursus {{ $k }} <span class="text-xs text-slate-400 font-normal">(Opsional)</span></h4>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kursus {{ $k }}</label>
                                <textarea name="jenis_kursus_{{ $k }}" rows="2" x-model="jenis_kursus_{{ $k }}" placeholder="Contoh: Bahasa Inggris" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tempat Kursus {{ $k }}</label>
                                <textarea name="tempat_kursus_{{ $k }}" rows="2" x-model="tempat_kursus_{{ $k }}" placeholder="Contoh: EF Surabaya" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Lama Kursus {{ $k }}</label>
                                <textarea name="lama_kursus_{{ $k }}" rows="2" x-model="lama_kursus_{{ $k }}" placeholder="Contoh: 1 Tahun" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                        </div>
                    </div>
                    @endfor

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Kembali</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Berikutnya</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 6 DARI 8: PENGALAMAN ORGANISASI (9 SOAL)               --}}
                {{-- ============================================================== --}}
                <div x-show="page === 6" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Pengalaman Organisasi</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Tuliskan dari yang paling akhir</p>
    </div>
</div>

                    @for($o = 1; $o <= 3; $o++)
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Organisasi {{ $o }} <span class="text-xs text-slate-400 font-normal">(Opsional)</span></h4>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Organisasi {{ $o }}</label>
                                <textarea name="organisasi_{{ $o }}_nama" rows="2" x-model="organisasi_{{ $o }}_nama" placeholder="Contoh: OSIS / Pramuka" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Posisi/Jabatan Organisasi {{ $o }}</label>
                                <textarea name="organisasi_{{ $o }}_jabatan" rows="2" x-model="organisasi_{{ $o }}_jabatan" placeholder="Contoh: Sekretaris" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Lama Berorganisasi di Organisasi {{ $o }}</label>
                                <textarea name="organisasi_{{ $o }}_lama" rows="2" x-model="organisasi_{{ $o }}_lama" placeholder="Contoh: 2 Tahun" class="w-full px-3.5 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                            </div>
                        </div>
                    </div>
                    @endfor

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Kembali</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Berikutnya</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 7 DARI 8: PRESTASI (1 SOAL)                            --}}
                {{-- ============================================================== --}}
                <div x-show="page === 7" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Prestasi</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Pencapaian akademik maupun non-akademik yang pernah diraih.</p>
    </div>
</div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-2">
                        <label class="block text-sm font-bold text-slate-900">Jika Anda pernah meraih prestasi, tuliskan prestasi apa saja yang pernah Anda raih. Prestasi di sini, boleh yang sifatnya akademik maupun non-akademik. <span class="text-xs font-normal text-slate-400">(Opsional)</span></label>
                        <textarea name="prestasi" rows="4" x-model="prestasi" placeholder="Tuliskan daftar prestasi beserta tahunnya (kosongkan bila belum ada)..." class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                    </div>

                    <div class="flex items-center justify-between pt-3">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Kembali</button>
                        <button type="button" @click="nextPage()" class="px-6 py-3 rounded-lg bg-purple-deep hover:bg-[#3D1D66] text-white font-semibold text-sm shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <span>Berikutnya</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ============================================================== --}}
                {{-- HALAMAN 8 DARI 8: DESKRIPSI DIRI (24 SOAL GFORM ASLI)          --}}
                {{-- ============================================================== --}}
                <div x-show="page === 8" x-cloak class="space-y-4">
                    <div class="bg-gradient-to-r from-purple-deep via-[#4A2F85] to-purple-light rounded-2xl p-6 text-white shadow-md relative overflow-hidden">
    <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="relative z-10 space-y-1.5">
<h2 class="text-xl sm:text-2xl font-extrabold text-white">Deskripsi Diri</h2>
                        <p class="text-xs sm:text-sm text-white/90 mt-1">Riwayat kesehatan, kelebihan & kelemahan, serta pemetaan minat akademik dan karir.</p>
    </div>
</div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-2">
                        <label class="block text-sm font-bold text-slate-900">Tuliskan riwayat hidup yang sifatnya menimbulkan trauma (jika ada).</label>
                        <textarea name="riwayat_trauma" rows="2" x-model="riwayat_trauma" placeholder="Opsional — kosongkan bila tidak ada" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] text-sm bg-[#FAF9FD]/40 focus:bg-white outline-none"></textarea>
                    </div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-2">
                        <label class="block text-sm font-bold text-slate-900">Tuliskan riwayat penyakit yang sifatnya sampai membutuhkan opname (jika ada).</label>
                        <textarea name="riwayat_penyakit_opname" rows="2" x-model="riwayat_penyakit_opname" placeholder="Opsional — kosongkan bila tidak ada" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] text-sm bg-[#FAF9FD]/40 focus:bg-white outline-none"></textarea>
                    </div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-2">
                        <label class="block text-sm font-bold text-slate-900">Apakah Anda pernah konsultasi dengan psikolog sebelumnya? Jika ya, tuliskan jenis dan tujuan dari konsultasi tersebut.</label>
                        <textarea name="konsultasi_psikolog" rows="2" x-model="konsultasi_psikolog" placeholder="Opsional — kosongkan bila belum pernah" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] text-sm bg-[#FAF9FD]/40 focus:bg-white outline-none"></textarea>
                    </div>

                    {{-- Kelebihan 1-3 & Kelemahan 1-3 --}}
                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Kelebihan Diri (Wajib 3 Butir) <span class="text-rose-500">*</span></h4>
                        <div class="space-y-3">
                            @for($i = 1; $i <= 3; $i++)
                            <div id="card_kelebihan_{{ $i }}">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Kelebihan Diri {{ $i }} <span class="text-rose-500">*</span></label>
                                <textarea rows="2" name="kelebihan_{{ $i }}" x-model="kelebihan_{{ $i }}" @input="delete errors['kelebihan_{{ $i }}']" placeholder="Kelebihan {{ $i }}" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></textarea>
                                <template x-if="errors['kelebihan_{{ $i }}']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['kelebihan_{{ $i }}']"></p></template>
                            </div>
                            @endfor
                        </div>
                    </div>

                    <div class="bg-white rounded-xl border border-[#EDE1FA] shadow-xs p-5 space-y-3">
                        <h4 class="font-bold text-purple-deep text-sm">Kelemahan Diri (Wajib 3 Butir) <span class="text-rose-500">*</span></h4>
                        <div class="space-y-3">
                            @for($i = 1; $i <= 3; $i++)
                            <div id="card_kelemahan_{{ $i }}">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Kelemahan Diri {{ $i }} <span class="text-rose-500">*</span></label>
                                <textarea rows="2" name="kelemahan_{{ $i }}" x-model="kelemahan_{{ $i }}" @input="delete errors['kelemahan_{{ $i }}']" placeholder="Kelemahan {{ $i }}" class="w-full px-3.5 py-2 rounded-lg border border-[#E4D2F5] text-sm"></textarea>
                                <template x-if="errors['kelemahan_{{ $i }}']"><p class="text-xs text-rose-600 font-medium mt-1" x-text="errors['kelemahan_{{ $i }}']"></p></template>
                            </div>
                            @endfor
                        </div>
                    </div>

                    {{-- Minat Akademik & Karir (15 soal wajib GForm asli) --}}
                    @php
                        $academicQuestions = [
                            ['name' => 'mapel_nilai_tertinggi', 'label' => 'Mata Pelajaran dengan Nilai Tertinggi', 'desc' => 'Jika sudah berkuliah, tuliskan mata kuliah.', 'type' => 'text', 'ph' => 'Contoh: Matematika / Biologi'],
                            ['name' => 'mapel_nilai_terendah', 'label' => 'Mata Pelajaran dengan Nilai Terendah', 'desc' => 'Jika sudah berkuliah, tuliskan mata kuliah.', 'type' => 'text', 'ph' => 'Contoh: Fisika / Sejarah'],
                            ['name' => 'mata_pelajaran_disukai', 'label' => 'Mata Pelajaran yang Disukai', 'desc' => 'Jika sudah berkuliah, tuliskan mata kuliah.', 'type' => 'text', 'ph' => 'Contoh: Bahasa Inggris / Seni'],
                            ['name' => 'mata_pelajaran_tidak_disukai', 'label' => 'Mata Pelajaran yang Tidak Disukai', 'desc' => 'Jika sudah berkuliah, tuliskan mata kuliah.', 'type' => 'text', 'ph' => 'Contoh: Kimia'],
                            ['name' => 'gaya_belajar', 'label' => 'Gaya Belajar', 'desc' => 'Misalnya rajin mencatat/menghafal/punya jam belajar sendiri/sambil mendengarkan musik/mengerjakan latihan soal/hanya mendengarkan di kelas, dll.', 'type' => 'textarea', 'ph' => 'Tuliskan gaya belajar Anda...'],
                            ['name' => 'kegiatan_disenangi', 'label' => 'Hal/Kegiatan yang Disenangi', 'type' => 'textarea', 'ph' => 'Contoh: Menggambar, berdiskusi, bermain musik'],
                            ['name' => 'kegiatan_tidak_disenangi', 'label' => 'Hal/Kegiatan yang Tidak Disenangi', 'type' => 'textarea', 'ph' => 'Contoh: Menghafal dalam waktu lama'],
                            ['name' => 'cita_cita', 'label' => 'Cita-Cita', 'type' => 'text', 'ph' => 'Contoh: Arsitek / Psikolog / Pengusaha'],
                            ['name' => 'usaha_cita_cita', 'label' => 'Usaha yang Telah Dilakukan untuk Cita-Cita yang Dimiliki', 'type' => 'textarea', 'ph' => 'Ceritakan langkah yang sudah Anda lakukan...'],
                            ['name' => 'rencana_cita_cita', 'label' => 'Hal yang Akan Dilakukan untuk Cita-Cita yang Dimiliki', 'type' => 'textarea', 'ph' => 'Ceritakan rencana Anda ke depan...'],
                            ['name' => 'bidang_pekerjaan_disukai', 'label' => 'Bidang Pekerjaan yang Disukai', 'type' => 'textarea', 'ph' => 'Contoh: Desain, Teknologi, Pendidikan'],
                            ['name' => 'bidang_pekerjaan_tidak_disukai', 'label' => 'Bidang Pekerjaan yang Tidak Disukai', 'type' => 'textarea', 'ph' => 'Contoh: Administrasi rutin'],
                            ['name' => 'aktivitas_disukai_kurang_mahir', 'label' => 'Pekerjaan/Aktivitas yang Disukai namun Kurang Mahir', 'type' => 'textarea', 'ph' => 'Contoh: Public speaking / bernyanyi'],
                            ['name' => 'aktivitas_tidak_disukai_cukup_mahir', 'label' => 'Pekerjaan/Aktivitas yang Tidak Disukai namun Cukup Mahir', 'type' => 'textarea', 'ph' => 'Contoh: Menghitung data tabel'],
                            ['name' => 'deskripsi_diri_bebas', 'label' => 'Deskripsikan diri Anda secara bebas dalam 1-2 paragraf.', 'type' => 'textarea', 'ph' => 'Tuliskan gambaran diri Anda secara bebas dalam 1-2 paragraf...'],
                        ];
                    @endphp

                    @foreach($academicQuestions as $aq)
                    <div id="card_{{ $aq['name'] }}" class="bg-white rounded-xl border shadow-xs p-5 space-y-2 transition"
                         :class="errors['{{ $aq['name'] }}'] ? 'border-rose-400 bg-rose-50/20' : 'border-[#EDE1FA]'">
                        <label class="block text-sm font-bold text-slate-900">{{ $aq['label'] }} <span class="text-rose-500">*</span></label>
                        @if(!empty($aq['desc']))
                            <p class="text-xs text-slate-500">{{ $aq['desc'] }}</p>
                        @endif
                        @if($aq['type'] === 'textarea')
                            <textarea name="{{ $aq['name'] }}" rows="{{ $aq['name'] === 'deskripsi_diri_bebas' ? 4 : 2 }}" x-model="{{ $aq['name'] }}" @input="delete errors['{{ $aq['name'] }}']" placeholder="{{ $aq['ph'] }}" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white"></textarea>
                        @else
                            <input type="text" name="{{ $aq['name'] }}" x-model="{{ $aq['name'] }}" @input="delete errors['{{ $aq['name'] }}']" placeholder="{{ $aq['ph'] }}" class="w-full px-4 py-2.5 rounded-lg border border-[#E4D2F5] focus:border-purple-deep focus:ring-4 focus:ring-purple-deep/10 text-sm outline-none transition bg-[#FAF9FD]/40 focus:bg-white">
                        @endif
                        <template x-if="errors['{{ $aq['name'] }}']"><p class="text-xs text-rose-600 font-medium" x-text="errors['{{ $aq['name'] }}']"></p></template>
                    </div>
                    @endforeach

                    <div class="flex items-center justify-between pt-4">
                        <button type="button" @click="prevPage()" class="px-5 py-3 rounded-lg border border-[#D9C2F0] bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm transition cursor-pointer">Kembali</button>
                        <button type="submit" :disabled="formSubmitted" :class="formSubmitted ? 'opacity-65 cursor-not-allowed' : 'cursor-pointer'" class="px-7 py-3 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-sm shadow-xs transition flex items-center gap-2">
                            <span x-text="formSubmitted ? 'Mengirim...' : 'Kirim Formulir Pendaftaran'">Kirim Formulir Pendaftaran</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 2 11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        </button>
                    </div>
                </div>
            </form>

            <footer class="pt-6 text-center text-xs text-slate-400">
                Formulir Pendaftaran Resmi Universitas Ciputra Psychological Service Center (UC PSC).<br>
                &copy; {{ date('Y') }} Universitas Ciputra Surabaya. Seluruh Hak Cipta Dilindungi.
            </footer>
        </div>
    </main>
</body>
</html>
