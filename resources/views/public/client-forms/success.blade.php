@php
    $isEnglish = ($clientForm->form_type ?? '') === 'biography_en';
    $isFailed = !empty($isFailed) || (bool) session('submission_failed', false);
    $returnRouteName = match($clientForm->form_type ?? 'anak') {
        'dewasa' => 'public.client-form.dewasa',
        'pra_nikah' => 'public.client-form.pra-nikah',
        'pernikahan' => 'public.client-form.pernikahan',
        'biography_en' => 'public.client-form.biography-en',
        'non_industri' => 'public.client-form.non-industri',
        'industri' => 'public.client-form.industri',
        default => 'public.client-form.anak',
    };
@endphp
<!DOCTYPE html>
<html lang="{{ $isEnglish ? 'en' : 'id' }}" class="h-full bg-[#FAF9FD]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isEnglish ? 'Submission Successful' : 'Terima Kasih Telah Mengisi' }} — UC PSC</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-ucpsc.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS / Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-full flex flex-col justify-center items-center p-4 sm:p-6 text-slate-800 antialiased selection:bg-purple-deep selection:text-white relative"
      x-data="{
          showNewFormModal: false,
          closeAttempted: false,
          init() {
              try {
                  [
                      'ucpsc_draft_anak',
                      'ucpsc_draft_dewasa',
                      'ucpsc_draft_pra_nikah',
                      'ucpsc_draft_pernikahan',
                      'ucpsc_draft_biography_en_v2',
                      'ucpsc_draft_non_industri_v2',
                      'ucpsc_draft_industri_gform_v2',
                      'ucpsc_draft_bio_en',
                      'ucpsc_draft_non_industri'
                  ].forEach(k => localStorage.removeItem(k));
              } catch(e) {}

              // Hindari bfcache browser menampilkan data visitor sebelumnya saat tombol Back ditekan
              window.addEventListener('pageshow', (event) => {
                  if (event.persisted) {
                      window.location.reload();
                  }
              });

              // Kunci tombol Back browser agar halaman sukses tidak menghilang sampai klien klik Isi Baru atau Tutup
              if (window.history && window.history.pushState) {
                  try {
                      history.pushState({ ucpscSuccess: true }, '', window.location.href);
                      window.addEventListener('popstate', () => {
                          history.pushState({ ucpscSuccess: true }, '', window.location.href);
                      });
                  } catch (e) {}
              }
          },
          startNewForm() {
              window.location.replace(@js(route($returnRouteName, ['baru' => 1])));
          },
          async closeBrowser() {
              try {
                  await fetch('{{ route('public.client-form.clear-completed') }}', {
                      method: 'POST',
                      headers: {
                          'Content-Type': 'application/json',
                          'Accept': 'application/json',
                          'X-CSRF-TOKEN': '{{ csrf_token() }}'
                      },
                      body: JSON.stringify({ form_type: @js($clientForm->form_type ?? '') }),
                      keepalive: true
                  });
              } catch (e) {}
              try {
                  window.open('', '_self');
                  window.close();
              } catch (e) {}
              // Ganti riwayat halaman ke formulir baru kosong agar tidak bisa kembali melihat data visitor sebelumnya
              window.location.replace(@js(route($returnRouteName, ['baru' => 1])));
          }
      }">

    {{-- Ambient UC PSC Brand Background Atmosphere --}}
    <div class="fixed inset-0 pointer-events-none -z-10 overflow-hidden">
        <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[800px] h-[400px] bg-gradient-to-b from-[#F3EAFB] via-[#FAF9FD]/80 to-transparent rounded-full blur-3xl opacity-90"></div>
        <div class="absolute top-48 -right-20 w-80 h-80 bg-purple-200/20 rounded-full blur-3xl"></div>
        <div class="absolute bottom-10 -left-20 w-72 h-72 bg-purple-100/30 rounded-full blur-3xl"></div>
    </div>

    <div class="w-full max-w-lg bg-white rounded-2xl p-6 sm:p-9 border border-[#EDE1FA] shadow-[0_24px_60px_rgba(74,35,128,0.12)] text-center relative overflow-hidden">
        <div class="relative z-10">
            {{-- Logo UC PSC --}}
            <div class="mb-4 flex justify-center">
                <img src="{{ asset('images/logo-ucpsc.png') }}" alt="Logo Resmi UC PSC" class="h-14 w-auto object-contain">
            </div>

            {{-- Status Icon: Centang Hijau saat Berhasil, Silang Merah saat Gagal --}}
            @if($isFailed)
            <div class="w-16 h-16 bg-red-50 text-red-600 rounded-2xl mx-auto flex items-center justify-center mb-5 border border-red-200">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="15" y1="9" x2="9" y2="15"/>
                    <line x1="9" y1="9" x2="15" y2="15"/>
                </svg>
            </div>
            @else
            <div class="w-16 h-16 bg-emerald-50 text-emerald-600 rounded-2xl mx-auto flex items-center justify-center mb-5 border border-emerald-200">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </div>
            @endif

            <h1 class="text-2xl sm:text-3xl font-bold text-[#260E45] tracking-tight mb-2">
                {{ $isEnglish ? 'Thank You for Submitting!' : 'Terima Kasih Telah Mengisi!' }}
            </h1>
            <p class="text-slate-600 text-sm leading-relaxed mb-6">
                @if($isEnglish)
                    Your registration form under the name <span class="font-medium text-black">{{ $clientForm->client_name }}</span> has been successfully received by UC PSC.
                @else
                    Formulir pendaftaran atas nama <span class="font-medium text-black">{{ $clientForm->client_name }}</span> telah berhasil kami terima dan tersimpan di sistem UC PSC.
                @endif
            </p>

            {{-- Ringkasan Pendaftaran (Neutral Slate-50 Card) --}}
            <div class="bg-slate-50 border border-slate-100 rounded-xl p-4 sm:p-5 mb-5 text-left">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-medium text-slate-500">{{ $isEnglish ? 'Ticket Number' : 'Nomor Tiket' }}</span>
                        <span class="text-sm font-medium text-black font-mono">{{ $clientForm->ticket_number }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-medium text-slate-500">{{ $isEnglish ? 'Applicant Name' : 'Nama Pendaftar' }}</span>
                        <span class="text-sm font-medium text-black text-right">{{ $clientForm->client_name }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-medium text-slate-500">{{ $isEnglish ? 'Form Type' : 'Jenis Formulir' }}</span>
                        <span class="text-sm font-medium text-black text-right">{{ $clientForm->form_type_label }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-medium text-slate-500">{{ $isEnglish ? 'Phone Number' : 'No. Telepon' }}</span>
                        <span class="text-sm font-medium text-black font-mono">{{ $clientForm->client_phone }}</span>
                    </div>
                    @if(!empty($clientForm->answers['email']))
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-medium text-slate-500">Email</span>
                        <span class="text-sm font-medium text-black text-right break-all">{{ $clientForm->answers['email'] }}</span>
                    </div>
                    @endif
                    @if(!empty($clientForm->service_preference))
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-medium text-slate-500">{{ $isEnglish ? 'Service Preference' : 'Preferensi Layanan' }}</span>
                        <span class="text-sm font-medium text-black capitalize text-right">{{ $clientForm->service_preference }}</span>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Informasi Peninjauan --}}
            <div class="bg-slate-50 border border-slate-100 rounded-xl p-4 mb-6 text-center text-xs leading-relaxed text-slate-600">
                @if($isEnglish)
                    <p>Your data is being reviewed by UC PSC staff to schedule your session.</p>
                @else
                    <p>Data Anda sedang ditinjau oleh staf operasional UC PSC untuk proses penjadwalan layanan.</p>
                @endif
            </div>

            {{-- Pemberitahuan Fallback Bila Browser Memblokir Auto-Close --}}
            <div x-show="closeAttempted" x-cloak
                 class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 mb-5 text-xs text-slate-700 leading-relaxed">
                @if($isEnglish)
                    Your submission is safely saved. Because your browser blocks automatic tab closing, you may safely close this browser tab manually now.
                @else
                    Data Anda sudah tersimpan aman. Karena browser membatasi penutupan tab secara otomatis, Anda dapat langsung menutup tab browser ini secara manual sekarang.
                @endif
            </div>

            {{-- Action Buttons: Isi Formulir Baru & Tutup --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <button type="button"
                        @click="showNewFormModal = true"
                        class="w-full py-3 px-4 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-sm shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14"/><path d="M5 12h14"/>
                    </svg>
                    <span>{{ $isEnglish ? 'Submit Another Form' : 'Klik di Sini untuk Isi Baru' }}</span>
                </button>
                <button type="button"
                        @click="closeBrowser()"
                        class="w-full py-3 px-4 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold text-sm border border-[#D9C2F0] shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    <span>{{ $isEnglish ? 'Close Browser' : 'Tutup' }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Isi Formulir Baru (Strict AGENTS.md: tanpa backdrop close & tanpa border putih) --}}
    <div x-show="showNewFormModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         role="dialog" aria-modal="true"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div class="w-full max-w-sm bg-white rounded-2xl p-6 sm:p-7 shadow-[0_30px_70px_rgba(74,35,128,0.2)] text-center relative"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">

            <button type="button" @click="showNewFormModal = false"
                    class="absolute top-4 right-4 text-slate-400 hover:text-purple-deep p-1.5 rounded-lg hover:bg-purple-50 transition cursor-pointer"
                    aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>

            <h3 class="text-lg font-bold text-[#260E45] mb-2 mt-1">
                {{ $isEnglish ? 'Fill Out a New Form?' : 'Isi Formulir Baru?' }}
            </h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-6">
                {{ $isEnglish
                    ? 'You will be redirected to a blank registration form for a new submission.'
                    : 'Anda akan diarahkan ke formulir kosong untuk melakukan pengisian pendaftaran baru.' }}
            </p>

            <div class="flex items-center gap-3">
                <button type="button"
                        @click="showNewFormModal = false"
                        class="flex-1 py-2.5 px-4 rounded-lg bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] text-xs sm:text-sm shadow-xs transition cursor-pointer">
                    {{ $isEnglish ? 'Cancel' : 'Batal' }}
                </button>
                <a href="{{ route($returnRouteName, ['baru' => 1]) }}"
                   @click.prevent="startNewForm()"
                   class="flex-1 py-2.5 px-4 rounded-lg bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold text-xs sm:text-sm transition shadow-xs inline-flex items-center justify-center">
                    {{ $isEnglish ? 'Yes, Fill New' : 'Ya, Isi Baru' }}
                </a>
            </div>
        </div>
    </div>

</body>
</html>
