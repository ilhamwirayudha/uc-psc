# Living PRD — UC PSC Management System

> **Status Dokumen:** Living PRD (Aktif & Terverifikasi 100% dengan Kak Ayu — UC PSC)  
> **Tanggal Pembaruan Terakhir:** 9 Desember 2026  
> **Lokasi Repositori:** `uc-psc` (Laravel `^13.8`, PHP `^8.3`, Blade, Alpine.js, Tailwind CSS via Vite)  
> **Rujukan Standar UI/UX & Kode:** [AGENTS.md](../AGENTS.md) | **Riwayat Konfirmasi:** [pertanyaan-kak-ayu.md](pertanyaan-kak-ayu.md)

---

## 1. Ringkasan Produk & Tujuan
**UC PSC Management System** adalah sistem informasi operasional untuk **UC Psychological Services Center (UC PSC)** yang mengelola siklus layanan psikologi secara terpadu: pendaftaran klien melalui formulir publik, manajemen klien dan arsip formulir, penjadwalan layanan **Konseling** dan **Psikotes (Industri & Non-Industri)**, pelacakan progres pengerjaan tim, manajemen beban tugas petugas, sinkronisasi **Google Calendar**, hingga administrasi nota, rekap bulanan (`.xlsx`), dan pembayaran bersama **UC Finance**.

### Tujuan Utama
1. Menyatukan pencatatan operasional Konseling dan Psikotes yang sebelumnya tersebar di Google Form dan Google Sheets ke dalam satu sistem terpusat.
2. Melacak progres pengerjaan Psikotes **per kandidat** dengan aturan hak akses centang, urutan kerja berurutan (*sequential gate*), QC tahap 2 (*Approval* Kepala Editor sebelum cetak/kirim), dan pemantauan SLA (*deadline* laporan Psikolog dan pengiriman ke klien).
3. Mengotomatiskan sinkronisasi penugasan tim ke modul **Kelola Penugasan** serta sinkronisasi jadwal ke **Google Calendar pribadi** masing-masing petugas.
4. Menjaga konsistensi alur penagihan, pelunasan, dan export lampiran **Rekap Bulanan (`I` / `R`)** bersama **UC Finance** dan unit internal UC.

---

## 2. Pengguna, Role, & Matriks Hak Akses

Sistem menerapkan **3 role terautentikasi yang murni (tanpa perangkapan peran)** ditambah pengguna publik tanpa login:

| Role | Deskripsi | Ruang Lingkup Tugas |
|---|---|---|
| **Publik / Klien** *(Guest)* | Calon klien individu atau kandidat perusahaan | Mengakses `/daftar/*` untuk mengisi formulir pendaftaran dan melihat tiket konfirmasi. |
| **`admin`** | Administrator operasional UC PSC & Kepala Editor *(termasuk Bu Cita)* | Mengelola pembuatan & pengaturan booking, penugasan petugas, pencatatan progres (`Psikotes`, `Skoring`, `Draft HPP`, `Editing`), *approval* QC tahap 2 laporan psikotes, proses administratif (`Surat Keluar`, `Softcopy`, `Cetak`, `Kirim`, `Resi`, `Bayar`, `Tandai Kilat Terkirim`), penagihan & export rekap bulanan ke UC Finance, serta kelola akun Staff & Psikolog. |
| **`staff`** | Staf / Asisten Psikolog | Pengguna aktif harian bersama Admin. Melihat seluruh jadwal layanan, kalender, pengingat WA, daftar klien, dan arsip formulir (*read-only*); berhak **merevisi typo biodata klien (`clients`)**; menjalankan & **mencentang langsung progres tugasnya di `Psikotes Checklist`** (`Tester`, `Skorer Manual`, `Skorer Software`, `Editor`) serta membantu mencentang `Draft HPP` saat draf diterima dari Psikolog *(konfirmasi Kak Ayu 7 Des 2026)*. *Tidak membuat/mengubah jadwal maupun pembayaran.* |
| **`psikolog`** | Psikolog / Konselor UC PSC *(Opsional — Read-Only)* | Secara operasional harian **Psikolog tidak membuka website** (*"psikolog ga buka2"*, konfirmasi Kak Ayu 7 Des 2026); jadwal sesi Konseling & kandidat Psikotes disampaikan lewat Google Calendar / koordinasi WA Admin & Staff. Akun `psikolog` bersifat **opsional murni *read-only*** (hanya melihat jadwal & peserta bagiannya sendiri di hari itu bila login, tanpa kewajiban mencentang `Draft HPP` atau aksi tulis checklist). |

### Aturan Visibilitas Data & Aksi per Role
1. **Admin (`admin`):** Akses penuh ke seluruh modul, seluruh data klien/formulir/booking, tombol **`Approval`**, tombol **`Tandai Kilat Terkirim`**, serta seluruh kolom administratif, jadwal, dan pembayaran.
2. **Staff (`staff`):**
   - **Visibilitas Penuh (*Read All*):** Dapat melihat seluruh daftar klien, formulir masuk, jadwal Konseling, jadwal Psikotes, Kalender Operasional, dan panel ringkasan Dashboard untuk membantu menjawab pertanyaan WA klien/PIC.
   - **Revisi Data Master Klien:** Berhak merevisi kesalahan ketik (*typo*) pada biodata master klien (`clients`). Arsip formulir masuk (`client_forms`) tetap bersifat permanen (*immutable / read-only*).
   - **Layanan Psikotes & Aksi Centang Progres *(Konfirmasi 7 Des 2026)*:** Dapat langsung mencentang tahapan tugasnya di `Psikotes Checklist` (`Tester` → `Psikotes`, `Skorer Manual`/`Software` → `Skoring`, `Editor` → `Editing`) serta membantu mencentang `Draft HPP` setelah draf diterima dari Psikolog. Tidak dapat membuat/reschedule booking, mengubah pembayaran, melakukan `Approval`, atau menandai KILAT terkirim.
3. **Psikolog (`psikolog` — Opsional *Read-Only*, Konfirmasi 7 Des 2026):**
   - **Pembatasan Visibilitas:** Hanya melihat jadwal sesi Konseling dan daftar kandidat Psikotes yang **ditugaskan langsung kepada dirinya** (*fokus ke pesertanya sendiri di hari itu*).
   - **Tanpa Kewajiban Aksi Web:** Karena Psikolog tidak membuka web dalam operasional harian, pencentangan `Psikotes` dan `Draft HPP` dilakukan oleh **Admin atau Staff/Asisten** agar alur kerja tidak terhambat.

---

## 3. Master Data & Katalog Tarif

### 3.1 Master Data Database
1. **Master Data Perusahaan (`companies` — Menu Web `/daftar-perusahaan`)**
   - Menyimpan seluruh perusahaan/unit klien UC PSC secara terpisah per unit/entitas beserta atribut **`Kategori`: `Kerja Sama` atau `Umum`** (tanpa kolom masa berlaku PKS karena wewenang kontrak berada di tingkat Fakultas), data kontak perusahaan (`Email`, `No. Telepon`, `Alamat` wajib; `NIB` & `NPWP` opsional — NPWP hanya dibutuhkan bila klien meminta faktur pajak), serta **1 PIC utama** (`Nama PIC` & `Email PIC` wajib; `No. WA/Telepon PIC` opsional karena belum tentu selalu didapat di awal).
   - **Hak Akses:** **Admin & Staff** dapat melihat, menambah, dan mengedit data perusahaan/PIC (termasuk tombol cepat *"+ Perusahaan Baru"* pada form Buat Booking Psikotes); **hapus permanen khusus Admin** (hanya jika belum memiliki riwayat booking).
   - **Catatan Skema Rekap (`R`):** Tidak semua perusahaan berkategori `Kerja Sama` memakai Rekap Bulanan (`R`); saat ini skema `R` khusus diterapkan untuk **Wings Group**, sementara perusahaan lain dapat memakai skema Reguler (`v`) sesuai pilihan saat booking.
2. **Master Data Hari Libur Nasional & Cuti Bersama UC (`holidays` — Menu Web `/kalender` → Tombol `Hari Libur & Cuti` khusus Admin)**
   - Daftar tanggal libur nasional dan cuti bersama UC (di luar Sabtu–Minggu) yang dikelola langsung oleh **Admin** melalui modal **Kelola Hari Libur & Cuti Bersama UC** di halaman **Kalender** (sekaligus tampil pada grid kalender operasional). Setiap penambahan atau penghapusan tanggal libur otomatis menghitung ulang dan memundurkan SLA hari kerja pengiriman laporan Psikotes aktif (`5 hari kerja` / `KILAT 1 hari kerja`).
3. **Master Data Psikolog (`counselors` + akun login `psikolog`)**
   - Satu daftar master Psikolog yang digunakan bersama oleh layanan **Konseling** dan **Psikotes**, terhubung ke akun pengguna ber-role `psikolog`.
4. **Master Pricelist Layanan (`config/service_catalog.php`)**
   - Seluruh harga pada katalog berikut berstatus **harga dasar sebelum pajak (PPN) dan PPh**:

#### Katalog Layanan Konseling
| Jenis | Metode | Klien | Kategori | Harga / Sesi | Tarif Overtime |
|---|---|---|---|---:|---:|
| **Pro** *(Psikolog Senior)* | Offline \| Online | WNI | Umum | Rp 525.000 | Rp 525.000 |
| **Pro** *(Psikolog Senior)* | Offline \| Online | WNI | Kerja Sama *(Civitas UC Aktif)* | Rp 450.000 | Rp 450.000 |
| **Pro** *(Psikolog Senior)* | Offline \| Online | WNA | Umum | Rp 775.000 | Rp 775.000 |
| **Pro** *(Psikolog Senior)* | Offline \| Online | WNA | Kerja Sama *(Civitas UC Aktif)* | Rp 675.000 | Rp 675.000 |
| **Reguler** | Offline \| Online | WNI | Umum | Rp 275.000 | Rp 275.000 |
| **Reguler** | Offline \| Online | WNI | Kerja Sama *(Civitas UC Aktif)* | Rp 225.000 | Rp 225.000 |
| **Reguler** | Offline \| Online | WNA | Umum | Rp 525.000 | Rp 525.000 |
| **Reguler** | Offline \| Online | WNA | Kerja Sama *(Civitas UC Aktif)* | Rp 450.000 | Rp 450.000 |

- **Catatan Kategori Kerja Sama Konseling:** Khusus **civitas UC aktif (mahasiswa atau karyawan UC)**. Pembayaran personal mengikuti aturan **H-1**, sedangkan sesi yang ditanggung unit/prodi/HCM UC dicatat dengan skema **Internal UC (`I`)** untuk masuk **Rekap Bulanan**.

#### Katalog Layanan Psikotes
| Kategori Utama | Metode | Format | Level | Kategori Tarif | Harga Dasar |
|---|---|---|---|---|---:|
| **Psikotes Industri** | Offline & Online *(sama)* | Short | Staf | Umum / Kerja Sama | Rp 575.000 / Rp 500.000 |
| **Psikotes Industri** | Offline & Online *(sama)* | Long | Staf | Umum / Kerja Sama | Rp 700.000 / Rp 600.000 |
| **Psikotes Industri** | Offline & Online *(sama)* | Long | Supervisor | Umum / Kerja Sama | Rp 775.000 / Rp 675.000 |
| **Psikotes Industri** | Offline & Online *(sama)* | Long | Manager | Umum / Kerja Sama | Rp 850.000 / Rp 750.000 |
| **Psikotes Non-Industri Bakat Minat Biasa** | Offline & Online *(sama)* | Short | - | Umum / Kerja Sama | Rp 625.000 / Rp 550.000 |
| **Psikotes Non-Industri Bakat Minat Biasa** | Offline & Online *(sama)* | Long | - | Umum / Kerja Sama | Rp 750.000 / Rp 650.000 |
| **Psikotes Non-Industri Khusus** | UCS MNA (Online) | UCS-MED | - | MMPI | Rp 50.000 |
| **Psikotes Non-Industri Khusus** | UCS MNA (Online) | UCS-DEM | - | MMPI | Rp 50.000 |
| **Psikotes Non-Industri Khusus** | UCS MNA (Online) | UCS-DEM | - | FCAT-FEAST | Rp 200.000 |
| **Psikotes Non-Industri Khusus** | UCS MNA (Online) | UCS-PPSY | - | FCAT - FTPI - FEAST | Rp 250.000 |
| **Psikotes Non-Industri Khusus** | Online & Offline | Konseling Psikotes | - | SSCT - EPPS | Rp 75.000 |

- **KILAT:** Tidak ada biaya tambahan baku untuk layanan KILAT.
- **Multi-Jabatan:** 1 peserta yang ditujukan untuk 2 jabatan berbeda sekaligus tetap dihitung **1 laporan dan 1 biaya** (perbedaan hanya pada rekomendasi jabatan).

---

## 4. Formulir Pendaftaran Publik & Manajemen Data Klien

### 4.1 7 Jenis Formulir Publik
| Route | Kode (`form_type`) | Prefix Tiket | Kategori Layanan | Perilaku Saat Submit |
|---|---|---|---|---|
| `/formulir-riwayat-hidup-konseling-anak` | `anak` | `ANK` | Konseling | Simpan `Client` & `ClientForm` berstatus `"Belum Dibooking"` *(booking dibuat manual oleh Admin)* |
| `/formulir-riwayat-hidup-konseling-dewasa` | `dewasa` | `DWS` | Konseling | Simpan `Client` & `ClientForm` berstatus `"Belum Dibooking"` *(booking dibuat manual oleh Admin)* |
| `/formulir-riwayat-hidup-konseling-pra-nikah` | `pra_nikah` | `PRN` | Konseling | Simpan `Client` & `ClientForm` berstatus `"Belum Dibooking"` *(booking dibuat manual oleh Admin)* |
| `/formulir-riwayat-hidup-konseling-pernikahan` | `pernikahan` | `NIK` | Konseling | Simpan `Client` & `ClientForm` berstatus `"Belum Dibooking"` *(booking dibuat manual oleh Admin)* |
| `/biography-form-english` | `biography_en` | `BIO` | Konseling / Psikotes (WNA / English) | Dilengkapi 1 pertanyaan wajib **`Service Interest` (`Counseling` / `Psychotest`)** di halaman awal *(konfirmasi Kak Ayu 2 Des 2026)*; menyimpan `Client` & `ClientForm` berstatus `"Belum Dibooking"` dan **otomatis masuk ke antrean Layanan Konseling atau Layanan Psikotes** sesuai pilihan klien |
| `/formulir-riwayat-hidup-non-industri` | `non_industri` | `NIN` | Psikotes Non-Industri | **Hanya simpan `Client` & `ClientForm` berstatus `"Belum Dibooking"`** *(tidak auto-create Booking; penentuan tanggal tetap via WA tanpa kolom preferensi tanggal di form)* |
| `/formulir-riwayat-hidup-industri` | `industri` | `IND` | Psikotes Industri | **Hanya simpan `Client` & `ClientForm` berstatus `"Belum Dibooking"`** *(tanpa kolom nama perusahaan maupun preferensi tanggal di GForm karena koordinasi via WA/Surat Pengantar; nama perusahaan di-backfill otomatis saat Admin memasangkan ke Booking Psikotes)* |

- Nomor tiket unik: `PSC-{PREFIX}-{YYMMDD}-{4_HEX}`.
- **Pencocokan Klien Lama *(Konfirmasi 30 Nov 2026)*:** Menggunakan kombinasi **No. HP (normalisasi `08`/`+628`) atau Email** + nama identik (abaikan gelar), atau variasi singkatan/inisial nama (`M. Ilham` ↔ `Muhammad Ilham`) bila **Tanggal Lahir sama persis** — sementara kakak-beradik yang berbagi HP/email orang tua tetap dipisah. Fitur *Gabungkan Profil Klien (Merge)* resmi **tidak diperlukan** (*out-of-scope*).
- **Arsip Formulir Permanen & Proteksi Biodata Lama *(Konfirmasi 30 Nov 2026)*:** Arsip `client_forms` bersifat *immutable* (*read-only*). Saat klien lama mengirim formulir baru, biodata master di tabel `clients` dilindungi mode **`fill-empty-only`** (hanya mengisi kolom yang masih kosong, tidak otomatis menimpa data lama; revisi biodata dilakukan manual oleh Admin bila perlu).
- **Konseling Pasangan (`pra_nikah` & `pernikahan`) *(Konfirmasi 30 Nov 2026)*:** Cukup **1 pihak saja** yang mengisi formulir (1 formulir = 1 booking = 1 tagihan per sesi, bukan per orang).
- Penutupan form/modal yang sedang diubah wajib dilindungi konfirmasi *unsaved changes* sesuai [AGENTS.md](../AGENTS.md).

---

## 5. Proses Bisnis & Kebutuhan Fungsional — Layanan Konseling

### 5.1 Alur Layanan & Status Sesi
Status sesi Konseling mengikuti 8 tahapan resmi + pembatalan:
1. `Data Masuk` (`data_masuk`)
2. `Waiting List` — mencari konselor dan/atau jadwal (`waiting_list`)
3. `Sudah Dijadwalkan; Belum Konfirmasi Klien` (`menunggu_konfirmasi`)
4. `Sudah Dijadwalkan & Konfirmasi → Masuk Google Calendar` (`terjadwal_gocal`)
5. `Tagih Pembayaran H-1 & Reminder` (`reminder_h1`)
6. `Perlu Bayar Overtime` (`perlu_bayar_overtime`)
7. `Memerlukan Sesi Lanjutan` (`perlu_sesi_lanjutan`)
8. `Tidak Perlu Sesi Lanjutan / Selesai` (`selesai`)
9. `Dibatalkan` (`batal`)

- **Sumber Pembayaran:** `Pribadi (Bayar H-1)` (`v`) atau `Internal UC / HCM (Rekap Bulanan — I)` (`I`).
- **Sesi Lanjutan (*Follow-up*) *(Konfirmasi 30 Nov 2026)*:** Klien konseling lama yang melanjutkan ke sesi ke-2, ke-3, dst. **tidak perlu mengisi formulir ulang**; Admin menjadwalkan langsung lewat tombol **`+ Buat Booking`** di halaman *Layanan Konseling* (memilih klien lama dengan *auto-prefill* paket & psikolog sesi terakhir, terhubung via `follow_up_of_booking_id`).
- **Pemesanan Awal 1 Sesi & Overtime *(Konfirmasi 30 Nov 2026)*:** Klien konseling selalu mendaftar **1 sesi dulu**; jika durasi realisasi melebihi 90 menit barulah dihitung sebagai **Overtime** terpisah.
- **Otomatisasi Tahap `Konseling Selesai`:** Apabila sesi konseling sudah melewati batas jadwal berakhir (+ toleransi 30 menit) **dan** seluruh tagihan dasar (serta tagihan *overtime* bila terjadi *overtime*) berstatus lunas, sesi otomatis masuk ke tabel/tahap **`Konseling Selesai`**.
- **Pembatalan Setelah Lunas H-1 *(Konfirmasi 30 Nov 2026)*:** Secara kebijakan dapat di-refund melalui UC Finance (sangat jarang / belum pernah terjadi), sehingga di website cukup menggunakan status `Batal` tanpa modul refund terpisah.

### 5.2 Aturan Durasi & *Overtime* (Kelipatan Jam — 1 Sesi Penuh)
- Durasi standar per sesi = **60 menit**, dengan masa toleransi hingga **90 menit**. Tarif *overtime* setara **1 sesi penuh** sesuai katalog harga masing-masing tier *(terkonfirmasi 27 Nov 2026)*.
- Ketika `Jam Masuk` (`session_start`) dan `Jam Keluar` (`session_end`) dicatat oleh Admin pada status realisasi (`perlu_bayar_overtime`, `perlu_sesi_lanjutan`, `selesai`):
  - Total durasi ≤ 90 menit → **Tidak Overtime** (`0x`).
  - Total durasi **> 90 menit** → **Overtime kelipatan langsung per blok 60 menit** (`ceil((total_menit - 60) / 60)`):
    - `91–120 menit` = **1x** tarif overtime
    - `121–180 menit` = **2x** tarif overtime
    - `181–240 menit` = **3x** tarif overtime, dst.

### 5.3 Kebijakan *Reschedule* Konseling
- Komunikasi reschedule/cancel dilakukan via WhatsApp terlebih dahulu, lalu setelah disepakati Admin memperbarui jadwal di sistem (otomatis menyinkronkan Google Calendar).
- *Reschedule* diajukan **≥ 24 jam** sebelum sesi → pembayaran H-1 yang sudah lunas **tetap berlaku**.
- *Reschedule* diajukan **< 24 jam** / saat sesi berlangsung oleh **Klien** → untuk klien Reguler (`v`), pembayaran sebelumnya dinyatakan **hangus** dan dikenakan **biaya ulang** (nota/VA baru ke UC Finance); untuk klien **Internal UC / HCM (`I`)** *(Konfirmasi 30 Nov 2026)*, biaya penalti reschedule `< 24 jam` maupun biaya **Overtime** ikut masuk ke **Rekap Bulanan (`I`)**.
- *Reschedule* diajukan **< 24 jam** oleh pihak **Psikolog / UC PSC** → pembayaran klien **tetap aman (lunas, tidak hangus)**.

---

## 6. Proses Bisnis & Kebutuhan Fungsional — Layanan Psikotes (Industri & Non-Industri)

### 6.1 Pembuatan Booking Psikotes (4 Jalur Layanan & 5 Card Kronologis)
1. **Inisiasi per Jalur Layanan *(Konfirmasi Kak Ayu 2 Des 2026)*:**
   - **Psikotes Industri:** Perusahaan mengirim Surat Pengantar + daftar kandidat & jabatan via Email/WA. UC PSC membalas link `/daftar/industri`. Jadwal batch perusahaan juga dapat dibuat **lebih dulu sebelum kandidat mengisi FRH** (`+ Tambah Manual`) lalu formulir ditautkan belakangan via **`+ Tautkan Formulir Susulan`**.
   - **Psikotes Non-Industri Bakat Minat Biasa:** Klien individu mengisi `/daftar/non-industri` (atau `/daftar/biography-form-english` dengan pilihan `Psychotest`) menjadi `ClientForm` *"Belum Dibooking"*.
   - **Psikotes Non-Industri Khusus — MNA (`UCS-MED`, `UCS-DEM`, `UCS-PPSY`):** Peserta **tidak perlu mengisi FRH** karena datanya langsung dari MNA; Admin menginput daftar peserta langsung saat buat booking (otomatis tercatat ke `Daftar Klien` untuk pelacakan laporan bulanan) dengan isian **`Nama PIC`** ber-autocomplete riwayat PIC (tidak perlu masuk master `Daftar Perusahaan`).
   - **Psikotes Non-Industri Khusus — `Konseling Psikotes (SSCT - EPPS)`:** Peserta **tidak perlu mengisi FRH psikotes lagi**; Admin memilih peserta langsung dari **daftar klien konseling yang sudah terdaftar**.
2. **Alur 5 Card Form Buat Booking Psikotes oleh Admin:**
   - **Card 1 (`Pilih Daftar Klien`):** Pemilihan 4 jalur layanan kontekstual (`Industri`, `Bakat Minat Biasa`, `MNA`, `Konseling Psikotes`) lengkap dengan pemilihan peserta & tanda prioritas **`KILAT`** per kandidat.
   - **Card 2 (`Paket & Tarif Layanan`):** Tersinkron otomatis dengan jalur Card 1; mendukung **Multi-Paket / Multi-Level dalam 1 Booking** (contoh: `Industri Long Online Staf (1) + Supervisor (5)`) serta **Multi-Jabatan per Kandidat** (1 laporan & 1 biaya).
   - **Card 3 (`Jadwal & Pelaksanaan`):** **Cukup input `Tanggal Pelaksanaan` saja tanpa `Jam Mulai – Selesai`** *(konfirmasi Kak Ayu 2 Des 2026 — waktu psikotes selalu fix)* beserta lokasi ruangan / tautan meeting. Di Kalender & Google Calendar tercatat sebagai event harian (*all-day*).
   - **Card 4 (`Penugasan Tim`):** Menyesuaikan otomatis aturan baku peran berdasarkan paket & metode (lihat Bagian 6.2).
   - **Card 5 (`Penagihan & Pengiriman Hasil`):** Skema penagihan (`Reguler (v)`, `Rekap Internal UC / HCM (I)`, `Rekap Perusahaan Tertentu (R)`, atau `Tanpa Invoice Finance (-)`), toggle `Perlu Surat Keluar?`, dan metode pengiriman (`Softcopy`, `Hardcopy`, `Keduanya` — otomatis disembunyikan untuk `Konseling Psikotes` karena hasil skoring diserahkan langsung ke psikolog konseling dan penagihan Rp 75.000 umumnya dibarengkan dengan sesi Konseling).
   - **Pembatalan Psikotes:** Status diubah ke `batal` tanpa aturan hangus (melepas formulir kembali ke antrean *Belum Dibooking* dan menghapus jadwal GCal).
   - **Catatan *Out-of-Scope* — `Daily Psikotes` *(Konfirmasi Kak Ayu 7 Des 2026)*:** Tampilan/menu rekap *Daily Psikotes* **tidak dibuat di website** karena tiap asisten memiliki cara rekap/catatan masing-masing dan cukup memperbarui progres langsung di **Psikotes Checklist**.

### 6.2 Penugasan Tim Pelaksana (*Multi-Select*) & Aturan Baku per Paket *(Konfirmasi 7 Des 2026)*
Admin menentukan penugasan tim untuk hingga 5 peran (*multi-select*):

| Peran Penugasan | Tipe Penugasan | Keterangan |
|---|---|---|
| **Psikolog** | Multi-select **per kandidat** | Mengampu tes psikotes & menyusun `Draft HPP` (tidak wajib membuka web). Dapat memegang >1 peserta KILAT di hari yang sama. |
| **Editor** | Multi-select **per kandidat** | Staff yang melakukan editing laporan hasil psikotes (HPP). Boleh dikosongkan di awal hingga Draft HPP masuk. |
| **Tester** | Multi-select **kolektif di level batch** | Staff yang membantu pelaksanaan tes psikotes di hari H. |
| **Skorer Manual** | Multi-select **kolektif di level batch** | Staff yang mengerjakan skoring manual. |
| **Skorer Software** | Multi-select **kolektif di level batch** | Staff yang mengerjakan skoring menggunakan software psikotes (**khusus metode `Offline`**). |

- **Matriks Baku Kemunculan Peran per Paket & Metode *(Konfirmasi Final Kak Ayu 7–8 Des 2026 — 100% Pricelist Terverifikasi)*:**
  | Paket & Metode | Psikolog | Tester | Skorer Manual | Skorer Software | Editor |
  |---|:---:|:---:|:---:|:---:|:---:|
  | **Industri (`Short` & `Long`) / Non-Industri `Long` — `Online`** | Ya | Ya | Ya | *(Disembunyikan)* | Ya |
  | **Industri (`Short` & `Long`) / Non-Industri (`Long` & `Short`) — `Offline`** | Ya | Ya | Ya | **Ya** | Ya |
  | **Seluruh MNA (`UCS-MED`/`DEM`/`PPSY`: `MMPI`, `FCAT-FEAST`, `FCAT-FTPI-FEAST`) & Non-Industri `Short Online`** | *(Disembunyikan)* | *(Disembunyikan)* | **Ya** | *(Disembunyikan)* | **Ya** |
  | **`Konseling Psikotes (SSCT - EPPS)` — `Online` & `Offline`** | *(Disembunyikan)* | *(Disembunyikan)* | **Ya (Skorer saja)** | *(Disembunyikan)* | *(Disembunyikan)* |
  *(Disediakan toggle opsional ringan "Tampilkan Semua Peran (Custom)" untuk antisipasi kasus pengecualian yang sangat jarang).*
- **Penugasan Psikotes Individu Tanpa Staf *(Konfirmasi 27 Nov 2026)*:** Untuk psikotes individu (1 orang), pelaksanaan diperbolehkan ditangani Psikolog saja tanpa Staf. Syarat booking keluar dari `Menunggu Jadwal` ke `Terbooking` cukup terpenuhinya **Tanggal Tes + Psikolog** *(atau Tanggal Tes + Skorer untuk paket tanpa Psikolog seperti MNA, Non-Industri Short Online, & Konseling Psikotes)*.
- **Mekanisme Konfirmasi Selesai Tugas *(Konfirmasi 27 Nov & 7 Des 2026)*:** Penandaan selesai tugas cukup menggunakan **centang biasa tanpa kewajiban unggah/link bukti**. Staff/Asisten berhak mencentang langsung progres tugasnya sendiri di *Psikotes Checklist*.

### 6.3 Pelacakan Progres Per-Kandidat (*3 Alur Checklist Baku* — Konfirmasi 7 Des 2026)
Pelacakan dilakukan **per kandidat** dengan urutan centang berurutan (*sequential blocking*) yang menyesuaikan otomatis dengan jenis paketnya:

#### A. Alur 1 Tahap — Khusus `Konseling Psikotes (SSCT - EPPS)`
- Cukup **1 tahap: `Skoring`** (dicentang oleh **Skorer Manual** yang di-assign atau **Admin**).
- Begitu `Skoring` selesai dicentang, hasil langsung dinyatakan selesai untuk diserahkan kepada psikolog konseling yang menangani klien tersebut (melewati `Psikotes`, `Surat Keluar`, `Draft HPP`, `Editing`, `Approval`, `Cetak`, & `Kirim`).

#### B. Alur 4 Tahap — Khusus `MNA (MMPI)` & `Non-Industri Short Online`
- Tanpa `Psikotes` & `Draft HPP`, langsung berurutan:
  1. **`Skoring`** — dicentang oleh **Skorer Manual** (atau Admin).
  2. **`Editing`** — dicentang oleh **Editor** yang di-assign (atau Admin).
  3. **`Approval`** — **mutlak hanya Admin** (QC tahap 2).
  4. **`Kirim`** *(+ `Surat Keluar` / `Softcopy` / `Cetak` + Resi bila diaktifkan)* — dicentang oleh **Admin**.

#### C. Alur Lengkap — `Psikotes Industri` & `Non-Industri Long / Offline`
1. **`Psikotes` + Status Kehadiran (`Hadir` / `Absen`)** — dicentang oleh **Admin** atau **Tester (Staff)** yang di-assign.
   - *Aturan Peserta Absen:* Gugur dari beban deadline Psikolog **dan tidak dihitung dalam tagihan** (harga dasar booking otomatis dihitung ulang berdasarkan peserta hadir saja). Jika peserta mengikuti tes susulan di hari lain, dicatat sebagai **booking baru** dengan Surat Pengantar baru.
2. **`Skoring`** — otomatis selesai apabila seluruh `Skorer Manual` (dan `Skorer Software` pada tes Offline) yang di-assign di batch tersebut sudah mencentang konfirmasi selesai.
3. **`Surat Keluar`** *(Kondisional)* — wajib dicentang **Admin** bila `Perlu Surat Keluar? = Ya`; dilewati bila `Tidak`.
4. **`Draft HPP`** — dicentang oleh **Admin atau Staff/Asisten** setelah draf laporan diterima dari Psikolog *(konfirmasi 7 Des 2026: Psikolog tidak membuka web untuk mencentang)*.
5. **`Editing`** — dicentang oleh **Editor (Staff)** yang di-assign ke kandidat tersebut (atau Admin).
6. **`Approval`** *(QC Tahap 2 oleh Kepala Editor / Admin — termasuk Bu Cita)* — **mutlak hanya Admin** yang berhak mencentang, dilakukan **sebelum `Softcopy`, `Cetak`, maupun `Kirim`**.
7. **`Softcopy`** *(Khusus metode `Keduanya / Softcopy & Hardcopy`)* — centang terpisah oleh **Admin** setelah `Approval` untuk menandai pengiriman email softcopy terlebih dahulu; tidak mengubah tanggal kirim final.
8. **`Cetak`** *(Kondisional)* — wajib dicentang **Admin** setelah `Approval` bila metode pengiriman adalah `Hardcopy` atau `Keduanya`; dilewati bila `Softcopy`.
9. **`Kirim`** *(+ `Tanggal Kirim / Ambil` wajib & `No. Resi` opsional bila `Hardcopy` / `Keduanya`)* — dicentang oleh **Admin**.
   - **Kirim Batch + Resi (*Konfirmasi 9 Des 2026*):** Untuk metode `Hardcopy` / `Keduanya`, Admin dapat mengirim seluruh kandidat siap kirim dalam 1 batch sekaligus dengan **1 Tanggal Kirim / Ambil** dan **No. Resi opsional** *(dikosongkan apabila laporan diambil langsung oleh klien di kantor UC PSC)*.
   - **Pengiriman Mendahului Pembayaran (*Konfirmasi 27 Nov & 9 Des 2026*):**
     - **Seluruh metode pengiriman (`Softcopy`, `Hardcopy`, & `Keduanya`) pada semua skema (`v`, `I`, `R`, `-`):** **diperbolehkan `Kirim` mendahului `Bayar` (sebelum lunas)** karena laporan Hardcopy justru dikirim bersamaan dengan Invoice; booking yang belum dibayar pada skema `v` maupun `-` tetap muncul di tabel/KPI **`Belum Bayar`** untuk pemantauan penagihan hingga Lunas.

### 6.4 Jalur Cepat Klien `KILAT` (Opsi A — Konfirmasi 9 Des 2026)
- Kandidat `KILAT` tampil otomatis di **Panel "Prioritas KILAT"** pada Dashboard dan halaman Layanan Psikotes beserta *countdown* deadline **H+1**.
- Tombol cepat ***"Tandai Kilat Terkirim"*** khusus hanya dapat ditekan oleh **Admin** **setelah tahap `Approval` Kepala Editor selesai** *(konfirmasi Kak Ayu 9 Des 2026)*; status **Booking Induk** tetap **Berjalan** hingga seluruh kandidat Non-Kilat selesai dikirim.

### 6.5 Aturan SLA / *Deadline* Laporan Psikotes
1. **Deadline Psikolog → UC PSC:**
   - Dihitung **1 klien hadir = 1 hari kalender** *(tidak mempedulikan weekend/libur; Sabtu tetap dihitung 1 hari)*.
   - Seluruh klien bertanda **`KILAT`** otomatis diprioritaskan pada urutan paling awal sebelum klien Non-Kilat.
2. **Deadline UC PSC → Klien / PIC *(Konfirmasi 9 Des 2026)*:**
   - Laporan **`KILAT`**: maksimal **1 hari kerja** setelah tanggal psikotes.
   - Laporan **`NON-KILAT`**: maksimal **5 hari kerja** setelah tanggal psikotes (berlaku untuk Industri, Non-Industri Bakat Minat, maupun seluruh paket **MNA** `MMPI`/`FCAT-FEAST`/`FCAT-FTPI-FEAST`).
   - Khusus **`Konseling Psikotes (SSCT - EPPS)`**: tanpa batas hari kerja baku (cukup selesai skoring sebelum sesi konseling berikutnya).
   - Perhitungan hari kerja **mengecualikan Sabtu–Minggu dan Hari Libur Nasional (`holidays`)**.

---

## 7. Proses Bisnis Pembayaran, Rekap Bulanan, & Export Excel (UC Finance)

Alur pengajuan nota dan pembayaran tetap *email-driven* antara UC PSC, UC Finance, dan Klien (arsip Surat Pengantar, Nomor Invoice/VA, dan bukti transfer dikelola di Email/Google Sheet Finance, sedangkan sistem web berfokus pada pelacakan status pembayaran ringkas & tarif resmi UC PSC — **Opsi A, konfirmasi Kak Ayu 30 Nov 2026**):

- **Tarif Resmi Terkunci Katalog & 3 Status Pembayaran:** Nominal layanan otomatis terkunci mengikuti katalog tarif resmi UC PSC (`Umum` / `Kerja Sama`) tanpa input ubah nominal manual, No. Invoice, No. VA, maupun catatan bukti transfer. Skema **`Tanpa Invoice Finance (-)`** *(konfirmasi 9 Des 2026)* tetap mengenakan tarif resmi penuh (bukan Rp 0) dan dipantau status pembayarannya hingga `Lunas` sebagaimana skema `Reguler (v)`. Status pembayaran disederhanakan menjadi **3 pilihan**: `Belum Bayar`, `Menunggu Bayar`, dan `Lunas` (berlaku untuk sesi Konseling, Overtime Konseling, & Psikotes). Edit/batal/hapus booking oleh Admin tidak lagi mensyaratkan input teks alasan manual (`audit_reason`), karena seluruh perubahan tetap terekam otomatis *Before → After* di **Log Aktivitas Users**.
- **Waktu Penagihan:**
  - **Konseling Pribadi:** H-1 sebelum sesi; overtime kelipatan jam / reschedule hangus (< 24 jam oleh klien) dicatat sebagai tagihan tambahan.
  - **Konseling Internal UC / HCM (`I`):** Masuk **Rekap Bulanan**, tidak masuk pengingat tagihan H-1 personal.
  - **Psikotes (`I` & `R`):** Laporan tetap dikirim terlebih dahulu, penagihan direkap akhir bulan berdasarkan **tanggal pelaksanaan tes (`tanggal_dijadwalkan`)** untuk peserta hadir saja.
- **Rekap Bulanan (`/layanan-psikotes/rekap-bulanan`) + Export Excel (`.xlsx`):**
  - Mencakup seluruh layanan Konseling & Psikotes (semua skema `v`, `I`, `R`, `-`, dengan filter **Layanan** dan **Skema** termasuk opsi khusus **`Rekap Finance (I & R)`**), menampilkan 1 kolom **Total Biaya** resmi UC PSC beserta komponen Overtime & Penalti Reschedule `< 24 Jam` untuk klien Internal UC (`I`).
  - File **Export Excel (`.xlsx`)** disusun ringkas sesuai format kebutuhan UC Finance *(konfirmasi Kak Ayu 27 Nov 2026)* dengan **5 kolom inti**: `No`, `Tanggal`, `Nama`, `Jenis Psikotes / Layanan`, dan `Biaya (Rp)`.
- **Ruangan Offline Default:** Layanan offline secara standar dilaksanakan di **Ruang 2133** (dengan input teks bebas apabila penuh dan meminjam ruangan tentatif lain di Lantai 21).

---

## 8. Integrasi Google Calendar (`GCal` — OAuth Per-User)

- **Lingkup:** Berlaku otomatis untuk jadwal **Layanan Konseling** (menggunakan `dateTime` jam mulai–selesai) dan **Layanan Psikotes** (event harian *all-day* hanya tanggal pelaksanaan, tanpa jam).
- **Mekanisme Autentikasi (OAuth Per-User):** Setiap `admin`, `staff`, dan `psikolog` menghubungkan akun Google pribadi masing-masing pada halaman **Profil Saya** (`/profil-saya`). Bagi Psikolog (yang tidak membuka web secara harian), sinkronisasi Google Calendar dan koordinasi WA menjadi saluran utama penerimaan jadwal.
- **Sinkronisasi Event:** Otomatis membuat/memperbarui/menghapus event di kalender petugas yang bertugas, dengan fallback non-blocking (`GCal belum sinkron` + tombol `Sync ke GCal`).

---

## 9. Kelola Penugasan (`/kelola-penugasan`) & Dashboard (`/dashboard`)

- **Kelola Penugasan:** *Workload & Task Tracker* real-time untuk tab `Psikolog` dan `Staff` lengkap dengan aksi *reassign* yang otomatis memperbarui Booking, SLA, dan Google Calendar, serta tab **`Rekap Fee Bulanan`** *(konfirmasi Kak Ayu 30 Nov & 7 Des 2026)* untuk menghitung fee asisten/staff **per kandidat hadir** berdasarkan **4 peran aktif** (`Tester`, `Skorer Manual`, `Skorer Software`, `Editor` mengikuti aturan baku peran per paket & metode) yang dipecah per kelompok tarif **`Long` vs `Short`**. Paket **MNA (MMPI)** dan **Konseling Psikotes (SSCT-EPPS)** dihitung dalam kelompok tarif **`Short`**, namun **jenis layanannya tetap tertulis jelas pada rincian/logbook** (misal `MNA - MMPI MED` / `Konseling Psikotes`) agar riwayat logbook tetap transparan.
- **Dashboard Operasional:** Menampilkan panel prioritas harian (Antrean Formulir Belum Dibooking, Menunggu Jadwal, Terbooking, Sedang Berjalan, Prioritas KILAT & SLA, Belum Bayar, serta Layanan Selesai bulan berjalan) beserta Log Aktivitas, Agenda Terdekat, dan grafik Analitik. Admin dan Staff melihat keseluruhan operasional; Psikolog (opsional *read-only*) hanya melihat jadwal/klien yang ditanganinya.

---

## 10. Status Implementasi, Roadmap, & Pelacakan Fitur (*Feature Tracker*)

### 10.1 Fitur yang Sudah Terimplementasi & Terverifikasi (per 7 Desember 2026)
- **7 Formulir Pendaftaran Publik (`/daftar/*`) & Pemilih Kode Negara No. HP:** Seluruh template (`anak`, `dewasa`, `pra_nikah`, `pernikahan`, `biography_en`, `non_industri`, `industri`) dilengkapi pemilih kode negara telepon (`+62`, `+65`, `+61`, `+1`, dll. via `<x-ui.phone-input>`) untuk klien WNI maupun WNA, validasi lokal Bahasa Indonesia, batas panjang realistis (`max:*`), penyimpanan ke `clients` & `client_forms` (*immutable archive*), pencocokan klien lama via **No. HP & Email** + proteksi biodata lama (`fill-empty-only`), penomoran tiket otomatis, pencetakan dossier PDF/print, serta manajemen respon & export CSV pada `/formulir-klien`. `Biography Form (English)` dilengkapi pilihan layanan **`Counseling` / `Psychotest`** sehingga otomatis masuk ke antrean Konseling atau Psikotes sesuai pilihan.
- **Sistem Notifikasi Formulir Masuk & Inbox Log Formulir Masuk (`/log-formulir-masuk`):** Notifikasi otomatis in-app (`form_notifications`) dan email HTML + plain-text via SMTP (`IncomingClientFormMail`, non-blocking, idempoten, dengan toggle opt-out per akun di `/profil-saya?tab=pengaturan` dan saklar global `INCOMING_FORM_EMAIL_ENABLED`), Lonceng Notifikasi real-time di header aplikasi (polling 10 detik, unread badge, popover daftar terbaru, tandai dibaca, auto-open modal), serta halaman **Log Formulir Masuk** bergaya **Inbox 2 status** (`Baru` berwarna putih bersih → otomatis menjadi `Sudah Dibaca` dengan baris menggelap abu-abu begitu modal ditutup) yang menggunakan **Modal Dossier 1-to-1 identik Detail Klien** dilengkapi tombol aksi header (`Hubungi WA`, `Buat Booking`, `Profil Klien`, `Download PDF`) — khusus Admin & Staff (`403` untuk Psikolog). Pengingat H-1 cukup melalui Dashboard + Google Calendar (tanpa lonceng H-1 terpisah).
- **Alur Operasional Konseling & Psikotes:** Ruang kerja terpadu *viewport-locked* pada **Layanan Konseling** (6 tab tahap + toolbar filter `Jenis Formulir` termasuk `Biography Form (English)`, `Media Konseling`, & `Date Range Picker` + modal 4-kolom + tombol `+ Buat Booking` sesi lanjutan klien lama khusus Admin) dan **Layanan Psikotes** (pemisahan bersih `Daftar Perusahaan` vs `Daftar Klien` tanpa record klien bayangan, 4 jalur buat booking kontekstual: `Industri` termasuk `+ Tambah Manual` & `+ Tautkan Formulir Susulan`, `Bakat Minat Biasa`, `MNA` tanpa FRH dengan auto-record `Daftar Klien` & `Nama PIC` autocomplete, serta `Konseling Psikotes` dari daftar klien konseling; jadwal Psikotes **tanggal saja tanpa jam** + *all-day* Google Calendar), default filter **bulan kalender berjalan (tgl 1 s.d. akhir bulan)** pada arsip `Selesai`/`Terkirim`, otomatisasi tahap `Konseling Selesai` (toleransi 30 menit + lunas), *sequential gate* dengan centang sederhana (tanpa wajib bukti), izin pengiriman **Softcopy sebelum lunas** pada skema Reguler (`v`), jalur prioritas `KILAT`, kirim batch 1 resi (ongkir ditanggung internal UC PSC / *out-of-scope*), penagihan peserta hadir saja, multi-KILAT per psikolog, overtime kelipatan jam 1 sesi penuh, reschedule psikolog aman (< 24 jam), dan konseling internal UC/HCM (`I`).
- **Pembayaran Ringkas (Opsi A), Rekap Bulanan, & Export Excel Finance:** Status pembayaran 3 pilihan (`Belum Bayar`, `Menunggu Bayar`, `Lunas`), tarif resmi otomatis terkunci katalog UC PSC tanpa kolom detail Finance manual maupun wajib ketik `audit_reason` pada booking, cut-off bulanan resmi tgl 1 s.d. akhir bulan kalender dengan pintasan `Bulan Ini` & `Bulan Lalu`, rekap semua skema / `I` & `R` per bulan pelaksanaan layanan (termasuk **Overtime** dan **penalti Reschedule `< 24 Jam`** untuk klien Internal UC `I`), 1 kolom `Total Biaya`, serta export `.xlsx` ringkas 5 kolom (`No`, `Tanggal`, `Nama`, `Jenis Psikotes / Layanan`, `Biaya (Rp)`).
- **Kelola Penugasan, Rekap Fee Asisten (`Long`/`Short`), Kalender, Hari Libur UC, & GCal OAuth Per-User:** Beban tugas real-time, tab **Rekap Fee Bulanan** per kandidat hadir (`Tester`, `Skorer Manual`, `Skorer Software`, `Editor` dipecah **`Long` vs `Short`**), reassign tugas, kalender operasional, fitur **Kelola Hari Libur & Cuti Bersama UC** (khusus Admin di halaman Kalender, otomatis memundurkan SLA hari kerja Psikotes), serta sinkronisasi event GCal per-user (menunggu konfigurasi Client ID/Secret produksi).
- **Hak Akses Backend & Filter Data 3 Role:** Middleware, `Policy`, `visibleToUser`, penyembunyian menu Administrasi dan penguncian pembuatan/edit booking, input jam selesai, catatan sesi konseling, `Approval`, `Tandai Kilat Terkirim`, `Bayar`, & `Hari Libur & Cuti` khusus **Admin**.
- **Master Data Perusahaan:** Menu web **Daftar Perusahaan** & **Detail Perusahaan** (`/daftar-perusahaan`) beserta modal tambah cepat pada *Buat Booking Psikotes* telah aktif (Admin & Staff dapat tambah/edit, hapus khusus Admin; `No. WA PIC`, `NIB`, dan `NPWP` opsional sesuai konfirmasi Kak Ayu). Entitas perusahaan tidak lagi membuat baris bayangan di *Daftar Klien*.

### 10.2 Fitur Wajib yang Belum Dibangun (*Backlog Utama*)

| No | Fitur | Kondisi Saat Ini | Target Kebutuhan & Arah Implementasi | Status |
|---|---|---|---|---|
| **1** | **Keputusan Arsitektur & Pengamanan Formulir Publik (Wajib Email + Isolasi Domain)** | Menggunakan Formulir Web Mandiri (`/daftar/*`, tanpa ketergantungan Google Form + Apps Script). Seluruh 7 form mewajibkan input & validasi `email` aktif, dilindungi middleware `EnforceDomainBoundary` (isolasi `APP_DOMAIN` vs `FORM_DOMAIN` sehingga `/login` & rute internal mengembalikan `404` pada domain formulir publik), `ProtectPublicForm` (*honeypot* `website_url`, `X-Robots-Tag: noindex`, `X-Frame-Options: DENY`), *rate limiting* `throttle:public-forms` (10 req/menit per IP), proteksi anti *brute-force* login (maks. 5 percobaan gagal/menit per akun + 10 req/menit per IP), serta proteksi `/daftar/sukses/{ticket}` tanpa kebocoran data pendaftar terakhir. | Wajib `email` aktif di seluruh 7 form + isolasi host/subdomain portal operasional vs formulir publik + proteksi anti-spam & anti *brute-force*. | **Selesai** |
| **2** | **Sistem Notifikasi Formulir Masuk (Email/WA & Log In-App)** | Telah terimplementasi penuh: notifikasi in-app (`form_notifications`) dan email otomatis HTML + plain-text via SMTP (`IncomingClientFormMail`, non-blocking, tracking `sent`/`failed`/`skipped`, kirim ulang email, preferensi opt-out per akun di `/profil-saya?tab=pengaturan`, & saklar global `INCOMING_FORM_EMAIL_ENABLED`); Lonceng Notifikasi real-time di topbar (polling, unread badge, popover, tandai dibaca, auto-open modal); halaman **Log Formulir Masuk** (`/log-formulir-masuk`) dengan 5 kartu ringkasan, pencarian/filter, sorting 3-mode, Modal Tindak Lanjut (`Baru`, `Sudah Dibaca`, `Konfirmasi Jadwal`, `Sudah Dibooking` auto-sync booking), Unsaved Changes Guard, serta tombol cepat `wa.me` untuk menghubungi klien dan koordinasi tim (khusus Admin & Staff; `403` untuk Psikolog). | **(a)** Kirim notifikasi otomatis (minimal **Email** via SMTP ke semua Admin & Staff, serta opsi **WhatsApp Gateway** atau tombol cepat `wa.me` ke tim) setiap ada submit di `/daftar/*`; **(b)** **Lonceng Notifikasi** real-time (unread badge) di header aplikasi; **(c)** Halaman/panel **Log Formulir Masuk** dengan status tindak lanjut (`Baru`, `Sudah Dibaca`, `Konfirmasi Jadwal`, `Sudah Dibooking`) untuk membantu Admin/Staff segera menghubungi staf/psikolog terkait ketersediaan jadwal. | **Selesai** |
| **3** | **Finalisasi Operasional Psikotes Gelombang 4 & 5 *(Konfirmasi 7 Des 2026)*** | Seluruh 5 butir telah terimplementasi dan terverifikasi (`KakAyuConfirmedWorkflowTest`, `ColorConsistencyGuardTest`, `RouteSmokeTest` — 20/20 lulus): tab `Daily Psikotes` dihapus; matriks baku 5 peran dinamis per paket/metode aktif (+ toggle custom opsional); 3 alur checklist progres otomatis (`Konseling Psikotes` 1 tahap `Skoring`, `MNA`/`Non-Industri Short Online` 4 tahap `Skoring → Editing → Approval → Kirim`, & Reguler lengkap); Admin & Staff dapat mencentang `Draft HPP` sementara role `psikolog` dikunci *read-only*; serta `Rekap Fee Bulanan` menggabungkan tarif MNA & Konseling Psikotes ke `Short` dengan label jenis paket tertulis jelas di logbook. | **(a)** Hapus tab `Daily Psikotes`; **(b)** Terapkan matriks baku 5 peran otomatis per paket & metode (+ toggle custom opsional); **(c)** Terapkan 3 alur checklist (`Konseling Psikotes` 1 tahap `Skoring`, `MNA/Non-Industri Short Online` 4 tahap `Skoring → Editing → Approval → Kirim`, & Reguler lengkap); **(d)** Izinkan Admin & Staff mencentang `Draft HPP` dan jadikan akun `psikolog` murni *read-only* opsional; **(e)** Gabungkan tarif MNA & Konseling Psikotes ke hitungan `Short` di `Rekap Fee Bulanan` dengan label jenis paket tetap tertulis jelas di logbook. | **Selesai** |
| **4** | **Tampilan UI Khusus per Role (`staff` & `psikolog` Opsional *Read-Only*)** | Seluruh komponen workspace khusus per role telah terimplementasi dan terverifikasi (`RoleWorkspaceAccessTest`, `KakAyuConfirmedWorkflowTest`, `ColorConsistencyGuardTest`, `RouteSmokeTest` — 23/23 lulus, 297 assertions): **(a) Staff** mendapatkan KPI & Tab **`Tugas Psikotes Saya`** di Dashboard (dengan grafik *Analitik & Visualisasi* tetap tampil), filter *Log Aktivitas* tanpa kategori `keuangan`/`keamanan`, tombol filter cepat **`Hanya Tugas Saya`** di Layanan Psikotes, serta penghapusan penuh seluruh elemen/kolom finansial & pembayaran (Dashboard, Layanan Psikotes, Detail Psikotes, Layanan Konseling + Drawer, Detail Sesi Step 3, Detail Klien, & global modal booking); **(b) Psikolog (Opsional *Read-Only*)** mendapatkan Dashboard ringkas 4 KPI personal + daftar **`Jadwal & Peserta Bagian Saya (Lihat-Saja)`** & **`Agenda Terdekat`** (tanpa Log Aktivitas & tanpa Analitik), sidebar bersih 5 menu personal, serta penguncian 100% *read-only* di UI maupun backend (`403` untuk tambah/edit/hapus catatan klien di `ClientController`). | Merancang **workspace khusus yang ringkas dan fokus**: **(a) Staff (Pengguna Aktif Utama bersama Admin)** fokus ke antrean formulir masuk, revisi typo biodata klien, jadwal keseluruhan, dan centang *Psikotes Checklist* (`Tester`/`Skorer`/`Editor`/`Draft HPP`) tanpa distraksi elemen finansial/approval Admin; **(b) Psikolog (Opsional *Read-Only*)** tampilan lihat-saja yang ringkas untuk jadwal Konseling & peserta Psikotes bagiannya sendiri bila suatu saat login. | **Selesai** |

### 10.3 Fitur Penunjang Tambahan yang Direkomendasikan (*Nice-to-Have / Pra-Produksi*)
1. **Lupa / Reset Password via Email (`Forgot Password`):** Mekanisme reset kata sandi mandiri untuk akun Admin, Staff, dan Psikolog (saat ini baru tersedia ubah password setelah login di `/profil-saya`).
2. **Alat Bantu Konfirmasi Ketersediaan Jadwal Cepat (*Quick Availability & WA Template*):** Ringkasan slot jadwal psikolog/Ruang 2133 yang kosong + generator pesan WhatsApp siap-kirim agar Admin/Staff dapat langsung menanyakan ketersediaan jadwal ke tim begitu formulir baru masuk.
3. **Alur Persiapan Produksi (*Deployment Checklist*):**
   - **Infrastruktur Hosting (Opsi Utama — VPS Mandiri):** Karena ICT UC belum menyediakan server/hosting dan 2 PC admin kantor dimatikan di luar jam kerja (sementara 7 formulir publik klien harus online 24/7), direkomendasikan **VPS mandiri** (Laravel + PostgreSQL + penyimpanan media lokal `MEDIA_DISK=public` dengan backup harian otomatis ke Google Drive UC PSC) beserta domain mandiri / DNS *A-Record* dengan HTTPS aktif (`APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`). *(Alternatif bila memakai Cloud PaaS seperti Railway/Render: gunakan Managed PostgreSQL + Cloud Object Storage seperti Cloudflare R2 / S3 / Supabase Storage).*
   - Pengaturan `MAIL_*` (SMTP) di environment server untuk notifikasi formulir masuk & reset password.
   - Pengisian `GOOGLE_CLIENT_ID` & `GOOGLE_CLIENT_SECRET` di Google Cloud Console untuk mengaktifkan OAuth Google Calendar per-user.
