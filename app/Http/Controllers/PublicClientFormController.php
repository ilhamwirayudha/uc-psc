<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Client;
use App\Models\ClientForm;
use App\Services\IncomingFormNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PublicClientFormController extends Controller
{
    private const COMPLETED_COOKIE_NAME = 'ucpsc_completed_forms';
    private const COMPLETED_COOKIE_MINUTES = 60;
    private const DISMISSED_TICKET_CACHE_PREFIX = 'ucpsc_dismissed_ticket:';

    private function dismissTicket(?string $ticketNumber): void
    {
        if (is_string($ticketNumber) && $ticketNumber !== '') {
            Cache::put(
                self::DISMISSED_TICKET_CACHE_PREFIX . $ticketNumber,
                true,
                now()->addMinutes(self::COMPLETED_COOKIE_MINUTES + 10)
            );
        }
    }

    private function isTicketDismissed(string $ticketNumber): bool
    {
        return Cache::has(self::DISMISSED_TICKET_CACHE_PREFIX . $ticketNumber);
    }

    /**
     * Ambil daftar tiket selesai milik browser pengunjung dari sesi & cookie HttpOnly terenkripsi
     * yang masih berada dalam batas waktu aktif (60 menit sejak pengiriman).
     *
     * @return array<string, array{ticket: string, expires_at: int}>
     */
    private function getCompletedTickets(Request $request, bool &$hadExpired = false): array
    {
        $now = now()->timestamp;
        $defaultExpiry = now()->addMinutes(self::COMPLETED_COOKIE_MINUTES)->timestamp;
        $tickets = [];
        $hadExpired = false;

        $ingest = function ($source) use (&$tickets, &$hadExpired, $now, $defaultExpiry): void {
            if (!is_array($source)) {
                return;
            }

            foreach ($source as $formType => $entry) {
                if (!is_string($formType) || $formType === '' || isset($tickets[$formType])) {
                    continue;
                }

                if (is_array($entry)) {
                    $ticket = $entry['ticket'] ?? null;
                    $expiresAt = isset($entry['expires_at']) ? (int) $entry['expires_at'] : 0;

                    if (!is_string($ticket) || $ticket === '') {
                        continue;
                    }

                    if ($expiresAt <= $now || $this->isTicketDismissed($ticket)) {
                        $hadExpired = true;
                        continue;
                    }

                    $tickets[$formType] = [
                        'ticket' => $ticket,
                        'expires_at' => $expiresAt,
                    ];
                } elseif (is_string($entry) && $entry !== '') {
                    if ($this->isTicketDismissed($entry)) {
                        $hadExpired = true;
                        continue;
                    }
                    // Kompatibilitas format lama (string tiket langsung tanpa timestamp)
                    $tickets[$formType] = [
                        'ticket' => $entry,
                        'expires_at' => $defaultExpiry,
                    ];
                }
            }
        };

        $ingest($request->session()->get('public_form_completed', []));

        $rawCookie = $request->cookie(self::COMPLETED_COOKIE_NAME);
        if (is_string($rawCookie) && $rawCookie !== '') {
            $decoded = json_decode($rawCookie, true);
            $ingest($decoded);
        }

        return $tickets;
    }

    /**
     * Simpan atau hapus daftar tiket selesai di sesi & cookie HttpOnly terenkripsi (TTL 60 menit).
     *
     * @param array<string, array{ticket: string, expires_at: int}> $tickets
     */
    private function persistCompletedTickets(Request $request, array $tickets): void
    {
        if (empty($tickets)) {
            $request->session()->forget('public_form_completed');
            Cookie::queue(Cookie::forget(self::COMPLETED_COOKIE_NAME, '/'));
            return;
        }

        $now = now()->timestamp;
        $maxExpiresAt = max(array_map(fn ($item) => (int) ($item['expires_at'] ?? $now), $tickets));
        $remainingMinutes = max(1, (int) ceil(($maxExpiresAt - $now) / 60));

        $request->session()->put('public_form_completed', $tickets);
        Cookie::queue(
            cookie(
                self::COMPLETED_COOKIE_NAME,
                json_encode($tickets, JSON_UNESCAPED_UNICODE),
                min(self::COMPLETED_COOKIE_MINUTES, $remainingMinutes),
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'lax'
            )
        );
    }

    /**
     * Tampilkan formulir pendaftaran atau pertahankan halaman terima kasih
     * selama klien belum memilih "Isi Baru" (?baru=1), menekan "Tutup", atau melewati batas 60 menit.
     */
    private function showFormOrCompleted(Request $request, string $formType, string $viewName)
    {
        $hadExpired = false;
        $tickets = $this->getCompletedTickets($request, $hadExpired);

        if ($request->boolean('baru')) {
            $this->dismissTicket($tickets[$formType]['ticket'] ?? null);
            unset($tickets[$formType]);
            $this->persistCompletedTickets($request, $tickets);
            return view($viewName);
        }

        if ($hadExpired) {
            $this->persistCompletedTickets($request, $tickets);
        }

        $completedTicket = $tickets[$formType]['ticket'] ?? null;
        if (is_string($completedTicket) && $completedTicket !== '') {
            if (ClientForm::where('ticket_number', $completedTicket)->exists()) {
                return redirect()->route('public.client-form.success', ['ticket' => $completedTicket]);
            }
            unset($tickets[$formType]);
            $this->persistCompletedTickets($request, $tickets);
        }

        return view($viewName);
    }

    /**
     * Simpan status selesai di sesi & cookie terenkripsi (berlaku 60 menit),
     * kirim notifikasi formulir masuk ke Admin & Staff setelah transaksi commit, lalu arahkan ke halaman Terima Kasih.
     */
    private function markFormCompleted(Request $request, string $formType, string $ticketNumber, ?ClientForm $clientForm = null)
    {
        $submittedForm = $clientForm ?? ClientForm::where('ticket_number', $ticketNumber)->first();
        if ($submittedForm) {
            app(IncomingFormNotificationService::class)->notifyNewSubmission($submittedForm);
        }

        $tickets = $this->getCompletedTickets($request);
        $tickets[$formType] = [
            'ticket' => $ticketNumber,
            'expires_at' => now()->addMinutes(self::COMPLETED_COOKIE_MINUTES)->timestamp,
        ];
        $this->persistCompletedTickets($request, $tickets);

        return redirect()->route('public.client-form.success', ['ticket' => $ticketNumber]);
    }

    /**
     * Lepas status selesai saat klien secara eksplisit mengklik tombol "Tutup".
     */
    public function clearCompleted(Request $request)
    {
        $formType = $request->input('form_type');
        $tickets = $this->getCompletedTickets($request);

        if (is_string($formType) && $formType !== '') {
            $this->dismissTicket($tickets[$formType]['ticket'] ?? null);
            unset($tickets[$formType]);
            $this->persistCompletedTickets($request, $tickets);
        } else {
            foreach ($tickets as $entry) {
                $this->dismissTicket($entry['ticket'] ?? null);
            }
            $this->persistCompletedTickets($request, []);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Validasi field checkbox "Bagaimana Anda Mengetahui Tentang UCPSC?" (mendukung array checkbox + "Yang lain" maupun string legacy).
     */
    private function sumberInfoValidationRules(): array
    {
        $rawSumber = request()->input('sumber_info');
        $hasOther = false;
        if (is_array($rawSumber)) {
            $hasOther = in_array('Yang lain', $rawSumber, true) || in_array('Lainnya', $rawSumber, true);
        } elseif (is_string($rawSumber)) {
            $hasOther = in_array(trim($rawSumber), ['Yang lain', 'Lainnya'], true);
        }

        return [
            'sumber_info' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_array($value)) {
                        $clean = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $value), fn ($v) => $v !== ''));
                        if (count($clean) === 0) {
                            $fail('Silakan pilih minimal satu opsi dari mana Anda mengetahui tentang UCPSC.');
                        }
                    } elseif (!is_string($value) || trim($value) === '') {
                        $fail('Silakan pilih dari mana Anda mengetahui tentang UCPSC.');
                    }
                },
            ],
            'sumber_info_lainnya' => $hasOther
                ? ['required', 'string', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Pesan validasi generik Bahasa Indonesia agar seluruh 6 formulir berbahasa Indonesia
     * tidak pernah menampilkan pesan error default berbahasa Inggris dari Laravel.
     *
     * @param array<string, string> $overrides
     * @return array<string, string>
     */
    private function indonesianValidationMessages(array $overrides = []): array
    {
        return array_merge([
            'required' => 'Kolom :attribute wajib diisi.',
            'required_without' => 'Kolom :attribute wajib diisi.',
            'string' => 'Format isian :attribute harus berupa teks.',
            'max' => 'Isian :attribute maksimal :max karakter.',
            'max.string' => 'Isian :attribute maksimal :max karakter.',
            'email' => 'Format alamat email pada :attribute tidak valid.',
            'date' => 'Format tanggal pada :attribute tidak valid.',
            'in' => 'Pilihan pada :attribute tidak valid.',
            'regex' => 'Format isian :attribute tidak valid.',
        ], $overrides);
    }

    /**
     * Label atribut Bahasa Indonesia yang rapi untuk pesan validasi formulir publik.
     *
     * @return array<string, string>
     */
    private function indonesianValidationAttributes(): array
    {
        return [
            'consent_agree' => 'Lembar Persetujuan',
            'nama_lengkap' => 'Nama Lengkap',
            'jenis_kelamin' => 'Jenis Kelamin',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'tempat_tanggal_lahir' => 'Tempat & Tanggal Lahir',
            'urutan_kelahiran' => 'Urutan Kelahiran',
            'alamat' => 'Alamat',
            'alamat_sekarang' => 'Alamat Sekarang',
            'asal_kota' => 'Asal Kota',
            'phone' => 'Nomor Telepon / WhatsApp',
            'email' => 'Email',
            'agama' => 'Agama',
            'suku_bangsa' => 'Suku Bangsa',
            'pendidikan_terakhir' => 'Pendidikan Terakhir',
            'pekerjaan' => 'Pekerjaan',
            'pekerjaan_saat_ini' => 'Pekerjaan Saat Ini',
            'posisi_dituju' => 'Posisi yang Dituju',
            'status_perkawinan' => 'Status Perkawinan',
            'status_pernikahan_ortu' => 'Status Pernikahan Orang Tua',
            'pernikahan_ke' => 'Pernikahan Ke-',
            'jumlah_anak' => 'Jumlah Anak',
            'jam_tidur' => 'Jam Tidur',
            'kontak_darurat' => 'Kontak Darurat',
            'pernah_konseling' => 'Riwayat Konseling Sebelumnya',
            'nama_konselor' => 'Nama Konselor Sebelumnya',
            'nama_konselor_lama' => 'Nama Konselor Sebelumnya',
            'preferensi_konseling' => 'Preferensi Konseling',
            'sumber_info' => 'Sumber Informasi UC PSC',
            'sumber_info_lainnya' => 'Keterangan Sumber Informasi Lainnya',
            'nama_pasangan' => 'Nama Lengkap Pasangan',
            'jenis_kelamin_pasangan' => 'Jenis Kelamin Pasangan',
            'tempat_lahir_pasangan' => 'Tempat Lahir Pasangan',
            'tanggal_lahir_pasangan' => 'Tanggal Lahir Pasangan',
            'urutan_kelahiran_pasangan' => 'Urutan Kelahiran Pasangan',
            'alamat_pasangan' => 'Alamat Pasangan',
            'phone_pasangan' => 'Nomor Telepon Pasangan',
            'email_pasangan' => 'Email Pasangan',
            'agama_pasangan' => 'Agama Pasangan',
            'suku_bangsa_pasangan' => 'Suku Bangsa Pasangan',
            'pendidikan_terakhir_pasangan' => 'Pendidikan Terakhir Pasangan',
            'pekerjaan_pasangan' => 'Pekerjaan Pasangan',
            'pernikahan_pasangan_ke' => 'Pernikahan Pasangan Ke-',
            'jumlah_anak_pasangan' => 'Jumlah Anak Pasangan',
            'tanggal_rencana_pernikahan' => 'Tanggal Rencana Pernikahan',
            'tempat_tanggal_pernikahan' => 'Tempat & Tanggal Pernikahan',
            'lama_pernikahan' => 'Lama Pernikahan',
            'lama_berkenalan' => 'Lama Berkenalan',
            'lama_berpacaran' => 'Lama Berpacaran',
            'nama_ayah' => 'Nama Ayah',
            'usia_ayah' => 'Usia Ayah',
            'pendidikan_ayah' => 'Pendidikan Ayah',
            'pekerjaan_ayah' => 'Pekerjaan Ayah',
            'agama_ayah' => 'Agama Ayah',
            'urutan_kelahiran_ayah' => 'Urutan Kelahiran Ayah',
            'phone_ayah' => 'Nomor Telepon Ayah',
            'pernikahan_ayah_ke' => 'Pernikahan Ayah Ke-',
            'jumlah_anak_ayah' => 'Jumlah Anak Ayah',
            'nama_ibu' => 'Nama Ibu',
            'usia_ibu' => 'Usia Ibu',
            'pendidikan_ibu' => 'Pendidikan Ibu',
            'pekerjaan_ibu' => 'Pekerjaan Ibu',
            'agama_ibu' => 'Agama Ibu',
            'urutan_kelahiran_ibu' => 'Urutan Kelahiran Ibu',
            'phone_ibu' => 'Nomor Telepon Ibu',
            'pernikahan_ibu_ke' => 'Pernikahan Ibu Ke-',
            'jumlah_anak_ibu' => 'Jumlah Anak Ibu',
            'nama_sekolah_1' => 'Nama Sekolah 1',
            'kota_sekolah_1' => 'Kota Sekolah 1',
            'tahun_masuk_sekolah_1' => 'Tahun Masuk Sekolah 1',
            'tahun_keluar_sekolah_1' => 'Tahun Keluar Sekolah 1',
            'keterangan_sekolah_1' => 'Keterangan / Jurusan Sekolah 1',
            'kelebihan_1' => 'Kelebihan Diri 1',
            'kelebihan_2' => 'Kelebihan Diri 2',
            'kelebihan_3' => 'Kelebihan Diri 3',
            'kelemahan_1' => 'Kelemahan Diri 1',
            'kelemahan_2' => 'Kelemahan Diri 2',
            'kelemahan_3' => 'Kelemahan Diri 3',
            'mapel_nilai_tertinggi' => 'Mata Pelajaran Nilai Tertinggi',
            'mapel_nilai_terendah' => 'Mata Pelajaran Nilai Terendah',
            'mata_pelajaran_disukai' => 'Mata Pelajaran yang Disukai',
            'mata_pelajaran_tidak_disukai' => 'Mata Pelajaran yang Tidak Disukai',
            'gaya_belajar' => 'Gaya Belajar',
            'kegiatan_disenangi' => 'Kegiatan yang Disenangi',
            'kegiatan_tidak_disenangi' => 'Kegiatan yang Tidak Disenangi',
            'bidang_pekerjaan_disukai' => 'Bidang Pekerjaan yang Disukai',
            'bidang_pekerjaan_tidak_disukai' => 'Bidang Pekerjaan yang Tidak Disukai',
            'aktivitas_disukai_kurang_mahir' => 'Aktivitas yang Disukai namun Kurang Mahir',
            'aktivitas_tidak_disukai_cukup_mahir' => 'Aktivitas yang Tidak Disukai namun Cukup Mahir',
            'alasan_konseling' => 'Alasan Konseling',
            'kondisi_anak_saat_ini' => 'Kondisi Anak Saat Ini',
            'kondisi_saat_ini' => 'Kondisi Saat Ini',
            'pikiran_negatif' => 'Pikiran Negatif',
            'hal_ingin_ditingkatkan' => 'Hal yang Ingin Ditingkatkan',
            'karakter_anak' => 'Karakter Anak',
            'karakter_kepribadian' => 'Karakter Kepribadian',
            'prestasi_anak' => 'Prestasi Anak',
            'ketakutan_phobia' => 'Ketakutan / Phobia',
            'riwayat_trauma' => 'Riwayat Trauma',
            'riwayat_kesehatan' => 'Riwayat Kesehatan',
            'relasi_ayah' => 'Relasi dengan Ayah',
            'relasi_ibu' => 'Relasi dengan Ibu',
            'relasi_saudara' => 'Relasi dengan Saudara',
            'relasi_teman' => 'Relasi dengan Teman',
            'relasi_pasangan' => 'Relasi dengan Pasangan',
            'relasi_anak' => 'Relasi dengan Anak',
            'jenis_kelamin_ayah' => 'Jenis Kelamin Ayah',
            'alamat_ayah' => 'Alamat Ayah',
            'status_nikah_ayah' => 'Status Pernikahan Ayah',
            'jenis_kelamin_ibu' => 'Jenis Kelamin Ibu',
            'alamat_ibu' => 'Alamat Ibu',
            'status_nikah_ibu' => 'Status Pernikahan Ibu',
            'harapan_pernikahan' => 'Harapan Pernikahan',
            'kelebihan_peran' => 'Kelebihan Peran',
            'kekurangan_peran' => 'Kekurangan Peran',
            'keluhan_hubungan' => 'Keluhan Hubungan',
            'keluhan_utama' => 'Keluhan Utama',
            'kemungkinan_perbaikan' => 'Kemungkinan Perbaikan',
            'hobi' => 'Hobi',
            'cita_cita' => 'Cita-Cita',
            'usaha_cita_cita' => 'Usaha Meraih Cita-Cita',
            'rencana_cita_cita' => 'Rencana Meraih Cita-Cita',
            'tidak_naik_kelas_alasan' => 'Riwayat Tidak Naik Kelas',
            'riwayat_pendidikan_formal' => 'Riwayat Pendidikan Formal',
            'kelebihan_diri' => 'Kelebihan Diri',
            'kekurangan_diri' => 'Kekurangan Diri',
            'deskripsi_diri_bebas' => 'Deskripsi Diri Bebas',
            'ekspektasi_gaji_tunjangan' => 'Ekspektasi Gaji & Tunjangan',
            'tujuan_asesmen' => 'Tujuan Asesmen',
        ];
    }

    /**
     * Normalisasi jawaban checkbox sumber_info + sumber_info_lainnya menjadi string rapi untuk disimpan di answers & client source.
     */
    private function formatSumberInfo(Request $request): string
    {
        $raw = $request->input('sumber_info');
        $otherText = trim((string) $request->input('sumber_info_lainnya', ''));

        if (is_array($raw)) {
            $items = [];
            foreach ($raw as $item) {
                $v = trim((string) $item);
                if ($v === '') {
                    continue;
                }
                if ($v === 'Yang lain' || $v === 'Lainnya') {
                    $items[] = $otherText !== '' ? ('Yang lain: ' . $otherText) : 'Yang lain';
                } else {
                    $items[] = $v;
                }
            }
            return implode(', ', array_unique($items));
        }

        $str = trim((string) $raw);
        if (($str === 'Yang lain' || $str === 'Lainnya') && $otherText !== '') {
            return 'Yang lain: ' . $otherText;
        }
        return $str;
    }

    private function resolveSourceEnum(string $sumberInfo): string
    {
        $lower = strtolower($sumberInfo);
        if (str_contains($lower, 'referensi') || str_contains($lower, 'rujukan') || str_contains($lower, 'teman') || str_contains($lower, 'kerabat')) {
            return 'referral';
        }
        if (str_contains($lower, 'walk_in') || str_contains($lower, 'langsung')) {
            return 'walk_in';
        }
        return 'other';
    }

    /**
     * Display the Child Counseling registration form.
     */
    public function showAnak(Request $request)
    {
        return $this->showFormOrCompleted($request, 'anak', 'public.client-forms.anak');
    }

    /**
     * Store a new Child Counseling registration form submission.
     */
    public function storeAnak(Request $request)
    {
        $validated = $request->validate(array_merge([
            // 1. Informed Consent
            'consent_agree' => 'required|in:Setuju,setuju,1',
            
            // 2. Data Diri Anak
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required|string|max:255',
            'tanggal_lahir' => 'required|date',
            'urutan_kelahiran' => 'required|string|max:255',
            'alamat' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'agama' => 'required|string|max:100',
            'suku_bangsa' => 'required|string|max:100',
            'pendidikan_terakhir' => 'required|string|max:255',
            'status_pernikahan_ortu' => 'required|string|in:Menikah,Bercerai',
            'alasan_konseling' => 'required|string',

            // 3. Data Kondisi Psikologis Anak
            'kondisi_anak_saat_ini' => 'required|string',
            'hal_ingin_ditingkatkan' => 'required|string',
            'karakter_anak' => 'required|string',
            'prestasi_anak' => 'nullable|string',
            'ketakutan_phobia' => 'nullable|string',
            'riwayat_trauma' => 'nullable|string',
            'riwayat_kesehatan' => 'nullable|string',

            // 4. Gambaran Relasi Anak (1-to-1 GForm: Ayah & Ibu wajib)
            'relasi_ayah' => 'required|string',
            'relasi_ibu' => 'required|string',
            'relasi_saudara' => 'nullable|string',
            'relasi_teman' => 'nullable|string',

            // 5. Data Orang Tua (Ayah — 1-to-1 GForm: seluruh 12 field wajib)
            'nama_ayah' => 'required|string|max:255',
            'jenis_kelamin_ayah' => 'required|string|in:Laki-Laki,Perempuan',
            'usia_ayah' => 'required|string|max:100',
            'pendidikan_ayah' => 'required|string|max:255',
            'pekerjaan_ayah' => 'required|string|max:255',
            'agama_ayah' => 'required|string|max:100',
            'urutan_kelahiran_ayah' => 'required|string|max:255',
            'alamat_ayah' => 'required|string',
            'phone_ayah' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'pernikahan_ayah_ke' => 'required|string|max:100',
            'jumlah_anak_ayah' => 'required|string|max:100',
            'status_nikah_ayah' => 'required|string|in:Menikah,Bercerai',

            // 5. Data Orang Tua (Ibu — 1-to-1 GForm: seluruh 12 field wajib)
            'nama_ibu' => 'required|string|max:255',
            'jenis_kelamin_ibu' => 'required|string|in:Laki-Laki,Perempuan',
            'usia_ibu' => 'required|string|max:100',
            'pendidikan_ibu' => 'required|string|max:255',
            'pekerjaan_ibu' => 'required|string|max:255',
            'agama_ibu' => 'required|string|max:100',
            'urutan_kelahiran_ibu' => 'required|string|max:255',
            'alamat_ibu' => 'required|string',
            'phone_ibu' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'pernikahan_ibu_ke' => 'required|string|max:100',
            'jumlah_anak_ibu' => 'required|string|max:100',
            'status_nikah_ibu' => 'required|string|in:Menikah,Bercerai',

            // 6. Lain-Lain
            'pernah_konseling' => 'required|string|in:Ya,Tidak',
            'nama_konselor_lama' => 'nullable|string|max:255',
            'kontak_darurat' => 'required|string|max:2000',
            'preferensi_konseling' => 'required|string|in:Online melalui Zoom,Offline di UCPSC',
        ], $this->sumberInfoValidationRules()), $this->indonesianValidationMessages([
            'sumber_info_lainnya.required' => 'Mohon tuliskan keterangan pada kolom "Yang lain".',
            'consent_agree.required' => 'Anda wajib menyetujui Lembar Persetujuan (Informed Consent) untuk melanjutkan.',
            'consent_agree.in' => 'Anda wajib memilih opsi Setuju pada Lembar Persetujuan.',
            'nama_lengkap.required' => 'Nama lengkap anak wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin anak.',
            'tempat_lahir.required' => 'Tempat lahir anak wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir anak wajib diisi.',
            'urutan_kelahiran.required' => 'Urutan kelahiran anak wajib diisi.',
            'alamat.required' => 'Alamat tinggal anak wajib diisi.',
            'phone.required' => 'Nomor Telp/HP anak atau kontak utama wajib diisi.',
            'phone.regex' => 'Nomor Telp/HP hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'agama.required' => 'Agama/kepercayaan anak wajib diisi.',
            'suku_bangsa.required' => 'Suku bangsa anak wajib diisi.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir anak wajib diisi.',
            'status_pernikahan_ortu.required' => 'Status pernikahan orang tua wajib diisi.',
            'alasan_konseling.required' => 'Alasan anak membutuhkan konseling wajib diisi.',
            'kondisi_anak_saat_ini.required' => 'Gambaran kondisi anak saat ini wajib diisi.',
            'hal_ingin_ditingkatkan.required' => 'Hal-hal yang ingin ditingkatkan wajib diisi.',
            'karakter_anak.required' => 'Karakter kepribadian anak wajib diisi.',
            'relasi_ayah.required' => 'Gambaran relasi anak dengan ayah wajib diisi.',
            'relasi_ibu.required' => 'Gambaran relasi anak dengan ibu wajib diisi.',
            'nama_ayah.required' => 'Nama ayah wajib diisi.',
            'jenis_kelamin_ayah.required' => 'Jenis kelamin ayah wajib dipilih.',
            'usia_ayah.required' => 'Usia ayah wajib diisi.',
            'pendidikan_ayah.required' => 'Pendidikan terakhir ayah wajib diisi.',
            'pekerjaan_ayah.required' => 'Pekerjaan ayah wajib diisi.',
            'agama_ayah.required' => 'Agama/kepercayaan ayah wajib diisi.',
            'urutan_kelahiran_ayah.required' => 'Urutan kelahiran ayah wajib diisi.',
            'alamat_ayah.required' => 'Alamat ayah wajib diisi.',
            'phone_ayah.required' => 'No. Telp/HP ayah wajib diisi.',
            'phone_ayah.regex' => 'Nomor HP ayah hanya boleh berisi angka.',
            'pernikahan_ayah_ke.required' => 'Pernikahan ayah ke- wajib diisi.',
            'jumlah_anak_ayah.required' => 'Jumlah anak ayah wajib diisi.',
            'status_nikah_ayah.required' => 'Status pernikahan ayah dengan ibu wajib dipilih.',
            'nama_ibu.required' => 'Nama ibu wajib diisi.',
            'jenis_kelamin_ibu.required' => 'Jenis kelamin ibu wajib dipilih.',
            'usia_ibu.required' => 'Usia ibu wajib diisi.',
            'pendidikan_ibu.required' => 'Pendidikan terakhir ibu wajib diisi.',
            'pekerjaan_ibu.required' => 'Pekerjaan ibu wajib diisi.',
            'agama_ibu.required' => 'Agama/kepercayaan ibu wajib diisi.',
            'urutan_kelahiran_ibu.required' => 'Urutan kelahiran ibu wajib diisi.',
            'alamat_ibu.required' => 'Alamat ibu wajib diisi.',
            'phone_ibu.required' => 'No. Telp/HP ibu wajib diisi.',
            'phone_ibu.regex' => 'Nomor HP ibu hanya boleh berisi angka.',
            'pernikahan_ibu_ke.required' => 'Pernikahan ibu ke- wajib diisi.',
            'jumlah_anak_ibu.required' => 'Jumlah anak ibu wajib diisi.',
            'status_nikah_ibu.required' => 'Status pernikahan ibu dengan ayah wajib dipilih.',
            'kontak_darurat.required' => 'Kontak darurat beserta relasinya wajib diisi.',
            'sumber_info.required' => 'Silakan pilih dari mana Anda mengetahui tentang UCPSC.',
            'preferensi_konseling.required' => 'Silakan pilih preferensi proses konseling (Online / Offline).',
        ]), $this->indonesianValidationAttributes());

        try {
            return DB::transaction(function () use ($request, $validated) {
                // Determine contact phone for the child (use child's phone if any, or mother's/father's phone)
                $primaryPhone = !empty($request->phone) ? $request->phone : (!empty($request->phone_ibu) ? $request->phone_ibu : $request->phone_ayah);

                // Convert gender to single char
                $gender = (strtolower($request->jenis_kelamin) === 'laki-laki' || strtolower($request->jenis_kelamin) === 'l') ? 'l' : 'p';

                // Determine counseling type
                $isOnline = str_contains(strtolower($request->preferensi_konseling), 'online');
                $counselingType = $isOnline ? 'online' : 'offline';

                $sumberInfoNormalized = $this->formatSumberInfo($request);
                $sourceEnum = $this->resolveSourceEnum($sumberInfoNormalized);

                // 1. Create or Find Client without overwriting a different person or existing biodata (fill-empty-only)
                $client = Client::resolveForFormSubmission(
                    (string) $primaryPhone,
                    (string) $request->nama_lengkap,
                    'individu',
                    null,
                    null,
                    $request->email,
                    $request->tanggal_lahir
                );
                $client->applyFormBiodata([
                    'name' => trim((string) $request->nama_lengkap),
                    'jenis' => 'individu',
                    'gender' => $gender,
                    'birth_place' => $request->tempat_lahir,
                    'dob' => $request->tanggal_lahir,
                    'address' => $request->alamat,
                    'religion' => $request->agama,
                    'education' => $request->pendidikan_terakhir,
                    'email' => $request->email,
                    'service_type' => 'Konseling Anak',
                    'counseling_type' => $counselingType,
                    'source' => $sourceEnum,
                ]);
                $client->ensureInitialStatus();
                $client->save();

                // 2. Create ClientForm Record with JSON answers (belum terbooking — booking dibuat manual oleh Admin)
                $ticketNumber = ClientForm::generateTicketNumber('anak');

                $answers = $request->except(['_token', 'consent_agree', 'website_url', 'sumber_info_lainnya']);
                $answers['sumber_info'] = $sumberInfoNormalized;

                $clientForm = ClientForm::create([
                    'ticket_number' => $ticketNumber,
                    'form_type' => 'anak',
                    'client_id' => $client->id,
                    'booking_id' => null,
                    'client_name' => trim((string) $request->nama_lengkap),
                    'client_phone' => $primaryPhone,
                    'consent_agreed' => true,
                    'consent_agreed_at' => now(),
                    'service_preference' => $counselingType,
                    'booking_status' => 'belum_dibooking',
                    'answers' => $answers,
                    'ip_address' => $request->ip(),
                ]);

                return $this->markFormCompleted($request, 'anak', $ticketNumber, $clientForm);
            });
        } catch (\Throwable $e) {
            Log::error('Client Form Anak submission error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat memproses formulir pendaftaran. Silakan coba kembali atau hubungi admin UC PSC: ' . $e->getMessage());
        }
    }

    /**
     * Display the Adult Counseling registration form.
     */
    public function showDewasa(Request $request)
    {
        return $this->showFormOrCompleted($request, 'dewasa', 'public.client-forms.dewasa');
    }

    /**
     * Store a new Adult Counseling registration form submission.
     */
    public function storeDewasa(Request $request)
    {
        $validated = $request->validate(array_merge([
            // 1. Informed Consent
            'consent_agree' => 'required|in:Setuju,setuju,1',

            // 2. Data Diri
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required|string|max:255',
            'tanggal_lahir' => 'required|date',
            'urutan_kelahiran' => 'required|string|max:255',
            'alamat' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'agama' => 'required|string|max:100',
            'suku_bangsa' => 'required|string|max:100',
            'pendidikan_terakhir' => 'required|string|max:255',
            'pekerjaan' => 'nullable|string|max:255',
            'hobi' => 'required|string',
            'alasan_konseling' => 'required|string',

            // 3. Data Kondisi Psikologis
            'kondisi_saat_ini' => 'required|string',
            'pikiran_negatif' => 'required|string',
            'hal_ingin_ditingkatkan' => 'required|string',
            'karakter_kepribadian' => 'required|string',
            'ketakutan_phobia' => 'nullable|string',
            'jam_tidur' => 'required|string|max:500',
            'riwayat_trauma' => 'nullable|string',
            'riwayat_kesehatan' => 'nullable|string',

            // 4. Gambaran Relasi
            'relasi_ayah' => 'required|string',
            'relasi_ibu' => 'required|string',
            'relasi_saudara' => 'nullable|string',
            'relasi_pasangan' => 'nullable|string',
            'relasi_anak' => 'nullable|string',

            // 5. Lain-lain & Preferensi
            'pernah_konseling' => 'required|string|in:Ya,Tidak',
            'nama_konselor' => 'nullable|string|max:255',
            'kontak_darurat' => 'required|string|max:2000',
            'preferensi_konseling' => 'required|string',
        ], $this->sumberInfoValidationRules()), $this->indonesianValidationMessages([
            'sumber_info_lainnya.required' => 'Mohon tuliskan keterangan pada kolom "Yang lain".',
            'consent_agree.required' => 'Anda wajib menyetujui lembar Informed Consent untuk melanjutkan.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'urutan_kelahiran.required' => 'Urutan kelahiran wajib diisi (contoh: Anak ke-1 dari 3 bersaudara).',
            'alamat.required' => 'Alamat tempat tinggal saat ini wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / HP aktif wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp / HP hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'agama.required' => 'Agama / kepercayaan wajib dipilih atau diisi.',
            'suku_bangsa.required' => 'Suku bangsa wajib diisi.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir wajib dipilih atau diisi.',
            'hobi.required' => 'Hobi atau minat kegemaran wajib diisi.',
            'alasan_konseling.required' => 'Alasan ingin melakukan konseling wajib diisi.',
            'kondisi_saat_ini.required' => 'Gambaran kondisi saat ini wajib diisi.',
            'pikiran_negatif.required' => 'Pikiran-pikiran negatif yang sering muncul wajib diisi.',
            'hal_ingin_ditingkatkan.required' => 'Hal-hal yang ingin ditingkatkan dalam hidup wajib diisi.',
            'karakter_kepribadian.required' => 'Karakter kepribadian Anda wajib diisi.',
            'jam_tidur.required' => 'Rata-rata jam tidur per malam wajib diisi.',
            'jam_tidur.max' => 'Rata-rata jam tidur per malam maksimal 255 karakter.',
            'relasi_ayah.required' => 'Gambaran relasi dengan Ayah wajib diisi.',
            'relasi_ibu.required' => 'Gambaran relasi dengan Ibu wajib diisi.',
            'pernah_konseling.required' => 'Pilihan riwayat konseling sebelumnya wajib diisi.',
            'kontak_darurat.required' => 'Kontak darurat wajib diisi untuk keselamatan & protokol darurat.',
            'sumber_info.required' => 'Silakan pilih dari mana Anda mengetahui tentang UCPSC.',
            'preferensi_konseling.required' => 'Preferensi proses konseling wajib dipilih.',
        ]), $this->indonesianValidationAttributes());

        try {
            return DB::transaction(function () use ($request) {
                $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';
                $isOnline = str_contains(strtolower($request->preferensi_konseling), 'online');
                $counselingType = $isOnline ? 'online' : 'offline';

                $sumberInfoNormalized = $this->formatSumberInfo($request);
                $sourceEnum = $this->resolveSourceEnum($sumberInfoNormalized);

                // 1. Create or Find Client (fill-empty-only untuk klien lama)
                $client = Client::resolveForFormSubmission(
                    (string) $request->phone,
                    (string) $request->nama_lengkap,
                    'individu',
                    null,
                    null,
                    $request->email,
                    $request->tanggal_lahir
                );
                $client->applyFormBiodata([
                    'name' => trim((string) $request->nama_lengkap),
                    'jenis' => 'individu',
                    'gender' => $gender,
                    'birth_place' => $request->tempat_lahir,
                    'dob' => $request->tanggal_lahir,
                    'address' => $request->alamat,
                    'religion' => $request->agama,
                    'education' => $request->pendidikan_terakhir,
                    'occupation' => $request->pekerjaan,
                    'email' => $request->email,
                    'service_type' => 'Konseling Dewasa',
                    'counseling_type' => $counselingType,
                    'source' => $sourceEnum,
                ]);
                $client->ensureInitialStatus();
                $client->save();

                // 2. Create ClientForm Record (belum terbooking — booking dibuat manual oleh Admin)
                $ticketNumber = ClientForm::generateTicketNumber('dewasa');

                $answers = $request->except(['_token', 'consent_agree', 'website_url', 'sumber_info_lainnya']);
                $answers['sumber_info'] = $sumberInfoNormalized;

                $clientForm = ClientForm::create([
                    'ticket_number' => $ticketNumber,
                    'form_type' => 'dewasa',
                    'client_id' => $client->id,
                    'booking_id' => null,
                    'client_name' => trim((string) $request->nama_lengkap),
                    'client_phone' => trim($request->phone),
                    'consent_agreed' => true,
                    'consent_agreed_at' => now(),
                    'service_preference' => $counselingType,
                    'booking_status' => 'belum_dibooking',
                    'answers' => $answers,
                    'ip_address' => $request->ip(),
                ]);

                return $this->markFormCompleted($request, 'dewasa', $ticketNumber, $clientForm);
            });
        } catch (\Throwable $e) {
            Log::error('Client Form Dewasa submission error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat memproses formulir pendaftaran. Silakan coba kembali atau hubungi admin UC PSC: ' . $e->getMessage());
        }
    }

    /**
     * Display the Pre-Marital Counseling registration form.
     */
    public function showPraNikah(Request $request)
    {
        return $this->showFormOrCompleted($request, 'pra_nikah', 'public.client-forms.pra-nikah');
    }

    /**
     * Store a new Pre-Marital Counseling registration form submission.
     */
    public function storePraNikah(Request $request)
    {
        $validated = $request->validate(array_merge([
            // 1. Informed Consent
            'consent_agree' => 'required|in:Setuju,setuju,1',

            // 2. Data Diri Anda
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required|string|max:255',
            'tanggal_lahir' => 'required|date',
            'urutan_kelahiran' => 'required|string|max:255',
            'alamat' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'agama' => 'required|string|max:100',
            'suku_bangsa' => 'required|string|max:100',
            'pendidikan_terakhir' => 'required|string|max:255',
            'pekerjaan' => 'required|string|max:255',
            'pernikahan_ke' => 'required|string|max:100',
            'jumlah_anak' => 'nullable|string|max:100',
            'alasan_konseling' => 'required|string',

            // 3. Data Diri Pasangan
            'nama_pasangan' => 'required|string|max:255',
            'jenis_kelamin_pasangan' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir_pasangan' => 'required|string|max:255',
            'tanggal_lahir_pasangan' => 'required|date',
            'urutan_kelahiran_pasangan' => 'required|string|max:255',
            'alamat_pasangan' => 'required|string',
            'phone_pasangan' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email_pasangan' => 'required|email|max:150',
            'agama_pasangan' => 'required|string|max:100',
            'suku_bangsa_pasangan' => 'required|string|max:100',
            'pendidikan_terakhir_pasangan' => 'required|string|max:255',
            'pekerjaan_pasangan' => 'required|string|max:255',
            'pernikahan_pasangan_ke' => 'required|string|max:100',
            'jumlah_anak_pasangan' => 'nullable|string|max:100',

            // 4. Data Pra Nikah
            'tanggal_rencana_pernikahan' => 'required|string|max:255',
            'lama_berkenalan' => 'required|string|max:255',
            'lama_berpacaran' => 'required|string|max:255',

            // 5. Data Kondisi Pra Nikah
            'harapan_pernikahan' => 'required|string',
            'hal_ingin_ditingkatkan' => 'required|string',
            'kelebihan_peran' => 'required|string',
            'kekurangan_peran' => 'required|string',
            'keluhan_hubungan' => 'nullable|string',
            'riwayat_trauma' => 'nullable|string',
            'riwayat_kesehatan' => 'nullable|string',

            // 6. Lain-Lain
            'pernah_konseling' => 'required|string|in:Ya,Tidak',
            'nama_konselor' => 'nullable|string|max:255',
            'kontak_darurat' => 'required|string|max:2000',
            'preferensi_konseling' => 'required|string',
        ], $this->sumberInfoValidationRules()), $this->indonesianValidationMessages([
            'sumber_info_lainnya.required' => 'Mohon tuliskan keterangan pada kolom "Yang lain".',
            'consent_agree.required' => 'Anda wajib menyetujui Lembar Persetujuan (Informed Consent).',
            'nama_lengkap.required' => 'Nama lengkap Anda wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin Anda.',
            'phone.required' => 'Nomor WhatsApp / HP Anda wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp / HP Anda hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif Anda wajib diisi.',
            'nama_pasangan.required' => 'Nama lengkap calon pasangan wajib diisi.',
            'phone_pasangan.required' => 'Nomor WhatsApp / HP calon pasangan wajib diisi.',
            'phone_pasangan.regex' => 'Nomor WhatsApp / HP calon pasangan hanya boleh berisi angka.',
            'email_pasangan.required' => 'Alamat email calon pasangan wajib diisi.',
            'tanggal_rencana_pernikahan.required' => 'Tanggal rencana pernikahan wajib diisi.',
            'harapan_pernikahan.required' => 'Harapan pernikahan wajib diisi.',
            'kelebihan_peran.required' => 'Kelebihan peran Anda wajib diisi.',
            'kekurangan_peran.required' => 'Kekurangan peran Anda wajib diisi.',
            'kontak_darurat.required' => 'Kontak darurat wajib diisi.',
            'sumber_info.required' => 'Silakan pilih dari mana Anda mengetahui tentang UCPSC.',
            'preferensi_konseling.required' => 'Preferensi proses konseling wajib dipilih.',
        ]), $this->indonesianValidationAttributes());

        try {
            return DB::transaction(function () use ($request) {
                $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';
                $isOnline = str_contains(strtolower($request->preferensi_konseling), 'online');
                $counselingType = $isOnline ? 'online' : 'offline';

                $sumberInfoNormalized = $this->formatSumberInfo($request);
                $sourceEnum = $this->resolveSourceEnum($sumberInfoNormalized);

                $partnerName = trim((string) $request->nama_pasangan);
                $coupleClientName = $partnerName !== ''
                    ? trim($request->nama_lengkap) . ' & ' . $partnerName
                    : trim($request->nama_lengkap);

                $client = Client::resolveForFormSubmission(
                    (string) $request->phone,
                    (string) $request->nama_lengkap,
                    'individu',
                    null,
                    null,
                    $request->email,
                    $request->tanggal_lahir
                );
                $client->applyFormBiodata([
                    'name' => trim((string) $request->nama_lengkap),
                    'jenis' => 'individu',
                    'gender' => $gender,
                    'birth_place' => $request->tempat_lahir,
                    'dob' => $request->tanggal_lahir,
                    'address' => $request->alamat,
                    'religion' => $request->agama,
                    'education' => $request->pendidikan_terakhir,
                    'occupation' => $request->pekerjaan,
                    'email' => $request->email,
                    'service_type' => 'Konseling Pra-Nikah',
                    'counseling_type' => $counselingType,
                    'source' => $sourceEnum,
                ]);
                $client->ensureInitialStatus();
                $client->save();

                $ticketNumber = ClientForm::generateTicketNumber('pra_nikah');

                $answers = $request->except(['_token', 'consent_agree', 'website_url', 'sumber_info_lainnya']);
                $answers['sumber_info'] = $sumberInfoNormalized;

                $clientForm = ClientForm::create([
                    'ticket_number' => $ticketNumber,
                    'form_type' => 'pra_nikah',
                    'client_id' => $client->id,
                    'booking_id' => null,
                    'client_name' => $coupleClientName,
                    'client_phone' => trim($request->phone),
                    'consent_agreed' => true,
                    'consent_agreed_at' => now(),
                    'service_preference' => $counselingType,
                    'booking_status' => 'belum_dibooking',
                    'answers' => $answers,
                    'ip_address' => $request->ip(),
                ]);

                return $this->markFormCompleted($request, 'pra_nikah', $ticketNumber, $clientForm);
            });
        } catch (\Throwable $e) {
            Log::error('Client Form Pra-Nikah submission error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Terjadi kesalahan saat memproses formulir: ' . $e->getMessage());
        }
    }

    /**
     * Display the Marriage Counseling registration form.
     */
    public function showPernikahan(Request $request)
    {
        return $this->showFormOrCompleted($request, 'pernikahan', 'public.client-forms.pernikahan');
    }

    /**
     * Store a new Marriage Counseling registration form submission.
     */
    public function storePernikahan(Request $request)
    {
        $validated = $request->validate(array_merge([
            // 1. Informed Consent
            'consent_agree' => 'required|in:Setuju,setuju,1',

            // 2. Data Diri Anda
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required|string|max:255',
            'tanggal_lahir' => 'required|date',
            'urutan_kelahiran' => 'required|string|max:255',
            'alamat' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'agama' => 'required|string|max:100',
            'suku_bangsa' => 'required|string|max:100',
            'pendidikan_terakhir' => 'required|string|max:255',
            'pekerjaan' => 'required|string|max:255',
            'pernikahan_ke' => 'required|string|max:100',
            'jumlah_anak' => 'nullable|string|max:100',
            'alasan_konseling' => 'required|string',

            // 3. Data Diri Pasangan
            'nama_pasangan' => 'required|string|max:255',
            'jenis_kelamin_pasangan' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir_pasangan' => 'required|string|max:255',
            'tanggal_lahir_pasangan' => 'required|date',
            'urutan_kelahiran_pasangan' => 'required|string|max:255',
            'alamat_pasangan' => 'required|string',
            'phone_pasangan' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email_pasangan' => 'required|email|max:150',
            'agama_pasangan' => 'required|string|max:100',
            'suku_bangsa_pasangan' => 'required|string|max:100',
            'pendidikan_terakhir_pasangan' => 'required|string|max:255',
            'pekerjaan_pasangan' => 'required|string|max:255',
            'pernikahan_pasangan_ke' => 'required|string|max:100',
            'jumlah_anak_pasangan' => 'nullable|string|max:100',

            // 4. Data Pernikahan
            'tempat_tanggal_pernikahan' => 'required|string|max:255',
            'lama_pernikahan' => 'required|string|max:255',
            'lama_berkenalan' => 'required|string|max:255',
            'lama_berpacaran' => 'required|string|max:255',

            // 5. Data Kondisi Pernikahan
            'keluhan_utama' => 'required|string',
            'kemungkinan_perbaikan' => 'required|string',
            'hal_ingin_ditingkatkan' => 'required|string',
            'kelebihan_peran' => 'required|string',
            'kekurangan_peran' => 'required|string',
            'riwayat_trauma' => 'nullable|string',
            'riwayat_kesehatan' => 'nullable|string',

            // 6. Lain-Lain
            'pernah_konseling' => 'required|string|in:Ya,Tidak',
            'nama_konselor' => 'nullable|string|max:255',
            'kontak_darurat' => 'required|string|max:2000',
            'preferensi_konseling' => 'required|string',
        ], $this->sumberInfoValidationRules()), $this->indonesianValidationMessages([
            'sumber_info_lainnya.required' => 'Mohon tuliskan keterangan pada kolom "Yang lain".',
            'consent_agree.required' => 'Anda wajib menyetujui Lembar Persetujuan (Informed Consent).',
            'nama_lengkap.required' => 'Nama lengkap Anda wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / HP Anda wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp / HP Anda hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif Anda wajib diisi.',
            'nama_pasangan.required' => 'Nama lengkap pasangan wajib diisi.',
            'phone_pasangan.required' => 'Nomor WhatsApp / HP pasangan wajib diisi.',
            'phone_pasangan.regex' => 'Nomor WhatsApp / HP pasangan hanya boleh berisi angka.',
            'email_pasangan.required' => 'Alamat email pasangan wajib diisi.',
            'tempat_tanggal_pernikahan.required' => 'Tempat & tanggal pernikahan wajib diisi.',
            'lama_pernikahan.required' => 'Lama usia pernikahan wajib diisi.',
            'keluhan_utama.required' => 'Keluhan utama dalam pernikahan wajib diisi.',
            'kemungkinan_perbaikan.required' => 'Kemungkinan perbaikan pernikahan wajib diisi.',
            'kontak_darurat.required' => 'Kontak darurat wajib diisi.',
            'sumber_info.required' => 'Silakan pilih dari mana Anda mengetahui tentang UCPSC.',
            'preferensi_konseling.required' => 'Preferensi proses konseling wajib dipilih.',
        ]), $this->indonesianValidationAttributes());

        try {
            return DB::transaction(function () use ($request) {
                $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';
                $isOnline = str_contains(strtolower($request->preferensi_konseling), 'online');
                $counselingType = $isOnline ? 'online' : 'offline';

                $sumberInfoNormalized = $this->formatSumberInfo($request);
                $sourceEnum = $this->resolveSourceEnum($sumberInfoNormalized);

                $partnerName = trim((string) $request->nama_pasangan);
                $coupleClientName = $partnerName !== ''
                    ? trim($request->nama_lengkap) . ' & ' . $partnerName
                    : trim($request->nama_lengkap);

                $client = Client::resolveForFormSubmission(
                    (string) $request->phone,
                    (string) $request->nama_lengkap,
                    'individu',
                    null,
                    null,
                    $request->email,
                    $request->tanggal_lahir
                );
                $client->applyFormBiodata([
                    'name' => trim((string) $request->nama_lengkap),
                    'jenis' => 'individu',
                    'gender' => $gender,
                    'birth_place' => $request->tempat_lahir,
                    'dob' => $request->tanggal_lahir,
                    'address' => $request->alamat,
                    'religion' => $request->agama,
                    'education' => $request->pendidikan_terakhir,
                    'occupation' => $request->pekerjaan,
                    'email' => $request->email,
                    'service_type' => 'Konseling Pernikahan',
                    'counseling_type' => $counselingType,
                    'source' => $sourceEnum,
                ]);
                $client->ensureInitialStatus();
                $client->save();

                $ticketNumber = ClientForm::generateTicketNumber('pernikahan');

                $answers = $request->except(['_token', 'consent_agree', 'website_url', 'sumber_info_lainnya']);
                $answers['sumber_info'] = $sumberInfoNormalized;

                $clientForm = ClientForm::create([
                    'ticket_number' => $ticketNumber,
                    'form_type' => 'pernikahan',
                    'client_id' => $client->id,
                    'booking_id' => null,
                    'client_name' => $coupleClientName,
                    'client_phone' => trim($request->phone),
                    'consent_agreed' => true,
                    'consent_agreed_at' => now(),
                    'service_preference' => $counselingType,
                    'booking_status' => 'belum_dibooking',
                    'answers' => $answers,
                    'ip_address' => $request->ip(),
                ]);

                return $this->markFormCompleted($request, 'pernikahan', $ticketNumber, $clientForm);
            });
        } catch (\Throwable $e) {
            Log::error('Client Form Pernikahan submission error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Terjadi kesalahan saat memproses formulir: ' . $e->getMessage());
        }
    }

    /**
     * Display the English Biography registration form.
     */
    public function showBiographyEn(Request $request)
    {
        return $this->showFormOrCompleted($request, 'biography_en', 'public.client-forms.biography-en');
    }

    /**
     * Store a new English Biography registration form submission.
     */
    public function storeBiographyEn(Request $request)
    {
        $validated = $request->validate([
            'consent_agree' => 'required',
            'service_interest' => 'nullable|string|in:Counseling,Psychotest',
            'full_name' => 'required|string|max:255',
            'gender' => 'required|string|in:Male,Female',
            'birth_place' => 'required_without:birth_place_date|nullable|string|max:150',
            'birth_date' => 'required_without:birth_place_date|nullable|date',
            'birth_place_date' => 'nullable|string|max:150',
            'birth_order' => 'required|string|max:255',
            'current_address' => 'required|string',
            'city_of_origin' => 'required_without:school_history|nullable|string|max:255',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'religion' => 'required|string|max:100',
            'ethnicity' => 'required|string|max:100',
            'last_education' => 'required|string|max:255',
            // Formal education (1-to-1 GForm or legacy summary)
            'school_1_name' => 'required_without:school_history|nullable|string|max:255',
            'school_1_city' => 'required_without:school_history|nullable|string|max:255',
            'school_1_year_entry' => 'required_without:school_history|nullable|string|max:50',
            'school_1_year_graduation' => 'required_without:school_history|nullable|string|max:50',
            'failed_grade_reason' => 'required_without:school_history|nullable|string',
            'school_history' => 'nullable|string',
            // Personal description (1-to-1 GForm or legacy summary)
            'strength_1' => 'required_without:strengths_weaknesses|nullable|string|max:2000',
            'strength_2' => 'required_without:strengths_weaknesses|nullable|string|max:2000',
            'strength_3' => 'required_without:strengths_weaknesses|nullable|string|max:2000',
            'weakness_1' => 'required_without:strengths_weaknesses|nullable|string|max:2000',
            'weakness_2' => 'required_without:strengths_weaknesses|nullable|string|max:2000',
            'weakness_3' => 'required_without:strengths_weaknesses|nullable|string|max:2000',
            'strengths_weaknesses' => 'nullable|string',
            // Other Information (1-to-1 GForm 15 Qs)
            'highest_score_subject' => 'required_without:school_history|nullable|string|max:500',
            'lowest_score_subject' => 'required_without:school_history|nullable|string|max:500',
            'favorite_subject' => 'required_without:school_history|nullable|string|max:500',
            'disliked_subject' => 'required_without:school_history|nullable|string|max:500',
            'learning_style' => 'required_without:school_history|nullable|string|max:500',
            'liked_activities' => 'required_without:school_history|nullable|string|max:500',
            'disliked_activities' => 'required_without:school_history|nullable|string|max:500',
            'dream_job' => 'required|string',
            'dream_job_done' => 'required_without:school_history|nullable|string',
            'dream_job_future' => 'required_without:school_history|nullable|string',
            'liked_field' => 'required_without:school_history|nullable|string|max:500',
            'disliked_field' => 'required_without:school_history|nullable|string|max:500',
            'liked_unskilled_activity' => 'required_without:school_history|nullable|string|max:500',
            'disliked_skilled_activity' => 'required_without:school_history|nullable|string|max:500',
            'self_description_essay' => 'required_without:school_history|nullable|string',
            'emergency_contact' => 'nullable|string',
            'info_source' => 'nullable|string|max:255',
            'preferred_counseling' => 'nullable|string',
        ], [
            'consent_agree.required' => 'You must agree to the honesty statement to continue.',
            'full_name.required' => 'Full name is required.',
            'gender.required' => 'Please select your gender.',
            'birth_place.required_without' => 'Place of birth is required.',
            'birth_date.required_without' => 'Date of birth is required.',
            'birth_date.date' => 'Please enter a valid date of birth.',
            'city_of_origin.required_without' => 'City of origin is required.',
            'phone.required' => 'Active mobile number is required.',
            'phone.regex' => 'Mobile number must contain numbers only.',
            'email.required' => 'Active email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'current_address.required' => 'Current address is required.',
            'school_1_name.required_without' => 'Name of School 1 is required.',
            'failed_grade_reason.required_without' => 'Failed grade history question is required.',
            'strength_1.required_without' => 'Personal strengths (1-3) are required.',
            'weakness_1.required_without' => 'Personal weaknesses (1-3) are required.',
            'dream_job.required' => 'Dream job information is required.',
            'self_description_essay.required_without' => 'Free self-description (1-2 paragraphs) is required.',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $gender = ($request->gender === 'Male') ? 'l' : 'p';
                $pref = strtolower($request->preferred_counseling ?? 'offline');
                $counselingType = str_contains($pref, 'online') ? 'online' : 'offline';

                $client = Client::resolveForFormSubmission(
                    (string) $request->phone,
                    (string) $request->full_name,
                    'individu',
                    null,
                    null,
                    $request->email,
                    $request->birth_date
                );
                $serviceInterest = trim((string) ($request->input('service_interest', '')));
                $resolvedServiceType = match ($serviceInterest) {
                    'Counseling' => 'Konseling (Biography EN)',
                    'Psychotest' => 'Psikotes (Biography EN)',
                    default => 'Biography Form (English)',
                };

                $client->applyFormBiodata([
                    'name' => trim((string) $request->full_name),
                    'jenis' => 'individu',
                    'gender' => $gender,
                    'birth_place' => $request->birth_place ?: $request->birth_place_date,
                    'dob' => $request->filled('birth_date') ? $request->birth_date : null,
                    'address' => $request->current_address,
                    'religion' => $request->religion,
                    'education' => $request->last_education,
                    'occupation' => $request->filled('occupation') ? trim((string) $request->occupation) : null,
                    'email' => $request->email,
                    'service_type' => $resolvedServiceType,
                    'counseling_type' => $counselingType,
                    'source' => 'other',
                ]);
                $client->ensureInitialStatus();
                $client->save();

                $ticketNumber = ClientForm::generateTicketNumber('biography_en');

                $answers = $request->except(['_token', 'consent_agree', 'website_url']);
                if (empty($answers['birth_place_date']) && ($request->filled('birth_place') || $request->filled('birth_date'))) {
                    $answers['birth_place_date'] = trim(implode(', ', array_filter([
                        trim((string) $request->birth_place),
                        trim((string) $request->birth_date),
                    ])));
                }

                $clientForm = ClientForm::create([
                    'ticket_number' => $ticketNumber,
                    'form_type' => 'biography_en',
                    'client_id' => $client->id,
                    'booking_id' => null,
                    'client_name' => trim((string) $request->full_name),
                    'client_phone' => trim($request->phone),
                    'consent_agreed' => true,
                    'consent_agreed_at' => now(),
                    'service_preference' => $counselingType,
                    'booking_status' => 'belum_dibooking',
                    'answers' => $answers,
                    'ip_address' => $request->ip(),
                ]);

                return $this->markFormCompleted($request, 'biography_en', $ticketNumber, $clientForm);
            });
        } catch (\Throwable $e) {
            Log::error('Biography EN submission error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Error processing submission: ' . $e->getMessage());
        }
    }

    /**
     * Display the Non-Industrial Curriculum Vitae registration form.
     */
    public function showNonIndustri(Request $request)
    {
        return $this->showFormOrCompleted($request, 'non_industri', 'public.client-forms.non-industri');
    }

    /**
     * Store a new Non-Industrial Curriculum Vitae registration form submission.
     */
    public function storeNonIndustri(Request $request)
    {
        $validated = $request->validate([
            'consent_agree' => 'required|in:Setuju,setuju,1',
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required_without:tempat_tanggal_lahir|nullable|string|max:255',
            'tanggal_lahir' => 'required_without:tempat_tanggal_lahir|nullable|date',
            'tempat_tanggal_lahir' => 'nullable|string|max:255',
            'urutan_kelahiran' => 'required|string|max:255',
            'alamat_sekarang' => 'required|string',
            'asal_kota' => 'required|string|max:255',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'agama' => 'required|string|max:100',
            'suku_bangsa' => 'required|string|max:100',
            'pendidikan_terakhir' => 'required|string|max:255',
            // Pendidikan Formal (1-to-1 GForm atau legacy summary)
            'nama_sekolah_1' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:255',
            'kota_sekolah_1' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:255',
            'tahun_masuk_sekolah_1' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:50',
            'tahun_keluar_sekolah_1' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:50',
            'tidak_naik_kelas_alasan' => 'required_without:riwayat_pendidikan_formal|nullable|string',
            'riwayat_pendidikan_formal' => 'nullable|string',
            // Deskripsi Diri (1-to-1 GForm atau legacy summary)
            'kelebihan_1' => 'required_without:kelebihan_diri|nullable|string|max:2000',
            'kelebihan_2' => 'required_without:kelebihan_diri|nullable|string|max:2000',
            'kelebihan_3' => 'required_without:kelebihan_diri|nullable|string|max:2000',
            'kelemahan_1' => 'required_without:kekurangan_diri|nullable|string|max:2000',
            'kelemahan_2' => 'required_without:kekurangan_diri|nullable|string|max:2000',
            'kelemahan_3' => 'required_without:kekurangan_diri|nullable|string|max:2000',
            'kelebihan_diri' => 'nullable|string',
            'kekurangan_diri' => 'nullable|string',
            'mapel_nilai_tertinggi' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'mapel_nilai_terendah' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'mata_pelajaran_disukai' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'mata_pelajaran_tidak_disukai' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'gaya_belajar' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'kegiatan_disenangi' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'kegiatan_tidak_disenangi' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'cita_cita' => 'required|string',
            'usaha_cita_cita' => 'required_without:riwayat_pendidikan_formal|nullable|string',
            'rencana_cita_cita' => 'required_without:riwayat_pendidikan_formal|nullable|string',
            'bidang_pekerjaan_disukai' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'bidang_pekerjaan_tidak_disukai' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'aktivitas_disukai_kurang_mahir' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'aktivitas_tidak_disukai_cukup_mahir' => 'required_without:riwayat_pendidikan_formal|nullable|string|max:500',
            'deskripsi_diri_bebas' => 'required_without:riwayat_pendidikan_formal|nullable|string',
            'tujuan_asesmen' => 'nullable|string',
            'kontak_darurat' => 'nullable|string',
        ], $this->indonesianValidationMessages([
            'consent_agree.required' => 'Anda wajib menyetujui pernyataan kejujuran untuk melanjutkan.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin.',
            'tempat_lahir.required_without' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required_without' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'tempat_tanggal_lahir.required' => 'Tempat & tanggal lahir wajib diisi.',
            'alamat_sekarang.required' => 'Alamat tempat tinggal sekarang wajib diisi.',
            'asal_kota.required' => 'Asal kota wajib diisi.',
            'phone.required' => 'Nomor Telp/HP/WhatsApp aktif wajib diisi.',
            'phone.regex' => 'Nomor Telp/HP/WhatsApp hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir berijazah wajib diisi.',
            'nama_sekolah_1.required_without' => 'Nama sekolah terakhir (Sekolah 1) wajib diisi.',
            'tidak_naik_kelas_alasan.required_without' => 'Pertanyaan riwayat tidak naik kelas wajib diisi.',
            'kelebihan_1.required_without' => 'Kelebihan diri (1-3) wajib diisi.',
            'kelemahan_1.required_without' => 'Kelemahan diri (1-3) wajib diisi.',
            'cita_cita.required' => 'Cita-cita wajib diisi.',
            'deskripsi_diri_bebas.required_without' => 'Deskripsi diri bebas (1-2 paragraf) wajib diisi.',
        ]), $this->indonesianValidationAttributes());

        try {
            return DB::transaction(function () use ($request) {
                $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';

                $client = Client::resolveForFormSubmission(
                    (string) $request->phone,
                    (string) $request->nama_lengkap,
                    'individu',
                    null,
                    null,
                    $request->email,
                    $request->tanggal_lahir
                );
                $client->applyFormBiodata([
                    'name' => trim((string) $request->nama_lengkap),
                    'jenis' => 'individu',
                    'gender' => $gender,
                    'birth_place' => $request->tempat_lahir ?? $request->tempat_tanggal_lahir,
                    'dob' => $request->filled('tanggal_lahir') ? $request->tanggal_lahir : null,
                    'address' => $request->alamat_sekarang,
                    'religion' => $request->agama,
                    'education' => $request->pendidikan_terakhir,
                    'occupation' => 'Peserta Non-Industri',
                    'email' => $request->email,
                    'service_type' => 'Layanan Non-Industri',
                    'counseling_type' => 'offline',
                    'source' => 'other',
                ]);
                $client->ensureInitialStatus();
                $client->save();

                $ticketNumber = ClientForm::generateTicketNumber('non_industri');

                $answers = $request->except(['_token', 'consent_agree', 'website_url']);
                if (empty($answers['tempat_tanggal_lahir']) && ($request->filled('tempat_lahir') || $request->filled('tanggal_lahir'))) {
                    $answers['tempat_tanggal_lahir'] = trim(implode(', ', array_filter([
                        trim((string) $request->tempat_lahir),
                        trim((string) $request->tanggal_lahir),
                    ])));
                }

                ClientForm::create([
                    'ticket_number' => $ticketNumber,
                    'form_type' => 'non_industri',
                    'client_id' => $client->id,
                    'booking_id' => null,
                    'client_name' => trim((string) $request->nama_lengkap),
                    'client_phone' => trim($request->phone),
                    'consent_agreed' => true,
                    'consent_agreed_at' => now(),
                    'service_preference' => 'offline',
                    'booking_status' => 'belum_dibooking',
                    'answers' => $answers,
                    'ip_address' => $request->ip(),
                ]);

                return $this->markFormCompleted($request, 'non_industri', $ticketNumber);
            });
        } catch (\Throwable $e) {
            Log::error('Non-Industri submission error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Terjadi kesalahan saat memproses formulir: ' . $e->getMessage());
        }
    }

    /**
     * Display the Industrial Curriculum Vitae registration form.
     */
    public function showIndustri(Request $request)
    {
        return $this->showFormOrCompleted($request, 'industri', 'public.client-forms.industri');
    }

    /**
     * Store a new Industrial Curriculum Vitae registration form submission.
     */
    public function storeIndustri(Request $request)
    {
        $validated = $request->validate([
            // 1. Pernyataan Kejujuran
            'consent_agree' => 'required|in:Setuju,setuju,1',

            // 2. Data Diri
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required_without:tempat_tanggal_lahir|nullable|string|max:255',
            'tanggal_lahir' => 'required_without:tempat_tanggal_lahir|nullable|date',
            'tempat_tanggal_lahir' => 'nullable|string|max:255',
            'urutan_kelahiran' => 'required|string|max:255',
            'alamat_sekarang' => 'required|string',
            'asal_kota' => 'required|string|max:255',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'agama' => 'required|string|max:100',
            'suku_bangsa' => 'required|string|max:100',
            'status_perkawinan' => 'required|string|in:Belum Menikah,Menikah,Bercerai,Pasangan Meninggal',
            'pendidikan_terakhir' => 'required|string|in:SMA,SMK,D3,D4,S1,S2,S3',
            'pekerjaan_saat_ini' => 'nullable|string|max:255',
            'posisi_dituju' => 'required|string|max:255',

            // 3. Kuesioner Stres (PSS-10)
            'pss_1' => 'required',
            'pss_2' => 'required',
            'pss_3' => 'required',
            'pss_4' => 'required',
            'pss_5' => 'required',
            'pss_6' => 'required',
            'pss_7' => 'required',
            'pss_8' => 'required',
            'pss_9' => 'required',
            'pss_10' => 'required',

            // 5. Riwayat Pendidikan Formal (Sekolah 1 Wajib)
            'nama_sekolah_1' => 'required|string|max:255',
            'kota_sekolah_1' => 'required|string|max:255',
            'tahun_masuk_sekolah_1' => 'required|string|max:50',
            'tahun_keluar_sekolah_1' => 'required|string|max:50',
            'keterangan_sekolah_1' => 'required|string|max:2000',

            // 7. Riwayat Pekerjaan (Ekspektasi Gaji Wajib)
            'ekspektasi_gaji_tunjangan' => 'required|string',

            // 10. Deskripsi Diri (Kelebihan, Kelemahan, Hobi, Deskripsi Bebas Wajib)
            'kelebihan_1' => 'required|string|max:2000',
            'kelebihan_2' => 'required|string|max:2000',
            'kelebihan_3' => 'required|string|max:2000',
            'kelemahan_1' => 'required|string|max:2000',
            'kelemahan_2' => 'required|string|max:2000',
            'kelemahan_3' => 'required|string|max:2000',
            'hobi' => 'required|string',
            'deskripsi_diri_bebas' => 'required|string',
        ], $this->indonesianValidationMessages([
            'consent_agree.required' => 'Anda wajib menyetujui pernyataan kejujuran untuk melanjutkan.',
            'nama_lengkap.required' => 'Nama lengkap beserta gelar (jika ada) wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin.',
            'tempat_lahir.required_without' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required_without' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'tempat_tanggal_lahir.required' => 'Tempat & tanggal lahir wajib diisi.',
            'urutan_kelahiran.required' => 'Urutan kelahiran wajib diisi.',
            'asal_kota.required' => 'Asal kota wajib diisi.',
            'phone.required' => 'Nomor Telp/HP/WhatsApp aktif wajib diisi.',
            'phone.regex' => 'Nomor Telp/HP/WhatsApp hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'suku_bangsa.required' => 'Suku bangsa wajib diisi.',
            'status_perkawinan.required' => 'Status perkawinan wajib dipilih.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir wajib dipilih.',
            'posisi_dituju.required' => 'Posisi pekerjaan yang dituju wajib diisi.',
            'pss_1.required' => 'Semua butir pertanyaan skala stres PSS-10 wajib diisi.',
            'nama_sekolah_1.required' => 'Nama sekolah / universitas terakhir wajib diisi.',
            'kota_sekolah_1.required' => 'Kota sekolah / universitas terakhir wajib diisi.',
            'tahun_masuk_sekolah_1.required' => 'Tahun masuk sekolah terakhir wajib diisi.',
            'tahun_keluar_sekolah_1.required' => 'Tahun keluar sekolah terakhir wajib diisi.',
            'keterangan_sekolah_1.required' => 'Jurusan / keterangan sekolah terakhir wajib diisi.',
            'ekspektasi_gaji_tunjangan.required' => 'Ekspektasi gaji dan tunjangan wajib diisi.',
            'kelebihan_1.required' => 'Kelebihan diri butir 1 wajib diisi.',
            'kelebihan_2.required' => 'Kelebihan diri butir 2 wajib diisi.',
            'kelebihan_3.required' => 'Kelebihan diri butir 3 wajib diisi.',
            'kelemahan_1.required' => 'Kelemahan diri butir 1 wajib diisi.',
            'kelemahan_2.required' => 'Kelemahan diri butir 2 wajib diisi.',
            'kelemahan_3.required' => 'Kelemahan diri butir 3 wajib diisi.',
            'hobi.required' => 'Hobi wajib diisi.',
            'deskripsi_diri_bebas.required' => 'Deskripsi diri bebas (1-2 paragraf) wajib diisi.',
        ]), $this->indonesianValidationAttributes());

        try {
            return DB::transaction(function () use ($request) {
                $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';

                $company = trim((string) $request->input('nama_perusahaan', ''));
                $client = Client::resolveForFormSubmission(
                    (string) $request->phone,
                    (string) $request->nama_lengkap,
                    'industri',
                    null,
                    $company !== '' ? $company : null,
                    $request->email,
                    $request->tanggal_lahir
                );
                $client->applyFormBiodata([
                    'name' => trim((string) $request->nama_lengkap),
                    'jenis' => 'industri',
                    'company_name' => $company !== '' ? $company : null,
                    'occupation' => $request->filled('pekerjaan_saat_ini') ? trim((string) $request->pekerjaan_saat_ini) : null,
                    'pic_name' => $request->filled('pic_name')
                        ? trim((string) $request->pic_name)
                        : ($request->filled('nama_pic') ? trim((string) $request->nama_pic) : null),
                    'gender' => $gender,
                    'birth_place' => $request->tempat_lahir ?? $request->tempat_tanggal_lahir,
                    'dob' => $request->filled('tanggal_lahir') ? $request->tanggal_lahir : null,
                    'address' => $request->alamat_sekarang,
                    'religion' => $request->agama,
                    'education' => $request->pendidikan_terakhir,
                    'email' => $request->email,
                    'service_type' => 'Layanan Industri',
                    'counseling_type' => 'offline',
                    'source' => 'other',
                ]);
                $client->ensureInitialStatus();
                $client->save();

                $ticketNumber = ClientForm::generateTicketNumber('industri');

                ClientForm::create([
                    'ticket_number' => $ticketNumber,
                    'form_type' => 'industri',
                    'client_id' => $client->id,
                    'booking_id' => null,
                    'client_name' => trim((string) $request->nama_lengkap),
                    'client_phone' => trim($request->phone),
                    'company_name' => $company !== '' ? $company : null,
                    'consent_agreed' => true,
                    'consent_agreed_at' => now(),
                    'service_preference' => 'offline',
                    'booking_status' => 'belum_dibooking',
                    'answers' => $request->except(['_token', 'consent_agree', 'website_url']),
                    'ip_address' => $request->ip(),
                ]);

                return $this->markFormCompleted($request, 'industri', $ticketNumber);
            });
        } catch (\Throwable $e) {
            Log::error('Industri submission error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Terjadi kesalahan saat memproses formulir: ' . $e->getMessage());
        }
    }

    /**
     * Display the submission success page with Ticket Number.
     * Only displays real client data while the ticket is active in the submitter's session.
     * Once the visitor clicks "Tutup" or "Isi Baru" (or if another person opens the URL),
     * redirects immediately to a fresh blank registration form to protect client privacy.
     */
    public function success(Request $request, ?string $ticket = null)
    {
        if (empty($ticket) || in_array(strtolower($ticket), ['preview', 'demo', 'test'], true)) {
            $clientForm = new ClientForm([
                'ticket_number' => 'PSC-ANK-260926-DEMO',
                'form_type' => 'anak',
                'client_name' => 'Ananda Bintang Pratama',
                'client_phone' => '081234567890',
                'service_preference' => 'Offline di UCPSC',
            ]);

            return view('public.client-forms.success', compact('clientForm'));
        }

        $clientForm = ClientForm::where('ticket_number', $ticket)->firstOrFail();

        $hadExpired = false;
        $activeTickets = $this->getCompletedTickets($request, $hadExpired);
        if ($hadExpired) {
            $this->persistCompletedTickets($request, $activeTickets);
        }

        $isOwnerSession = false;
        foreach ($activeTickets as $entry) {
            if (($entry['ticket'] ?? null) === $clientForm->ticket_number) {
                $isOwnerSession = true;
                break;
            }
        }

        if (!$isOwnerSession) {
            $formRoute = match ($clientForm->form_type) {
                'dewasa' => 'public.client-form.dewasa',
                'pra_nikah' => 'public.client-form.pra-nikah',
                'pernikahan' => 'public.client-form.pernikahan',
                'biography_en' => 'public.client-form.biography-en',
                'non_industri' => 'public.client-form.non-industri',
                'industri' => 'public.client-form.industri',
                default => 'public.client-form.anak',
            };

            return redirect()->route($formRoute);
        }

        // Pulihkan ke session jika sebelumnya terhapus karena race-condition request paralel
        if (empty($request->session()->get('public_form_completed.' . $clientForm->form_type))) {
            $request->session()->put('public_form_completed', $activeTickets);
        }

        return view('public.client-forms.success', compact('clientForm'));
    }
}
