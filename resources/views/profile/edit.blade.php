@extends('layouts.dashboard')

@section('title', 'Profil Saya — UC PSC')
@section('page-title', 'Profil Saya')
@section('page-subtitle', 'Kelola biodata akun, pengaturan keamanan, dan log aktivitas Anda')
@section('lock_viewport', '1')

@section('content')
@php
    $hasAnyError = $errors->hasAny([
        'avatar',
        'hero_banner',
        'name',
        'email',
        'employee_id',
        'position',
        'phone',
        'gender',
    ]);
    $hasPasswordError = $errors->hasAny(['current_password', 'password']);
    $requestedTab = request('tab') === 'pengaturan' ? 'keamanan' : request('tab');
    $initialTab = $hasPasswordError
        ? 'keamanan'
        : ($hasAnyError
            ? 'profil'
            : (in_array($requestedTab, ['profil', 'log-aktivitas', 'keamanan', 'notifikasi'], true) ? $requestedTab : 'profil'));
    $emailCategories = ($user->isAdmin() || $user->isStaff())
        ? \App\Services\ActivityNotificationService::EMAIL_CATEGORIES
        : [];
    $userEmailPrefs = ($user->isAdmin() || $user->isStaff())
        ? $user->emailNotificationPreferences()
        : [];
    $initialNotifPrefsMap = [];
    foreach ($emailCategories as $catKey => $catMeta) {
        $initialNotifPrefsMap[$catKey] = !empty($userEmailPrefs[$catKey]);
    }
@endphp

<script>
function userProfileHero() {
    return {
        activeTab: @js($initialTab),
        pendingTabTarget: null,

        editMode: @js($hasAnyError),
        passwordEditMode: @js($hasPasswordError),
        showProfileUnsavedModal: false,

        hasSavedAvatar: @js((bool) $user->avatar_url),
        hasSavedBanner: @js((bool) $user->hero_banner_url),
        removeAvatar: @js(old('remove_avatar') === '1'),
        removeHeroBanner: @js(old('remove_hero_banner') === '1'),

        previewUrl: null,
        hasSelectedAvatarFile: false,
        previewBannerUrl: null,
        hasSelectedBannerFile: false,

        initialBiodata: {
            name: @js($user->name ?? ''),
            email: @js($user->email ?? ''),
            employee_id: @js($user->employee_id ?? ''),
            position: @js($user->position ?? ''),
            phone: @js($user->phone ?? ''),
            gender: @js($user->gender ?? ''),
        },
        biodataForm: {
            name: @js(old('name', $user->name ?? '')),
            email: @js(old('email', $user->email ?? '')),
            employee_id: @js(old('employee_id', $user->employee_id ?? '')),
            position: @js(old('position', $user->position ?? '')),
            phone: @js(old('phone', $user->phone ?? '')),
            gender: @js(old('gender', $user->gender ?? '')),
        },

        passwordForm: {
            current_password: '',
            password: '',
            password_confirmation: '',
        },
        showCurrentPassword: false,
        showNewPassword: false,
        showConfirmPassword: false,

        activityFilter: 'semua',

        initialNotifPrefs: @js($initialNotifPrefsMap),
        notifPrefs: @js($initialNotifPrefsMap),

        isFormDirty() {
            if (!this.editMode) return false;
            const biodataDirty = JSON.stringify(this.biodataForm) !== JSON.stringify(this.initialBiodata);
            return this.hasSelectedAvatarFile
                || this.hasSelectedBannerFile
                || this.removeAvatar
                || this.removeHeroBanner
                || biodataDirty;
        },

        isPasswordDirty() {
            if (!this.passwordEditMode) return false;
            return (this.passwordForm.current_password || '').length > 0
                || (this.passwordForm.password || '').length > 0
                || (this.passwordForm.password_confirmation || '').length > 0;
        },

        isNotificationsDirty() {
            return Object.keys(this.initialNotifPrefs).some(
                (key) => Boolean(this.notifPrefs[key]) !== Boolean(this.initialNotifPrefs[key])
            );
        },

        hasAnyUnsavedChanges() {
            if (this.activeTab === 'profil') {
                return this.isFormDirty();
            }
            if (this.activeTab === 'keamanan') {
                return this.isPasswordDirty();
            }
            if (this.activeTab === 'notifikasi') {
                return this.isNotificationsDirty();
            }
            return false;
        },

        switchTab(targetTab) {
            const normalizedTab = targetTab === 'pengaturan' ? 'keamanan' : targetTab;
            if (this.activeTab === normalizedTab) return;

            if (this.hasAnyUnsavedChanges()) {
                this.pendingTabTarget = normalizedTab;
                this.showProfileUnsavedModal = true;
                return;
            }

            if (this.editMode) {
                this.resetToViewMode();
            }
            if (this.passwordEditMode) {
                this.resetPasswordForm();
            }

            this.applyTabChange(normalizedTab);
        },

        applyTabChange(targetTab) {
            this.activeTab = targetTab;
            const url = new URL(window.location.href);
            if (targetTab === 'profil') {
                url.searchParams.delete('tab');
            } else {
                url.searchParams.set('tab', targetTab);
            }
            window.history.replaceState({}, '', url.toString());
            window.dispatchEvent(new CustomEvent('profile-tab-changed', { detail: { tab: targetTab } }));
        },

        markRemoveAvatar() {
            this.previewUrl = null;
            this.hasSelectedAvatarFile = false;
            const fileEl = document.getElementById('inline_avatar_input');
            if (fileEl) fileEl.value = '';
            this.removeAvatar = this.hasSavedAvatar;
        },

        markRemoveBanner() {
            this.previewBannerUrl = null;
            this.hasSelectedBannerFile = false;
            const bannerEl = document.getElementById('inline_banner_input');
            if (bannerEl) bannerEl.value = '';
            this.removeHeroBanner = this.hasSavedBanner;
        },

        enterEditMode() {
            this.biodataForm = JSON.parse(JSON.stringify(this.initialBiodata));
            this.editMode = true;
            this.$nextTick(() => {
                const input = document.getElementById('biodata_name');
                if (input) input.focus({ preventScroll: false });
            });
        },

        handleCancelEdit() {
            if (this.isFormDirty()) {
                this.pendingTabTarget = null;
                this.showProfileUnsavedModal = true;
                return;
            }
            this.resetToViewMode();
        },

        enterPasswordEditMode() {
            this.passwordForm = {
                current_password: '',
                password: '',
                password_confirmation: '',
            };
            this.passwordEditMode = true;
            this.$nextTick(() => {
                const input = document.getElementById('current_password');
                if (input) input.focus({ preventScroll: false });
            });
        },

        handleCancelPassword() {
            if (this.isPasswordDirty()) {
                this.pendingTabTarget = null;
                this.showProfileUnsavedModal = true;
                return;
            }
            this.resetPasswordForm();
        },

        cancelUnsavedModal() {
            this.showProfileUnsavedModal = false;
            this.pendingTabTarget = null;
        },

        resetToViewMode() {
            this.editMode = false;
            this.removeAvatar = false;
            this.removeHeroBanner = false;
            this.previewUrl = null;
            this.hasSelectedAvatarFile = false;
            this.previewBannerUrl = null;
            this.hasSelectedBannerFile = false;
            const fileEl = document.getElementById('inline_avatar_input');
            if (fileEl) fileEl.value = '';
            const bannerEl = document.getElementById('inline_banner_input');
            if (bannerEl) bannerEl.value = '';

            this.biodataForm = JSON.parse(JSON.stringify(this.initialBiodata));
        },

        resetPasswordForm() {
            this.passwordEditMode = false;
            this.passwordForm = {
                current_password: '',
                password: '',
                password_confirmation: '',
            };
            this.showCurrentPassword = false;
            this.showNewPassword = false;
            this.showConfirmPassword = false;
        },

        confirmDiscardUnsaved() {
            this.showProfileUnsavedModal = false;
            this.resetToViewMode();
            this.resetPasswordForm();
            this.notifPrefs = JSON.parse(JSON.stringify(this.initialNotifPrefs));

            if (this.pendingTabTarget) {
                const nextTab = this.pendingTabTarget;
                this.pendingTabTarget = null;
                this.applyTabChange(nextTab);
            }
        },

        passwordStrengthLevel() {
            const pwd = this.passwordForm.password || '';
            if (!pwd) return 0;
            let score = 0;
            if (pwd.length >= 6) score++;
            if (pwd.length >= 10) score++;
            if (/[A-Z]/.test(pwd) && /[a-z]/.test(pwd)) score++;
            if (/[0-9]/.test(pwd) || /[^A-Za-z0-9]/.test(pwd)) score++;
            return Math.min(score, 4);
        },

        passwordStrengthLabel() {
            const lvl = this.passwordStrengthLevel();
            if (lvl === 0) return '';
            if (lvl === 1) return 'Lemah (minimal 6 karakter)';
            if (lvl === 2) return 'Cukup';
            if (lvl === 3) return 'Kuat';
            return 'Sangat Kuat';
        },

        requestLogout() {
            window.dispatchEvent(new CustomEvent('open-logout-modal'));
        },

        formatGenderDisplay(code) {
            if (code === 'l') return 'Laki-laki';
            if (code === 'p') return 'Perempuan';
            return '-';
        }
    };
}
</script>

<div
    x-data="userProfileHero()"
    @request-profile-tab.window="switchTab($event.detail.tab)"
    class="w-full max-w-[1340px] mx-auto flex flex-col gap-4 lg:flex-1 lg:min-h-0"
>

    {{-- Form Terpusat untuk Profil (Hero Banner, Foto Profil, & Biodata User) --}}
    <form
        method="POST"
        action="{{ route('profile.update') }}"
        enctype="multipart/form-data"
        id="unifiedProfileForm"
        class="shrink-0"
        @submit="
            const avEl = document.getElementById('inline_avatar_input');
            const bnEl = document.getElementById('inline_banner_input');
            if (hasSelectedAvatarFile && (!avEl || !avEl.files || avEl.files.length === 0)) {
                $event.preventDefault();
                window.showToast?.('File foto profil belum terbaca oleh browser. Silakan pilih ulang foto profil Anda.', 'error');
                return;
            }
            if (hasSelectedBannerFile && (!bnEl || !bnEl.files || bnEl.files.length === 0)) {
                $event.preventDefault();
                window.showToast?.('File background hero belum terbaca oleh browser. Silakan pilih ulang gambar Anda.', 'error');
                return;
            }
        "
    >
        @csrf
        @method('PUT')
        <input type="hidden" name="remove_avatar" :value="removeAvatar ? '1' : '0'">
        <input type="hidden" name="remove_hero_banner" :value="removeHeroBanner ? '1' : '0'">

        <input
            type="file"
            id="inline_avatar_input"
            name="avatar"
            accept="image/jpeg,image/png,image/jpg,image/webp"
            class="hidden"
            @change="
                const file = $event.target.files[0];
                if (file) {
                    previewUrl = URL.createObjectURL(file);
                    hasSelectedAvatarFile = true;
                    removeAvatar = false;
                } else {
                    previewUrl = null;
                    hasSelectedAvatarFile = false;
                }
            "
        >
        <input
            type="file"
            id="inline_banner_input"
            name="hero_banner"
            accept="image/jpeg,image/png,image/jpg,image/webp"
            class="hidden"
            @change="
                const file = $event.target.files[0];
                if (file) {
                    previewBannerUrl = URL.createObjectURL(file);
                    hasSelectedBannerFile = true;
                    removeHeroBanner = false;
                } else {
                    previewBannerUrl = null;
                    hasSelectedBannerFile = false;
                }
            "
        >

        {{-- ==================================================================== --}}
        {{-- HERO CARD                                                            --}}
        {{-- ==================================================================== --}}
        <div class="glass-card rounded-2xl relative">

            {{-- Decorative / Custom Hero Cover Banner + Edit Overlay --}}
            <div class="h-28 sm:h-32 rounded-t-2xl relative overflow-hidden bg-purple-deep/92 group/banner">
                <template x-if="previewBannerUrl">
                    <img :src="previewBannerUrl" alt="Preview Background Hero" class="w-full h-full object-cover">
                </template>
                <template x-if="!previewBannerUrl && !removeHeroBanner && hasSavedBanner">
                    <img src="{{ $user->hero_banner_url }}" alt="Background Hero" class="w-full h-full object-cover absolute inset-0">
                </template>
                <template x-if="!previewBannerUrl && (removeHeroBanner || !hasSavedBanner)">
                    <div class="w-full h-full relative">
                        <div class="absolute -left-10 -top-12 w-56 h-56 rounded-full bg-white/15 blur-2xl pointer-events-none"></div>
                        <div class="absolute right-8 -bottom-16 w-64 h-64 rounded-full bg-orange/25 blur-2xl pointer-events-none"></div>
                        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.18),transparent_55%)] pointer-events-none"></div>
                    </div>
                </template>

                {{-- Overlay Klik Ganti Background Hero Saat Edit Mode Aktif --}}
                <label
                    x-show="editMode && activeTab === 'profil'"
                    x-cloak
                    for="inline_banner_input"
                    class="absolute inset-0 z-10 flex items-center justify-center bg-black/25 hover:bg-black/55 cursor-pointer transition-all duration-200 select-none"
                    title="Klik untuk mengganti background hero"
                >
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-black/45 group-hover/banner:bg-black/70 text-white text-xs font-medium backdrop-blur-xs border border-white/25 shadow-sm transition">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                        <span>Ganti Background</span>
                    </span>
                </label>

                <button
                    type="button"
                    x-show="editMode && activeTab === 'profil' && (hasSelectedBannerFile || (hasSavedBanner && !removeHeroBanner))"
                    x-cloak
                    @click.prevent.stop="markRemoveBanner()"
                    title="Hapus Background Hero"
                    class="absolute top-3 right-3 z-20 px-2.5 py-1.5 rounded-lg bg-red-500/90 hover:bg-red-600 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1 transition cursor-pointer"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    <span>Hapus Background</span>
                </button>
            </div>

            {{-- Identity Row --}}
            <div class="px-7 sm:px-9 py-4 sm:py-5 rounded-b-2xl relative space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5 relative z-20">
                    <div class="relative flex-shrink-0 -mt-12 sm:-mt-14">
                        <div class="relative w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden border-4 border-white shadow-md bg-white group/avatar">
                            <template x-if="previewUrl">
                                <img :src="previewUrl" alt="Preview Foto Profil" class="w-full h-full object-cover object-top">
                            </template>
                            <template x-if="!previewUrl && !removeAvatar && hasSavedAvatar">
                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover object-top">
                            </template>
                            <template x-if="!previewUrl && (removeAvatar || !hasSavedAvatar)">
                                <div class="w-full h-full bg-gradient-to-br from-purple-light to-purple-deep text-white font-semibold text-2xl sm:text-3xl flex items-center justify-center select-none">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            </template>

                            {{-- Overlay Klik Ganti Foto Profil Saat Edit Mode Aktif --}}
                            <label
                                x-show="editMode && activeTab === 'profil'"
                                x-cloak
                                for="inline_avatar_input"
                                class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-1 bg-black/30 hover:bg-black/60 text-white cursor-pointer transition-all duration-200 select-none"
                                title="Klik untuk mengganti foto profil"
                            >
                                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                <span class="text-[11px] font-medium leading-none">Ganti Foto</span>
                            </label>
                        </div>

                        <button
                            type="button"
                            x-show="editMode && activeTab === 'profil' && (hasSelectedAvatarFile || (hasSavedAvatar && !removeAvatar))"
                            x-cloak
                            @click.prevent.stop="markRemoveAvatar()"
                            title="Hapus Foto Profil"
                            class="absolute -top-1.5 -right-1.5 z-30 w-6 h-6 rounded-full bg-red-500 hover:bg-red-600 text-white border-2 border-white shadow-md flex items-center justify-center transition cursor-pointer"
                        >
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>

                    @php
                        $heroUserCode = ($user->isPsikolog() && $user->counselor_id)
                            ? '#PSI-' . str_pad($user->counselor_id, 4, '0', STR_PAD_LEFT)
                            : ($user->isAdmin()
                                ? '#ADM-' . str_pad($user->id, 4, '0', STR_PAD_LEFT)
                                : '#STF-' . str_pad($user->id, 4, '0', STR_PAD_LEFT));
                    @endphp
                    <div class="flex flex-col items-start gap-0.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-xl sm:text-2xl font-semibold text-black leading-tight">{{ $user->name }}</h2>
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-purple-deep/10 text-purple-deep border border-purple-deep/20 shrink-0">
                                {{ $heroUserCode }}
                            </span>
                        </div>
                        <p class="text-sm sm:text-[15px] font-medium text-slate-500">{{ $user->isAdmin() ? 'Administrator' : ($user->isPsikolog() ? 'Psikolog' : 'Staff Layanan') }}</p>
                    </div>
                </div>

                @error('avatar')
                    <p class="text-xs text-red-500 font-medium">{{ $message }}</p>
                @enderror
                @error('hero_banner')
                    <p class="text-xs text-red-500 font-medium">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </form>

    {{-- ==================================================================== --}}
    {{-- KARTU TERPADU SIMPEL & CALM (UNGU TAB BAR + BODY BERSIH ANTI-SILAU)  --}}
    {{-- ==================================================================== --}}
    <div class="rounded-2xl overflow-hidden bg-[#F9F8FC] border border-[#E4DDF0] shadow-[0_8px_24px_rgba(74,35,128,0.06)] flex flex-col lg:flex-1 lg:min-h-0">

        {{-- Unified Brand Tab Bar Header (bg-purple-deep/95 — Selaras Detail Klien) --}}
        <div class="px-5 sm:px-7 bg-purple-deep/95 border-b border-purple-900/30 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-4 sm:gap-6 overflow-x-auto overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden select-none">
                <button
                    type="button"
                    @click="switchTab('profil')"
                    class="py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'profil'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span>Profil</span>
                </button>

                <button
                    type="button"
                    @click="switchTab('notifikasi')"
                    class="py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'notifikasi'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    <span>Notifikasi &amp; Integrasi</span>
                </button>

                <button
                    type="button"
                    @click="switchTab('log-aktivitas')"
                    class="py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'log-aktivitas'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span>Log Aktivitas</span>
                </button>

                <button
                    type="button"
                    @click="switchTab('keamanan')"
                    class="py-3.5 text-xs sm:text-sm transition-all flex items-center gap-2 cursor-pointer border-b-2 whitespace-nowrap"
                    :class="activeTab === 'keamanan'
                        ? 'border-white text-white font-bold'
                        : 'border-transparent text-purple-200/80 hover:text-white hover:border-purple-300/40 font-semibold'"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span>Keamanan</span>
                </button>
            </div>
        </div>

        {{-- Body Container (Flat, Clean, Soft Anti-Glare — Tanpa Nested Box Berlebihan) --}}
        <div class="bg-[#F9F8FC] flex flex-col lg:flex-1 lg:min-h-0 lg:overflow-hidden">

            {{-- ==================================================================== --}}
            {{-- ISI TAB 1: PROFIL (2 KOLOM SIMPEL & BERSIH)                          --}}
            {{-- ==================================================================== --}}
            <div x-show="activeTab === 'profil'" x-cloak id="biodataCard" class="p-6 sm:p-7 flex flex-col justify-between gap-5 lg:flex-1 lg:min-h-0 lg:overflow-y-auto custom-scrollbar">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-7 lg:gap-10">

                    {{-- Kolom 1: Identitas & Kontak --}}
                    <div class="space-y-4">
                        <h3 class="text-sm font-semibold text-purple-deep pb-2.5 border-b border-slate-200/80">Identitas &amp; Kontak</h3>

                        {{-- Nama Lengkap --}}
                        <div>
                            <label for="biodata_name" class="text-xs font-medium text-slate-500 mb-1.5 block">
                                Nama Lengkap <span x-show="editMode" x-cloak class="text-red-500">*</span>
                            </label>
                            <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                <span class="truncate" x-text="biodataForm.name || '-'"></span>
                            </div>
                            <input
                                x-show="editMode"
                                x-cloak
                                type="text"
                                form="unifiedProfileForm"
                                id="biodata_name"
                                name="name"
                                x-model="biodataForm.name"
                                :disabled="!editMode"
                                required
                                placeholder="Masukkan nama lengkap"
                                class="w-full px-3.5 py-2.5 bg-white rounded-lg border border-[#D9C2F0] focus:outline-none focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs @error('name') border-red-400 @enderror"
                            >
                            @error('name')
                                <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Jenis Kelamin --}}
                        <div>
                            <label for="biodata_gender" class="text-xs font-medium text-slate-500 mb-1.5 block">
                                Jenis Kelamin
                            </label>
                            <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                <span x-text="formatGenderDisplay(biodataForm.gender)"></span>
                            </div>
                            <select
                                x-show="editMode"
                                x-cloak
                                form="unifiedProfileForm"
                                id="biodata_gender"
                                name="gender"
                                x-model="biodataForm.gender"
                                :disabled="!editMode"
                                class="w-full px-3.5 py-2.5 bg-white rounded-lg border border-[#D9C2F0] focus:outline-none focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs @error('gender') border-red-400 @enderror"
                            >
                                <option value="">Pilih jenis kelamin</option>
                                <option value="l">Laki-laki</option>
                                <option value="p">Perempuan</option>
                            </select>
                            @error('gender')
                                <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Email --}}
                        <div>
                            <label for="biodata_email" class="text-xs font-medium text-slate-500 mb-1.5 block">
                                Email <span x-show="editMode" x-cloak class="text-red-500">*</span>
                            </label>
                            <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                <span class="truncate" x-text="biodataForm.email || '-'"></span>
                            </div>
                            <input
                                x-show="editMode"
                                x-cloak
                                type="email"
                                form="unifiedProfileForm"
                                id="biodata_email"
                                name="email"
                                x-model="biodataForm.email"
                                :disabled="!editMode"
                                required
                                placeholder="Masukkan email"
                                class="w-full px-3.5 py-2.5 bg-white rounded-lg border border-[#D9C2F0] focus:outline-none focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs @error('email') border-red-400 @enderror"
                            >
                            @error('email')
                                <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- No. Telepon / WhatsApp --}}
                        <div>
                            <label for="biodata_phone" class="text-xs font-medium text-slate-500 mb-1.5 block">
                                No. Telepon / WhatsApp
                            </label>
                            <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                <span x-text="biodataForm.phone || '-'"></span>
                            </div>
                            <input
                                x-show="editMode"
                                x-cloak
                                type="text"
                                form="unifiedProfileForm"
                                id="biodata_phone"
                                name="phone"
                                x-model="biodataForm.phone"
                                :disabled="!editMode"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                title="Hanya boleh diisi angka (0-9)"
                                @input="biodataForm.phone = $el.value.replace(/[^0-9]/g, ''); $el.value = biodataForm.phone"
                                @keydown="if (!/[0-9]/.test($event.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', 'Enter'].includes($event.key) && !$event.ctrlKey && !$event.metaKey) $event.preventDefault()"
                                placeholder="Contoh: 081234567890"
                                class="w-full px-3.5 py-2.5 bg-white rounded-lg border border-[#D9C2F0] focus:outline-none focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs @error('phone') border-red-400 @enderror"
                            >
                            @error('phone')
                                <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Kolom 2: Kepegawaian & Akses --}}
                    <div class="space-y-4">
                        <h3 class="text-sm font-semibold text-purple-deep pb-2.5 border-b border-slate-200/80">Kepegawaian &amp; Akses</h3>

                        {{-- NIP --}}
                        <div>
                            <label for="biodata_employee_id" class="text-xs font-medium text-slate-500 mb-1.5 block">
                                NIP
                            </label>
                            <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                <span class="truncate" x-text="biodataForm.employee_id || '-'"></span>
                            </div>
                            <input
                                x-show="editMode"
                                x-cloak
                                type="text"
                                form="unifiedProfileForm"
                                id="biodata_employee_id"
                                name="employee_id"
                                x-model="biodataForm.employee_id"
                                :disabled="!editMode"
                                placeholder="Contoh: UC-PSC-001"
                                class="w-full px-3.5 py-2.5 bg-white rounded-lg border border-[#D9C2F0] focus:outline-none focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs @error('employee_id') border-red-400 @enderror"
                            >
                            @error('employee_id')
                                <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Jabatan --}}
                        <div>
                            <label for="biodata_position" class="text-xs font-medium text-slate-500 mb-1.5 block">
                                Jabatan
                            </label>
                            <div x-show="!editMode" class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                <span class="truncate" x-text="biodataForm.position || '-'"></span>
                            </div>
                            <input
                                x-show="editMode"
                                x-cloak
                                type="text"
                                form="unifiedProfileForm"
                                id="biodata_position"
                                name="position"
                                x-model="biodataForm.position"
                                :disabled="!editMode"
                                placeholder="Contoh: Staff Psikotes"
                                class="w-full px-3.5 py-2.5 bg-white rounded-lg border border-[#D9C2F0] focus:outline-none focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs @error('position') border-red-400 @enderror"
                            >
                            @error('position')
                                <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- User Role --}}
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1.5 block">
                                User Role
                            </span>
                            <div class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                <span>{{ $user->isAdmin() ? 'Administrator' : ($user->isPsikolog() ? 'Psikolog' : 'Staff Layanan') }}</span>
                            </div>
                        </div>

                        {{-- Terdaftar Sejak --}}
                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1.5 block">
                                Terdaftar Sejak
                            </span>
                            <div class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                <span class="truncate">{{ $joinedAtText }}</span>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- Bar Aksi Pojok Kanan Bawah (Edit Data Profil / Batal & Simpan) --}}
                <div class="pt-4 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-3 shrink-0">
                    <span x-show="editMode" x-cloak class="text-xs font-medium text-slate-500">Klik foto profil atau cover banner di atas untuk mengganti gambar.</span>
                    <div class="flex items-center gap-3 ml-auto">
                        <button
                            x-show="!editMode"
                            type="button"
                            @click="enterEditMode()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white border border-[#D9C2F0] text-black hover:text-purple-deep hover:bg-purple-50/70 text-sm font-semibold shadow-xs transition cursor-pointer"
                        >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            <span>Edit Data Profil</span>
                        </button>

                        <button
                            x-show="editMode"
                            x-cloak
                            type="button"
                            @click="handleCancelEdit()"
                            class="px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            x-show="editMode"
                            x-cloak
                            type="submit"
                            form="unifiedProfileForm"
                            class="px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-sm shadow-xs transition cursor-pointer inline-flex items-center gap-2"
                        >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                                <polyline points="17 21 17 13 7 13 7 21"/>
                                <polyline points="7 3 7 8 15 8"/>
                            </svg>
                            <span>Simpan</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- ==================================================================== --}}
            {{-- ISI TAB 2: LOG AKTIVITAS (SIMPEL + INTERNAL SCROLL)                  --}}
            {{-- ==================================================================== --}}
            <div x-show="activeTab === 'log-aktivitas'" x-cloak class="p-6 sm:p-7 flex flex-col gap-4 lg:flex-1 lg:min-h-0">

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3.5 border-b border-slate-200/80 shrink-0">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ([
                            'semua' => 'Semua',
                            'akun' => 'Akun',
                            'klien' => 'Klien',
                            'penugasan' => 'Penugasan',
                            'layanan' => 'Layanan',
                        ] as $filterKey => $filterLabel)
                            <button
                                type="button"
                                @click="activityFilter = '{{ $filterKey }}'"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition cursor-pointer"
                                :class="activityFilter === '{{ $filterKey }}'
                                    ? 'bg-purple-deep text-white shadow-xs'
                                    : 'bg-white border border-[#D9C2F0] text-black hover:text-purple-deep hover:bg-purple-50/70'"
                            >
                                {{ $filterLabel }}
                            </button>
                        @endforeach
                    </div>

                    <span class="text-xs font-medium text-slate-500">
                        Total: {{ $activityLogs->count() }} aktivitas
                    </span>
                </div>

                <div class="space-y-2.5 max-h-[420px] lg:max-h-none lg:flex-1 lg:min-h-0 overflow-y-auto pr-1 custom-scrollbar">
                    @forelse ($activityLogs as $log)
                        <div
                            x-show="activityFilter === 'semua' || activityFilter === @js($log['category'])"
                            class="p-3.5 rounded-lg bg-slate-100/80 hover:bg-slate-200/45 border border-slate-200/75 space-y-1 transition-colors"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                <p class="text-sm font-medium text-black">{{ $log['title'] }}</p>
                                <span class="text-xs font-medium text-slate-500 whitespace-nowrap">{{ $log['timestamp_text'] }}</span>
                            </div>
                            <p class="text-sm font-medium text-black">{{ $log['description'] }}</p>
                            <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500 pt-0.5">
                                <span>Kategori: {{ $log['category_label'] }}</span>
                                <span>•</span>
                                <span>{{ $log['meta'] }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 rounded-lg bg-slate-100/80 border border-slate-200/75 text-center">
                            <p class="text-sm font-medium text-black">Belum ada log aktivitas yang tercatat untuk akun Anda.</p>
                        </div>
                    @endforelse

                    @if ($activityLogs->isNotEmpty())
                        @php
                            $availableCategories = $activityLogs->pluck('category')->unique()->values()->all();
                        @endphp
                        <div
                            x-show="activityFilter !== 'semua' && !@js($availableCategories).includes(activityFilter)"
                            x-cloak
                            class="p-6 rounded-lg bg-slate-100/80 border border-slate-200/75 text-center"
                        >
                            <p class="text-sm font-medium text-black">Tidak ada aktivitas pada kategori ini.</p>
                        </div>
                    @endif
                </div>

            </div>

            {{-- ==================================================================== --}}
            {{-- ISI TAB 3: KEAMANAN (2 KOLOM SIMPEL & SEJAJAR)                       --}}
            {{-- ==================================================================== --}}
            <div x-show="activeTab === 'keamanan'" x-cloak class="p-6 sm:p-7 grid grid-cols-1 lg:grid-cols-2 gap-7 lg:gap-10 items-stretch lg:flex-1 lg:min-h-0 lg:overflow-y-auto custom-scrollbar">

                {{-- Kolom 1: Ubah Kata Sandi --}}
                <div class="flex flex-col">
                    <h3 class="text-sm font-semibold text-purple-deep pb-2.5 mb-4 border-b border-slate-200/80 shrink-0">Ubah Kata Sandi</h3>

                    <form method="POST" action="{{ route('profile.password.update') }}" id="passwordUpdateForm" class="flex-1 flex flex-col justify-between gap-5">
                        @csrf
                        @method('PUT')

                        <div class="space-y-4">
                            {{-- Mode View --}}
                            <div x-show="!passwordEditMode" class="space-y-4">
                                <div>
                                    <span class="text-xs font-medium text-slate-500 mb-1.5 block">Kata Sandi Akun</span>
                                    <div class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                        <span>••••••••••••</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Mode Edit --}}
                            <div x-show="passwordEditMode" x-cloak class="space-y-4">
                                {{-- Kata Sandi Saat Ini --}}
                                <div>
                                    <label for="current_password" class="text-xs font-medium text-slate-500 mb-1.5 block">
                                        Kata Sandi Saat Ini <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            :type="showCurrentPassword ? 'text' : 'password'"
                                            id="current_password"
                                            name="current_password"
                                            x-model="passwordForm.current_password"
                                            :disabled="!passwordEditMode"
                                            autocomplete="current-password"
                                            required
                                            placeholder="Masukkan kata sandi saat ini"
                                            class="w-full px-3.5 py-2.5 pr-11 bg-white rounded-lg border border-[#D9C2F0] focus:outline-none focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs @error('current_password') border-red-400 @enderror"
                                        >
                                        <button
                                            type="button"
                                            @click="showCurrentPassword = !showCurrentPassword"
                                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-purple-deep transition cursor-pointer"
                                            title="Tampilkan / sembunyikan kata sandi"
                                        >
                                            <svg x-show="!showCurrentPassword" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg x-show="showCurrentPassword" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                        </button>
                                    </div>
                                    @error('current_password')
                                        <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Kata Sandi Baru --}}
                                <div>
                                    <label for="new_password" class="text-xs font-medium text-slate-500 mb-1.5 block">
                                        Kata Sandi Baru <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            :type="showNewPassword ? 'text' : 'password'"
                                            id="new_password"
                                            name="password"
                                            x-model="passwordForm.password"
                                            :disabled="!passwordEditMode"
                                            autocomplete="new-password"
                                            required
                                            minlength="6"
                                            placeholder="Minimal 6 karakter"
                                            class="w-full px-3.5 py-2.5 pr-11 bg-white rounded-lg border border-[#D9C2F0] focus:outline-none focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs @error('password') border-red-400 @enderror"
                                        >
                                        <button
                                            type="button"
                                            @click="showNewPassword = !showNewPassword"
                                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-purple-deep transition cursor-pointer"
                                            title="Tampilkan / sembunyikan kata sandi"
                                        >
                                            <svg x-show="!showNewPassword" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg x-show="showNewPassword" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                        </button>
                                    </div>
                                    <div x-show="passwordForm.password.length > 0" x-cloak class="mt-2 space-y-1">
                                        <div class="grid grid-cols-4 gap-1.5">
                                            <div class="h-1.5 rounded-full transition-colors" :class="passwordStrengthLevel() >= 1 ? (passwordStrengthLevel() === 1 ? 'bg-red-400' : (passwordStrengthLevel() === 2 ? 'bg-amber-400' : 'bg-purple-deep')) : 'bg-slate-200'"></div>
                                            <div class="h-1.5 rounded-full transition-colors" :class="passwordStrengthLevel() >= 2 ? (passwordStrengthLevel() === 2 ? 'bg-amber-400' : 'bg-purple-deep') : 'bg-slate-200'"></div>
                                            <div class="h-1.5 rounded-full transition-colors" :class="passwordStrengthLevel() >= 3 ? 'bg-purple-deep' : 'bg-slate-200'"></div>
                                            <div class="h-1.5 rounded-full transition-colors" :class="passwordStrengthLevel() >= 4 ? 'bg-purple-deep' : 'bg-slate-200'"></div>
                                        </div>
                                        <p class="text-xs font-medium text-slate-500">Kekuatan sandi: <span class="text-black" x-text="passwordStrengthLabel()"></span></p>
                                    </div>
                                    @error('password')
                                        <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Konfirmasi Kata Sandi Baru --}}
                                <div>
                                    <label for="new_password_confirmation" class="text-xs font-medium text-slate-500 mb-1.5 block">
                                        Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            :type="showConfirmPassword ? 'text' : 'password'"
                                            id="new_password_confirmation"
                                            name="password_confirmation"
                                            x-model="passwordForm.password_confirmation"
                                            :disabled="!passwordEditMode"
                                            autocomplete="new-password"
                                            required
                                            minlength="6"
                                            placeholder="Ulangi kata sandi baru"
                                            class="w-full px-3.5 py-2.5 pr-11 bg-white rounded-lg border border-[#D9C2F0] focus:outline-none focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs"
                                        >
                                        <button
                                            type="button"
                                            @click="showConfirmPassword = !showConfirmPassword"
                                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-purple-deep transition cursor-pointer"
                                            title="Tampilkan / sembunyikan kata sandi"
                                        >
                                            <svg x-show="!showConfirmPassword" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg x-show="showConfirmPassword" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                        </button>
                                    </div>
                                    <p
                                        x-show="passwordForm.password_confirmation.length > 0 && passwordForm.password !== passwordForm.password_confirmation"
                                        x-cloak
                                        class="text-xs font-medium text-red-500 mt-1"
                                    >
                                        Konfirmasi kata sandi tidak cocok dengan kata sandi baru.
                                    </p>
                                </div>
                            </div>

                            {{-- Panduan Keamanan Kata Sandi --}}
                            <div class="pt-1 space-y-1.5">
                                <span class="text-xs font-medium text-slate-500 block">Panduan Keamanan Kata Sandi</span>
                                <ul class="text-xs font-medium text-slate-600 space-y-1 list-disc list-inside">
                                    <li>Minimal 6 karakter; gunakan kombinasi huruf besar, huruf kecil, dan angka.</li>
                                    <li>Hindari menggunakan kata sandi yang sama dengan layanan lain.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-200/80 flex flex-wrap items-center justify-end gap-3 shrink-0">
                            <button
                                x-show="!passwordEditMode"
                                type="button"
                                @click="enterPasswordEditMode()"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white border border-[#D9C2F0] text-black hover:text-purple-deep hover:bg-purple-50/70 text-sm font-semibold shadow-xs transition cursor-pointer"
                            >
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                <span>Ubah Kata Sandi</span>
                            </button>

                            <button
                                x-show="passwordEditMode"
                                x-cloak
                                type="button"
                                @click="handleCancelPassword()"
                                class="px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs transition cursor-pointer"
                            >
                                Batal
                            </button>

                            <button
                                x-show="passwordEditMode"
                                x-cloak
                                type="submit"
                                class="px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-sm shadow-xs transition cursor-pointer inline-flex items-center gap-2"
                            >
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                                    <polyline points="17 21 17 13 7 13 7 21"/>
                                    <polyline points="7 3 7 8 15 8"/>
                                </svg>
                                <span>Simpan Kata Sandi</span>
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Kolom 2: Informasi Sesi & Keamanan --}}
                <div class="flex flex-col justify-between gap-5">
                    <div>
                        <h3 class="text-sm font-semibold text-purple-deep pb-2.5 mb-4 border-b border-slate-200/80">Informasi Sesi &amp; Keamanan</h3>

                        <div class="space-y-4">
                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1.5 block">Email Masuk</span>
                                <div class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                    <span class="truncate">{{ $user->email }}</span>
                                </div>
                            </div>

                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1.5 block">Perangkat Saat Ini</span>
                                <div class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                    <span>{{ $sessionInfo['device'] }}</span>
                                </div>
                            </div>

                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1.5 block">Sesi Login Aktif</span>
                                <div class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                    <span>{{ $sessionInfo['active_count'] }} sesi aktif ({{ $sessionInfo['ip'] }})</span>
                                </div>
                            </div>

                            <div>
                                <span class="text-xs font-medium text-slate-500 mb-1.5 block">Ubah Kata Sandi Terakhir</span>
                                <div class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                    <span>{{ $sessionInfo['last_password_change_text'] }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200/80 flex items-center justify-end shrink-0">
                        <button
                            type="button"
                            @click="requestLogout()"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-red-500 hover:bg-red-600 border border-red-500 hover:border-red-600 text-white font-semibold text-sm shadow-xs transition cursor-pointer"
                        >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                            <span>Keluar Akun</span>
                        </button>
                    </div>
                </div>

            </div>

            {{-- ==================================================================== --}}
            {{-- ISI TAB 4: NOTIFIKASI & INTEGRASI (2 KOLOM SIMPEL & SEJAJAR)         --}}
            {{-- ==================================================================== --}}
            <div x-show="activeTab === 'notifikasi'" x-cloak class="p-6 sm:p-7 grid grid-cols-1 lg:grid-cols-2 gap-7 lg:gap-10 items-stretch lg:flex-1 lg:min-h-0 lg:overflow-y-auto custom-scrollbar">

                @if($user->isAdmin() || $user->isStaff())
                {{-- Kolom 1: Preferensi Notifikasi Email --}}
                <div class="flex flex-col">
                    <div class="flex items-center justify-between gap-2 pb-2.5 mb-4 border-b border-slate-200/80 shrink-0">
                        <h3 class="text-sm font-semibold text-purple-deep truncate">Preferensi Notifikasi Email</h3>
                        <span class="text-xs font-medium text-slate-500 truncate">{{ $user->email }}</span>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('profile.notifications.update') }}"
                        @submit="if (!isNotificationsDirty()) $event.preventDefault()"
                        class="flex-1 flex flex-col justify-between gap-4"
                    >
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="preferences_submitted" value="1">

                        <div class="bg-slate-100/80 rounded-lg border border-slate-200/75 divide-y divide-slate-200/80 overflow-hidden">
                            @foreach($emailCategories as $catKey => $catMeta)
                                <label class="flex items-start justify-between gap-3 px-3.5 py-2.5 cursor-pointer hover:bg-slate-200/45 transition-colors">
                                    <div class="min-w-0">
                                        <span class="block text-sm font-medium text-black leading-snug">{{ $catMeta['label'] }}</span>
                                        <span class="block text-xs font-medium text-slate-500 mt-0.5 leading-snug">{{ $catMeta['description'] }}</span>
                                    </div>
                                    <div class="pt-0.5 shrink-0">
                                        <input type="checkbox"
                                               name="preferences[{{ $catKey }}]"
                                               value="1"
                                               x-model="notifPrefs['{{ $catKey }}']"
                                               class="w-4 h-4 rounded border-slate-300 text-purple-deep accent-purple-deep focus:ring-purple-deep cursor-pointer">
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <div class="pt-4 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-3 shrink-0">
                            <span class="text-xs font-medium text-slate-500">Aksi yang Anda lakukan sendiri tidak dikirim ulang ke email.</span>
                            <button type="submit"
                                    :disabled="!isNotificationsDirty()"
                                    :aria-disabled="(!isNotificationsDirty()).toString()"
                                    :class="isNotificationsDirty()
                                        ? 'bg-purple-deep hover:bg-purple-deep/90 text-white shadow-xs cursor-pointer'
                                        : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold transition shrink-0">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                <span>Simpan Preferensi</span>
                            </button>
                        </div>
                    </form>
                </div>
                @endif

                {{-- Kolom 2: Integrasi Google Calendar Pribadi --}}
                <div class="flex flex-col justify-between gap-5 {{ !($user->isAdmin() || $user->isStaff()) ? 'lg:col-span-2' : '' }}">
                    <div class="space-y-4">
                        <h3 class="text-sm font-semibold text-purple-deep pb-2.5 border-b border-slate-200/80">Integrasi Google Calendar</h3>

                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1.5 block">Status Koneksi OAuth</span>
                            <div class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                @if($user->hasGoogleCalendarConnected())
                                    <span>Terhubung ({{ $user->google_email ?: $user->email }})</span>
                                @else
                                    <span>Belum Terhubung</span>
                                @endif
                            </div>
                        </div>

                        <div>
                            <span class="text-xs font-medium text-slate-500 mb-1.5 block">Akun Email Portal</span>
                            <div class="px-3.5 py-2.5 bg-slate-100/80 rounded-lg border border-slate-200/75 min-h-[42px] flex items-center text-sm font-medium text-black">
                                <span class="truncate">{{ $user->email }}</span>
                            </div>
                        </div>

                        <div class="pt-1 space-y-1.5">
                            <span class="text-xs font-medium text-slate-500 block">Manfaat Sinkronisasi Kalender</span>
                            <ul class="text-xs font-medium text-slate-600 space-y-1 list-disc list-inside">
                                <li>Jadwal sesi konseling &amp; psikotes tersinkron otomatis ke Google Calendar pribadi Anda.</li>
                                <li>Perubahan jadwal atau pembatalan langsung diperbarui di kalender tanpa input ulang.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200/80 flex items-center justify-end gap-3 shrink-0">
                        @if($user->hasGoogleCalendarConnected())
                            <form method="POST" action="{{ route('gcal.disconnect') }}">
                                @csrf
                                <button type="submit" class="px-5 py-2.5 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-sm shadow-xs transition cursor-pointer">
                                    Putuskan Koneksi
                                </button>
                            </form>
                        @else
                            <a href="{{ route('gcal.connect') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white text-sm font-semibold shadow-xs transition">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span>Hubungkan Google Calendar</span>
                            </a>
                        @endif
                    </div>
                </div>

            </div>

        </div>{{-- End Body Container --}}

    </div>{{-- End Unified Card --}}

    {{-- ==================================================================== --}}
    {{-- MODAL KONFIRMASI PERUBAHAN BELUM DISIMPAN (UNSAVED CHANGES GUARD)    --}}
    {{-- ==================================================================== --}}
    <x-ui.unsaved-changes-modal
        show="showProfileUnsavedModal"
        cancel="cancelUnsavedModal()"
        confirm="confirmDiscardUnsaved()"
        title-id="profile-unsaved-title"
        z-index="z-[120]"
    />

</div>
@endsection
