# Daftar Pertanyaan untuk Kak Ayu (Tim UC PSC)

Dokumen ini menyimpan kumpulan pertanyaan konfirmasi operasional yang perlu ditanyakan ke **Kak Ayu** sebelum fitur/penyesuaian terkait diimplementasikan. Pertanyaan baru bisa terus ditambahkan ke daftar ini selama proses pengembangan berjalan.

---

## Draf Pesan Siap Copy-Paste ke WhatsApp

Halo Kak Ayu, izin tanya beberapa hal singkat ya Kak biar alur data dan tampilan laporan di website UC PSC nanti pas sama cara kerja tim 🙏

1. **Tanggal Cut-off Rekap Bulanan Kinerja (Tunjangan/Bonus)**
   Untuk rekap bulanan operasional yang dipakai dasar penentuan tunjangan/bonus kelebihan beban kerja tim sebelum gajian tanggal 25, biasanya hitungannya pakai **tanggal 1 s.d. akhir bulan** (misal rekap November masuk payroll 25 Desember), atau pakai **cut-off pertengahan bulan** (misal tgl 21–20 / tgl 26–25)?

2. **Tampilan Data Layanan yang Sudah Selesai**
   Di halaman Dashboard, Layanan Konseling, dan Layanan Psikotes, apakah lebih nyaman kalau data yang **sudah selesai / terkirim** default-nya hanya menampilkan **bulan ini** saja (supaya tidak menumpuk ratusan data lama, dan tetap ada filter untuk buka bulan lalu / semua periode)? Untuk antrean aktif dan yang belum bayar tetap tampil semua agar tidak ada yang terlewat.

3. **Rekap Beban Kerja Karyawan (Psikolog & Staff)**
   Selain jumlah sesi/kandidat yang ditangani per bulan, apakah ada komponen khusus lain yang biasa dicatat Kak Ayu saat menghitung kelebihan beban kerja/kompensasi (misal lembur/overtime, kandidat KILAT, atau peran spesifik seperti penguji/skorer/editor)?

4. **Klien Lama Mengisi Formulir Baru (Data Baru vs Typo)**
   Kalau klien lama daftar lagi dan mengisi formulir baru dengan alamat/email/pekerjaan yang berbeda dari data lamanya (bisa karena memang pindah rumah/kerja, atau karena klien typo), untuk **biodata profil di website** (arsip formulir aslinya tetap utuh/permanen) lebih nyaman **otomatis terganti**, **tetap pakai data lama (Admin edit manual kalau perlu)**, atau **muncul pilihan centang supaya Admin pilih sendiri mana yang mau di-update**?

5. **Pencocokan Klien Lama (Ganti No. HP / Beda Penulisan Nama)**
   Apakah sering ada klien lama yang daftar ulang tapi ganti nomor HP (email masih sama) atau nulis namanya sedikit beda (misal dulu `M. Ilham`, sekarang `Muhammad Ilham` atau tambah gelar)? Kalau iya, apakah oke kalau sistem otomatis mengenali sebagai klien lama selama **No. HP atau Email + Tanggal Lahir** sama dan namanya mirip (sementara kakak-beradik yang pakai HP orang tua sama tetap dipisah)?

6. **Format Input No. HP untuk Klien WNA / Luar Negeri**
   Apakah cukup sering ada klien WNA (yang isi *Biography Form English*) memakai nomor HP luar negeri (misal `+65`, `+61`, `+1`)? Untuk kolom No. HP di formulir dan website lebih nyaman **tetap 1 kotak simpel** saja, atau pakai **pilihan kode negara (`+62`, `+65`, dll.)**?

7. **Penanganan Jika Terjadi Profil Klien Dobel**
   Seandainya suatu saat tetap kejadian 1 orang tercatat jadi 2 profil di Daftar Klien (misal klien lama daftar ulang dengan nomor HP baru sekaligus email baru), apakah tim UC PSC butuh fitur **Gabungkan Profil Klien** khusus Admin supaya riwayatnya menyatu, atau jarang sekali kejadian sehingga belum perlu?

8. **Formulir, Booking, & Penagihan Konseling Pasangan (Pra-Nikah / Pernikahan)**
   Untuk Konseling Pra-Nikah dan Pernikahan, di UC PSC biasanya cukup **1 pihak saja** yang mengisi 1 formulir (karena di dalamnya sudah ada kolom data pasangan), atau **kedua pasangan wajib mengisi formulir masing-masing**? Kalau masing-masing mengisi (masuk 2 formulir terpisah), apakah saat bikin jadwal kedua formulir itu langsung digabung (*batch*) ke **1 booking bersama** dengan **1 tagihan sesi pasangan**?

9. **Formulir untuk Sesi Lanjutan Konseling**
   Kalau klien konseling lama ingin lanjut ke sesi berikutnya (sesi ke-2, ke-3, dst.), apakah klien tetap **wajib mengisi formulir lagi** setiap mau sesi baru, atau **tidak perlu isi formulir ulang** (cukup pakai data awal dan langsung dibuatkan jadwal baru)?

10. **Detail Kolom Pembayaran di Web**
    Saat ini di form pembayaran ada pilihan status (`Belum Bayar`, `Pengajuan Nota ke Finance`, `Menunggu Bayar (VA)`, `Lunas`) plus kolom **No. Invoice**, **No. VA**, **Nominal Final Finance**, dan **Catatan Bukti Transfer**. Apakah semua itu memang dibutuhkan tim Admin untuk dicatat di web, atau lebih nyaman dipangkas jadi yang simpel saja (misal cukup status `Belum Bayar / Menunggu Bayar / Lunas` dan Nominal Final)?

11. **Pembatalan Konseling yang Sudah Lunas**
    Kalau klien konseling pribadi sudah lunas H-1 lalu **batal total** (bukan reschedule), kebijakannya uangnya **hangus**, **bisa refund lewat Finance**, atau **bisa jadi deposit** untuk sesi lain?

12. **Overtime / Reschedule Mendadak untuk Klien Internal UC (`I`)**
    Kalau klien **Internal UC / HCM (`I`)** kena **overtime** atau **reschedule mendadak < 24 jam**, apakah biaya tambahannya ikut masuk ke **Rekap Bulanan (`I`)**, atau ditagihkan langsung secara pribadi ke kliennya?

13. **Status Setelah Rekap Bulanan (`I` / `R`) Dikirim ke Finance**
    Setelah file Excel **Rekap Bulanan (`I` / `R`)** dikirim ke UC Finance di akhir bulan, apakah tugas UC PSC sudah dianggap **selesai**, atau UC Finance biasanya konfirmasi balik saat sudah dibayar sehingga perlu tombol **Tandai Lunas** per bulan di web?

14. **Ongkir Hardcopy Psikotes**
    Untuk pengiriman **Hardcopy** laporan psikotes ke perusahaan/klien, apakah ongkos kirimnya ikut ditagihkan di invoice Finance (perlu kolom catatan/nominal di web) atau diurus terpisah di luar pencatatan web?

Terima kasih banyak Kak Ayu 🙏

---

## Catatan Desain Sementara (Pending Implementasi)

> **Status:** Ditunda menunggu konfirmasi Kak Ayu (diperbarui 29 November 2026)

### Topik 1: Filter Periode Waktu & Paginasi Lintas Halaman
- **Antrean Kerja Aktif (Tetap All-Time — Jangan Di-reset):**
  - Dashboard: 6 KPI aktif (*Belum Terbooking, Menunggu Jadwal, Terbooking, Sedang Berjalan, KILAT & SLA, Belum Bayar*) + tab rinciannya.
  - Layanan Konseling & Layanan Psikotes: section antrean aktif & tagihan belum bayar.
- **Arsip Layanan Selesai (Default Periode Aktif — Menunggu Konfirmasi Cut-off):**
  - Dashboard: KPI & tab *Layanan Selesai* (sinkron 1-to-1 dengan Konseling + Psikotes).
  - Layanan Konseling (*Selesai*) & Layanan Psikotes (*Terkirim*): filter periode di toolbar (`Bulan Ini`, `Bulan Lalu`, `3 Bulan`, `Tahun Ini`, `Semua`).
- **Pusat Rekap & Beban Kerja (Payroll Tgl 25):**
  - *Rekap Bulanan (I/R)* & *Kelola Penugasan*: tambah opsi `Bulan Lalu` (1 klik) dan **Rentang Tanggal Custom (`Dari – Sampai`)** untuk mengakomodasi cut-off payroll maupun keterlambatan pelaporan kinerja.
- **Log & Arsip Formulir:**
  - *Log Formulir Masuk*, *Hasil Formulir Klien*, & *Log Aktivitas Users*: default `30 Hari Terakhir` + filter rentang tanggal + paginasi.
- **Master Data (Tetap All-Time Tanpa Filter Waktu):**
  - *Daftar Klien* (tambah paginasi agar ringan), *Daftar Perusahaan*, *Psikolog*, *Kelola Akun Tim*.

### Topik 2: Pembaruan Biodata Klien Lama, Pencocokan Identitas, & Format No. HP WNA
- **Prinsip yang Sudah Diterapkan (28 November 2026):**
  - Arsip formulir masuk (`client_forms`) kini bersifat **permanen (*immutable / read-only*)** dan terpisah dari data master website (`clients`). Perubahan Biodata Klien di website tidak lagi menimpa arsip formulir asli.
- **Menunggu Konfirmasi Kak Ayu sebelum Implementasi:**
  1. **Kebijakan update biodata saat klien lama kirim formulir baru:**
     - *Opsi A:* Auto-overwrite semua field (perilaku saat ini).
     - *Opsi B:* Fill-empty-only (hanya isi field kosong, tidak menimpa data lama).
     - *Opsi C (Rekomendasi):* Fill-empty-only + panel perbandingan di Modal Berkas Formulir (khusus Admin/Staff, hanya muncul jika ada perbedaan) dengan checkbox per-field dan tombol `Terapkan Pilihan ke Biodata Klien`.
  2. **Pencocokan klien lama lebih cerdas (`Client::resolveForFormSubmission`):**
     - Tambah **Email** sebagai kunci pencocokan selain **No. HP** (dengan normalisasi pembanding belakang layar yang aman WNI `08`=`628` & WNA tanpa mengubah kode negara lain).
     - Penanganan variasi nama (gelar akademik, singkatan inisial seperti `M.` ↔ `Muhammad`) dengan syarat pengunci **Tanggal Lahir (`dob`) sama persis** agar kakak-beradik yang memakai HP/email orang tua yang sama tetap terpisah.
  3. **Tampilan field No. HP di 7 formulir publik & web:**
     - *Pilihan 1:* Tetap 1 kotak simpel (rapikan placeholder *Biography Form English* + normalisasi di belakang layar).
     - *Pilihan 2:* Split dropdown kode negara (`+62`, `+65`, `+61`, `+1`, dll.) + input nomor.
  4. **Penanganan profil klien dobel (opsional):**
     - Menunggu konfirmasi apakah Admin membutuhkan fitur *Gabungkan Profil Klien (Merge)* untuk menyatukan riwayat formulir & layanan jika klien lama daftar ulang dengan HP baru sekaligus email baru.

### Topik 3: Alur Konseling Pasangan (Pra-Nikah & Pernikahan — 1 vs 2 Formulir / Batch)
- **Kondisi Saat Ini:** 1 formulir pasangan = 1 `client_name` gabungan (`Pengisi & Pasangan`) = 1 booking = 1 tagihan.
- **Skenario Jika Kak Ayu Konfirmasi Kedua Pasangan Mengisi Masing-Masing (2 Formulir Terpisah / Mini-Batch):**
  1. Kolom **Nama Pendaftar** di *Log Formulir Masuk* & *Hasil Respon Formulir* diubah menjadi **1 nama pendaftar utama saja** per baris (bukan `A & B`), agar jelas membedakan formulir pihak A vs pihak B.
  2. Saat penjadwalan **Booking Konseling Pasangan**, Admin butuh cara menggabungkan (*batch*) **2 formulir (pihak A & pihak B) ke 1 sesi booking bersama** — baik melalui tombol **`+ Buat Booking`** di head card *Formulir Belum Dibooking* Layanan Konseling (memilih beberapa formulir seperti di Psikotes) maupun opsi **Tautkan Formulir Pasangan** di dalam modal *Buat Booking*.
  3. **Penagihan:** tetap 1 invoice/biaya sesi pasangan (bukan ditagih 2× per orang), menunggu konfirmasi Kak Ayu.

### Topik 4: Kebutuhan Formulir Ulang pada Sesi Lanjutan Konseling & Tombol `+ Buat Booking` Konseling
- **Kondisi Sementara:** Tombol `+ Buat Booking` di halaman *Layanan Konseling* disembunyikan sementara, sedangkan di *Layanan Psikotes* tombol `+ Buat Booking` ditempatkan di head card tabel *Formulir Belum Dibooking*.
- **Menunggu Konfirmasi Kak Ayu:**
  - Jika **sesi lanjutan wajib isi formulir baru** AND **pasangan cukup 1 formulir**, maka seluruh booking konseling berasal 1-to-1 dari *Formulir Belum Dibooking* (tombol `+ Buat Booking` tidak diperlukan di Layanan Konseling).
  - Jika **sesi lanjutan tidak perlu isi formulir ulang** ATAU **konseling pasangan masuk sebagai 2 formulir yang harus di-*batch***, maka tombol **`+ Buat Booking`** ditaruh di head card *Formulir Belum Dibooking* Layanan Konseling (mendukung centang multi-form pasangan maupun pilih klien lama untuk sesi lanjutan).

### Topik 5: Penyederhanaan Kolom Pembayaran & Aturan Finansial Lanjutan (UC Finance)
- **Menunggu Konfirmasi Kak Ayu (Poin #10–#14):**
  - **Penyederhanaan Form Pembayaran:** Menentukan apakah status detail (`Pengajuan Nota ke Finance`, `Menunggu Bayar (VA)`) serta kolom `No. Invoice`, `No. VA`, dan `Catatan Bukti Transfer` tetap dipertahankan atau diringkas.
  - **Pembatalan Konseling Lunas:** Menentukan status finansial saat cancel total setelah lunas H-1 (`Hangus`, `Refund Finance`, atau `Deposit`).
  - **Overtime & Reschedule Klien Internal UC (`I`):** Menentukan apakah biaya tambahan ikut masuk `Rekap Bulanan (I)` atau ditagih personal.
  - **Penutupan Rekap Bulanan (`I` / `R`):** Menentukan apakah diperlukan tombol `Tandai Rekap Lunas` per bulan setelah file Excel dikirim ke UC Finance.
  - **Ongkir Hardcopy Psikotes:** Menentukan apakah ongkos kirim dicatat di web atau diurus di luar sistem.
