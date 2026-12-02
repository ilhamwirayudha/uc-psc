# Catatan Konfirmasi & Keputusan Final Kak Ayu (Tim UC PSC)

Dokumen ini mencatat seluruh keputusan operasional yang telah dikonfirmasi oleh **Kak Ayu (UC PSC)** pada Gelombang 1 & Gelombang 2 beserta status implementasinya di sistem.

> **Terakhir diperbarui:** 2 Desember 2026 — Seluruh pertanyaan **Gelombang 1 (18 poin)**, **Gelombang 2 (4 poin)**, dan **Gelombang 3 (6 poin)** telah **100% dijawab oleh Kak Ayu dan selesai diterapkan di sistem**.

---

## 1. Rekap Keputusan Final — Gelombang 3 (2 Desember 2026)

| No. | Topik | Jawaban Kak Ayu / Keputusan Final | Status di Sistem |
|---:|---|---|---|
| 1 | Sumber penentuan detail paket & tarif per klien (**Konseling & Psikotes**) | *"Jangan, sebab sebetulnya kita yahg 'membedakan' itu berdasarkan chatnya kita"* → **Jangan** tambah pilihan paket/afiliasi di formulir pendaftaran klien; penentuan paket tetap dilakukan Admin saat booking sesuai chat WA. | **Sudah Sesuai** (formulir publik tetap 100% murni sesuai Google Form resmi) |
| 2 | Kebutuhan fitur **Daily Psikotes** | *"Tampilan aja, sebab mereka biasanya punya catatan sendiri2"* → Cukup sediakan **tampilan ringkas Daily Psikotes** per tanggal di web (daftar gabungan lintas booking: Perusahaan/Klien, Peserta, Posisi, Psikolog, Kehadiran), **tanpa** ekspor Excel & tanpa kolom catatan asisten. | **Selesai Diterapkan** (tab **Daily Psikotes** dengan pemilih tanggal harian di halaman `Layanan Psikotes`) |
| 3 | Pengelolaan data **PIC Non-Industri Khusus** (MNA) | *"PIC sih ya, sebab itu terhitung MNA semua"* → Cukup dicatat sebagai field **Nama PIC** (tidak perlu masuk master `Daftar Perusahaan`), dilengkapi saran otomatis (*autocomplete*) dari riwayat nama PIC sebelumnya. | **Selesai Diterapkan** (`Nama PIC` di Booking Psikotes + `<datalist>` saran otomatis dari riwayat PIC) |
| 4 | Pencatatan **Jam Mulai – Selesai** pada Booking Psikotes | *"Cukup tgl aja, sebab waktunya selalu fix"* → **Hapus input Jam Mulai – Selesai** pada Booking Psikotes (buat & edit jadwal); cukup **Tanggal Pelaksanaan** saja, dan Kalender menampilkan Psikotes sebagai jadwal harian (*all-day*). | **Selesai Diterapkan** (hapus jam di form buat, edit detail, list Psikotes, & *all-day* Google Calendar) |
| 5 | Alur pendaftaran **Psikotes Non-Industri Khusus** (`UCS-MED/DEM/PPSY` & `Konseling Psikotes`) | *"Untuk yang ini mereka ngga perlu isi FRH dari kita, sebab datanya dari MNA. Untuk konseling psikotes, bener, nda perlu isi lagi"* → (a) Untuk **MNA (`UCS-MED/DEM/PPSY`)**, Admin dapat langsung menginput daftar peserta dari data MNA tanpa FRH & tanpa membuat profil kosong di Daftar Klien; (b) Untuk **`Konseling Psikotes (SSCT - EPPS)`**, peserta dapat dipilih langsung dari **klien konseling yang sudah terdaftar** tanpa isi FRH psikotes lagi. | **Selesai Diterapkan** (tombol **+ Tambah Peserta MNA (Tanpa FRH)** & tab **Klien Konseling** di Card 1 Booking Psikotes + auto-pilih paket terkait) |
| 6 | Pilihan tujuan layanan di **Biography Form (English)** (WNA) | *"Baik ngga apaa"* → Disetujui menambah **1 pertanyaan pilihan layanan** (*Counseling / Psychotest*) di awal *Biography Form (English)* agar formulir WNA otomatis masuk ke layanan yang sesuai. | **Selesai Diterapkan** (field `service_interest` di Biography Form publik & internal + routing otomatis antrean Formulir Masuk Konseling vs Psikotes) |

---

## 2. Rekap Keputusan Final — Gelombang 2 (30 November 2026)

| No. | Topik | Jawaban Kak Ayu / Keputusan Final | Status di Sistem |
|---:|---|---|---|
| 1 | Diskon khusus event / mahasiswa UC *(lanjutan #16)* | *"Ini langsung pake harga kerja sama aja si wkwk pun beda, biasanya karena ada jenis layanan lain (misal webinar)"* → Tidak ada diskon manual; seluruh transaksi mengikuti katalog tarif resmi UC PSC (`Umum` / `Kerja Sama`). | **Selesai Diterapkan** (tarif resmi otomatis terkunci katalog) |
| 2 | Komponen hitung fee asisten di Psikotes *(lanjutan #3)* | *"Diitungnya per kandidat yak, itu udah cukup sepanjang aku tau itu format long atau short"* → 4 peran (`Tester`, `Skorer Manual`, `Skorer Software`, `Editor`) sudah pas, dihitung **per kandidat hadir** dengan pemisahan format **`Long` vs `Short`** (dan `Khusus`). | **Selesai Diterapkan** (tab **Rekap Fee Bulanan** di `/kelola-penugasan` dengan filter bulan + pintasan `Bulan Ini` / `Bulan Lalu` & rincian klik per staff/psikolog) |
| 3 | Penyederhanaan pembayaran & alasan audit (**Opsi A**) *(lanjutan #10 & #16)* | *"Bolehkah pakai pilihan simpel saja. Benerr diringkas saja supaya nominalnya terkunci sesuai punya kita"* → Status pembayaran disederhanakan menjadi **3 pilihan** (`Belum Bayar`, `Menunggu Bayar`, `Lunas`); kolom detail Finance (`Nominal Final Manual`, `No. Invoice`, `No. VA`, `Catatan Bukti Transfer`) dihapus; wajib ketik `audit_reason` pada edit/batal/hapus booking dihapus (pencatatan *Before → After* otomatis di *Log Aktivitas* tetap aktif). | **Selesai Diterapkan** (Layanan Konseling, Detail Sesi, Modal Booking, Detail Psikotes, & Rekap Bulanan 1 kolom `Total Biaya`) |
| 4 | Jadwal batch Psikotes perusahaan sebelum kandidat isi form | *"Kalau jadwal, sudah ditentuin di awal ketika tektokan sama PIC perusahaan, tanpa melihat kandidat sudah isi form atau belum (kalo psikotes perusahaan). Dalam case konseling, kita minta isi Form dulu supaya bisa kita carikan psikolognya"* | **Selesai Diterapkan** (`+ Tambah Kandidat (Belum Isi Form)` khusus mode **Psikotes Industri** tanpa membuat data kosong di Daftar Klien + tombol **`+ Tautkan Formulir Susulan`** di Detail Psikotes yang otomatis menyambungkan profil klien, mengupdate status form menjadi `Sudah Dibooking`, & menyinkronkan perusahaan) |

---

## 3. Rekap Keputusan Final — Gelombang 1 (30 November 2026)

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

## 4. Backlog Berikutnya (Di Luar Konfirmasi Operasional Kak Ayu)

- **Workspace Khusus Role `Staff` & `Psikolog` *(Backlog #3 PRD, acuan batas akses Poin #17)***: Tampilan kerja khusus yang lebih ringkas sesuai peran (*Staff* fokus pada formulir masuk & tugas Psikotes; *Psikolog* fokus pada jadwal sesi konseling pribadi & progres Psikotes miliknya).
- **Konfigurasi Produksi Google Calendar OAuth & SMTP Email** saat deployment.
