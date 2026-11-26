<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'UC PSC Management System')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-ucpsc.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F3EBF9] min-h-screen relative overflow-x-clip selection:bg-purple-light selection:text-white" 
    x-data="{ 
        sidebarOpen: false, 
        sidebarCollapsed: localStorage.getItem('sidebar_collapsed') === 'true',
        sidebarTransitionReady: false,
        showLogoutModal: false,
        showUnsavedModal: false,
        pendingUrl: null,
        isBrowserBack: false,
        init() {
            this.$nextTick(() => {
                this.sidebarTransitionReady = true;
            });
        },
        toggleSidebarCollapse() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
        },
        proceedUnsaved() {
            window.isSubmittingForm = true;
            if (this.pendingUrl) {
                window.location.href = this.pendingUrl;
            } else if (this.isBrowserBack) {
                history.go(-2);
            } else {
                window.location.href = document.referrer || '{{ route('dashboard') }}';
            }
            this.showUnsavedModal = false;
        }
    }" 
    @keydown.escape.window="showLogoutModal = false; showUnsavedModal = false; sidebarOpen = false"
    @open-unsaved-modal.window="showUnsavedModal = true; pendingUrl = $event.detail.url; isBrowserBack = $event.detail.isBrowserBack"
    @open-logout-modal.window="showLogoutModal = true"
>
    {{-- Splash Screen on Refresh / Load --}}
    <x-splash-screen />

    {{-- ===== HIGH-PERFORMANCE STATIC AURORA MESH BACKGROUND (0% GPU BLUR OVERHEAD) ===== --}}
    <div class="fixed inset-0 pointer-events-none z-0 aurora-canvas" aria-hidden="true"></div>

    <div class="flex min-h-screen relative overflow-x-clip z-10 @hasSection('lock_viewport') lg:h-[calc(100vh/0.765)] lg:overflow-hidden @endif">
        {{-- Mobile Overlay Backdrop --}}
        <div 
            x-show="sidebarOpen" 
            x-cloak
            @click="sidebarOpen = false"
            x-transition:enter="transition-opacity ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-black/50 z-30 lg:hidden"
        ></div>

        {{-- ===== SIDEBAR ===== --}}
        <x-ui.sidebar />

        {{-- ===== MAIN CONTENT ===== --}}
        <div id="dashboard-main"
             :class="[
                 sidebarCollapsed ? 'lg:ml-[92px]' : 'lg:ml-[268px]',
                 sidebarTransitionReady ? 'transition-[margin] duration-150 ease-out' : ''
             ]"
             class="flex-1 flex flex-col min-w-0 @hasSection('lock_viewport') lg:h-full lg:min-h-0 @endif">
            {{-- Sticky Editorial Header (Zero-Layout-Shift, GPU-Composited Opacity Fade) --}}
            <header x-data="{ scrolled: false }"
                    x-init="scrolled = window.scrollY > 4"
                    @scroll.window="scrolled = window.scrollY > 4"
                    class="sticky top-0 z-30 flex items-center justify-between gap-4 px-6 max-lg:h-16 max-lg:glass-topbar lg:pt-4 lg:pb-3">
                {{-- Lapisan Frosted Backdrop (Fade Halus via Opacity Tanpa Lompatan Padding/Blur) --}}
                <div aria-hidden="true"
                     :class="scrolled ? 'opacity-100' : 'opacity-0'"
                     class="pointer-events-none absolute inset-0 -z-10 max-lg:hidden bg-[#F3EBF9]/82 backdrop-blur-md shadow-[0_6px_20px_rgba(74,35,128,0.05)] transition-opacity duration-300 ease-out"></div>
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    {{-- Mobile Hamburger (Only on mobile < lg) --}}
                    <button 
                        type="button" 
                        @click="sidebarOpen = true" 
                        class="lg:hidden text-purple-deep hover:text-orange p-1.5 -ml-1.5 rounded-xl hover:bg-purple-deep/5 transition cursor-pointer flex items-center justify-center flex-shrink-0"
                        title="Buka Menu"
                    >
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>

                    @hasSection('page-header-left')
                        <div class="min-w-0">
                            @yield('page-header-left')
                        </div>
                    @else
                        <div class="min-w-0">
                            @hasSection('breadcrumbs')
                                @yield('breadcrumbs')
                            @else
                                <x-ui.breadcrumbs />
                            @endif
                            <h1 class="text-lg lg:text-2xl font-bold tracking-tight text-purple-deep truncate">
                                @yield('page-title', 'Dashboard')
                            </h1>
                        </div>
                    @endif
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    @hasSection('page-header-actions')
                        @yield('page-header-actions')
                    @endif

                    <span class="text-xs sm:text-sm font-medium text-slate-500 whitespace-nowrap hidden sm:inline">
                        {{ now()->timezone(config('app.timezone', 'Asia/Jakarta'))->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    </span>

                    {{-- Lonceng Notifikasi Formulir Masuk Real-Time (Khusus Admin & Staff) --}}
                    @if(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isStaff()))
                    @php
                        $initialUnreadBellCount = isset($unreadNotificationCount)
                            ? (int) $unreadNotificationCount
                            : \App\Http\Controllers\FormNotificationController::countUnreadForUser(auth()->user());
                        $initialLatestFormNotifId = (int) (\App\Models\FormNotification::where('user_id', auth()->id())->max('id') ?? 0);
                    @endphp
                    <div class="relative shrink-0"
                         x-data="{
                             open: false,
                             loading: false,
                             unreadCount: {{ (int) $initialUnreadBellCount }},
                             latestFormNotifId: {{ (int) $initialLatestFormNotifId }},
                             soundMuted: localStorage.getItem('ucpsc_notif_sound_muted') === '1',
                             bellRinging: false,
                             audioCtx: null,
                             items: [],
                             loadedOnce: false,
                             pollTimer: null,
                             init() {
                                 const storedId = Number(sessionStorage.getItem('ucpsc_last_form_notif_id') || '0');
                                 if (storedId > this.latestFormNotifId) {
                                     this.latestFormNotifId = storedId;
                                 } else {
                                     sessionStorage.setItem('ucpsc_last_form_notif_id', String(this.latestFormNotifId));
                                 }

                                 // Unlock Web AudioContext secara otomatis pada interaksi pertama user (aturan autoplay browser)
                                 const unlockAudio = () => {
                                     this.ensureAudioContext();
                                     window.removeEventListener('pointerdown', unlockAudio);
                                     window.removeEventListener('keydown', unlockAudio);
                                     window.removeEventListener('touchstart', unlockAudio);
                                 };
                                 window.addEventListener('pointerdown', unlockAudio, { passive: true });
                                 window.addEventListener('keydown', unlockAudio, { passive: true });
                                 window.addEventListener('touchstart', unlockAudio, { passive: true });

                                 // Polling ringan setiap 15 detik saat tab aktif untuk deteksi notifikasi masuk near real-time
                                 this.pollTimer = setInterval(() => {
                                     if (document.visibilityState === 'visible') {
                                         this.fetchNotifications(false);
                                     }
                                 }, 15000);
                                 document.addEventListener('visibilitychange', () => {
                                     if (document.visibilityState === 'visible') {
                                         this.fetchNotifications(false);
                                     }
                                 });
                             },
                             ensureAudioContext() {
                                 try {
                                     const AudioCtx = window.AudioContext || window.webkitAudioContext;
                                     if (!AudioCtx) return null;
                                     if (!this.audioCtx) {
                                         this.audioCtx = new AudioCtx();
                                     }
                                     if (this.audioCtx.state === 'suspended') {
                                         this.audioCtx.resume().catch(() => {});
                                     }
                                     return this.audioCtx;
                                 } catch (e) {
                                     return null;
                                 }
                             },
                             playNotificationCue(force = false) {
                                 if (this.soundMuted && !force) return;
                                 const ctx = this.ensureAudioContext();
                                 if (!ctx) return;

                                 try {
                                     const now = ctx.currentTime;
                                     // Nada chime 2-ketuk lembut (G5 -> C6) bawaan Web Audio API
                                     const notes = [
                                         { freq: 783.99, start: 0.0, dur: 0.22, gain: 0.14 },
                                         { freq: 1046.50, start: 0.14, dur: 0.36, gain: 0.16 },
                                     ];
                                     notes.forEach((n) => {
                                         const osc = ctx.createOscillator();
                                         const gainNode = ctx.createGain();
                                         osc.type = 'sine';
                                         osc.frequency.setValueAtTime(n.freq, now + n.start);

                                         gainNode.gain.setValueAtTime(0.0001, now + n.start);
                                         gainNode.gain.exponentialRampToValueAtTime(n.gain, now + n.start + 0.02);
                                         gainNode.gain.exponentialRampToValueAtTime(0.0001, now + n.start + n.dur);

                                         osc.connect(gainNode);
                                         gainNode.connect(ctx.destination);
                                         osc.start(now + n.start);
                                         osc.stop(now + n.start + n.dur + 0.02);
                                     });
                                 } catch (e) {}
                             },
                             triggerBellVisualCue() {
                                 this.bellRinging = false;
                                 this.$nextTick(() => {
                                     this.bellRinging = true;
                                     setTimeout(() => { this.bellRinging = false; }, 900);
                                 });
                             },
                             toggleSound() {
                                 this.soundMuted = !this.soundMuted;
                                 localStorage.setItem('ucpsc_notif_sound_muted', this.soundMuted ? '1' : '0');
                                 if (!this.soundMuted) {
                                     this.playNotificationCue(true);
                                 }
                             },
                             toggle() {
                                 this.open = !this.open;
                                 if (this.open) {
                                     this.fetchNotifications(true);
                                 }
                             },
                             async fetchNotifications(showSpinner = false) {
                                 if (window.isSubmittingForm) return;
                                 if (showSpinner && !this.loadedOnce) this.loading = true;
                                 try {
                                     const res = await fetch(@js(route('notifications.poll', [], false)) + '?_t=' + Date.now(), {
                                         credentials: 'same-origin',
                                         headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                         cache: 'no-store'
                                     });
                                     if (!res.ok) return;
                                     const data = await res.json();
                                     const incomingLatestFormId = Number(data?.latest_form_notification_id ?? 0);

                                     // Putar sound cue hanya untuk notifikasi baru masuk (kind === 'form'), bukan log aktivitas
                                     if (incomingLatestFormId > this.latestFormNotifId) {
                                         const lastPlayedGlobal = Number(localStorage.getItem('ucpsc_last_sound_form_notif_id') || '0');
                                         this.latestFormNotifId = incomingLatestFormId;
                                         sessionStorage.setItem('ucpsc_last_form_notif_id', String(incomingLatestFormId));

                                         if (incomingLatestFormId > lastPlayedGlobal) {
                                             localStorage.setItem('ucpsc_last_sound_form_notif_id', String(incomingLatestFormId));
                                             this.playNotificationCue();
                                             this.triggerBellVisualCue();
                                         }
                                     }

                                     this.unreadCount = Number(data?.unread_count ?? 0);
                                     this.items = Array.isArray(data?.items) ? data.items : [];
                                     this.loadedOnce = true;
                                 } catch (e) {
                                     // Abaikan error polling sementara
                                 } finally {
                                     this.loading = false;
                                 }
                             },
                         async openItem(item) {
                             if (!item) return;
                             if (!item.is_read && item.mark_read_url) {
                                 item.is_read = true;
                                 this.unreadCount = Math.max(0, this.unreadCount - 1);
                                 try {
                                     const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                                     await fetch(item.mark_read_url, {
                                         method: 'POST',
                                         credentials: 'same-origin',
                                         headers: {
                                             'Accept': 'application/json',
                                             'X-CSRF-TOKEN': token,
                                             'X-Requested-With': 'XMLHttpRequest'
                                         },
                                         keepalive: true
                                     });
                                 } catch (e) {}
                             }
                             window.location.href = item.target_url || @js(route('incoming-forms.index', [], false));
                         },
                         async markAllRead() {
                             try {
                                 const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                                 const res = await fetch(@js(route('notifications.read-all', [], false)), {
                                     method: 'POST',
                                     credentials: 'same-origin',
                                     headers: {
                                         'Accept': 'application/json',
                                         'X-CSRF-TOKEN': token,
                                         'X-Requested-With': 'XMLHttpRequest'
                                     }
                                 });
                                 if (res.ok) {
                                     this.unreadCount = 0;
                                     this.items = this.items.map(it => ({ ...it, is_read: true }));
                                     if (window.showToast) window.showToast('Semua notifikasi ditandai sudah dibaca.');
                                 }
                             } catch (e) {}
                         }
                     }"
                     @keydown.escape.window="open = false"
                     @ucpsc-notifications-updated.window="unreadCount = Number($event.detail?.unreadCount ?? unreadCount)">
                    <button type="button"
                            @click="toggle()"
                            id="ucpsc-notification-bell-btn"
                            class="relative w-10 h-10 rounded-full bg-transparent hover:bg-purple-deep/8 text-purple-deep flex items-center justify-center transition cursor-pointer"
                            aria-label="Notifikasi Formulir Masuk"
                            title="Notifikasi Formulir Masuk">
                        <svg :class="bellRinging ? 'uc-bell-ringing' : ''" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        <span x-show="unreadCount > 0" x-cloak
                              x-text="unreadCount > 99 ? '99+' : unreadCount"
                              class="absolute -top-0.5 -right-0.5 min-w-[19px] h-[19px] px-1 rounded-full bg-orange text-white text-[10px] font-bold flex items-center justify-center shadow-xs">
                        </span>
                    </button>

                    {{-- Popover Dropdown Notifikasi (Informatif: Putih = Belum Dibaca, Abu-abu = Sudah Dibaca) --}}
                    <div x-show="open" x-cloak
                         @click.outside="open = false"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                         class="absolute right-0 mt-2 w-80 sm:w-[360px] bg-white rounded-xl shadow-[0_20px_50px_rgba(74,35,128,0.16)] border border-[#EDE1FA] overflow-hidden z-50">
                        <div class="px-4 py-2.5 bg-white border-b border-slate-100 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-semibold text-black">Notifikasi</h3>
                                <span x-show="unreadCount > 0" x-cloak
                                      x-text="unreadCount + ' baru'"
                                      class="px-1.5 py-0.5 rounded-md bg-orange/15 text-orange text-[10px] font-semibold leading-none"></span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <button type="button"
                                        @click="toggleSound()"
                                        :title="soundMuted ? 'Aktifkan suara notifikasi' : 'Matikan suara notifikasi'"
                                        :aria-label="soundMuted ? 'Aktifkan suara notifikasi' : 'Matikan suara notifikasi'"
                                        class="p-1 rounded-md hover:bg-slate-100 transition cursor-pointer"
                                        :class="soundMuted ? 'text-slate-400' : 'text-purple-deep'">
                                    <svg x-show="!soundMuted" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                                        <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                                        <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
                                    </svg>
                                    <svg x-show="soundMuted" x-cloak width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                                        <line x1="23" y1="9" x2="17" y2="15"/>
                                        <line x1="17" y1="9" x2="23" y2="15"/>
                                    </svg>
                                </button>
                                <button type="button"
                                        x-show="unreadCount > 0" x-cloak
                                        @click="markAllRead()"
                                        class="text-[11px] font-medium text-purple-deep hover:underline cursor-pointer">
                                    Tandai dibaca
                                </button>
                            </div>
                        </div>

                        <div class="max-h-80 overflow-y-auto custom-scrollbar divide-y divide-slate-200/70">
                            <template x-if="loading">
                                <div class="px-4 py-6 text-center text-xs font-medium text-slate-400">
                                    Memuat notifikasi...
                                </div>
                            </template>

                            <template x-if="!loading && items.length === 0">
                                <div class="px-4 py-6 text-center text-xs font-medium text-slate-400">
                                    Belum ada notifikasi masuk.
                                </div>
                            </template>

                            <template x-for="item in items" :key="item.id">
                                <button type="button"
                                        @click="openItem(item)"
                                        class="w-full text-left px-4 py-3 transition flex items-start gap-2.5 cursor-pointer"
                                        :class="item.is_read ? 'bg-slate-100 hover:bg-slate-200/70' : 'bg-white hover:bg-slate-50'">
                                    <span class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                                          :class="item.is_read ? 'bg-slate-300' : 'bg-orange'"></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs font-medium truncate"
                                               :class="item.is_read ? 'text-slate-600' : 'text-black'"
                                               x-text="item.headline"></p>
                                            <span class="text-[10px] font-medium whitespace-nowrap shrink-0"
                                                  :class="item.is_read ? 'text-slate-400' : 'text-orange'"
                                                  x-text="item.badge_label"></span>
                                        </div>
                                        <p class="text-[11px] font-medium mt-0.5 leading-snug line-clamp-2"
                                           :class="item.is_read ? 'text-slate-500' : 'text-slate-700'"
                                           x-text="item.description"></p>
                                        <p class="text-[10px] font-medium text-slate-400 mt-1"
                                           x-text="item.created_at_formatted + ' · ' + item.created_at_human"></p>
                                    </div>
                                </button>
                            </template>
                        </div>

                        <div class="px-4 py-2 border-t border-slate-100 text-center bg-white">
                            <a href="{{ auth()->user()->isAdmin() ? route('activity-logs.index') : route('profile.edit', ['tab' => 'log-aktivitas']) }}"
                               class="text-xs font-medium text-purple-deep hover:underline">
                                Lihat semua log aktivitas &rarr;
                            </a>
                        </div>
                    </div>
                </div>
                    @endif

                    {{-- Profil Akun Pengguna Pojok Kanan Atas (Semua Halaman) --}}
                    @if(auth()->check())
                    @php
                        $topbarIsProfilePage = request()->routeIs('profile.*');
                        $topbarCurrentProfileTab = $topbarIsProfilePage
                            ? (in_array(request('tab'), ['profil', 'log-aktivitas', 'pengaturan'], true) ? request('tab') : 'profil')
                            : '';
                    @endphp
                    <div class="relative shrink-0"
                         x-data="{
                             userMenuOpen: false,
                             isProfilePage: @js($topbarIsProfilePage),
                             activeProfileTab: @js($topbarCurrentProfileTab),
                             selectProfileTab(event, tab) {
                                 this.userMenuOpen = false;
                                 if (this.isProfilePage) {
                                     event.preventDefault();
                                     window.dispatchEvent(new CustomEvent('request-profile-tab', { detail: { tab: tab } }));
                                 }
                             }
                         }"
                         @profile-tab-changed.window="activeProfileTab = $event.detail.tab"
                         @keydown.escape.window="userMenuOpen = false"
                         @click.outside="userMenuOpen = false">
                        <button
                            type="button"
                            @click="userMenuOpen = !userMenuOpen"
                            :aria-expanded="userMenuOpen.toString()"
                            aria-haspopup="menu"
                            aria-label="Menu Akun Pengguna"
                            title="{{ auth()->user()->name }} — Menu Akun"
                            class="w-10 h-10 rounded-full overflow-hidden bg-white border border-[#EDE1FA] shadow-xs hover:ring-2 hover:ring-purple-deep/30 transition cursor-pointer flex items-center justify-center"
                        >
                            @if(auth()->user()->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}"
                                     alt="{{ auth()->user()->name }}"
                                     class="w-full h-full object-cover object-top">
                            @else
                                <div class="w-full h-full bg-purple-deep text-white flex items-center justify-center font-semibold text-sm">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </div>
                            @endif
                        </button>

                        <div
                            x-show="userMenuOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                        class="absolute right-0 mt-2 w-64 z-50 rounded-xl bg-white border border-slate-100 shadow-[0_20px_50px_rgba(74,35,128,0.22)] overflow-hidden"
                        role="menu"
                        aria-label="Menu Akun Pengguna"
                    >
                        {{-- Header Identitas User pada Popover --}}
                        <div class="px-3.5 py-3 border-b border-slate-100 flex items-center gap-2.5">
                                @if(auth()->user()->avatar_url)
                                    <img src="{{ auth()->user()->avatar_url }}"
                                         alt="{{ auth()->user()->name }}"
                                         class="w-8 h-8 rounded-full object-cover object-top bg-white border border-slate-200 flex-shrink-0">
                                @else
                                    <div class="w-8 h-8 rounded-full bg-purple-deep text-white flex items-center justify-center font-semibold text-xs flex-shrink-0">
                                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-black truncate">{{ auth()->user()->name }}</p>
                                    <p class="text-[11px] font-medium text-slate-500 truncate">
                                        {{ auth()->user()->isAdmin() ? 'Administrator' : (auth()->user()->isPsikolog() ? 'Psikolog' : 'Staff') }}
                                    </p>
                                </div>
                            </div>

                            <div class="p-1.5 space-y-0.5">
                                <a
                                    href="{{ route('profile.edit') }}"
                                    @click="selectProfileTab($event, 'profil')"
                                    :class="isProfilePage && activeProfileTab === 'profil'
                                        ? 'bg-purple-50 text-purple-deep'
                                        : 'text-black hover:bg-slate-50 hover:text-purple-deep'"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs sm:text-sm font-medium transition cursor-pointer"
                                    role="menuitem"
                                >
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    <span>Profil</span>
                                </a>

                                <a
                                    href="{{ route('profile.edit', ['tab' => 'log-aktivitas']) }}"
                                    @click="selectProfileTab($event, 'log-aktivitas')"
                                    :class="isProfilePage && activeProfileTab === 'log-aktivitas'
                                        ? 'bg-purple-50 text-purple-deep'
                                        : 'text-black hover:bg-slate-50 hover:text-purple-deep'"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs sm:text-sm font-medium transition cursor-pointer"
                                    role="menuitem"
                                >
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                    <span>Log Aktivitas</span>
                                </a>

                                <a
                                    href="{{ route('profile.edit', ['tab' => 'pengaturan']) }}"
                                    @click="selectProfileTab($event, 'pengaturan')"
                                    :class="isProfilePage && activeProfileTab === 'pengaturan'
                                        ? 'bg-purple-50 text-purple-deep'
                                        : 'text-black hover:bg-slate-50 hover:text-purple-deep'"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs sm:text-sm font-medium transition cursor-pointer"
                                    role="menuitem"
                                >
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="3"></circle>
                                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                    </svg>
                                    <span>Pengaturan</span>
                                </a>
                            </div>

                            <div class="p-1.5 border-t border-slate-100">
                                <button
                                    type="button"
                                    @click="userMenuOpen = false; window.dispatchEvent(new CustomEvent('open-logout-modal'))"
                                    class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs sm:text-sm font-medium text-red-600 hover:bg-red-50 transition cursor-pointer text-left"
                                    role="menuitem"
                                >
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                        <polyline points="16 17 21 12 16 7"/>
                                        <line x1="21" y1="12" x2="9" y2="12"/>
                                    </svg>
                                    <span>Keluar Akun</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </header>

            {{-- ========================================================================= --}}
            {{-- TOAST NOTIFIKASI SUKSES / GAGAL (POJOK KANAN BAWAH, COMPACT)              --}}
            {{-- ========================================================================= --}}
            @if(session('success') || session('error') || $errors->any())
            <div class="fixed bottom-4 right-4 sm:bottom-5 sm:right-5 z-[120] flex flex-col items-end gap-2.5 max-w-[calc(100vw-2rem)] sm:max-w-md pointer-events-none">
                @if(session('success'))
                <div x-data="{ show: true }"
                    x-init="setTimeout(() => show = false, 3500)"
                    x-show="show"
                    x-cloak
                    x-transition:enter="transition ease-out duration-300 transform"
                    x-transition:enter-start="opacity-0 translate-y-3"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200 transform"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-3"
                    class="pointer-events-auto w-auto bg-emerald-600/95 backdrop-blur-md text-white rounded-xl px-4 py-3 shadow-lg shadow-emerald-600/20 flex items-center gap-3">
                    <div class="w-7 h-7 rounded-lg bg-white/20 text-white flex items-center justify-center shrink-0">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </div>
                    <p class="text-sm font-medium text-white leading-snug">
                        {{ session('success') }}
                    </p>
                    <button @click="show = false" type="button" class="text-white/80 hover:text-white p-1 rounded-md hover:bg-white/10 transition cursor-pointer shrink-0" title="Tutup">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                @endif

                @if(session('error') || $errors->any())
                <div x-data="{ show: true }"
                    x-init="setTimeout(() => show = false, 4000)"
                    x-show="show"
                    x-cloak
                    x-transition:enter="transition ease-out duration-300 transform"
                    x-transition:enter-start="opacity-0 translate-y-3"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200 transform"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-3"
                    class="pointer-events-auto w-auto bg-rose-600/95 backdrop-blur-md text-white rounded-xl px-4 py-3 shadow-lg shadow-rose-600/20 flex items-center gap-3">
                    <div class="w-7 h-7 rounded-lg bg-white/20 text-white flex items-center justify-center shrink-0">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
                        </svg>
                    </div>
                    <p class="text-sm font-medium text-white leading-snug">
                        <span class="font-semibold">Terjadi Kesalahan!</span> {{ session('error') ?: $errors->first() }}
                    </p>
                    <button @click="show = false" type="button" class="text-white/80 hover:text-white p-1 rounded-md hover:bg-white/10 transition cursor-pointer shrink-0" title="Tutup">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                @endif
            </div>
            @endif

            {{-- Dynamic AJAX Toast Container (window.showToast) --}}
            <div x-data="{
                    toasts: [],
                    add(detail) {
                        const id = Date.now() + Math.random();
                        const type = (detail && detail.type === 'error') ? 'error' : 'success';
                        const message = (detail && detail.message) ? detail.message : '';
                        if (!message) return;
                        this.toasts.push({ id, type, message });
                        setTimeout(() => { this.remove(id); }, type === 'error' ? 4000 : 3500);
                    },
                    remove(id) {
                        this.toasts = this.toasts.filter(t => t.id !== id);
                    }
                }"
                @ucpsc-toast.window="add($event.detail)"
                class="fixed bottom-4 right-4 sm:bottom-5 sm:right-5 z-[125] flex flex-col items-end gap-2.5 max-w-[calc(100vw-2rem)] sm:max-w-md pointer-events-none">
                <template x-for="t in toasts" :key="t.id">
                    <div x-transition:enter="transition ease-out duration-300 transform"
                         x-transition:enter-start="opacity-0 translate-y-3"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-200 transform"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-3"
                         :class="t.type === 'error'
                             ? 'bg-rose-600/95 shadow-rose-600/20'
                             : 'bg-emerald-600/95 shadow-emerald-600/20'"
                         class="pointer-events-auto w-auto backdrop-blur-md text-white rounded-xl px-4 py-3 shadow-lg flex items-center gap-3">
                        <div class="w-7 h-7 rounded-lg bg-white/20 text-white flex items-center justify-center shrink-0">
                            <template x-if="t.type !== 'error'">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </template>
                            <template x-if="t.type === 'error'">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
                                </svg>
                            </template>
                        </div>
                        <p class="text-sm font-medium text-white leading-snug" x-text="t.message"></p>
                        <button @click="remove(t.id)" type="button" class="text-white/80 hover:text-white p-1 rounded-md hover:bg-white/10 transition cursor-pointer shrink-0" title="Tutup">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                </template>
            </div>
            <script>
                window.showToast = function (message, type = 'success') {
                    window.dispatchEvent(new CustomEvent('ucpsc-toast', { detail: { message, type } }));
                };
                document.addEventListener('submit', function (e) {
                    if (!e.defaultPrevented) {
                        window.isSubmittingForm = true;
                    }
                });
            </script>

            {{-- Page Content --}}
            <main class="p-6 lg:pt-4 @hasSection('lock_viewport') lg:pb-3 lg:flex-1 lg:flex lg:flex-col lg:min-h-0 @endif">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- ===== MODAL KONFIRMASI LOGOUT (CRISP ELEVATED MODAL) ===== --}}
    <div x-show="showLogoutModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-logout-title" role="dialog" aria-modal="true">
        {{-- Backdrop --}}
        <div x-show="showLogoutModal" 
            x-transition:enter="ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-[#1F0E38]/55 transition-opacity"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center">
            <div x-show="showLogoutModal"
                x-transition:enter="ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 sm:translate-y-0 sm:scale-95"
                class="relative transform overflow-hidden rounded-2xl bg-white/95 text-center shadow-[0_30px_70px_rgba(74,35,128,0.2)] transition-all sm:my-8 sm:w-full sm:max-w-md p-7 sm:p-9">
                
                {{-- Centered Top Icon Badge --}}
                <div class="mx-auto w-14 h-14 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-600 flex items-center justify-center mb-5 shadow-xs relative z-10">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </div>

                {{-- Title & Description --}}
                <h3 class="text-xl font-extrabold text-purple-deep tracking-tight mb-2 relative z-10" id="modal-logout-title">
                    Keluar dari Sistem?
                </h3>
                <p class="text-xs sm:text-sm text-[#6B5B85] leading-relaxed max-w-xs mx-auto mb-7 relative z-10">
                    Sesi akun Anda akan diakhiri. Pastikan seluruh aktivitas dan data telah tersimpan.
                </p>

                {{-- Symmetrical Action Buttons (Grid 2 Equal Columns) --}}
                <div class="grid grid-cols-2 gap-3.5 pt-1 relative z-10">
                    <button 
                        type="button" 
                        @click="showLogoutModal = false"
                        class="w-full py-3 rounded-lg text-xs sm:text-sm font-semibold text-purple-deep bg-white hover:bg-purple-50 border border-[#D9C2F0] shadow-xs transition-all duration-200 cursor-pointer flex items-center justify-center"
                    >
                        Batal
                    </button>
                    
                    <form action="{{ route('logout') }}" method="POST" class="w-full"
                          @submit.prevent="
                              fetch('{{ route('logout') }}', {
                                  method: 'POST',
                                  headers: {
                                      'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                      'Accept': 'application/json'
                                  }
                              }).finally(() => {
                                  window.location.replace('{{ route('login') }}');
                              })
                          ">
                        @csrf
                        <button 
                            type="submit" 
                            class="w-full py-3 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs sm:text-sm font-semibold transition-all duration-200 shadow-xs cursor-pointer flex items-center justify-center relative overflow-hidden"
                        >
                            <span class="relative z-10">Ya, Keluar</span>
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>

    {{-- ===== MODAL KONFIRMASI TINGGALKAN HALAMAN (CRISP ELEVATED MODAL) ===== --}}
    <div x-show="showUnsavedModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-unsaved-title" role="dialog" aria-modal="true">
        {{-- Backdrop --}}
        <div x-show="showUnsavedModal" 
            x-transition:enter="ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-[#1F0E38]/55 transition-opacity"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center">
            <div x-show="showUnsavedModal"
                x-transition:enter="ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 sm:translate-y-0 sm:scale-95"
                class="relative transform overflow-hidden rounded-2xl bg-white/95 text-center shadow-[0_30px_70px_rgba(74,35,128,0.2)] transition-all sm:my-8 sm:w-full sm:max-w-md p-7 sm:p-9">
                
                {{-- Centered Top Icon Badge --}}
                <div class="mx-auto w-14 h-14 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-600 flex items-center justify-center mb-5 shadow-xs relative z-10">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>

                {{-- Title & Description --}}
                <h3 class="text-xl font-extrabold text-purple-deep tracking-tight mb-2 relative z-10" id="modal-unsaved-title">
                    Tinggalkan Halaman?
                </h3>
                <p class="text-xs sm:text-sm text-[#6B5B85] leading-relaxed max-w-xs mx-auto mb-7 relative z-10">
                    Data formulir yang telah Anda isi belum disimpan. Jika Anda keluar sekarang, draf pengisian akan hilang.
                </p>

                {{-- Symmetrical Action Buttons (Grid 2 Equal Columns) --}}
                <div class="grid grid-cols-2 gap-3.5 pt-1 relative z-10">
                    <button 
                        type="button" 
                        @click="showUnsavedModal = false"
                        class="w-full py-3 rounded-lg text-xs sm:text-sm font-semibold text-purple-deep bg-white hover:bg-purple-50 border border-[#D9C2F0] shadow-xs transition-all duration-200 cursor-pointer flex items-center justify-center"
                    >
                        Batal
                    </button>
                    
                    <button 
                        type="button"
                        @click="proceedUnsaved()" 
                        class="w-full py-3 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs sm:text-sm font-semibold transition-all duration-200 shadow-xs cursor-pointer flex items-center justify-center relative overflow-hidden"
                    >
                        <span class="relative z-10">Ya, Tinggalkan</span>
                    </button>
                </div>

            </div>
        </div>
    </div>

    {{-- ===== MODAL BUAT BOOKING (GLOBAL) ===== --}}
    <x-booking-modal />

    {{-- ===== MODAL UPLOAD HASIL PSIKOTES (GLOBAL) ===== --}}
    


    @stack('scripts')

    {{-- Prevent bfcache from displaying stale authenticated state --}}
    <script>
        window.addEventListener('pageshow', function (event) {
            if (event.persisted || (window.performance && window.performance.getEntriesByType && window.performance.getEntriesByType("navigation")[0]?.type === "back_forward")) {
                window.location.reload();
            }
        });
    </script>

    {{-- Intercept browser Back button on Dashboard and offer Logout confirmation --}}
    @if(request()->routeIs('dashboard'))
    <script>
        (function () {
            if (window.history && window.history.pushState) {
                let isHashNav = false;
                window.addEventListener('hashchange', function () {
                    isHashNav = true;
                    setTimeout(function () { isHashNav = false; }, 50);
                });

                history.pushState({ dashboardGuard: true }, '', window.location.href);

                window.addEventListener('popstate', function (e) {
                    if (isHashNav || (window.checkFormDirty && window.checkFormDirty())) {
                        return;
                    }

                    try {
                        history.pushState({ dashboardGuard: true }, '', window.location.href);
                    } catch (err) {}

                    window.dispatchEvent(new CustomEvent('open-logout-modal'));
                });
            }
        })();
    </script>
    @endif

    {{-- Auto-refresh otomatis saat ada formulir publik baru masuk (Dashboard, Daftar Klien, & Log Formulir Masuk) --}}
    @if(request()->routeIs('dashboard', 'clients.index', 'incoming-forms.index'))
    @php
        $initialFormSig = \App\Http\Controllers\ClientFormManagementController::computeLatestSignature(auth()->user());
    @endphp
    <script>
        (function () {
            const endpoint = @js(route('client-forms.latest-signature', [], false));
            const baselineSignature = @js($initialFormSig['signature']);
            const baselineLatestId = Number(@js($initialFormSig['latest_id']));
            let pendingReload = false;
            let pollingInFlight = false;
            let reloading = false;

            function isUserBusy() {
                const dialogs = document.querySelectorAll('[role="dialog"]');
                for (const d of dialogs) {
                    const style = window.getComputedStyle(d);
                    if (style.display !== 'none' && style.visibility !== 'hidden' && d.getBoundingClientRect().height > 0) {
                        return true;
                    }
                }
                const active = document.activeElement;
                if (active && ['INPUT', 'TEXTAREA'].includes(active.tagName) && (active.value || '').trim() !== '') {
                    return true;
                }
                return false;
            }

            function triggerReload() {
                if (reloading) return;
                reloading = true;
                window.location.reload();
            }

            async function checkIncomingForms() {
                if (window.isSubmittingForm || reloading || pollingInFlight || document.visibilityState !== 'visible') {
                    return;
                }
                pollingInFlight = true;
                try {
                    const res = await fetch(endpoint + '?_t=' + Date.now(), {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store'
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const currentSig = String(data?.signature ?? '');
                    const currentLatestId = Number(data?.latest_id ?? 0);

                    const hasUpdate = (currentSig !== '' && currentSig !== baselineSignature) || currentLatestId > baselineLatestId;

                    if (hasUpdate) {
                        if (!isUserBusy()) {
                            triggerReload();
                        } else {
                            pendingReload = true;
                        }
                    } else if (pendingReload && !isUserBusy()) {
                        triggerReload();
                    }
                } catch (e) {
                    // Abaikan gangguan jaringan sementara
                } finally {
                    pollingInFlight = false;
                }
            }

            setInterval(checkIncomingForms, 3000);
            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'visible') {
                    checkIncomingForms();
                }
            });
            window.addEventListener('focus', checkIncomingForms);
            document.addEventListener('focusout', function () {
                if (pendingReload && !isUserBusy()) {
                    triggerReload();
                }
            });
        })();
    </script>
    @endif
</body>
</html>
