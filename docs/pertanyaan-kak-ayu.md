# Catatan Konfirmasi & Keputusan Final Kak Ayu (Tim UC PSC)

Dokumen ini mencatat seluruh keputusan operasional yang telah dikonfirmasi oleh **Kak Ayu (UC PSC)** beserta status implementasinya di sistem dan daftar pertanyaan lanjutan (jika masih ada).

> **Terakhir diperbarui:** 9 Desember 2026 — Seluruh konfirmasi operasional **Gelombang 1 (18 poin)**, **Gelombang 2 (4 poin)**, **Gelombang 3 (6 poin)**, **Gelombang 4 (7 poin)**, **Gelombang 5 (3 poin)**, **Gelombang 6 (4 poin)**, dan **Gelombang 7 (10 poin penutup hasil simulasi total 25 paket Pricelist)** telah **100% tuntas dijawab oleh Kak Ayu** (**52 keputusan final**). **Tidak ada lagi pertanyaan terbuka** untuk stakeholder.

---

## 0A. Rekap Keputusan Final — Gelombang 7 (9 Desember 2026 — Simulasi Total 25 Paket Pricelist & Audit Excel)

| No. | Topik | Jawaban Kak Ayu / Keputusan Final | Tindakan di Sistem |
|---:|---|---|---|
| 1 | Arti tanda **`-`** di kolom `Invoice` (`Baris 3: Ananda Tama`) | *"1. nda perlu dibuatkan di finance wkwk jadi dibiarin"* → Tanda **`-` BUKAN gratis (`Rp 0`)**, melainkan **Tanpa Invoice Finance (`-`)** (klien individu bayar langsung tanpa surat invoice Finance). Harga **tetap tarif resmi katalog** dan **tetap dipantau di `Belum Bayar`** hingga Lunas. | **Selesai Diterapkan** |
| 2 | Pengiriman **Hardcopy** skema Reguler (`v`) sebelum Lunas | *"2. benar, sebab malah dikirimnya bareng invoice"* → Laporan Hardcopy skema Reguler (`v`) **boleh dikirim dulu sebelum Lunas** (karena Invoice dikirim bersama Hardcopy, baru dibayar klien). | **Selesai Diterapkan** |
| 3 | **Hardcopy tanpa `No. Resi`** (`Baris 9: Ananda Timi`) | *"3. boleh, sebab ada juga yang ambil langsung sih ya"* → Input **`Nomor Resi Ekspedisi` menjadi opsional** (cukup **`Tanggal Kirim / Ambil`** yang wajib diisi). | **Selesai Diterapkan** |
| 4 | SLA **`MNA` & `Non-Industri Short Online`** | *"4. Benarrr"* → Target kirim **`5 hari kerja` (Non-KILAT)** & **`1 hari kerja` (KILAT)** berlaku sama. | **Sudah 100% Sesuai** |
| 5 | SLA **`Konseling Psikotes (SSCT - EPPS)`** | *"5. iyes, ini pokok sebelum konseling"* → Tanpa batas hari kerja baku (cukup selesai skoring sebelum sesi konseling berikutnya). | **Sudah 100% Sesuai** |
| 6 | Penagihan **`Konseling Psikotes (SSCT - EPPS)` (Rp 75.000)** | *"6. Biasanya kalo pas nagih, kita nagih bareng konseling"* → Tetap dicatat sebagai item Rp 75.000 agar Rekap Bulanan & Rekap Fee Skorer akurat, dengan keterangan/penanda jelas bahwa penagihannya **dibarengkan dengan tagihan sesi Konseling klien** (dan menyembunyikan opsi `Surat Keluar` / `Pengiriman Hardcopy` yang tidak relevan di form buat booking). | **Selesai Diterapkan** |
| 7 | QC **`Approval` untuk laporan `KILAT`** | *"7. benar, tetap ada approval"* → Laporan **`KILAT` tetap wajib `Approval` Kepala Editor** sebelum boleh ditandai terkirim. | **Selesai Diterapkan** |
| 8 | Alur **revisi dari Kepala Editor ke Editor** | *"8. kita ada grup wa editing, tapi mungkin dibatalkan centangnya aja ya biar mudah"* → Cukup Admin batalkan centang **`Editing`** + koordinasi di grup WA editing (tanpa kolom catatan revisi khusus). | **Sudah 100% Sesuai** |
| 9 | Pengelompokan keahlian akun **Staff** | *"9. Biarin bebas, sebab kalo mereka lolos tester jadi skorer terus lolos lagi bisa editing"* → Semua akun Staff tetap bebas dipilih di semua peran (`Tester`, `Skorer Manual`, `Skorer Software`, `Editor`). | **Sudah 100% Sesuai** |
| 10 | Kolom nama sponsor/penanggung internal Konseling (`Prof. Dennis`, dll.) | *"10. Ini nda usah, sebab sebetulnya kita tetap hitung itu sebagai komersil, cuma pembayarannya ahead time, gitu aja"* → Tidak perlu kolom teks nama sponsor khusus di Konseling. | **Sudah 100% Sesuai** |

---

## 0B. Rekap Keputusan Final — Gelombang 6 (8 Desember 2026 — Melengkapi 100% Pricelist Psikotes)

| No. | Paket Pricelist | Jawaban Kak Ayu / Keputusan Final | Status di Sistem |
|---:|---|---|---|
| 1 | **Psikotes Industri — `Short` (`Online` & `Offline`, Staf)** | *"1. Bener kepake semua"* → Menggunakan alur & peran tim lengkap (**Psikolog, Tester, Skorer Manual, Editor**, plus **Skorer Software** khusus Offline) sama seperti Industri Long. | **Sudah 100% Sesuai** (`full`) |
| 2 | **Non-Industri Bakat Minat — `Short Offline`** | *"2. Short offline kalo yang bukan mmpi dkk itu dia ada psikolog tester dkk juga"* → Berbeda dari `Short Online`, untuk `Short Offline` tetap memakai peran lengkap (**Psikolog, Tester, Skorer Manual, Skorer Software, Editor**) & alur lengkap. | **Sudah 100% Sesuai** (`full` saat Offline; `skorer_editor` hanya saat Online) |
| 3 | **MNA `UCS-DEM (FCAT-FEAST)` & `UCS-PPSY (FCAT - FTPI - FEAST)`** | *"3. Ini nanti fee nya mereka cuma editor dan skorer aja, jadi ngga pake tester"* → Sama seperti MMPI: hanya **Skorer Manual & Editor** (tanpa Tester/Psikolog/Skorer Software), alur 4 tahap (`Skoring → Editing → Approval → Kirim`), dan masuk kelompok fee **`Short`** dengan jenis layanan tertulis jelas di logbook. | **Sudah 100% Sesuai** (`skorer_editor`, fee `Short`) |
| 4 | **Konseling Psikotes (`SSCT - EPPS`) — `Online` & `Offline`** | *"4. betul, keduanya tetap skorer aja"* → Baik Online maupun Offline tetap hanya menugaskan **Skorer Manual** saja (tanpa Tester maupun Skorer Software) dengan checklist 1 tahap (`Skoring`). | **Sudah 100% Sesuai** (`skorer_only`, `skorer_software = false` meski Offline) |

---

## 1. Rekap Keputusan Final — Gelombang 4 & 5 (7 Desember 2026)

| No. | Topik | Jawaban Kak Ayu / Keputusan Final | Status di Sistem |
|---:|---|---|---|
| 1 | Aturan baku **5 Peran Tim Psikotes** per paket & metode | *"benar ini udah baku untuk yang begini, sangat jarang ada yang custom"* → `Skorer Software` hanya muncul saat **Offline**; `MNA (MMPI)` & `Non-Industri Short Online` hanya **Skorer Manual & Editor**; `Industri` & `Non-Industri Long / Offline` menampilkan **Psikolog, Tester, Skorer Manual, Editor** (+ `Skorer Software` jika Offline). *(Dengan toggle opsional custom untuk kasus sangat langka).* | **Selesai Diterapkan** |
| 2 | Peran tim & checklist paket **`Konseling Psikotes (SSCT - EPPS)`** | *"skorer aja kalo yang ini"* & *"Ini bener cuma skorer"* → Hanya menugaskan **Skorer Manual** saja, dan tahapan checklist progresnya **cukup 1 tahap (`Skoring` selesai)** lalu langsung beres diserahkan ke psikolog konselingnya. | **Selesai Diterapkan** |
| 3 | Checklist progres paket **`MNA (MMPI)` & `Non-Industri Short Online`** | *"Kalo mmpi skoring editing approval kirim"* → Melewati tahap `Psikotes` & `Draft HPP`; tahapan checklist langsung **4 tahap: `Skoring` → `Editing` → `Approval` → `Kirim`**. | **Selesai Diterapkan** |
| 4 | Hitungan **Rekap Fee Bulanan Asisten** untuk MNA & Konseling Psikotes | *"jenisnya tetap dituliskan aja ya, sebab di logbook perlu clear untuk apa, meski fee nya sama. ini tapi ngikut yang poin 1 yak"* → Masuk kelompok tarif **`Short`**, namun **jenis paket tetap ditulis jelas di logbook** dan hanya menghitung peran aktif sesuai aturan baku poin #1 & #2. | **Selesai Diterapkan** |
| 5 | Fitur **`Daily Psikotes`** | *"Ini nda usah dimasukkan, sebab banyak asisten yang pake caranya mereka sendiri dalam rekap"*, *"Ini sepenuhnya ikut booking psikotes biasa"*, & *"ini nda usah dibuatin ya... ga masalah asal mereka update aja di psikotes checklist"* → **`Daily Psikotes` resmi *out-of-scope* / dihapus dari web**; semua operasional terpusat di **Booking Psikotes & Psikotes Checklist**. | **Selesai Dihapus** |
| 6 | Hak centang **`Psikotes Checklist`** oleh **Staff/Asisten** | *"Yes bener"* → Akun **`staff` (Staf / Asisten Psikolog)** diperbolehkan langsung mencentang progres tugasnya sendiri di *Psikotes Checklist* (`Tester`, `Skorer`, `Editor`). | **Selesai Diterapkan** |
| 7 | Peran akun **`psikolog`** & centang **`Draft HPP`** | *"biasanya fokus e ke pesertanya sendiri di hari itu"* & *"Ini nda, psikolog ga buka2"* → Operasional harian web dijalankan **Admin & Staff**; **Psikolog tidak membuka web** untuk mencentang `Draft HPP` (sehingga `Draft HPP` dicentang oleh **Admin/Staff** setelah draf diterima dari Psikolog). Akun `psikolog` bersifat **opsional murni *read-only*** (hanya melihat jadwal & peserta bagiannya sendiri bila suatu saat login). | **Selesai Diterapkan** |

---

## 2. Rekap Keputusan Final — Gelombang 3 (2 Desember 2026)

| No. | Topik | Jawaban Kak Ayu / Keputusan Final | Status di Sistem |
|---:|---|---|---|
| 1 | Sumber penentuan detail paket & tarif per klien (**Konseling & Psikotes**) | *"Jangan, sebab sebetulnya kita yahg 'membedakan' itu berdasarkan chatnya kita"* → **Jangan** tambah pilihan paket/afiliasi di formulir pendaftaran klien; penentuan paket tetap dilakukan Admin saat booking sesuai chat WA. | **Sudah Sesuai** (formulir publik tetap 100% murni sesuai Google Form resmi) |
| 2 | Kebutuhan fitur **Daily Psikotes** | *"Tampilan aja, sebab mereka biasanya punya catatan sendiri2"* → *(Diperjelas final pada Gelombang 4 #5 tanggal 7 Des 2026: **"Ini nda usah dimasukkan / nda usah dibuatin ya"** → resmi dihapus / *out-of-scope*)* | **Selesai Dihapus** |
| 3 | Pengelolaan data **PIC Non-Industri Khusus** (MNA) | *"PIC sih ya, sebab itu terhitung MNA semua"* → Cukup dicatat sebagai field **Nama PIC** (tidak perlu masuk master `Daftar Perusahaan`), dilengkapi saran otomatis (*autocomplete*) dari riwayat nama PIC sebelumnya. | **Selesai Diterapkan** (`Nama PIC` di Booking Psikotes + `<datalist>` saran otomatis dari riwayat PIC) |
| 4 | Pencatatan **Jam Mulai – Selesai** pada Booking Psikotes | *"Cukup tgl aja, sebab waktunya selalu fix"* → **Hapus input Jam Mulai – Selesai** pada Booking Psikotes (buat & edit jadwal); cukup **Tanggal Pelaksanaan** saja, dan Kalender menampilkan Psikotes sebagai jadwal harian (*all-day*). | **Selesai Diterapkan** (hapus jam di form buat, edit detail, list Psikotes, & *all-day* Google Calendar) |
| 5 | Alur pendaftaran **Psikotes Non-Industri Khusus** (`UCS-MED/DEM/PPSY` & `Konseling Psikotes`) | *"Untuk yang ini mereka ngga perlu isi FRH dari kita, sebab datanya dari MNA. Untuk konseling psikotes, bener, nda perlu isi lagi"* → (a) Untuk **MNA (`UCS-MED/DEM/PPSY`)**, Admin dapat langsung menginput daftar peserta dari data MNA tanpa FRH dan otomatis tercatat ke `Daftar Klien` untuk pelacakan laporan bulanan; (b) Untuk **`Konseling Psikotes (SSCT - EPPS)`**, peserta dipilih langsung dari **klien konseling yang sudah terdaftar** tanpa isi FRH psikotes lagi. | **Selesai Diterapkan** (Card 1 **Pilih Daftar Klien** kontekstual untuk Industri, Bakat Minat Biasa, MNA, & Konseling Psikotes → Card 2 **Paket & Tarif Layanan** tersinkron otomatis) |
| 6 | Pilihan tujuan layanan di **Biography Form (English)** (WNA) | *"Baik ngga apaa"* → Disetujui menambah **1 pertanyaan pilihan layanan** (*Counseling / Psychotest*) di awal *Biography Form (English)* agar formulir WNA otomatis masuk ke layanan yang sesuai. | **Selesai Diterapkan** (field `service_interest` di Biography Form publik & internal + routing otomatis antrean Formulir Masuk Konseling vs Psikotes) |

---

## 3. Rekap Keputusan Final — Gelombang 2 (30 November 2026)

| No. | Topik | Jawaban Kak Ayu / Keputusan Final | Status di Sistem |
|---:|---|---|---|
| 1 | Diskon khusus event / mahasiswa UC *(lanjutan #16)* | *"Ini langsung pake harga kerja sama aja si wkwk pun beda, biasanya karena ada jenis layanan lain (misal webinar)"* → Tidak ada diskon manual; seluruh transaksi mengikuti katalog tarif resmi UC PSC (`Umum` / `Kerja Sama`). | **Selesai Diterapkan** (tarif resmi otomatis terkunci katalog) |
| 2 | Komponen hitung fee asisten di Psikotes *(lanjutan #3)* | *"Diitungnya per kandidat yak, itu udah cukup sepanjang aku tau itu format long atau short"* → 4 peran (`Tester`, `Skorer Manual`, `Skorer Software`, `Editor`) sudah pas, dihitung **per kandidat hadir** dengan pemisahan format **`Long` vs `Short`** (dan `Khusus`). | **Selesai Diterapkan** (tab **Rekap Fee Bulanan** di `/kelola-penugasan` dengan filter bulan + pintasan `Bulan Ini` / `Bulan Lalu` & rincian klik per staff/psikolog) |
| 3 | Penyederhanaan pembayaran & alasan audit (**Opsi A**) *(lanjutan #10 & #16)* | *"Bolehkah pakai pilihan simpel saja. Benerr diringkas saja supaya nominalnya terkunci sesuai punya kita"* → Status pembayaran disederhanakan menjadi **3 pilihan** (`Belum Bayar`, `Menunggu Bayar`, `Lunas`); kolom detail Finance (`Nominal Final Manual`, `No. Invoice`, `No. VA`, `Catatan Bukti Transfer`) dihapus; wajib ketik `audit_reason` pada edit/batal/hapus booking dihapus (pencatatan *Before → After* otomatis di *Log Aktivitas* tetap aktif). | **Selesai Diterapkan** (Layanan Konseling, Detail Sesi, Modal Booking, Detail Psikotes, & Rekap Bulanan 1 kolom `Total Biaya`) |
| 4 | Jadwal batch Psikotes perusahaan sebelum kandidat isi form | *"Kalau jadwal, sudah ditentuin di awal ketika tektokan sama PIC perusahaan, tanpa melihat kandidat sudah isi form atau belum (kalo psikotes perusahaan). Dalam case konseling, kita minta isi Form dulu supaya bisa kita carikan psikolognya"* | **Selesai Diterapkan** (`+ Tambah Kandidat (Belum Isi Form)` khusus mode **Psikotes Industri** tanpa membuat data kosong di Daftar Klien + tombol **`+ Tautkan Formulir Susulan`** di Detail Psikotes yang otomatis menyambungkan profil klien, mengupdate status form menjadi `Sudah Dibooking`, & menyinkronkan perusahaan) |

---

## 4. Rekap Keputusan Final — Gelombang 1 (30 November 2026)

| No. | Topik | Jawaban / Keputusan Final | Status di Sistem |
|---:|---|---|---|
| 1 | Cut-off Rekap Bulanan Kinerja | *"Sampai akhir bulan ya"* → Tgl 1 s.d. akhir bulan kalender | **Selesai Diterapkan** (`Rekap Bulanan` + pintasan `Bulan Ini` / `Bulan Lalu`) |
| 2 | Tampilan data layanan selesai | *"Boleh, ditampilkan tiap bulan aja lebih mending"* → Default bulan berjalan; antrean aktif & belum bayar tetap tampil semua | **Selesai Diterapkan** (Dashboard, Konseling, & Psikotes + tombol `Bulan Ini / Bulan Lalu / Semua`) |
| 3 | Komponen beban kerja & fee asisten | *"Mungkin perlu peran sebab aku menghitung juga fee nya asisten"* → Detail diklarifikasi pada Gelombang 2 #2 | **Selesai Diterapkan** |
| 4 | Klien lama isi formulir baru (data beda) | *"Lebih baik edit manual, karena belum tentu diperlukan untuk update"* | **Selesai Diterapkan** (mode `fill-empty-only`; arsip formulir tetap *immutable*) |
| 5 | Pencocokan identitas klien lama | *"Boleh, biasanya identifiernya email dan no HP"* | **Selesai Diterapkan** (`Client::resolveForFormSubmission` via No. HP ternormalisasi & Email + proteksi kakak-beradik) |
| 6 | Format input No. HP WNA | *"Ini bole deh"* → Pemilih kode negara (`+62`, `+65`, `+61`, `+1`, dll.) | **Selesai Diterapkan** (`<x-ui.phone-input>` di 7 formulir publik, 7 formulir internal, & edit profil klien) |
| 7 | Fitur Gabungkan Profil Klien (Merge) | *"Ngga perlu sih, sebab dia akan tetap dihitung orang baru, kita itung perkepala"* | **Final (*Out-of-Scope*)** |
| 8 | Konseling Pra-Nikah & Pernikahan | *"1 pihak aja, sebab penagihannya persesi, bukan perorang"* | **Sudah Sesuai** (1 formulir pasangan = 1 booking = 1 tagihan sesi) |
| 9 | Sesi lanjutan konseling (sesi ke-2, ke-3, dst.) | *"seperti yang aku bilang sebelumnya, enda yak"* → Tidak perlu isi formulir ulang | **Selesai Diterapkan** (tombol `+ Buat Booking` sesi lanjutan khusus Admin + *auto-prefill* sesi sebelumnya) |
| 10 | Detail kolom pembayaran di web | Diperbarui pada Gelombang 2 #3 (**Opsi A**): 3 status ringkas & tarif resmi terkunci katalog | **Selesai Diterapkan** |
| 11 | Pembatalan total konseling sudah Lunas H-1 | *"Refund, tapi ini nggak pernah"* → Cukup status `Batal`, tanpa modul refund khusus | **Sudah Sesuai (*Out-of-Scope*)** |
| 12 | Overtime & Reschedule `< 24 jam` klien Internal UC (`I`) | *"ikut rekap bulanan"* | **Selesai Diterapkan** (otomatis masuk tabel & ekspor `.xlsx` *Rekap Bulanan*) |
| 13 | Status setelah Excel Rekap Bulanan dikirim ke Finance | *"Tida, sudah selesai finance wkwk"* → Tanpa tombol `Tandai Lunas` bulanan | **Final (*Out-of-Scope*)** |
| 14 | Ongkir Hardcopy Psikotes | *"Enda, ini dibebankan ke kita"* → Tidak ditagihkan di invoice web | **Final (*Out-of-Scope*)** |
| 15 | Booking 2 sesi konseling langsung vs Overtime | *"Ini ngga sih, daftar 1 sesi dulu"* → Durasi >90 menit dihitung Overtime terpisah | **Sudah Sesuai** |
| 16 | Alasan audit / turunkan harga manual | *"He? ngga ada proses untuk menurunkan harga secara manual. Jadi ngga perlu ada ini"* → Final pada Gelombang 2 #3 | **Selesai Diterapkan** |
| 17 | Batas akses edit Psikolog & Staff | *"Ini admin aja yang nginput --> Admin aja yang booking"* → Buat/edit booking, jam selesai, & catatan sesi konseling khusus **Admin** | **Selesai Terverifikasi** (`BookingPolicy` + UI terkunci Admin) |
| 18 | Pengingat H-1 jadwal & pembayaran | *"Cukup lewat dashboard aja yak."* → Tanpa notifikasi lonceng H-1 terpisah | **Final (*Out-of-Scope*)** |

---

## 5. Backlog Implementasi Berikutnya (Seluruh Spesifikasi Sudah 100% Final)

- ~~**Backlog #3 — Implementasi Finalisasi Psikotes Gelombang 4 & 5**~~ → **Selesai Diterapkan & Terverifikasi (7 Des 2026)**.
- ~~**Backlog #4 — Workspace Khusus Role `staff` (& `psikolog` Opsional *Read-Only*)**~~ → **Selesai Diterapkan & Terverifikasi (7 Des 2026)**.
- **Prioritas 3 — Fitur Penunjang & Produksi:** Lupa/Reset Password via email, Cek Ketersediaan Slot Cepat (Psikolog & Ruang 2133) + Template WA, serta Konfigurasi Produksi VPS Mandiri, Google Calendar OAuth, & SMTP Email.
