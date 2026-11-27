@extends('layouts.dashboard')

@section('title', 'Detail Perusahaan — ' . $company->name . ' — UC PSC')
@section('page-title', 'Detail Perusahaan')
@section('page-subtitle', 'Profil perusahaan, kontak PIC, daftar karyawan, dan riwayat layanan psikotes')
@section('lock_viewport', '1')

@php
    $tabMap = [
        'profil' => 'Profil Perusahaan',
        'karyawan' => 'Daftar Karyawan',
        'layanan' => 'Layanan Psikotes',
        'pengaturan' => 'Pengaturan',
    ];
    $requestedTab = $errors->any() ? 'profil' : request('tab');
    $initialTab = in_array($requestedTab, array_keys($tabMap), true) ? $requestedTab : 'profil';
    $initialTabLabel = $tabMap[$initialTab];
    $initials = collect(preg_split('/\s+/', trim($company->name)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'PR';
    $updatedLabel = ($company->updated_at ?? $company->created_at)?->locale('id')->isoFormat('D MMMM Y, HH:mm') ?? '-';
    $waDigits = preg_replace('/\D+/', '', (string) ($company->pic_phone ?? ''));
    if (str_starts_with($waDigits, '0')) {
        $waDigits = '62' . substr($waDigits, 1);
    }
@endphp

@section('breadcrumbs')
    <nav aria-label="Breadcrumb"
         x-data="{ activeTabLabel: @js($initialTabLabel) }"
         @company-tab-changed.window="activeTabLabel = $event.detail.label"
         class="hidden sm:flex items-center gap-1.5 text-[13px] font-medium text-purple-deep/55 mb-1.5 flex-wrap">
        <span class="text-purple-deep/55 truncate max-w-[160px] md:max-w-[220px]">Klien &amp; Psikolog</span>
        <span class="text-purple-deep/30 select-none" aria-hidden="true">/</span>
        <a href="{{ route('companies.index') }}" class="hover:text-orange transition-colors truncate max-w-[160px] md:max-w-[220px]">Daftar Perusahaan</a>
        <span class="text-purple-deep/30 select-none" aria-hidden="true">/</span>
        <a href="{{ route('companies.show', $company) }}" class="hover:text-orange transition-colors truncate max-w-[180px] md:max-w-[240px]">{{ $company->name }}</a>
        <span class="text-purple-deep/30 select-none" aria-hidden="true">/</span>
        <span aria-current="page" x-text="activeTabLabel" class="text-purple-deep/85 font-semibold truncate max-w-[200px] md:max-w-[280px]">
            {{ $initialTabLabel }}
        </span>
    </nav>
@endsection

@section('content')
<div id="company-detail-root" x-data="{
    activeTab: @js($initialTab),
    tabLabels: @js($tabMap),
    editMode: @js($errors->any()),
    showUnsavedModal: false,
    showDeleteModal: false,
    pendingActionType: null,
    pendingTarget: null,
    isSubmitting: false,

    hasSavedAvatar: @js((bool) $company->avatar),
    previewAvatarUrl: null,
    removeAvatar: @js(old('remove_avatar') === '1'),
    hasSelectedAvatarFile: false,
    avatarClientError: '',
    isProcessingAvatar: false,

    formData: {
        name: @js(old('name', $company->name ?? '')),
        category: @js(old('category', $company->category ?? 'umum')),
        email: @js(old('email', $company->email ?? '')),
        phone: @js(old('phone', $company->phone ?? '')),
        address: @js(old('address', $company->address ?? '')),
        nib: @js(old('nib', $company->nib ?? '')),
        npwp: @js(old('npwp', $company->npwp ?? '')),
        pic_name: @js(old('pic_name', $company->pic_name ?? '')),
        pic_phone: @js(old('pic_phone', $company->pic_phone ?? '')),
        pic_email: @js(old('pic_email', $company->pic_email ?? '')),
    },
    initialFormData: {
        name: @js($company->name ?? ''),
        category: @js($company->category ?? 'umum'),
        email: @js($company->email ?? ''),
        phone: @js($company->phone ?? ''),
        address: @js($company->address ?? ''),
        nib: @js($company->nib ?? ''),
        npwp: @js($company->npwp ?? ''),
        pic_name: @js($company->pic_name ?? ''),
        pic_phone: @js($company->pic_phone ?? ''),
        pic_email: @js($company->pic_email ?? ''),
    },

    init() {
        window.companyDetailComponent = this;
    },

    isFormDirty() {
        if (!this.editMode) return false;
        return JSON.stringify(this.formData) !== JSON.stringify(this.initialFormData)
            || this.hasSelectedAvatarFile
            || this.removeAvatar;
    },

    markRemoveAvatar() {
        if (this.previewAvatarUrl) {
            URL.revokeObjectURL(this.previewAvatarUrl);
            this.previewAvatarUrl = null;
        }
        this.hasSelectedAvatarFile = false;
        this.avatarClientError = '';
        const fileEl = document.getElementById('company_avatar_input');
        if (fileEl) fileEl.value = '';
        this.removeAvatar = this.hasSavedAvatar;
    },

    resetAvatarSelection() {
        if (this.previewAvatarUrl) {
            URL.revokeObjectURL(this.previewAvatarUrl);
            this.previewAvatarUrl = null;
        }
        this.hasSelectedAvatarFile = false;
        this.removeAvatar = false;
        this.avatarClientError = '';
        this.isProcessingAvatar = false;
        const fileEl = document.getElementById('company_avatar_input');
        if (fileEl) fileEl.value = '';
    },

    async handleAvatarFileChange(event) {
        const input = event.target;
        const file = input.files && input.files[0] ? input.files[0] : null;
        this.avatarClientError = '';

        if (this.previewAvatarUrl) {
            URL.revokeObjectURL(this.previewAvatarUrl);
            this.previewAvatarUrl = null;
        }

        if (!file) {
            this.hasSelectedAvatarFile = false;
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        if (!allowedTypes.includes(file.type) && !allowedExts.includes(ext)) {
            this.avatarClientError = 'Format file tidak didukung. Gunakan gambar berformat JPG, JPEG, PNG, atau WEBP (maks. 5 MB).';
            this.hasSelectedAvatarFile = false;
            input.value = '';
            return;
        }

        const maxRawBytes = 5 * 1024 * 1024;
        if (file.size > maxRawBytes) {
            this.avatarClientError = 'Ukuran file terlalu besar (' + (file.size / (1024 * 1024)).toFixed(1) + ' MB). Maksimal ukuran gambar yang diterima adalah 5 MB (JPG, JPEG, PNG, WEBP).';
            this.hasSelectedAvatarFile = false;
            input.value = '';
            return;
        }

        // Optimasi otomatis di browser jika ukuran > 1.4 MB agar selalu lolos batas unggah server tanpa gagal
        const optimizeThresholdBytes = 1400 * 1024;
        let finalFile = file;
        if (file.size > optimizeThresholdBytes) {
            this.isProcessingAvatar = true;
            try {
                finalFile = await this.compressAvatarFile(file);
                const dt = new DataTransfer();
                dt.items.add(finalFile);
                input.files = dt.files;
            } catch (err) {
                console.warn('Gagal mengompresi gambar di browser, menggunakan file asli:', err);
            } finally {
                this.isProcessingAvatar = false;
            }
        }

        this.previewAvatarUrl = URL.createObjectURL(finalFile);
        this.hasSelectedAvatarFile = true;
        this.removeAvatar = false;
    },

    compressAvatarFile(file) {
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
                    const baseName = (file.name || 'company-avatar').replace(/\.[^.]+$/, '');

                    canvas.toBlob((blob) => {
                        if (!blob) {
                            resolve(file);
                            return;
                        }
                        const outFile = new File([blob], baseName + '.' + targetExt, {
                            type: blob.type || targetMime,
                            lastModified: Date.now(),
                        });
                        resolve(outFile);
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
        this.resetAvatarSelection();
        this.editMode = false;
    },

    switchTab(targetTab) {
        this.activeTab = targetTab;
        const url = new URL(window.location.href);
        url.searchParams.set('tab', targetTab);
        window.history.replaceState({}, '', url);
        window.dispatchEvent(new CustomEvent('company-tab-changed', {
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
        this.resetAvatarSelection();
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
        this.resetAvatarSelection();
        this.editMode = false;
        if (actionType === 'tab' && target) {
            this.switchTab(target);
        } else if (actionType === 'navigate' && target) {
            window.location.href = target;
        }
    }
}" class="space-y-4 lg:flex-1 lg:flex lg:flex-col lg:min-h-0">

    {{-- ========================================================================= --}}
    {{-- CARD 1: HERO BANNER PERUSAHAAN (IDENTIK DENGAN DETAIL KLIEN)              --}}
    {{-- ========================================================================= --}}
    <div class="bg-purple-deep/92 backdrop-blur-lg rounded-2xl border border-white/20 shadow-[0_14px_34px_rgba(74,35,128,0.16)] overflow-hidden text-white relative lg:shrink-0">
        <div class="absolute -right-12 -top-12 w-64 h-64 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>

        <div class="px-5 py-4 sm:px-6 sm:py-4.5 flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-5 relative z-10">
            {{-- Sisi Kiri: Avatar / Foto Profil Perusahaan, Nama Perusahaan, & Kode ID --}}
            <div class="flex items-center gap-4 sm:gap-5 min-w-0">
                <div class="relative shrink-0">
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-xl overflow-hidden border border-[#D9C2F0]/40 ring-2 ring-black/10 shadow-sm select-none group/avatar">
                        <template x-if="previewAvatarUrl">
                            <img :src="previewAvatarUrl" alt="Preview Foto Profil Perusahaan" class="w-full h-full object-cover bg-white">
                        </template>
                        <template x-if="!previewAvatarUrl && !removeAvatar && hasSavedAvatar">
                            <img src="{{ $company->avatar_url }}" alt="{{ $company->name }}" class="w-full h-full object-cover bg-white">
                        </template>
                        <template x-if="!previewAvatarUrl && (removeAvatar || !hasSavedAvatar)">
                            <div class="w-full h-full bg-gradient-to-b from-[#4A247A] to-[#2D124D] flex items-center justify-center text-white font-bold text-lg sm:text-xl tracking-wider">
                                {{ $initials }}
                            </div>
                        </template>

                        {{-- Overlay Klik Ganti Foto Profil Saat Edit Mode Aktif --}}
                        <label
                            x-show="editMode && activeTab === 'profil'"
                            x-cloak
                            for="company_avatar_input"
                            class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-0.5 bg-black/55 hover:bg-black/75 backdrop-blur-[1px] text-white cursor-pointer transition-all duration-200 select-none"
                            title="Klik untuk mengganti foto profil perusahaan (JPG, JPEG, PNG, WEBP · maks. 5 MB)"
                        >
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                            <span class="text-[10px] font-medium leading-none">Ganti</span>
                        </label>
                    </div>

                    {{-- Tombol Hapus Foto Profil Saat Edit Mode Aktif --}}
                    <button
                        type="button"
                        x-show="editMode && activeTab === 'profil' && (hasSelectedAvatarFile || (hasSavedAvatar && !removeAvatar))"
                        x-cloak
                        @click.prevent.stop="markRemoveAvatar()"
                        title="Hapus Foto Profil Perusahaan"
                        class="absolute -top-1.5 -right-1.5 z-30 w-5 h-5 rounded-full bg-red-500 hover:bg-red-600 text-white border-2 border-white shadow-md flex items-center justify-center transition cursor-pointer"
                    >
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </button>
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3 min-w-0">
                        <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight leading-tight">
                            {{ $company->name ?? '-' }}
                        </h2>
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-white/15 text-white border border-white/25 backdrop-blur-xs shadow-2xs shrink-0">
                            #CMP-{{ str_pad($company->id, 4, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>
                    <p x-show="editMode && activeTab === 'profil'" x-cloak class="text-xs font-medium text-white/85 mt-1">
                        Klik foto profil untuk mengganti logo perusahaan · Format diterima: JPG, JPEG, PNG, WEBP (maks. 5 MB, rasio 1:1 disarankan).
                    </p>
                </div>
            </div>

            {{-- Sisi Kanan: Quick WhatsApp PIC (Identik dengan Detail Klien) --}}
            @if(!empty($waDigits))
            <div class="flex items-center gap-2.5 shrink-0 self-start md:self-center">
                <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo ' . ($company->pic_name ?: $company->name) . ', kami dari Universitas Ciputra Psychological Service Center (UC PSC).') }}"
                   target="_blank" rel="noopener noreferrer"
                   class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white backdrop-blur-md transition-all flex items-center justify-center shadow-xs cursor-pointer group"
                   title="Hubungi PIC ({{ $company->pic_name ?: 'Perusahaan' }}) via WhatsApp">
                    <svg class="w-4 h-4 fill-current text-white group-hover:scale-110 transition-transform" viewBox="0 0 16 16">
                        <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
                    </svg>
                </a>
            </div>
            @endif
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- CARD 2: WORKSPACE TABS CONTAINER (IDENTIK DENGAN DETAIL KLIEN)            --}}
    {{-- ========================================================================= --}}
    <div class="glass-card rounded-2xl overflow-hidden lg:flex-1 lg:flex lg:flex-col lg:min-h-0">
        {{-- Unified Tabs Navigation Header (Underline Tabs + SVG Icons) --}}
        <div class="px-4 sm:px-6 bg-purple-deep/95 border-b border-purple-900/30 flex items-center gap-4 sm:gap-6 overflow-x-auto overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden select-none lg:shrink-0">
            {{-- Tab 1: Profil Perusahaan --}}
            <button type="button" @click="handleTabClick('profil')"
                    class="py-3 sm:py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'profil'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect>
                    <path d="M9 22v-4h6v4"></path>
                    <path d="M8 6h.01"></path>
                    <path d="M16 6h.01"></path>
                    <path d="M12 6h.01"></path>
                    <path d="M12 10h.01"></path>
                    <path d="M12 14h.01"></path>
                    <path d="M16 10h.01"></path>
                    <path d="M16 14h.01"></path>
                    <path d="M8 10h.01"></path>
                    <path d="M8 14h.01"></path>
                </svg>
                <span>Profil Perusahaan</span>
            </button>

            {{-- Tab 2: Daftar Karyawan --}}
            <button type="button" @click="handleTabClick('karyawan')"
                    class="py-3 sm:py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'karyawan'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span>Daftar Karyawan</span>
            </button>

            {{-- Tab 3: Layanan Psikotes --}}
            <button type="button" @click="handleTabClick('layanan')"
                    class="py-3 sm:py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'layanan'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                    <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                    <path d="m9 14 2 2 4-4"></path>
                </svg>
                <span>Layanan Psikotes</span>
            </button>

            {{-- Tab 4: Pengaturan --}}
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

        {{-- Scrollable Content Container (Identik dengan Detail Klien) --}}
        <div class="p-4 sm:p-5 lg:p-6 bg-white lg:flex-1 lg:min-h-0 lg:overflow-y-auto custom-scrollbar">

            {{-- ============================================================ --}}
            {{-- TAB 1: PROFIL PERUSAHAAN (KIRI: PERUSAHAAN | KANAN: DATA PIC) --}}
            {{-- ============================================================ --}}
            <div x-show="activeTab === 'profil'" x-cloak>
                @if($errors->any())
                <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-xs font-medium text-red-700 space-y-1">
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
                @endif

                <div x-show="avatarClientError !== ''" x-cloak class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-xs font-medium text-red-700">
                    <p x-text="avatarClientError"></p>
                </div>

                <form id="company-edit-form" method="POST" action="{{ route('companies.update', $company) }}" enctype="multipart/form-data" @submit="window.isSubmittingForm = true; isSubmitting = true">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remove_avatar" :value="removeAvatar ? '1' : '0'">
                    <input
                        type="file"
                        id="company_avatar_input"
                        name="avatar"
                        accept="image/jpeg,image/png,image/jpg,image/webp"
                        class="sr-only"
                        @change="handleAvatarFileChange($event)"
                    >

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
                        {{-- Sisi Kiri: Profil Perusahaan (1 Kolom Vertikal) --}}
                        <div class="space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-purple-deep">Profil Perusahaan</h3>
                            </div>

                            <div class="space-y-3.5">
                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Nama Perusahaan <span x-show="editMode" class="text-red-500">*</span></label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $company->name ?: '-' }}</div>
                                    <input x-show="editMode" x-cloak type="text" name="name" x-model="formData.name" required
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Kategori <span x-show="editMode" class="text-red-500">*</span></label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $company->category_label }}</div>
                                    <select x-show="editMode" x-cloak name="category" x-model="formData.category" required
                                            class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                        <option value="umum">Umum</option>
                                        <option value="kerja_sama">Kerja Sama</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Email Perusahaan <span x-show="editMode" class="text-red-500">*</span></label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all">{{ $company->email ?: '-' }}</div>
                                    <input x-show="editMode" x-cloak type="email" name="email" x-model="formData.email" required
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon Perusahaan <span x-show="editMode" class="text-red-500">*</span></label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $company->phone ?: '-' }}</div>
                                    <input x-show="editMode" x-cloak type="text" name="phone" x-model="formData.phone" required
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">NIB</label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $company->nib ?: '-' }}</div>
                                    <input x-show="editMode" x-cloak type="text" name="nib" x-model="formData.nib" placeholder="Opsional"
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">NPWP</label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $company->npwp ?: '-' }}</div>
                                    <input x-show="editMode" x-cloak type="text" name="npwp" x-model="formData.npwp" placeholder="Opsional"
                                           class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-500 mb-1">Alamat Perusahaan <span x-show="editMode" class="text-red-500">*</span></label>
                                    <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black whitespace-pre-wrap break-words">{{ trim((string) ($company->address ?? '')) ?: '-' }}</div>
                                    <textarea x-show="editMode" x-cloak name="address" x-model="formData.address" required rows="2"
                                              class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black bg-white shadow-xs"></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Sisi Kanan: Data PIC Perusahaan (1 Kolom Vertikal) + Action Bar di Bawah Kanan --}}
                        <div class="md:border-l md:border-slate-200 md:pl-6 flex flex-col justify-between gap-4">
                            <div class="space-y-3.5">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                    <h3 class="text-sm font-semibold text-purple-deep">Data PIC Perusahaan</h3>
                                    <span class="text-xs font-medium italic text-slate-500">*Data per tanggal {{ $updatedLabel }}</span>
                                </div>

                                <div class="space-y-3.5">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Nama PIC <span x-show="editMode" class="text-red-500">*</span></label>
                                        <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $company->pic_name ?: '-' }}</div>
                                        <input x-show="editMode" x-cloak type="text" name="pic_name" x-model="formData.pic_name" required
                                               class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">No. Telepon / WhatsApp PIC</label>
                                        <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black">{{ $company->pic_phone ?: '-' }}</div>
                                        <input x-show="editMode" x-cloak type="text" name="pic_phone" x-model="formData.pic_phone" placeholder="Opsional"
                                               class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-slate-500 mb-1">Email PIC <span x-show="editMode" class="text-red-500">*</span></label>
                                        <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center text-sm font-medium text-black break-all">{{ $company->pic_email ?: '-' }}</div>
                                        <input x-show="editMode" x-cloak type="email" name="pic_email" x-model="formData.pic_email" required
                                               class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] bg-white shadow-xs">
                                    </div>
                                </div>
                            </div>

                            {{-- Action Bar Bawah Kanan (Sejajar dengan Akhir Kolom Kiri, Tidak Terpotong Viewport) --}}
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
                                        <button type="submit" :disabled="isSubmitting || isProcessingAvatar"
                                                class="inline-flex items-center gap-1.5 px-5 py-2.5 min-h-[42px] rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs sm:text-sm shadow-xs transition cursor-pointer disabled:opacity-60">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                            <span x-text="isProcessingAvatar ? 'Memproses Foto...' : (isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan')"></span>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            {{-- ============================================================ --}}
            {{-- TAB 2: DAFTAR KARYAWAN / KANDIDAT                            --}}
            {{-- ============================================================ --}}
            <div x-show="activeTab === 'karyawan'" x-cloak class="space-y-6">
                <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between">
                        <h3 class="font-semibold text-white text-base">Daftar Karyawan &amp; Kandidat</h3>
                        <span class="text-xs font-medium text-white/80">{{ $candidates->count() }} Orang</span>
                    </div>

                    @if($candidates->isEmpty())
                    <div class="py-10 text-center text-slate-400 space-y-2 bg-white">
                        <svg class="w-10 h-10 mx-auto text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <p class="text-sm font-medium text-black">Belum ada karyawan atau kandidat yang terdaftar pada layanan psikotes perusahaan ini.</p>
                    </div>
                    @else
                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left text-[13px] font-medium">
                            <thead>
                                <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                    <th class="text-center px-3 py-3 w-12">No.</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Nama Karyawan / Kandidat</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Posisi Dituju</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Level</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Jadwal Tes</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Kehadiran</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Laporan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F3EAFB] bg-white">
                                @foreach($candidates as $cand)
                                @php $candUrl = $cand->client_id ? route('clients.show', $cand->client_id) : null; @endphp
                                <tr @if($candUrl) class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer" @endif>
                                    @if($candUrl)
                                        <td class="p-0 text-center"><a href="{{ $candUrl }}" class="block w-full h-full px-3 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $loop->iteration }}</a></td>
                                        <td class="p-0 text-left"><a href="{{ $candUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->candidate_name ?: ($cand->client?->name ?? '-') }}</a></td>
                                        <td class="p-0 text-left"><a href="{{ $candUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->target_position ?: '-' }}</a></td>
                                        <td class="p-0 text-left"><a href="{{ $candUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->job_level ?: '-' }}</a></td>
                                        <td class="p-0 text-left"><a href="{{ $candUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->booking?->tanggal_dijadwalkan ? \Carbon\Carbon::parse($cand->booking->tanggal_dijadwalkan)->format('d/m/Y H:i') : '-' }}</a></td>
                                        <td class="p-0 text-left"><a href="{{ $candUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->attendance_status === 'tidak_hadir' ? 'Tidak Hadir' : 'Hadir' }}</a></td>
                                        <td class="p-0 text-left"><a href="{{ $candUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->softcopy_sent ? 'Softcopy Terkirim' : 'Dalam Proses' }}</a></td>
                                    @else
                                        <td class="text-center px-3 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $loop->iteration }}</td>
                                        <td class="text-left px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->candidate_name ?: ($cand->client?->name ?? '-') }}</td>
                                        <td class="text-left px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->target_position ?: '-' }}</td>
                                        <td class="text-left px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->job_level ?: '-' }}</td>
                                        <td class="text-left px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->booking?->tanggal_dijadwalkan ? \Carbon\Carbon::parse($cand->booking->tanggal_dijadwalkan)->format('d/m/Y H:i') : '-' }}</td>
                                        <td class="text-left px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->attendance_status === 'tidak_hadir' ? 'Tidak Hadir' : 'Hadir' }}</td>
                                        <td class="text-left px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $cand->softcopy_sent ? 'Softcopy Terkirim' : 'Dalam Proses' }}</td>
                                    @endif
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>

            {{-- ============================================================ --}}
            {{-- TAB 4: LAYANAN PSIKOTES                                      --}}
            {{-- ============================================================ --}}
            <div x-show="activeTab === 'layanan'" x-cloak class="space-y-6">
                <div class="bg-white rounded-2xl border border-[#EDE1FA] shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-purple-deep/95 text-white border-b border-purple-900/30 flex items-center justify-between gap-3">
                        <h3 class="font-semibold text-white text-base">Rekam Jejak Booking Layanan Psikotes</h3>
                        @if(auth()->user()->isAdmin())
                        <a href="{{ route('psychotest-bookings.create', ['company_id' => $company->id]) }}"
                           class="px-4 py-2 rounded-lg bg-orange hover:bg-orange/90 text-white font-semibold text-xs sm:text-sm transition flex items-center gap-1.5 shadow-xs cursor-pointer shrink-0">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            <span>Booking Layanan Psikotes</span>
                        </a>
                        @endif
                    </div>

                    @if($bookings->isEmpty())
                    <div class="py-10 text-center text-slate-400 space-y-2 bg-white">
                        <svg class="w-10 h-10 mx-auto text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <p class="text-sm font-medium text-black">Belum ada riwayat layanan psikotes untuk perusahaan ini.</p>
                    </div>
                    @else
                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left text-[13px] font-medium">
                            <thead>
                                <tr class="bg-slate-100 text-slate-700 font-semibold select-none border-b border-slate-200">
                                    <th class="text-center px-3 py-3 w-12">No.</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Tanggal Jadwal</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">PIC Sesi</th>
                                    <th class="text-center px-4 py-3 whitespace-nowrap">Kandidat</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Pengiriman</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Status Layanan</th>
                                    <th class="text-left px-4 py-3 whitespace-nowrap">Pembayaran</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F3EAFB] bg-white">
                                @foreach($bookings as $bk)
                                @php $bkUrl = route('psychotest-bookings.show', $bk); @endphp
                                <tr class="table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer">
                                    <td class="p-0 text-center"><a href="{{ $bkUrl }}" class="block w-full h-full px-3 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $loop->iteration }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $bk->tanggal_dijadwalkan ? \Carbon\Carbon::parse($bk->tanggal_dijadwalkan)->format('d/m/Y H:i') : '-' }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $bk->pic_name ?: ($company->pic_name ?: '-') }}</a></td>
                                    <td class="p-0 text-center"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ $bk->candidates->count() }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ ucfirst((string) ($bk->delivery_mode ?? 'softcopy')) }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ ucwords(str_replace('_', ' ', (string) ($bk->status ?? '-'))) }}</a></td>
                                    <td class="p-0 text-left"><a href="{{ $bkUrl }}" class="block w-full h-full px-4 py-3 text-black text-[13px] font-medium whitespace-nowrap">{{ ucwords(str_replace('_', ' ', (string) ($bk->payment_status ?? '-'))) }}</a></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>

            {{-- ============================================================ --}}
            {{-- TAB 4: PENGATURAN (IDENTIK DENGAN DETAIL KLIEN)              --}}
            {{-- ============================================================ --}}
            <div x-show="activeTab === 'pengaturan'" x-cloak class="space-y-4">
                {{-- 1. Hubungi PIC Perusahaan via WhatsApp --}}
                <div class="p-5 bg-white rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h4 class="text-sm font-semibold text-black">Hubungi PIC Perusahaan via WhatsApp</h4>
                        @if(!empty($waDigits))
                            <p class="text-xs font-medium text-slate-500 mt-0.5">
                                PIC terdaftar: <span class="text-black font-medium">{{ $company->pic_name ?: '-' }}</span> ({{ $company->pic_phone }})
                            </p>
                        @else
                            <p class="text-xs font-medium text-amber-600 mt-0.5">
                                No. telepon PIC belum tercatat di profil perusahaan.
                            </p>
                        @endif
                    </div>
                    @if(!empty($waDigits))
                    <div class="shrink-0">
                        <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo ' . ($company->pic_name ?: $company->name) . ', kami dari Universitas Ciputra Psychological Service Center (UC PSC).') }}"
                           target="_blank" rel="noopener noreferrer"
                           class="px-4 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs sm:text-sm transition shadow-xs flex items-center justify-center gap-2 cursor-pointer">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
                            </svg>
                            <span>Hubungi WhatsApp</span>
                        </a>
                    </div>
                    @endif
                </div>

                {{-- 2. Hapus Data Perusahaan (Admin Only) --}}
                @if(auth()->user()?->isAdmin())
                <div class="p-5 bg-white rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h4 class="text-sm font-semibold text-black">Hapus Data Perusahaan</h4>
                        @if($bookings->isEmpty())
                            <p class="text-xs font-medium text-slate-500 mt-0.5">Hapus data master perusahaan ini secara permanen dari Daftar Perusahaan.</p>
                        @else
                            <p class="text-xs font-medium text-slate-500 mt-0.5">Perusahaan ini sudah memiliki {{ $bookings->count() }} riwayat booking layanan psikotes sehingga tidak dapat dihapus permanen.</p>
                        @endif
                    </div>
                    @if($bookings->isEmpty())
                    <button type="button" @click="showDeleteModal = true"
                            class="px-4 py-2.5 rounded-lg bg-red-500 hover:bg-red-600 text-white font-semibold text-xs sm:text-sm transition shadow-xs flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        <span>Hapus Perusahaan</span>
                    </button>
                    @endif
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

    {{-- Modal Konfirmasi Hapus Perusahaan (Admin Only) --}}
    @if(auth()->user()->isAdmin() && $bookings->isEmpty())
    <template x-teleport="body">
        <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-[120] overflow-y-auto" role="dialog" aria-modal="true">
            <div x-show="showDeleteModal" class="fixed inset-0 bg-[#1F0E38]/55 backdrop-blur-sm"></div>
            <div class="flex min-h-full items-center justify-center p-4 text-center">
                <div x-show="showDeleteModal"
                    class="relative rounded-2xl bg-white text-center shadow-[0_30px_70px_rgba(74,35,128,0.2)] sm:w-full sm:max-w-md p-7 sm:p-9">
                    <div class="mx-auto w-14 h-14 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-600 flex items-center justify-center mb-5">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </div>
                    <h3 class="text-xl font-extrabold text-purple-deep tracking-tight mb-2">Hapus Perusahaan?</h3>
                    <p class="text-xs sm:text-sm text-[#6B5B85] leading-relaxed max-w-xs mx-auto mb-5">
                        Data perusahaan <span class="text-black font-medium">{{ $company->name }}</span> akan dihapus dari daftar aktif dan tercatat di log audit.
                    </p>
                    <form method="POST" action="{{ route('companies.destroy', $company) }}" class="space-y-4 text-left">
                        @csrf
                        @method('DELETE')
                        <div>
                            <label class="text-xs font-medium text-slate-500 mb-1 block">Alasan Penghapusan (Wajib untuk Audit) *</label>
                            <textarea name="audit_reason" rows="2" required minlength="5" placeholder="Tulis alasan penghapusan perusahaan ini (minimal 5 karakter)..."
                                class="w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] bg-white text-sm font-medium text-black focus:ring-2 focus:ring-purple-deep focus:outline-none"></textarea>
                        </div>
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
            const comp = window.companyDetailComponent;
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
