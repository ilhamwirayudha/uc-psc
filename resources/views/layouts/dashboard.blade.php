<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'UC PSC Management System')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-ucpsc.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F3EBF9] min-h-screen relative overflow-x-hidden selection:bg-purple-light selection:text-white" 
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

    <div class="flex min-h-screen relative overflow-x-hidden z-10 @hasSection('lock_viewport') lg:h-[calc(100vh/0.85)] lg:overflow-hidden @endif">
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
            {{-- Borderless Editorial Header (Desktop Transparent on Aurora Canvas, Sticky Glass on Mobile) --}}
            <header class="z-30 flex items-center justify-between gap-4 px-6 max-lg:sticky max-lg:top-0 max-lg:h-16 max-lg:glass-topbar lg:pt-5 lg:pb-1">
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
                history.pushState({ dashboardGuard: true }, '', window.location.href);

                window.addEventListener('popstate', function (e) {
                    if (window.checkFormDirty && window.checkFormDirty()) {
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

    {{-- Auto-refresh otomatis saat ada formulir publik baru masuk (KHUSUS Dashboard & Daftar Klien index) --}}
    @if(request()->routeIs('dashboard', 'clients.index'))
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
                if (reloading || pollingInFlight || document.visibilityState !== 'visible') {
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
