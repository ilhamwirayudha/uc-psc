@extends('layouts.dashboard')

@section('title', $counselor->name . ' — Detail Psikolog — UC PSC')
@section('page-title', 'Detail Psikolog')
@section('page-subtitle', 'Profil psikolog, status praktik, lisensi, riwayat layanan, dan log aktivitas')
@section('lock_viewport', '1')

@php
    $isAdmin = auth()->user()->isAdmin();
    $tabMap = [
        'profil' => 'Profil Psikolog',
        'konseling' => 'Layanan Konseling',
        'psikotes' => 'Layanan Psikotes',
        'aktivitas' => 'Log Aktivitas',
        'pengaturan' => 'Pengaturan',
    ];
    $requestedTab = $errors->any() ? 'profil' : request('tab');
    $initialTab = in_array($requestedTab, array_keys($tabMap), true) ? $requestedTab : 'profil';
    $initialTabLabel = $tabMap[$initialTab];
    $initials = collect(preg_split('/\s+/', trim((string) $counselor->name)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'PS';
    $counselorCode = '#PSI-' . str_pad($counselor->id, 4, '0', STR_PAD_LEFT);
    $updatedLabel = ($counselor->updated_at ?? $counselor->created_at)?->locale('id')->isoFormat('D MMMM Y, HH:mm') ?? '-';
    $waDigits = preg_replace('/\D+/', '', (string) ($counselor->phone ?? ''));
    if (str_starts_with($waDigits, '0')) {
        $waDigits = '62' . substr($waDigits, 1);
    }
    $effectiveNip = $counselor->nip ?: ($counselor->user?->employee_id ?? '');
    $effectiveGender = $counselor->gender ?: ($counselor->user?->gender ?? '');
    $genderDisplay = match (strtolower((string) $effectiveGender)) {
        'l', 'laki-laki', 'male' => 'Laki-laki',
        'p', 'perempuan', 'female' => 'Perempuan',
        default => '-',
    };
    $birthDateFormatted = $counselor->birth_date
        ? $counselor->birth_date->locale('id')->isoFormat('D MMMM Y')
        : '';
    $birthDateInput = $counselor->birth_date ? $counselor->birth_date->format('Y-m-d') : '';
    $domicileDisplay = $counselor->full_address !== '-' ? $counselor->full_address : (trim((string) ($counselor->address ?? '')) ?: '-');
    $specializations = \App\Models\Counselor::SPECIALIZATIONS;
    $currentSpec = old('specialization', $counselor->specialization ?? '');
    if ($currentSpec !== '' && !in_array($currentSpec, $specializations, true)) {
        $specializations[] = $currentSpec;
    }
    $statusLabels = [
        'data_masuk' => 'Data Masuk',
        'waiting_list' => 'Waiting List',
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'terjadwal_gocal' => 'Terjadwal',
        'reminder_h1' => 'Reminder H-1',
        'perlu_bayar_overtime' => 'Bayar Overtime',
        'perlu_sesi_lanjutan' => 'Sesi Lanjutan',
        'selesai' => 'Selesai',
        'batal' => 'Dibatalkan',
    ];
    $activityCategoryLabels = [
        'akun' => 'Akun',
        'keamanan' => 'Keamanan',
        'klien' => 'Klien',
        'perusahaan' => 'Perusahaan',
        'formulir' => 'Formulir',
        'layanan' => 'Layanan',
        'penugasan' => 'Penugasan',
        'laporan' => 'Laporan',
        'sistem' => 'Sistem',
    ];
@endphp

@section('breadcrumbs')
    <nav aria-label="Breadcrumb"
         x-data="{ activeTabLabel: @js($initialTabLabel) }"
         @counselor-tab-changed.window="activeTabLabel = $event.detail.label"
         class="hidden sm:flex items-center gap-1.5 text-[13px] font-medium text-purple-deep/65 mb-1.5 flex-wrap">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 hover:text-orange transition-colors truncate max-w-[180px] md:max-w-[240px]">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            <span>Dashboard</span>
        </a>
        <span class="text-purple-deep/30 select-none" aria-hidden="true">/</span>
        <a href="{{ route('counselors.index') }}" class="hover:text-orange transition-colors truncate max-w-[160px] md:max-w-[220px]">Psikolog</a>
        <span class="text-purple-deep/30 select-none" aria-hidden="true">/</span>
        <a href="{{ route('counselors.show', $counselor) }}" class="hover:text-orange transition-colors truncate max-w-[180px] md:max-w-[240px]">{{ $counselor->name }}</a>
        <span class="text-purple-deep/30 select-none" aria-hidden="true">/</span>
        <span aria-current="page" x-text="activeTabLabel" class="text-purple-deep font-semibold truncate max-w-[200px] md:max-w-[280px]">
            {{ $initialTabLabel }}
        </span>
    </nav>
@endsection

@section('content')
<div id="counselor-detail-root" x-data="{
    activeTab: @js($initialTab),
    tabLabels: @js($tabMap),
    editMode: @js($isAdmin && $errors->any()),
    showUnsavedModal: false,
    showDeleteModal: false,
    pendingActionType: null,
    pendingTarget: null,
    isSubmitting: false,

    hasSavedPhoto: @js((bool) $counselor->photo_url),
    previewPhotoUrl: null,
    removePhoto: @js(old('remove_photo') === '1'),
    hasSelectedPhotoFile: false,
    photoClientError: '',
    isProcessingPhoto: false,

    formData: {
        name: @js(old('name', $counselor->name ?? '')),
        gender: @js(old('gender', $effectiveGender)),
        birth_place: @js(old('birth_place', $counselor->birth_place ?? '')),
        birth_date: @js(old('birth_date', $birthDateInput)),
        phone: @js(old('phone', $counselor->phone ?? '')),
        email: @js(old('email', $counselor->email ?? '')),
        address: @js(old('address', $counselor->address ?? '')),
        status: @js(old('status', $counselor->status ?? 'active')),
        nip: @js(old('nip', $effectiveNip)),
        specialization: @js(old('specialization', $counselor->specialization ?? '')),
        sipp_number: @js(old('sipp_number', $counselor->sipp_number ?? '')),
        str_number: @js(old('str_number', $counselor->str_number ?? '')),
    },
    initialFormData: {
        name: @js($counselor->name ?? ''),
        gender: @js($effectiveGender),
        birth_place: @js($counselor->birth_place ?? ''),
        birth_date: @js($birthDateInput),
        phone: @js($counselor->phone ?? ''),
        email: @js($counselor->email ?? ''),
        address: @js($counselor->address ?? ''),
        status: @js($counselor->status ?? 'active'),
        nip: @js($effectiveNip),
        specialization: @js($counselor->specialization ?? ''),
        sipp_number: @js($counselor->sipp_number ?? ''),
        str_number: @js($counselor->str_number ?? ''),
    },

    init() {
        window.counselorDetailComponent = this;
    },

    isFormDirty() {
        if (!this.editMode) return false;
        return JSON.stringify(this.formData) !== JSON.stringify(this.initialFormData)
            || this.hasSelectedPhotoFile
            || this.removePhoto;
    },

    markRemovePhoto() {
        if (this.previewPhotoUrl) {
            URL.revokeObjectURL(this.previewPhotoUrl);
            this.previewPhotoUrl = null;
        }
        this.hasSelectedPhotoFile = false;
        this.photoClientError = '';
        const fileEl = document.getElementById('counselor_photo_input');
        if (fileEl) fileEl.value = '';
        this.removePhoto = this.hasSavedPhoto;
    },

    resetPhotoSelection() {
        if (this.previewPhotoUrl) {
            URL.revokeObjectURL(this.previewPhotoUrl);
            this.previewPhotoUrl = null;
        }
        this.hasSelectedPhotoFile = false;
        this.removePhoto = false;
        this.photoClientError = '';
        this.isProcessingPhoto = false;
        const fileEl = document.getElementById('counselor_photo_input');
        if (fileEl) fileEl.value = '';
    },

    async handlePhotoFileChange(event) {
        const input = event.target;
        const file = input.files && input.files[0] ? input.files[0] : null;
        this.photoClientError = '';

        if (this.previewPhotoUrl) {
            URL.revokeObjectURL(this.previewPhotoUrl);
            this.previewPhotoUrl = null;
        }

        if (!file) {
            this.hasSelectedPhotoFile = false;
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        if (!allowedTypes.includes(file.type) && !allowedExts.includes(ext)) {
            this.photoClientError = 'Format file tidak didukung. Gunakan gambar berformat JPG, JPEG, PNG, atau WEBP (maks. 5 MB).';
            this.hasSelectedPhotoFile = false;
            input.value = '';
            return;
        }

        const maxRawBytes = 5 * 1024 * 1024;
        if (file.size > maxRawBytes) {
            this.photoClientError = 'Ukuran file terlalu besar (' + (file.size / (1024 * 1024)).toFixed(1) + ' MB). Maksimal ukuran gambar adalah 5 MB (JPG, JPEG, PNG, WEBP).';
            this.hasSelectedPhotoFile = false;
            input.value = '';
            return;
        }

        const optimizeThresholdBytes = 1400 * 1024;
        let finalFile = file;
        if (file.size > optimizeThresholdBytes) {
            this.isProcessingPhoto = true;
            try {
                finalFile = await this.compressPhotoFile(file);
                const dt = new DataTransfer();
                dt.items.add(finalFile);
                input.files = dt.files;
            } catch (err) {
                console.warn('Gagal mengompresi foto di browser, menggunakan file asli:', err);
            } finally {
                this.isProcessingPhoto = false;
            }
        }

        this.previewPhotoUrl = URL.createObjectURL(finalFile);
        this.hasSelectedPhotoFile = true;
        this.removePhoto = false;
    },

    compressPhotoFile(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onerror = () => reject(new Error('Gagal membaca file gambar.'));
            reader.onload = () => {
                const img = new Image();
                img.onerror = () => reject(new Error('Gagal memuat gambar.'));
                img.onload = () => {
                    const maxDim = 800;
                    let w = img.naturalWidth || img.width;
                    let h = img.naturalHeight || img.height;
                    if (w > maxDim || h > maxDim) {
                        const scale = Math.min(maxDim / w, maxDim / h);
                        w = Math.max(1, Math.round(w * scale));
                        h = Math.max(1, Math.round(h * scale));
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) {
                        resolve(file);
                        return;
                    }
                    ctx.clearRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);

                    const targetMime = file.type === 'image/png' ? 'image/webp' : (file.type === 'image/webp' ? 'image/webp' : 'image/jpeg');
                    const targetExt = targetMime === 'image/webp' ? 'webp' : 'jpg';
                    const baseName = (file.name || 'counselor-photo').replace(/\.[^.]+$/, '');

                    canvas.toBlob((blob) => {
                        if (!blob) {
                            resolve(file);
                            return;
                        }
                        resolve(new File([blob], baseName + '.' + targetExt, {
                            type: blob.type || targetMime,
                            lastModified: Date.now(),
                        }));
                    }, targetMime, 0.88);
                };
                img.src = reader.result;
            };
            reader.readAsDataURL(file);
        });
    },

    handleCancelEdit() {
        if (this.isFormDirty()) {
            this.pendingActionType = 'cancel_edit';
            this.pendingTarget = null;
            this.showUnsavedModal = true;
            return;
        }
        this.formData = JSON.parse(JSON.stringify(this.initialFormData));
        this.resetPhotoSelection();
        this.editMode = false;
    },

    switchTab(targetTab) {
        this.activeTab = targetTab;
        const url = new URL(window.location.href);
        url.searchParams.set('tab', targetTab);
        window.history.replaceState({}, '', url);
        window.dispatchEvent(new CustomEvent('counselor-tab-changed', {
            detail: { tab: targetTab, label: this.tabLabels[targetTab] || targetTab }
        }));
    },

    handleTabClick(targetTab) {
        if (this.activeTab === targetTab) return;
        if (this.isFormDirty()) {
            this.pendingActionType = 'tab';
            this.pendingTarget = targetTab;
            this.showUnsavedModal = true;
            return;
        }
        this.resetPhotoSelection();
        this.editMode = false;
        this.switchTab(targetTab);
    },

    confirmDiscard() {
        this.showUnsavedModal = false;
        const actionType = this.pendingActionType;
        const target = this.pendingTarget;
        this.pendingActionType = null;
        this.pendingTarget = null;
        this.formData = JSON.parse(JSON.stringify(this.initialFormData));
        this.resetPhotoSelection();
        this.editMode = false;
        if (actionType === 'tab' && target) {
            this.switchTab(target);
        } else if (actionType === 'navigate' && target) {
            window.location.href = target;
        }
    }
}" class="space-y-4 lg:flex-1 lg:flex lg:flex-col lg:min-h-0">

    {{-- ========================================================================= --}}
    {{-- CARD 1: HERO BANNER PSIKOLOG (FOTO PROFIL + NAMA & GELAR SAJA)            --}}
    {{-- ========================================================================= --}}
    <div class="bg-purple-deep/92 backdrop-blur-lg rounded-2xl border border-white/20 shadow-[0_14px_34px_rgba(74,35,128,0.16)] overflow-hidden text-white relative lg:shrink-0">
        <div class="absolute -right-12 -top-12 w-64 h-64 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>

        <div class="px-5 py-4 sm:px-6 sm:py-4.5 flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-5 relative z-10">
            {{-- Sisi Kiri: Foto Profil / Inisial & Nama + Gelar Psikolog --}}
            <div class="flex items-center gap-4 sm:gap-5 min-w-0">
                <div class="relative shrink-0">
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-xl overflow-hidden border border-[#D9C2F0]/40 ring-2 ring-black/10 shadow-sm select-none group/avatar">
                        <template x-if="previewPhotoUrl">
                            <img :src="previewPhotoUrl" alt="Preview Foto Profil Psikolog" class="w-full h-full object-cover object-top bg-white">
                        </template>
                        <template x-if="!previewPhotoUrl && !removePhoto && hasSavedPhoto">
                            <img src="{{ $counselor->photo_url }}" alt="{{ $counselor->name }}" class="w-full h-full object-cover object-top bg-white">
                        </template>
                        <template x-if="!previewPhotoUrl && (removePhoto || !hasSavedPhoto)">
                            <div class="w-full h-full bg-gradient-to-b from-[#4A247A] to-[#2D124D] flex items-center justify-center text-white font-bold text-lg sm:text-xl tracking-wider">
                                {{ $initials }}
                            </div>
                        </template>

                        @if($isAdmin)
                        <label
                            x-show="editMode && activeTab === 'profil'"
                            x-cloak
                            for="counselor_photo_input"
                            class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-0.5 bg-black/55 hover:bg-black/75 backdrop-blur-[1px] text-white cursor-pointer transition-all duration-200 select-none"
                            title="Klik untuk mengganti foto profil psikolog (JPG, JPEG, PNG, WEBP · maks. 5 MB)"
                        >
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                            <span class="text-[10px] font-medium leading-none">Ganti</span>
                        </label>
                        @endif
                    </div>

                    @if($isAdmin)
                    <button
                        type="button"
                        x-show="editMode && activeTab === 'profil' && (hasSelectedPhotoFile || (hasSavedPhoto && !removePhoto))"
                        x-cloak
                        @click.prevent.stop="markRemovePhoto()"
                        title="Hapus Foto Profil Psikolog"
                        class="absolute -top-1.5 -right-1.5 z-30 w-5 h-5 rounded-full bg-red-500 hover:bg-red-600 text-white border-2 border-white shadow-md flex items-center justify-center transition cursor-pointer"
                    >
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </button>
                    @endif
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight leading-tight">
                            {{ $counselor->name ?? '-' }}
                        </h2>
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-white/15 text-white border border-white/25 backdrop-blur-xs shadow-2xs shrink-0">
                            {{ $counselorCode }}
                        </span>
                    </div>
                    @if($isAdmin)
                    <p x-show="editMode && activeTab === 'profil'" x-cloak class="text-xs font-medium text-white/85 mt-1">
                        Klik foto profil untuk mengganti gambar · Format diterima: JPG, JPEG, PNG, WEBP (maks. 5 MB, rasio 1:1 disarankan).
                    </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- CARD 2: WORKSPACE TABS CONTAINER                                          --}}
    {{-- ========================================================================= --}}
    <div class="glass-card rounded-2xl overflow-hidden lg:flex-1 lg:flex lg:flex-col lg:min-h-0">
        {{-- Unified Tabs Navigation Header (5 Tabs) --}}
        <div class="px-4 sm:px-6 bg-purple-deep/95 border-b border-purple-900/30 flex items-center gap-4 sm:gap-6 overflow-x-auto overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden select-none lg:shrink-0">
            {{-- Tab 1: Profil Psikolog --}}
            <button type="button" @click="handleTabClick('profil')"
                    class="py-3 sm:py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'profil'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span>Profil Psikolog</span>
            </button>

            {{-- Tab 2: Layanan Konseling --}}
            <button type="button" @click="handleTabClick('konseling')"
                    class="py-3 sm:py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'konseling'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <span>Layanan Konseling</span>
            </button>

            {{-- Tab 3: Layanan Psikotes --}}
            <button type="button" @click="handleTabClick('psikotes')"
                    class="py-3 sm:py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'psikotes'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                    <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                    <path d="m9 14 2 2 4-4"></path>
                </svg>
                <span>Layanan Psikotes</span>
            </button>

            {{-- Tab 4: Log Aktivitas --}}
            <button type="button" @click="handleTabClick('aktivitas')"
                    class="py-3 sm:py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'aktivitas'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span>Log Aktivitas</span>
            </button>

            {{-- Tab 5: Pengaturan --}}
            <button type="button" @click="handleTabClick('pengaturan')"
                    class="py-3 sm:py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'pengaturan'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                <span>Pengaturan</span>
            </button>
        </div>

        {{-- Scrollable Content Container --}}
        <div class="p-4 sm:p-5 lg:p-6 bg-white lg:flex-1 lg:min-h-0 lg:overflow-y-auto custom-scrollbar">

            {{-- ============================================================ --}}
            {{-- TAB 1: PROFIL PSIKOLOG (1x1 VERTIKAL KIRI & KANAN)           --}}
            {{-- ============================================================ --}}
            <div x-show="activeTab === 'profil'" x-cloak>
                @if($errors->any())
                <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-xs font-medium text-red-700 space-y-1">
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
                @endif

                <div x-show="photoClientError !== ''" x-cloak class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-xs font-medium text-red-700">
                    <p x-text="photoClientError"></p>
                </div>

                <form id="counselor-edit-form" method="POST" action="{{ route('counselors.update', $counselor) }}" enctype="multipart/form-data" @submit="window.isSubmittingForm = true; isSubmitting = true">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remove_photo" :value="removePhoto ? '1' : '0'">
                    @if($isAdmin)
                    <input
                        type="file"
                        id="counselor_photo_input"
                        name="photo"
                        accept="image/jpeg,image/png,image/jpg,image/webp"
                        class="sr-only"
                        @change="handlePhotoFileChange($event)"
                    >
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
                        {{-- Sisi Kiri: Identitas (1x1 Vertikal) --}}
                        <div class="space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-purple-deep">Identitas</h3>
                            </div>

                            <div class="space-y-3.5">
                                {{-- 1. Nama Psikolog --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Psikolog <span x-show="editMode" class="text-red-500">*</span></label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $counselor->name ?: '-' }}</div>
                                    <input x-show="editMode" x-cloak type="text" name="name" x-model="formData.name" required
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                </div>

                                {{-- 2. Jenis Kelamin --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Kelamin</label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $genderDisplay }}</div>
                                    <select x-show="editMode" x-cloak name="gender" x-model="formData.gender"
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                        <option value="">Pilih Jenis Kelamin...</option>
                                        <option value="l">Laki-laki</option>
                                        <option value="p">Perempuan</option>
                                    </select>
                                </div>

                                {{-- 2. Tempat, Tanggal Lahir (2 sub-kolom Zero-Layout-Shift) --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Tempat, Tanggal Lahir</label>
                                    <div x-show="!editMode" class="grid grid-cols-2 gap-2">
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $counselor->birth_place ?: '-' }}</div>
                                        <div class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $birthDateFormatted ?: '-' }}</div>
                                    </div>
                                    <div x-show="editMode" x-cloak class="grid grid-cols-2 gap-2">
                                        <input type="text" name="birth_place" x-model="formData.birth_place" placeholder="Tempat Lahir"
                                               class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                        <input type="date" name="birth_date" x-model="formData.birth_date"
                                               class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                </div>

                                {{-- 3. No. Telepon --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon</label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $counselor->phone ?: '-' }}</div>
                                    <input x-show="editMode" x-cloak type="text" name="phone" x-model="formData.phone" placeholder="08xxxxxxxxxx" maxlength="15"
                                           oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                </div>

                                {{-- 4. Email --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Email</label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all">{{ $counselor->email ?: '-' }}</div>
                                    <input x-show="editMode" x-cloak type="email" name="email" x-model="formData.email" placeholder="nama@ucpsc.id"
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                </div>

                                {{-- 5. Alamat Domisili --}}
                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Domisili</label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words">{{ $domicileDisplay }}</div>
                                    <textarea x-show="editMode" x-cloak name="address" x-model="formData.address" rows="2" placeholder="Masukkan alamat domisili lengkap..."
                                              class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black bg-white shadow-xs"></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Sisi Kanan: Data Kepegawaian & Praktik (1x1 Vertikal) + Action Bar --}}
                        <div class="md:border-l md:border-slate-200 md:pl-6 flex flex-col justify-between gap-4">
                            <div class="space-y-3.5">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                    <h3 class="text-sm font-semibold text-purple-deep">Data Kepegawaian &amp; Praktik</h3>
                                    <span class="text-xs font-medium italic text-slate-500">*Data per tanggal {{ $updatedLabel }}</span>
                                </div>

                                <div class="space-y-3.5">
                                    {{-- 1. Status Keaktifan --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Status Keaktifan <span x-show="editMode" class="text-red-500">*</span></label>
                                        <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $counselor->status === 'active' ? 'Aktif' : 'Nonaktif' }}</div>
                                        <select x-show="editMode" x-cloak name="status" x-model="formData.status" required
                                                class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                            <option value="active">Aktif</option>
                                            <option value="inactive">Nonaktif</option>
                                        </select>
                                    </div>

                                    {{-- 2. NIP --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">NIP</label>
                                        <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $effectiveNip ?: '-' }}</div>
                                        <input x-show="editMode" x-cloak type="text" name="nip" x-model="formData.nip" placeholder="Opsional"
                                               class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>

                                    {{-- 3. Spesialisasi --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Spesialisasi</label>
                                        <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $counselor->specialization ?: '-' }}</div>
                                        <select x-show="editMode" x-cloak name="specialization" x-model="formData.specialization"
                                                class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                            <option value="">-- Pilih Spesialisasi --</option>
                                            @foreach($specializations as $spec)
                                                <option value="{{ $spec }}">{{ $spec }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    {{-- 4. No. SIPP --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. SIPP</label>
                                        <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $counselor->sipp_number ?: '-' }}</div>
                                        <input x-show="editMode" x-cloak type="text" name="sipp_number" x-model="formData.sipp_number" placeholder="Opsional"
                                               class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>

                                    {{-- 5. No. STR --}}
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. STR</label>
                                        <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $counselor->str_number ?: '-' }}</div>
                                        <input x-show="editMode" x-cloak type="text" name="str_number" x-model="formData.str_number" placeholder="Opsional"
                                               class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                </div>
                            </div>

                            @if($isAdmin)
                            <div class="pt-2 flex items-center justify-end gap-3">
                                <template x-if="!editMode">
                                    <button type="button" @click="editMode = true"
                                            class="px-5 py-2.5 min-h-[42px] rounded-lg bg-white hover:bg-purple-50 text-purple-deep border border-[#D9C2F0] hover:border-purple-deep font-semibold text-xs sm:text-sm transition shadow-xs cursor-pointer flex items-center gap-1.5">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        <span>Edit Profil</span>
                                    </button>
                                </template>
                                <template x-if="editMode">
                                    <div class="flex items-center gap-3">
                                        <button type="button" @click="handleCancelEdit()"
                                                class="px-5 py-2.5 min-h-[42px] rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs sm:text-sm shadow-xs transition cursor-pointer">
                                            Batal
                                        </button>
                                        <button type="submit" :disabled="isSubmitting || isProcessingPhoto"
                                                class="inline-flex items-center gap-1.5 px-5 py-2.5 min-h-[42px] rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs sm:text-sm shadow-xs transition cursor-pointer disabled:opacity-60">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                            <span x-text="isProcessingPhoto ? 'Memproses Foto...' : (isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan')"></span>
                                        </button>
                                    </div>
                                </template>
                            </div>
                            @endif
                        </div>
                    </div>
                </form>
            </div>

            {{-- ============================================================ --}}
            {{-- TAB 2: LAYANAN KONSELING                                     --}}
            {{-- ============================================================ --}}
            <div x-show="activeTab === 'konseling'" x-cloak class="space-y-6">
                <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between">
                        <h3 class="font-semibold text-white text-base">Riwayat Layanan Konseling</h3>
                        <span class="text-xs font-medium text-white/80">{{ $counselingBookings->count() }} Sesi</span>
                    </div>

                    @if($counselingBookings->isEmpty())
                    <div class="py-10 text-center text-slate-400 space-y-2 bg-white">
                        <svg class="w-10 h-10 mx-auto text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <p class="text-sm font-medium text-black">Belum ada sesi konseling yang ditugaskan kepada psikolog ini.</p>
                    </div>
                    @else
                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left text-[13px] font-medium">
                            <thead>
                                <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                    <th class="text-center px-3 py-3 w-12">No.</th>
                                    <th class="text-center px-4 py-3 whitespace-nowrap">Jadwal Sesi</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Nama Klien</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Paket Layanan</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Tahap Sesi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F3EAFB] bg-white">
                                @foreach($counselingBookings as $bk)
                                @php
                                    $bkUrl = route('bookings.show', $bk);
                                    $bkDate = $bk->tanggal_dijadwalkan
                                        ? ($bk->tanggal_dijadwalkan->format('d/m/Y') . ($bk->session_start ? ' ' . substr((string) $bk->session_start, 0, 5) : ''))
                                        : '-';
                                    $bkClientName = $bk->display_client_name ?: ($bk->client?->name ?? '-');
                                    $bkPaket = $bk->service_package_name ?: ($bk->client?->counseling_type ?: '-');
                                    $bkStatus = $statusLabels[$bk->status ?? ''] ?? ucwords(str_replace('_', ' ', (string) ($bk->status ?? '-')));
                                @endphp
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                    <td class="p-0 text-center"><a href="{{ $bkUrl }}" class="block w-full h-full px-3 py-3 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $loop->iteration }}</a></td>
                                    <td class="p-0 text-center"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $bkDate }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $bkClientName }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $bkPaket }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $bkStatus }}</a></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>

            {{-- ============================================================ --}}
            {{-- TAB 3: LAYANAN PSIKOTES                                      --}}
            {{-- ============================================================ --}}
            <div x-show="activeTab === 'psikotes'" x-cloak class="space-y-6">
                <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between">
                        <h3 class="font-semibold text-white text-base">Riwayat Penugasan Kandidat Psikotes</h3>
                        <span class="text-xs font-medium text-white/80">{{ $psychotestCandidates->count() }} Kandidat</span>
                    </div>

                    @if($psychotestCandidates->isEmpty())
                    <div class="py-10 text-center text-slate-400 space-y-2 bg-white">
                        <svg class="w-10 h-10 mx-auto text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                        <p class="text-sm font-medium text-black">Belum ada kandidat psikotes yang ditugaskan kepada psikolog ini.</p>
                    </div>
                    @else
                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left text-[13px] font-medium">
                            <thead>
                                <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                    <th class="text-center px-3 py-3 w-12">No.</th>
                                    <th class="text-center px-4 py-3 whitespace-nowrap">Jadwal Tes</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Nama Kandidat</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Perusahaan / Klien</th>
                                    <th class="text-center px-4 py-3 whitespace-nowrap">Deadline HPP</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Progres Laporan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F3EAFB] bg-white">
                                @foreach($psychotestCandidates as $cand)
                                @php
                                    $psyUrl = route('psychotest-bookings.show', $cand->booking_id);
                                    $psyDate = $cand->booking?->tanggal_dijadwalkan
                                        ? ($cand->booking->tanggal_dijadwalkan->format('d/m/Y') . ($cand->booking->session_start ? ' ' . substr((string) $cand->booking->session_start, 0, 5) : ''))
                                        : '-';
                                    $psyOrg = $cand->booking?->company?->name ?? $cand->booking?->client?->name ?? 'Individu';
                                    $psyDeadline = $cand->psychologist_deadline_date ? $cand->psychologist_deadline_date->format('d/m/Y') : '-';
                                    $psyReportStatus = match (true) {
                                        $cand->isAbsent() => 'Absen',
                                        $cand->isCompletedForDelivery() => 'Terkirim',
                                        !is_null($cand->step_draft_hpp_at) => 'Draft HPP Selesai',
                                        $cand->isPsychologistReportOverdue() => 'SLA Terlambat',
                                        default => 'Menunggu Draft HPP',
                                    };
                                @endphp
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                    <td class="p-0 text-center"><a href="{{ $psyUrl }}" class="block w-full h-full px-3 py-3 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $loop->iteration }}</a></td>
                                    <td class="p-0 text-center"><a href="{{ $psyUrl }}" class="block w-full h-full px-4 py-3 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $psyDate }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $psyUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->candidate_name ?: ($cand->client?->name ?? '-') }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $psyUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $psyOrg }}</a></td>
                                    <td class="p-0 text-center"><a href="{{ $psyUrl }}" class="block w-full h-full px-4 py-3 text-center text-black text-[13px] font-medium whitespace-nowrap">{{ $psyDeadline }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $psyUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $psyReportStatus }}</a></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>

            {{-- ============================================================ --}}
            {{-- TAB 4: LOG AKTIVITAS AKUN PSIKOLOG                           --}}
            {{-- ============================================================ --}}
            <div x-show="activeTab === 'aktivitas'" x-cloak class="space-y-6">
                <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-2">
                        <h3 class="font-semibold text-white text-base">Log Aktivitas Akun Psikolog</h3>
                        <span class="text-xs font-medium text-white/80">{{ $activityLogs->count() }} Aktivitas</span>
                    </div>

                    @if(!$counselor->user)
                    <div class="py-10 text-center text-slate-400 space-y-2 bg-white">
                        <svg class="w-10 h-10 mx-auto text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <p class="text-sm font-medium text-black">Psikolog ini belum terhubung ke akun login sehingga belum memiliki catatan log aktivitas.</p>
                    </div>
                    @elseif($activityLogs->isEmpty())
                    <div class="py-10 text-center text-slate-400 space-y-2 bg-white">
                        <svg class="w-10 h-10 mx-auto text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <p class="text-sm font-medium text-black">Belum ada log aktivitas yang tercatat dari akun psikolog ini.</p>
                    </div>
                    @else
                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left text-[13px] font-medium">
                            <thead>
                                <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                    <th class="text-center px-3 py-3 w-12">No.</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Waktu</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Kategori</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Aktivitas</th>
                                    <th class="text-left px-4 py-3">Deskripsi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F3EAFB] bg-white">
                                @foreach($activityLogs as $log)
                                @php
                                    $logTime = $log->created_at
                                        ? $log->created_at->copy()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d/m/Y H:i')
                                        : '-';
                                    $logCat = $activityCategoryLabels[$log->category ?? ''] ?? ucfirst((string) ($log->category ?: 'Sistem'));
                                @endphp
                                <tr class="hover:bg-slate-50 transition-colors duration-150">
                                    <td class="text-center px-3 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $loop->iteration }}</td>
                                    <td class="text-left px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $logTime }}</td>
                                    <td class="text-left px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $logCat }}</td>
                                    <td class="text-left px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $log->title ?: '-' }}</td>
                                    <td class="text-left px-4 py-3 text-black text-[13px] font-medium">{{ $log->description ?: ($log->meta ?: '-') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>

            {{-- ============================================================ --}}
            {{-- TAB 5: PENGATURAN                                            --}}
            {{-- ============================================================ --}}
            <div x-show="activeTab === 'pengaturan'" x-cloak class="space-y-4">
                {{-- 1. Hubungi Psikolog via WhatsApp --}}
                <div class="p-5 bg-white rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h4 class="text-sm font-semibold text-black">Hubungi Psikolog via WhatsApp</h4>
                        @if(!empty($waDigits))
                            <p class="text-xs font-medium text-slate-500 mt-0.5">
                                Nomor terdaftar: <span class="text-black font-medium">{{ $counselor->phone }}</span>
                            </p>
                        @else
                            <p class="text-xs font-medium text-amber-600 mt-0.5">
                                No. telepon / WhatsApp belum tercatat di profil psikolog ini.
                            </p>
                        @endif
                    </div>
                    @if(!empty($waDigits))
                    <div class="shrink-0">
                        <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo ' . $counselor->name . ', kami dari Universitas Ciputra Psychological Service Center (UC PSC).') }}"
                           target="_blank" rel="noopener noreferrer"
                           class="px-4 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs sm:text-sm transition shadow-xs flex items-center justify-center gap-2 cursor-pointer">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
                            </svg>
                            <span>Hubungi via WhatsApp</span>
                        </a>
                    </div>
                    @endif
                </div>

                {{-- 2. Hapus Data Psikolog (Admin Only — Selalu Tersedia) --}}
                @if($isAdmin)
                <div class="p-5 bg-white rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h4 class="text-sm font-semibold text-black">Hapus Data Psikolog</h4>
                        <p class="text-xs font-medium text-slate-500 mt-0.5">Hapus data master psikolog ini secara permanen dari direktori Psikolog UC PSC.</p>
                    </div>
                    <button type="button" @click="showDeleteModal = true"
                            class="px-4 py-2.5 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-xs sm:text-sm transition shadow-xs flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        <span>Hapus Psikolog</span>
                    </button>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Unsaved Changes --}}
    <x-ui.unsaved-changes-modal
        show="showUnsavedModal"
        cancel="showUnsavedModal = false"
        confirm="confirmDiscard()"
        z-index="z-[120]"
    />

    {{-- Modal Konfirmasi Hapus Psikolog (Admin Only) --}}
    @if($isAdmin)
    <template x-teleport="body">
        <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-[120] overflow-y-auto" role="dialog" aria-modal="true">
            <div x-show="showDeleteModal" class="fixed inset-0 bg-[#1F0E38]/55 backdrop-blur-sm"></div>
            <div class="flex min-h-full items-center justify-center p-4 text-center">
                <div x-show="showDeleteModal"
                    class="relative rounded-2xl bg-white text-center shadow-[0_30px_70px_rgba(74,35,128,0.2)] sm:w-full sm:max-w-md p-7 sm:p-9">
                    <div class="mx-auto w-14 h-14 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-600 flex items-center justify-center mb-5">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </div>
                    <h3 class="text-xl font-extrabold text-purple-deep tracking-tight mb-2">Hapus Psikolog?</h3>
                    <p class="text-xs sm:text-sm text-[#6B5B85] leading-relaxed max-w-xs mx-auto mb-6">
                        Data psikolog <span class="text-black font-medium">{{ $counselor->name }}</span> akan dihapus permanen dari direktori Psikolog UC PSC.
                    </p>
                    <form method="POST" action="{{ route('counselors.destroy', $counselor) }}">
                        @csrf
                        @method('DELETE')
                        <div class="grid grid-cols-2 gap-3.5">
                            <button type="button" @click="showDeleteModal = false"
                                class="w-full py-3 rounded-lg text-xs sm:text-sm font-semibold text-purple-deep bg-white hover:bg-purple-50 border border-[#D9C2F0] shadow-xs transition cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                class="w-full py-3 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs sm:text-sm font-semibold transition shadow-xs cursor-pointer inline-flex items-center justify-center gap-1.5">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                <span>Ya, Hapus</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>
    @endif

    <script>
        document.addEventListener('click', function (e) {
            if (window.isSubmittingForm) return;
            const comp = window.counselorDetailComponent;
            if (!comp || !comp.isFormDirty()) return;
            const link = e.target.closest('a[href]');
            if (!link) return;
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.getAttribute('target') === '_blank') return;
            e.preventDefault();
            e.stopPropagation();
            comp.pendingActionType = 'navigate';
            comp.pendingTarget = link.href;
            comp.showUnsavedModal = true;
        }, true);
    </script>
</div>
@endsection
