# UC PSC Management System - Agent Guidelines & Project Rules

## Aturan Khusus UI/UX & Interaksi

### 1. Modal & Pop-up Handling (Strict Rule)
- **TIDAK BOLEH** menutup modal saat kursor/pengguna mengeklik area luar popup (backdrop, overlay, atau outside click).
- Setiap pembuatan maupun modifikasi modal/popup di website ini:
  - **Dilarang** memasang handler penutup pada backdrop/overlay (misal: `@click="modal = false"` pada backdrop).
  - **Dilarang** memasang `@click.away` atau `@click.outside` pada dialog box/container modal.
  - **Dilarang** memasang `@click.self="close()"` pada dialog wrapper.
  - Modal **HANYA BISA** ditutup melalui aksi eksplisit pengguna:
    1. Tombol silang / Close `X` di bagian header modal.
    2. Tombol `Batal` / `Tutup` di bagian footer modal.
    3. Setelah proses submit form berhasil selesai.
- **Tanpa Outline / Border Putih pada Card Modal Peringatan & Pop-up (Strict Rule)**:
  - Seluruh modal peringatan, konfirmasi (*unsaved changes*, hapus data, keluar akun), maupun dialog pop-up **DILARANG KERAS** memiliki outline/border putih yang mengelilingi card (`border-white`, `border-white/80`, `border-white/90`, `inset_0_1px_2px_rgba(255,255,255,...)`, maupun garis specular putih di tepi atas).
  - Gunakan efek elevasi bayangan saja (seperti `shadow-[0_30px_70px_rgba(74,35,128,0.2)]`) tanpa garis border putih pada kontainer luar modal, berlaku untuk seluruh komponen saat ini maupun pembuatan fitur kedepannya (*current and future creation*).
- **Standar Target Tab Navigasi Modal vs Halaman Utama (Strict Rule)**:
  - Seluruh tombol/tautan navigasi (`<a>`) di **dalam modal** (`Jadwalkan Booking`, `Lihat Booking`, `Profil Klien`, `Edit Profil Klien`, `Hubungi Klien`, `Buka Detail Lengkap`, `Buka Profil Lengkap`, `Buka Form Psikotes Batch`, dll.) **WAJIB** dibuka di **tab baru** (`target="_blank" rel="noopener noreferrer"`) agar konteks halaman dan modal asal tetap terjaga (berlaku untuk *current and future creation*). Tombol aksi non-navigasi (`Download PDF`, `Simpan`, `Batal`, `Hapus`, `Tutup`) tetap berjalan di halaman/modal yang sama.
  - Seluruh tautan navigasi internal portal di **luar modal (halaman utama)** dibuka di **tab yang sama**, kecuali pengecualian wajar: tautan eksternal (`wa.me` / WhatsApp), tautan intip data di tengah form input (`Lihat Formulir` & `Buka Profil Klien` pada form `Booking Psikotes`), serta preview PDF / link formulir publik.
- Rujukan aturan lengkap tersedia pada [modal-behavior.md](file:///.agents/rules/modal-behavior.md).

### 2. Card Styling & Presentasi Data Isian (Strict Rule)
- **Tanpa Urutan Nomor pada Head Card**: Dilarang menggunakan prefix angka (seperti `1. `, `2. `) pada judul head card di seluruh card presentasi data saat ini dan kedepannya.
- **Warna Card Input Data Wajib Abu-abu**: Dilarang menggunakan warna card selain abu-abu netral (`bg-slate-50 border border-slate-100`) untuk semua kotak input data. Tidak boleh ada card hijau, merah/rose, amber, atau ungu.
- **Dilarang Font Bold pada Field Data & Label (Strict Rule)**: Dilarang keras menggunakan bobot font tebal (`font-bold`, `font-extrabold`, `font-semibold`) untuk seluruh nilai field data isian, estimasi biaya/tarif, maupun label input formulir. Seluruh teks nilai isian data wajib konsisten menggunakan `text-black text-sm font-medium`. Seluruh label field wajib menggunakan `text-xs font-medium text-slate-500`.
- **Warna Teks Field Terisi Wajib Hitam**: Seluruh data yang sudah terisi wajib menggunakan `text-black` (bukan ungu, hijau, atau warna lainnya).
- **Format Skoring Kuesioner**: Hanya tampilkan angka skornya saja tanpa teks kriteria dalam kurung (misal: cukup `2`, bukan `2 (Kadang-kadang)`).
- **Pemisahan Field seperti IPK**: Letakkan dalam subcard input data tersendiri di body card, bukan digabung dengan head card.
- **Warna Scrollbar Wajib Abu-abu Netral (Strict Design Rule)**: Dilarang menggunakan warna scrollbar selain abu-abu netral (`#CBD5E1` / `#94A3B8` hover, atau kelas `custom-scrollbar`). Tidak boleh ada scrollbar berwarna ungu, lavender, oranye, atau warna aksen lainnya di seluruh website ini saat ini maupun untuk pembuatan fitur kedepannya (*current and future creation*).
- **Standar Skala Border Radius Card & Komponen (*Modern Crisp* — Strict Rule)**:
  - Seluruh card dan komponen wajib menggunakan skala lengkungan terstruktur berikut (dilarang menggunakan `rounded-3xl` pada card/modal):
    - **Card Utama, Hero Banner, Modal, & Sidebar**: `rounded-2xl` (`16px`)
    - **Subcard, Dropdown, & Popover**: `rounded-xl` (`12px`)
    - **Kotak Field Data, Input Formulir, & Tombol**: `rounded-lg` (`8px`)
- **Standar Ukuran Toolbar Pencarian, Filter, & Tombol Aksi Global (Strict Rule)**:
  - Seluruh toolbar di semua halaman daftar/index **WAJIB** menggunakan ukuran dan gaya seragam (dilarang mencampur `text-xs` / `py-2` atau lebar kotak search yang berbeda-beda):
    - **Tinggi seragam:** `h-[42px]` untuk seluruh search input, `<select>` filter, `<input type="date|month">`, tombol sekunder (`Reset`, `Rekap Bulanan`, `Export`), dan tombol CTA utama.
    - **Kotak Pencarian:** `w-full sm:w-96` dengan input `w-full h-[42px] pl-10 pr-9 glass-input rounded-lg text-sm font-medium text-black placeholder:text-slate-400 text-ellipsis focus:outline-none focus:ring-2 focus:ring-purple-deep` dan placeholder ringkas maksimal 48 karakter agar tidak pernah terpotong.
    - **Dropdown Filter (`<select>`) & Date Filter:** `h-[42px] px-3.5 glass-input rounded-lg text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-purple-deep cursor-pointer`.
    - **Tombol Aksi Toolbar:** `h-[42px] px-4 rounded-lg text-sm font-semibold` (jarak antar item filter `gap-2.5`, antar sisi kiri-kanan `gap-3`).
- **Desain Field Isian Data: Mode View (Read-Only) vs Mode Edit (Editable) (Strict Rule)**:
  - **Judul/Label di Luar & di Atas**: Label field wajib diletakkan di luar dan di atas box (`text-xs font-medium text-slate-500 mb-1 block`). **Dilarang keras** meletakkan label di dalam kotak abu-abu pada mode view.
  - **Mode View (Read-Only)**: Kotak field menggunakan background abu-abu netral (`px-3.5 py-2.5 bg-slate-50 rounded-lg border border-slate-100 min-h-[42px] flex items-center`) dengan teks `text-sm font-medium text-black`.
  - **Mode Edit (Editable)**: Kotak field yang dapat diedit **wajib berubah warna menjadi putih** (`bg-white`) dengan border outline abu-abu netral (`w-full px-3.5 py-2.5 rounded-lg border border-[#D9C2F0] focus:ring-2 focus:ring-purple-deep text-sm font-medium text-black min-h-[42px] shadow-xs`).
  - **Pemisahan Kolom Tempat & Tanggal Lahir (Zero-Layout-Shift)**: Wajib dipisah menjadi sub-kolom mandiri (`grid grid-cols-2 gap-2`) pada mode view dan edit agar simetris tanpa pergeseran layout.
  - **Standar Desain Dropdown (`<select>`) Global (Strict Rule)**: Seluruh elemen `<select>` (kecuali `[multiple]`/`[size]`) dikunci secara global di `resources/css/app.css` dengan `appearance: none`, `text-indent: 0`, chevron SVG kustom di `background-position: right 0.875rem center`, dan `padding-right: 2.5rem !important` agar teks sejajar rata kiri dengan `<input>` dan ikon chevron simetris tidak mepet batas kanan. **Dilarang keras** memasang `appearance-auto`, `bg-none`, ikon chevron SVG ganda, atau shorthand `background:` (wajib `background-color:`) pada kelas input/dropdown. Terkunci otomatis di `ColorConsistencyGuardTest::test_global_select_dropdown_styling_is_locked_and_consistent`.
  - Tinggi, padding, dan struktur grid mode view dan edit wajib selaras agar tata letak tidak bergeser saat berganti mode. Aturan ini mengikat untuk seluruh implementasi saat ini dan masa depan (*current and future creation*).
- Rujukan aturan lengkap tersedia pada [card-styling-guidelines.md](file:///.agents/rules/card-styling-guidelines.md).

### 3. Sinkronisasi Google Form Asli & Standar Pembuatan Dummy Data (Strict Rule)
- **Wajib Mengacu pada Google Form Asli**: Untuk sekarang dan seluruh kebutuhan kedepannya (**current and future events**), setiap kali diminta membuat input data dummy, isian data **WAJIB** disesuaikan secara presisi 1-to-1 dengan Google Form resmi:
  1. **Biography Form**: `biography_en` (123 pertanyaan)
  2. **Formulir Riwayat Hidup - Industri**: `industri` (190 pertanyaan)
  3. **Formulir Riwayat Hidup - Non-Industri**: `non_industri` (122 pertanyaan)
  4. **Formulir Riwayat Hidup Konseling - Anak**: `anak` (58 pertanyaan)
  5. **Formulir Riwayat Hidup Konseling - Dewasa**: `dewasa` (36 pertanyaan)
  6. **Formulir Riwayat Hidup Konseling - Pra Nikah**: `pra_nikah` (49 pertanyaan)
  7. **Formulir Riwayat Hidup Konseling - Pernikahan**: `pernikahan` (63 pertanyaan)
- **Kelengkapan Isian Dummy**: Dilarang membuat data dummy yang hanya mengisi sebagian kecil field jika form aslinya memiliki field-field detail (seperti keluarga, susunan saudara, riwayat pendidikan lengkap, pekerjaan, kondisi psikologis, relasi, dll.).
- **Kesesuaian Opsi Jawaban**: Opsi radio/select/skala wajib mengikuti pilihan opsi yang ada pada Google Form aslinya.
- Rujukan pemetaan dan katalog pertanyaan lengkap tersedia pada [form-specifications-and-dummy-data.md](file:///.agents/rules/form-specifications-and-dummy-data.md).

### 4. Efisiensi Kerja & Eksekusi Cepat (Strict Workflow Rule)
- **Targeted Action First**: Untuk instruksi perubahan UI/fitur spesifik, langsung tuju file komponen/view terkait tanpa melakukan audit Git global atau reflog yang tidak diminta.
- **Handling Windows CRLF & Blade Syntax**: Hati-hati terhadap karakter baris baru di Windows dan sintaks Blade `{{ }}` di PowerShell agar tidak memicu error parsing.
- **Larangan Full-Suite Test Tanpa Izin**: Jangan menjalankan `php artisan test` skala penuh di tengah perubahan UI kecil yang bisa menyebabkan delay/background timeout.
- Rujukan aturan lengkap tersedia pada [workflow-performance.md](file:///.agents/rules/workflow-performance.md).

### 5. Penyajian Data Tabel & Siklus Pengurutan 3-Mode (Strict Rule)
- **Dilarang Font Bold pada Teks di Dalam Tabel (Strict Rule)**: Dilarang keras menggunakan bobot font tebal (`font-bold`, `font-semibold`, `font-extrabold`, tag `<b>`, tag `<strong>`) untuk seluruh teks data yang berada di dalam baris/sel tabel (`<td>`). Seluruh teks isian tabel wajib konsisten menggunakan bobot netral `font-medium` (atau `font-normal`).
- **Data Tabel Wajib Pure Teks Tanpa Styling, Ikon, Emoji, Maupun Avatar (Strict Rule)**: Seluruh data isian di dalam kolom tabel (`<td>`) di website ini **WAJIB murni teks biasa (pure text)** tanpa styling visual, ikon SVG, emoji, maupun foto profil/avatar bulat (avatar/foto profil hanya ditampilkan pada halaman Detail atau modal profil).
- **Dilarang Keras**: Menggunakan badge, pill, chip, avatar/foto profil, ikon SVG, emoji, background warna (`bg-purple-50`, `bg-slate-100`, dll.), border box, atau rounded container pada nilai data di dalam sel tabel (`<td>`). Terkunci otomatis di `ColorConsistencyGuardTest::test_directory_table_data_cells_are_strict_pure_text`.
- **Format Standar**: Nilai data disajikan langsung sebagai teks netral (`text-black text-xs font-medium whitespace-nowrap`).
- **Wajib Siklus 3-Mode Sorting (Dilarang Toggle Biner 2-Arah)**:
  - **State Awal (Default)**: Saat halaman pertama kali dimuat, indikator sort wajib **non-aktif / netral (`sortCol = null`)** dengan ikon netral (`↕`, `text-white/70` pada header tabel ungu). Dilarang langsung aktif dengan panah satu arah.
  - **Siklus Klik**: Klik 1 = Arah 1 (aktif `bg-white/20 text-white font-bold`), Klik 2 = Arah 2 (berbalik arah), Klik 3 = **Kembali Netral / Reset (`sortCol = null`)**.
- **Warna Header Kolom Tabel Wajib Seragam (`bg-purple-deep/95 text-white`)**: Seluruh `<thead>` tabel di website ini wajib menggunakan `tr` dengan `bg-purple-deep/95 text-white` (persis seperti tabel Daftar Klien); bila `sticky`, wajib tambahkan `bg-white` pada `<thead>` agar tidak tembus saat di-scroll.
- **Efek Hover Baris Tabel Clickable**: Baris tabel yang dapat diklik (*clickable row*) **wajib menggelap saat kursor hover melewatinya** (`table-row-clickable hover:bg-slate-100 active:bg-slate-200 transition-colors duration-150 cursor-pointer`) untuk memberi indikasi interaktif seperti tombol.
- Rujukan aturan lengkap tersedia pada [table-data-styling.md](file:///.agents/rules/table-data-styling.md).

### 6. Standar Format & Perataan Tanggal & Waktu (Strict Rule)
- **Kolom Tabel:** Seluruh penulisan tanggal dan waktu di dalam kolom tabel wajib menggunakan format numerik ringkas `29/10/2026 12:10` (format `d/m/Y H:i` tanpa detik dan tanpa `WIB`), serta **wajib rata tengah (`text-center`)** baik pada header (`<th>`) maupun sel isian (`<td>`) untuk seluruh kolom tanggal, jam mulai, jam selesai, waktu masuk, dan deadline agar sejajar rapi di tengah kolom.
- **Desain Card & Field:** Seluruh penulisan tanggal dan waktu di dalam card, subcard, modal, atau field data wajib menggunakan format Bahasa Indonesia baku tanpa imbuhan WIB: `29 Oktober 2026, 12:10` (format `D MMMM Y, HH:mm`).
- Rujukan aturan lengkap tersedia pada [datetime-formatting.md](file:///.agents/rules/datetime-formatting.md).

### 7. Standarisasi Desain Tombol (Strict Rule)
- **Pilar 1: Simpan / Submit Form (Ungu Deep)**: Seluruh tombol submit form, simpan perubahan, atau simpan draf **WAJIB** menggunakan `bg-purple-deep hover:bg-purple-deep/90 text-white font-semibold shadow-xs` lengkap dengan ikon SVG disket/save. **Dilarang keras** menggunakan warna hijau emerald, biru, atau oranye untuk tombol simpan.
- **Pilar 2: Tambah Data Baru (Oranye Brand UC)**: Tombol pemicu tambah data baru di header/action bar wajib menggunakan `bg-orange hover:bg-orange/90 text-white font-semibold shadow-xs` dengan ikon plus SVG.
- **Pilar 3: Batal / Cancel (Background Putih & Teks Ungu)**: Seluruh tombol pembatalan berlabel teks `Batal` atau `Cancel` **WAJIB** menggunakan **background putih dan teks ungu** (`bg-white hover:bg-purple-50 text-purple-deep font-semibold border border-[#D9C2F0] shadow-xs`).
- **Pilar 4: Delete / Hapus (Background Merah Solid & Teks Putih)**: Seluruh tombol penghapusan destruktif atau hapus permanen berlabel `Hapus`, `Delete`, atau konfirmasi hapus **WAJIB** menggunakan **background merah dan teks putih** (`bg-red-500 hover:bg-red-600 text-white font-semibold shadow-xs`) lengkap dengan ikon tempat sampah / trash SVG.
- **Pilar 5: Secondary / Navigasi (Putih Border Ungu)**: Tombol kembali atau filter pasif menggunakan `bg-white border border-[#D9C2F0] text-black hover:text-purple-deep`.
- Rujukan aturan lengkap tersedia pada [button-design-system.md](file:///.agents/rules/button-design-system.md) dan [cancel-button-styling.md](file:///.agents/rules/cancel-button-styling.md).

### 8. Propagasi Perubahan Desain Global & Pembuatan Komponen Masa Depan (Strict Rule)
- **Propagasi Menyeluruh (Global Propagation)**: Setiap kali ada permintaan perubahan atau penyempurnaan desain pada suatu komponen/elemen UI (seperti field isian, card, tombol, modal, tabel, label, atau icon), perubahan tersebut **WAJIB langsung diterapkan ke seluruh komponen serupa** di seluruh halaman dan view proyek tanpa terkecuali.
- **Standar Desain Komponen Baru (Future Creation)**: Setiap pembuatan view, modal, card, atau elemen UI baru di masa mendatang **WAJIB secara otomatis mengadopsi prinsip dan pola desain terbaru** yang telah disepakati dan dibakukan. Dilarang menggunakan pola desain lama yang sudah digantikan.

### 9. Proteksi Perubahan Belum Disimpan / Unsaved Changes Guard & Integritas DOM (Strict Rule)
- **Dilarang Menutup Langsung Jika Ada Perubahan Karakter**:
  - Setiap kali ada data yang ditambah, dikurangi, atau diubah (meskipun hanya 1 karakter), penutupan form melalui tombol Close `X`, tombol `Batal`, maupun perpindahan tab/navigasi **DILARANG KERAS langsung menutup**.
  - Sistem **WAJIB memunculkan modal konfirmasi Unsaved Changes** untuk mencegah pengguna kehilangan data isian secara tidak sengaja.
  - Form hanya boleh ditutup jika pengguna secara eksplisit menekan opsi konfirmasi "Ya, Tinggalkan".
- **Pelacakan Dirty State Otomatis**:
  - Seluruh form mode edit dan modal edit diwajibkan memiliki mekanisme `isFormDirty()` dengan pemantauan (*watcher*) state secara real-time.
- **Integritas Pohon DOM & Scope Alpine.js (Strict Structural Rule)**:
  - Pada berkas Blade monolitik/besar (>500 baris) yang menggunakan root container Alpine (`x-data="clientProfileDetail()"` atau sejenisnya), **dilarang keras** meninggalkan tag penutup `</div>` berlebih di tengah file. Tag ekstra akan menutup container Alpine secara prematur, menyebabkan modal konfirmasi terlempar keluar dari scope dan membuat tombol `X` serta `Batal` mati total.
  - Seluruh modal wajib berada di dalam scope root Alpine (atau dibungkus `<template x-teleport="body">` di dalam scope root) dan container root Alpine **wajib ditutup tepat di akhir file sebelum `@endsection`** dengan keseimbangan tag div `0 unclosed / 0 extra`.
  - Kontrak metode navigasi inti seperti `handleTabClick(targetTab)` dan `handleCancelEdit()` **dilarang dihapus atau di-bypass**.
- **Standar untuk Pengembangan Selanjutnya (*Future Changes & Creation*)**:
  - Seluruh penambahan form, mode edit, modal pengeditan, atau komponen pengisian data baru di masa depan **WAJIB secara otomatis mengimplementasikan handling proteksi unsaved changes ini tanpa perlu diminta ulang atau ditest manual**.
- Rujukan aturan lengkap dan catatan post-mortem tersedia pada [unsaved-changes-guard.md](file:///.agents/rules/unsaved-changes-guard.md).

### 10. Arsip Formulir Permanen (Immutable Snapshot) & Standar Modal Formulir (Dossier) (Strict Rule)
- **Arsip Formulir Bersifat Permanen (Immutable / Read-Only)**:
  - Setiap formulir yang dikirim klien melalui halaman formulir publik (`client_forms`) merupakan **snapshot permanen** (memuat Lembar Persetujuan / *Informed Consent* dan cap waktu pengisian) yang terpisah dari data master website.
  - Saat formulir masuk pertama kali, data boleh disalin (**satu arah**) untuk membuat/melengkapi data master klien di tabel `clients`.
  - **Dilarang Keras** menyinkronkan balik perubahan Biodata Klien di website (`clients`) ke tabel `client_forms` (`client_name`, `client_phone`, maupun `answers`), dan **dilarang** menyediakan fitur edit jawaban pada modal arsip formulir (`canEditClientDossier: false`, `PUT /formulir-klien/{clientForm}` mengembalikan `403`).
  - Perubahan/koreksi data klien (termasuk Biodata Pasangan di `clients.partner_biodata`) hanya berlaku pada data master website (`clients`), sementara arsip formulir di **Log Formulir Masuk**, **Hasil Respon Formulir**, dan **Modal Dossier Detail Klien** tetap utuh sesuai isian asli klien saat mengirim formulir.
- **Presisi Modal Formulir 1-to-1 Per Jenis Layanan**:
  - Tampilan modal berkas formulir (`client-profile-detail.blade.php`, `incoming-form-log.blade.php`, dan `client-forms-summary-results.blade.php`) **WAJIB** presisi 1-to-1 sesuai template formulir aslinya (`dewasa`, `pra_nikah`, `pernikahan`, `anak`, `non_industri`, `biography_en`, `industri`) dan bersifat **100% read-only**.
  - **Dilarang Keras** menampilkan section atau field formulir lain yang tidak relevan (seperti pertanyaan psikologis konseling dewasa di modal pra-nikah dengan nilai `-`).
  - **Judul Head Card Modal**: Wajib menggunakan nama jenis formulir/layanan (misal: "Konseling Pra-Nikah"), bukan nama klien.
  - **Waktu Pengisian Form**: Diletakkan di subcard Lembar Persetujuan pada sisi kanan dengan teks hitam pekat (`text-black text-base font-medium`).
- Rujukan aturan lengkap tersedia pada [client-form-sync-and-dossier.md](file:///.agents/rules/client-form-sync-and-dossier.md).

### 11. Standarisasi Konsistensi Warna Global & Guard Otomatis (Strict Rule)
- **Pola Warna Tabel 1-Head vs 2-Head (Strict Hierarchy)**:
  - **Tabel 1-Head (tanpa card title bar di atas tabel, seperti Daftar Klien & Daftar Perusahaan):** susunan **Ungu → Putih** — `<thead> <tr>` wajib `bg-purple-deep/95 text-white` (tambahkan `bg-white` pada `<thead>` jika `sticky`), dan `<tbody>` berwarna `bg-white`.
  - **Tabel 2-Head (memiliki card title bar + `<thead>` kolom tabel, seperti Rekam Jejak, Daftar Karyawan, Panel Dashboard, Layanan Konseling/Psikotes, Kelola Penugasan, dll.):** susunan **Ungu → Abu-abu → Putih** — Card Title Bar wajib **`bg-purple-deep/95 text-white`**, `<thead> <tr>` wajib **`bg-slate-100 text-slate-700 border-b border-slate-200`** (jika `sticky`, `<thead>` memakai `bg-slate-100`), dan `<tbody>` / *empty state* berwarna **`bg-white`**.
  - **Dilarang keras** menggunakan `bg-purple-deep` solid, `bg-slate-50`, `bg-[#F7F5FB]`, atau warna sel `<th>` campur (biru/pink/amber/rose).
- **Header Modal, Kartu Dossier, Tab Bar, & Hero Banner**:
  - Seluruh header modal, kartu dossier, dan tab bar wajib menggunakan `bg-purple-deep/95 text-white` (bukan `bg-purple-deep` solid).
  - Seluruh hero banner halaman detail wajib menggunakan `bg-purple-deep/92 backdrop-blur-lg` (dilarang gradien hex kustom).
  - Seluruh kartu pilihan/kategori wajib memakai aksen brand `purple-deep` (dilarang kartu warna-warni pelangi `amber`/`rose`/`teal`/`indigo`).
- **Larangan Token Hex Ungu Legacy**: Dilarang keras memakai `#4A2380`, `#3D1D69`, `#4E2F8E`, `#6B42B8`, `#5B2C98`, `#7C4DBE`, atau `#260E45` pada kelas warna Tailwind. Gunakan token resmi `purple-deep`.
- **Terkunci Secara Otomatis**: Aturan ini dikunci oleh automated test `tests/Feature/ColorConsistencyGuardTest.php` (`php artisan test --filter=ColorConsistencyGuardTest`) yang wajib lulus pada setiap pengembangan fitur/komponen baru.
- Rujukan aturan lengkap tersedia pada [color-consistency-standards.md](file:///.agents/rules/color-consistency-standards.md).

### 12. Gaya Penulisan Pertanyaan Stakeholder (Kak Ayu / Tim UC PSC)
- Setiap kali diminta membuat daftar pertanyaan untuk **Kak Ayu** (atau staf UC PSC lainnya via WhatsApp), gunakan gaya penulisan yang **singkat, padat, langsung ke inti (*to the point*), santai namun sopan, dan mudah dijawab cepat**:
  - Hindari penjelasan teknis panjang atau jargon developer; sebutkan konteks singkat secukupnya lalu langsung tanyakan pilihan/keputusan konkretnya dalam 1–2 kalimat per poin.
  - Format langsung siap *copy-paste* ke WhatsApp dengan penomoran bernada ramah (`Halo Kak Ayu... 🙏`, judul poin singkat cetak tebal, lalu langsung inti pertanyaan).

### 13. Prinsip Viewport-Locked Layout / Larangan Page-Level Scroll (Dengan Pengecualian Halaman Layanan Detail/Form)
- **Halaman Daftar & Dashboard Utama Tidak Scroll ke Bawah (Desktop):** Seluruh halaman utama daftar/direktori/dashboard di dalam dashboard **WAJIB** dikunci setinggi viewport sesuai batas tinggi sidebar menggunakan `@section('lock_viewport', '1')`.
- **Internal Scroll di Dalam Kontainer Data:** Jika konten tabel, daftar, atau panel melebihi tinggi area yang tersedia, scroll **wajib** terjadi di dalam kontainer card/tabelnya (`flex flex-col lg:flex-1 lg:min-h-0` dengan body `overflow-auto custom-scrollbar flex-1 min-h-0` dan footer/paginasi `shrink-0`), bukan menggeser seluruh halaman keluar dari batas bawah sidebar.
- **Pengecualian yang Diperbolehkan Scroll Penuh:**
  1. **Modal / Pop-up** (misal modal detail berkas formulir, modal edit data, modal tambah booking).
  2. **Halaman Form & Detail Layanan** (seperti `Booking Psikotes`, `Detail Layanan Psikotes`, `Detail Booking Konseling`, `Kalender`), karena memuat alur stepper dan banyak kartu pengelolaan vertikal agar tidak terpotong di layar desktop.
- Rujukan aturan lengkap tersedia pada [viewport-lock-layout.md](file:///.agents/rules/viewport-lock-layout.md).

### 14. Standar KPI Cards Global — Non-Clickable & Hover Tooltip Penjelasan (Dengan Pengecualian Halaman Layanan)
- **Standar Global (View-Only Display):** Secara default, KPI Cards / kartu ringkasan angka metrik di halaman website ini (Dashboard, Log Formulir Masuk, Rekap Bulanan, dan modul non-layanan lainnya) **DILARANG KERAS** bersifat klikabel (`<a>`, `<button>`, `@click`, `onclick`, atau `cursor-pointer`). KPI Cards murni berfungsi sebagai **tampilan informasi** saja (aksi filter dilakukan melalui toolbar).
- **Pengecualian Khusus Halaman Layanan (`Layanan Konseling` & `Layanan Psikotes`):** Pada dua halaman operasional layanan tersebut, seluruh KPI Cards bersifat **klikabel sebagai pintasan *autoscroll*** menuju card tabel tahap yang diwakilinya (`scrollToSection()`).
- **Wajib Hover Tooltip Penjelasan:** Setiap KPI Card **WAJIB** dibungkus kontainer `relative group` dengan kartu `select-none` dan memiliki popover tooltip hover (`role="tooltip"`, `pointer-events-none opacity-0 invisible group-hover:opacity-100 group-hover:visible`, latar `bg-slate-900 text-white rounded-xl px-4 py-3 shadow-lg z-40`) yang menjelaskan secara singkat dan jelas arti informasi/metrik yang diwakilkan oleh KPI Card tersebut.
- **Posisi Tooltip Aman Anti-Terpotong:** Kartu paling kiri menggunakan `left-0` (panah `left-6`), kartu tengah menggunakan `left-1/2 -translate-x-1/2`, dan kartu paling kanan menggunakan `right-0` (panah `right-6`).

### 15. Kamus Istilah Antarmuka Website — 1 Kata = 1 Makna Spesifik (Strict Rule)
Berlaku khusus pada **tampilan antarmuka website dashboard** (bukan label pertanyaan Google Form/biodata klien) untuk seluruh komponen saat ini maupun pembuatan fitur kedepannya (*current and future creation*). Dilarang mencampuradukkan kata **"Status"** untuk banyak konsep berbeda:
- **`Tahap`:** Khusus alur siklus hidup / bagian tabel layanan (`Semua Tahap`, `Tahap Sesi`, `Tahap Layanan`, `Tahap Sesi Booking`, `Tahap Booking Psikotes`, `Rincian Tahap & Tindak Lanjut`).
- **`Pembayaran` / `Bayar`:** Khusus kondisi pelunasan & penagihan (`Semua Pembayaran`, `Pembayaran Konseling`, `Pembayaran Overtime`, `Bayar Konseling`, `Bayar Overtime`, `Pembayaran`).
- **`Tindak Lanjut`:** Khusus antrean baca/booking pada Log Formulir Masuk (`Semua Tindak Lanjut`, kolom `Tindak Lanjut`).
- **`Progres`:** Khusus kemajuan pengerjaan tugas psikotes/laporan (`Progres Draft HPP`, `Progres Editing`, `Progres Laporan`, `Progres / Aksi`).
- **`Kalender (GCal)` / `Pengiriman Kilat`:** Khusus sinkronisasi Google Calendar & pengiriman cepat KILAT.
- **`Status`:** Dikunci **khusus untuk 1 makna saja** di seluruh tampilan website, yaitu **keaktifan entitas (`Aktif` / `Nonaktif`)** pada Psikolog, Perusahaan, dan Akun Tim.
