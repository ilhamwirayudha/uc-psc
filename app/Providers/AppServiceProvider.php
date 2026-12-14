<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Company;
use App\Models\Counselor;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Policies\BookingPolicy;
use App\Policies\ClientPolicy;
use App\Services\ActivityLogger;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole() && class_exists(ServeCommand::class)) {
            ServeCommand::$passthroughVariables = array_values(array_unique(array_merge(
                ServeCommand::$passthroughVariables,
                ['TEMP', 'TMP', 'USERPROFILE']
            )));
        }

        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);

        RateLimiter::for('public-forms', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        $this->registerActivityObservers();
    }

    /**
     * Catat seluruh aktivitas operasional, finansial, penugasan, checklist, dan manajemen akun
     * dengan nilai Before → After untuk audit trail & integritas sistem UC PSC.
     */
    protected function registerActivityObservers(): void
    {
        // 1. KLIEN
        Client::created(function (Client $client) {
            ActivityLogger::recordForCurrentUser(
                'klien',
                'client.created',
                'Mendaftarkan Klien Baru',
                'Klien ' . $client->name . ' ditambahkan ke sistem.',
                $client->service_type ? 'Layanan ' . ucfirst(str_replace('_', ' ', $client->service_type)) : 'Data Klien',
                [
                    'subject_type' => 'Client',
                    'subject_id' => $client->id,
                ]
            );
        });

        Client::updated(function (Client $client) {
            $diff = ActivityLogger::buildBeforeAfterDiff($client, [
                'name' => 'Nama Lengkap',
                'phone' => 'No. Telepon',
                'email' => 'Email',
                'gender' => 'Jenis Kelamin',
                'birth_place' => 'Tempat Lahir',
                'dob' => 'Tanggal Lahir',
                'address' => 'Alamat',
                'company_name' => 'Perusahaan',
                'service_type' => 'Jenis Layanan',
                'counseling_type' => 'Jenis Konseling',
                'status' => 'Status',
                'notes' => 'Catatan',
            ]);

            if ($diff['summary'] === '') {
                return;
            }

            ActivityLogger::recordForCurrentUser(
                'klien',
                'client.updated',
                'Memperbarui Data Klien',
                'Data klien ' . $client->name . ' diperbarui: ' . $diff['summary'] . '.',
                $diff['summary'],
                [
                    'subject_type' => 'Client',
                    'subject_id' => $client->id,
                    'old_values' => $diff['old_values'],
                    'new_values' => $diff['new_values'],
                ]
            );
        });

        Client::deleted(function (Client $client) {
            ActivityLogger::recordForCurrentUser(
                'klien',
                'client.deleted',
                'Menghapus Data Klien',
                'Data klien ' . $client->name . ' dihapus dari daftar aktif (soft-delete).',
                'Hapus Klien',
                [
                    'subject_type' => 'Client',
                    'subject_id' => $client->id,
                    'old_values' => [
                        'Nama Klien' => $client->name,
                        'No. Telepon' => $client->phone ?: '-',
                        'Email' => $client->email ?: '-',
                    ],
                ]
            );
        });

        // 2. BOOKING & TARIF / PEMBAYARAN
        Booking::created(function (Booking $booking) {
            $clientName = $booking->company?->name ?? $booking->client?->name ?? 'Klien';
            $kategori = $booking->kategori === 'psikotes' ? 'Psikotes' : 'Konseling';
            $priceNote = $booking->price !== null ? (' (Tarif dasar: ' . ActivityLogger::formatRupiah($booking->price) . ')') : '';

            ActivityLogger::recordForCurrentUser(
                'layanan',
                'booking.created',
                'Membuat Jadwal Layanan ' . $kategori,
                'Jadwal layanan ' . strtolower($kategori) . ' #' . $booking->id . ' dibuat untuk klien ' . $clientName . $priceNote . '.',
                $kategori,
                [
                    'subject_type' => 'Booking',
                    'subject_id' => $booking->id,
                    'new_values' => array_filter([
                        'Kategori' => $kategori,
                        'Tarif Dasar' => $booking->price !== null ? ActivityLogger::formatRupiah($booking->price) : null,
                        'Status' => ActivityLogger::formatAuditFieldValue('status', $booking->status),
                    ]),
                ]
            );
        });

        Booking::updated(function (Booking $booking) {
            $diff = ActivityLogger::buildBeforeAfterDiff($booking, [
                'kategori' => 'Kategori Layanan',
                'status' => 'Status Layanan',
                'tanggal_dijadwalkan' => 'Jadwal Pelaksanaan',
                'session_start' => 'Jam Mulai',
                'session_end' => 'Jam Selesai',
                'session_type' => 'Tipe Sesi',
                'location' => 'Lokasi',
                'counselor_id' => 'Konselor / Psikolog',
                'service_package_name' => 'Paket Layanan',
                'notes' => 'Catatan',
                'price' => 'Tarif Dasar',
                'final_price' => 'Nominal Final',
                'overtime_price' => 'Tarif Overtime',
                'overtime_final_price' => 'Nominal Final Overtime',
                'billing_scheme' => 'Skema Penagihan',
                'payment_workflow_status' => 'Status Pembayaran Finance',
                'va_number' => 'Nomor VA',
                'finance_invoice_number' => 'No. Invoice Finance',
                'payment_proof_notes' => 'Catatan Bukti Bayar',
                'is_overtime' => 'Status Overtime',
                'overtime_payment_status' => 'Status Pembayaran Overtime',
                'overtime_finance_invoice_number' => 'No. Invoice Finance OT',
                'overtime_va_number' => 'Nomor VA OT',
                'is_payment_forfeited' => 'Pembayaran Hangus',
                'delivery_mode' => 'Metode Pengiriman',
                'requires_outgoing_letter' => 'Wajib Surat Keluar',
            ], ['gcal_sync_status', 'last_gcal_synced_at', 'paid_at', 'rescheduled_at', 'actual_duration_minutes', 'overtime_minutes', 'overtime_units']);

            if ($diff['summary'] === '') {
                return;
            }

            $financialFields = [
                'price', 'final_price', 'overtime_price', 'overtime_final_price',
                'billing_scheme', 'payment_workflow_status', 'overtime_payment_status',
                'overtime_finance_invoice_number', 'overtime_va_number',
                'is_payment_forfeited', 'va_number', 'finance_invoice_number', 'payment_proof_notes',
            ];
            $hasFinancialChange = array_intersect($diff['changed_keys'], $financialFields) !== [];
            $isCancelled = in_array('status', $diff['changed_keys'], true) && $booking->status === 'batal';

            $clientName = $booking->company?->name ?? $booking->client?->name ?? 'Klien';
            $kategori = $booking->kategori === 'psikotes' ? 'Psikotes' : 'Konseling';

            $logCategory = $hasFinancialChange ? 'keuangan' : 'layanan';
            $logAction = $isCancelled
                ? 'booking.cancelled'
                : ($hasFinancialChange ? 'booking.finance_updated' : 'booking.updated');
            $logTitle = $isCancelled
                ? 'Membatalkan Layanan ' . $kategori
                : ($hasFinancialChange ? 'Memperbarui Tarif / Pembayaran ' . $kategori : 'Memperbarui Layanan ' . $kategori);

            ActivityLogger::recordForCurrentUser(
                $logCategory,
                $logAction,
                $logTitle,
                'Booking #' . $booking->id . ' (' . $clientName . ') diperbarui: ' . $diff['summary'] . '.',
                $diff['summary'],
                [
                    'subject_type' => 'Booking',
                    'subject_id' => $booking->id,
                    'old_values' => $diff['old_values'],
                    'new_values' => $diff['new_values'],
                ]
            );
        });

        Booking::deleted(function (Booking $booking) {
            $clientName = $booking->company?->name ?? $booking->client?->name ?? 'Klien';
            $kategori = $booking->kategori === 'psikotes' ? 'Psikotes' : 'Konseling';
            $isFinancial = $booking->isPaid() || ((float) ($booking->final_price ?? $booking->price ?? 0) > 0);
            $priceStr = ActivityLogger::formatRupiah($booking->final_price ?? $booking->price);
            $payStatusStr = ActivityLogger::formatAuditFieldValue('payment_workflow_status', $booking->payment_workflow_status);

            ActivityLogger::recordForCurrentUser(
                $isFinancial ? 'keuangan' : 'layanan',
                'booking.deleted',
                'Menghapus Booking Layanan ' . $kategori,
                'Booking #' . $booking->id . ' (' . $clientName . ', Tarif: ' . $priceStr . ', Pembayaran: ' . $payStatusStr . ') dihapus (soft-delete).',
                'Hapus Booking #' . $booking->id,
                [
                    'subject_type' => 'Booking',
                    'subject_id' => $booking->id,
                    'old_values' => [
                        'Klien' => $clientName,
                        'Kategori' => $kategori,
                        'Tarif' => $priceStr,
                        'Status Pembayaran' => $payStatusStr,
                        'Status Layanan' => ActivityLogger::formatAuditFieldValue('status', $booking->status),
                    ],
                ]
            );
        });

        // 3. TRANSAKSI PEMBAYARAN
        PaymentTransaction::created(function (PaymentTransaction $trx) {
            $amountStr = ActivityLogger::formatRupiah($trx->jumlah);
            ActivityLogger::recordForCurrentUser(
                'keuangan',
                'payment.created',
                'Mencatat Transaksi Pembayaran',
                'Transaksi pembayaran #' . $trx->id . ' sebesar ' . $amountStr . ' (' . ($trx->metode ?: '-') . ', Status: ' . ActivityLogger::formatAuditFieldValue('status', $trx->status) . ') dicatat.',
                'Pembayaran ' . $amountStr,
                [
                    'subject_type' => 'PaymentTransaction',
                    'subject_id' => $trx->id,
                    'new_values' => [
                        'Jumlah' => $amountStr,
                        'Metode' => $trx->metode ?: '-',
                        'Status' => ActivityLogger::formatAuditFieldValue('status', $trx->status),
                    ],
                ]
            );
        });

        PaymentTransaction::updated(function (PaymentTransaction $trx) {
            $diff = ActivityLogger::buildBeforeAfterDiff($trx, [
                'jumlah' => 'Nominal Pembayaran',
                'metode' => 'Metode Pembayaran',
                'status' => 'Status Transaksi',
                'tanggal' => 'Tanggal Transaksi',
            ]);

            if ($diff['summary'] === '') {
                return;
            }

            ActivityLogger::recordForCurrentUser(
                'keuangan',
                'payment.updated',
                'Memperbarui Transaksi Pembayaran',
                'Transaksi pembayaran #' . $trx->id . ' diperbarui: ' . $diff['summary'] . '.',
                $diff['summary'],
                [
                    'subject_type' => 'PaymentTransaction',
                    'subject_id' => $trx->id,
                    'old_values' => $diff['old_values'],
                    'new_values' => $diff['new_values'],
                ]
            );
        });

        PaymentTransaction::deleted(function (PaymentTransaction $trx) {
            $amountStr = ActivityLogger::formatRupiah($trx->jumlah);
            ActivityLogger::recordForCurrentUser(
                'keuangan',
                'payment.deleted',
                'Menghapus Transaksi Pembayaran',
                'Transaksi pembayaran #' . $trx->id . ' sebesar ' . $amountStr . ' dihapus (soft-delete).',
                'Hapus Pembayaran #' . $trx->id,
                [
                    'subject_type' => 'PaymentTransaction',
                    'subject_id' => $trx->id,
                    'old_values' => [
                        'Nominal Pembayaran' => $amountStr,
                        'Metode' => $trx->metode ?: '-',
                        'Status' => ActivityLogger::formatAuditFieldValue('status', $trx->status),
                    ],
                ]
            );
        });

        // 4. PERUSAHAAN (B2B)
        Company::created(function (Company $company) {
            ActivityLogger::recordForCurrentUser(
                'perusahaan',
                'company.created',
                'Menambahkan Perusahaan Baru',
                'Perusahaan ' . $company->name . ' (' . $company->category_label . ') ditambahkan ke daftar perusahaan.',
                $company->name,
                [
                    'subject_type' => 'Company',
                    'subject_id' => $company->id,
                ]
            );
        });

        Company::updated(function (Company $company) {
            $diff = ActivityLogger::buildBeforeAfterDiff($company, [
                'name' => 'Nama Perusahaan',
                'category' => 'Kategori',
                'email' => 'Email Perusahaan',
                'phone' => 'Telepon Perusahaan',
                'address' => 'Alamat',
                'nib' => 'NIB',
                'npwp' => 'NPWP',
                'pic_name' => 'Nama PIC',
                'pic_phone' => 'Telepon PIC',
                'pic_email' => 'Email PIC',
                'is_active' => 'Status Aktif',
            ]);

            if ($diff['summary'] === '') {
                return;
            }

            ActivityLogger::recordForCurrentUser(
                'perusahaan',
                'company.updated',
                'Memperbarui Data Perusahaan',
                'Data perusahaan ' . $company->name . ' diperbarui: ' . $diff['summary'] . '.',
                $diff['summary'],
                [
                    'subject_type' => 'Company',
                    'subject_id' => $company->id,
                    'old_values' => $diff['old_values'],
                    'new_values' => $diff['new_values'],
                ]
            );
        });

        Company::deleted(function (Company $company) {
            ActivityLogger::recordForCurrentUser(
                'perusahaan',
                'company.deleted',
                'Menghapus Data Perusahaan',
                'Perusahaan ' . $company->name . ' dihapus dari daftar aktif (soft-delete).',
                'Hapus Perusahaan',
                [
                    'subject_type' => 'Company',
                    'subject_id' => $company->id,
                    'old_values' => [
                        'Nama Perusahaan' => $company->name,
                        'Kategori' => $company->category_label,
                        'PIC' => $company->pic_name ?: '-',
                    ],
                ]
            );
        });

        // 5. PENUGASAN & CHECKLIST BATCH PSIKOTES (BookingAssignee)
        BookingAssignee::created(function (BookingAssignee $assignee) {
            ActivityLogger::recordForCurrentUser(
                'penugasan',
                'assignee.created',
                'Menugaskan Petugas Layanan',
                'Menugaskan ' . $assignee->assignee_name . ' sebagai ' . $assignee->role_label . ' pada Booking #' . $assignee->booking_id . '.',
                $assignee->role_label . ': ' . $assignee->assignee_name,
                [
                    'subject_type' => 'Booking',
                    'subject_id' => $assignee->booking_id,
                    'new_values' => [
                        'Peran' => $assignee->role_label,
                        'Petugas' => $assignee->assignee_name,
                    ],
                ]
            );
        });

        BookingAssignee::updated(function (BookingAssignee $assignee) {
            $changes = $assignee->getChanges();

            // A. Checklist konfirmasi selesai / batal centang tugas batch (Tester / Skorer)
            if (array_key_exists('batch_completed_at', $changes)) {
                $wasDone = ! empty($assignee->getRawOriginal('batch_completed_at'));
                $isNowDone = ! empty($assignee->batch_completed_at);

                if ($wasDone !== $isNowDone) {
                    $title = $isNowDone
                        ? 'Mencentang Selesai Tugas ' . $assignee->role_label
                        : 'Membatalkan Centang Tugas ' . $assignee->role_label;
                    $desc = ($isNowDone ? 'Menandai selesai' : 'Membatalkan centang selesai')
                        . ' tugas ' . $assignee->role_label . ' (' . $assignee->assignee_name . ') pada Booking #' . $assignee->booking_id . '.';

                    ActivityLogger::recordForCurrentUser(
                        'layanan',
                        $isNowDone ? 'checklist.batch_checked' : 'checklist.batch_unchecked',
                        $title,
                        $desc,
                        $assignee->role_label . ' #' . $assignee->booking_id,
                        [
                            'subject_type' => 'Booking',
                            'subject_id' => $assignee->booking_id,
                            'old_values' => ['Checklist ' . $assignee->role_label => $wasDone ? 'Selesai' : 'Belum Selesai'],
                            'new_values' => ['Checklist ' . $assignee->role_label => $isNowDone ? 'Selesai' : 'Belum Selesai'],
                        ]
                    );
                }
            }

            // B. Pengalihan petugas (Reassign)
            $diff = ActivityLogger::buildBeforeAfterDiff($assignee, [
                'user_id' => 'Petugas Staff',
                'counselor_id' => 'Psikolog',
                'role_type' => 'Peran Penugasan',
            ], ['batch_completed_at', 'completed_by_user_id']);

            if ($diff['summary'] !== '') {
                ActivityLogger::recordForCurrentUser(
                    'penugasan',
                    'assignee.updated',
                    'Mengalihkan Penugasan Petugas',
                    'Penugasan ' . $assignee->role_label . ' pada Booking #' . $assignee->booking_id . ' diperbarui: ' . $diff['summary'] . '.',
                    $diff['summary'],
                    [
                        'subject_type' => 'Booking',
                        'subject_id' => $assignee->booking_id,
                        'old_values' => $diff['old_values'],
                        'new_values' => $diff['new_values'],
                    ]
                );
            }
        });

        BookingAssignee::deleted(function (BookingAssignee $assignee) {
            ActivityLogger::recordForCurrentUser(
                'penugasan',
                'assignee.deleted',
                'Menghapus Penugasan Petugas',
                'Penugasan ' . $assignee->assignee_name . ' sebagai ' . $assignee->role_label . ' pada Booking #' . $assignee->booking_id . ' dilepas.',
                $assignee->role_label . ': ' . $assignee->assignee_name,
                [
                    'subject_type' => 'Booking',
                    'subject_id' => $assignee->booking_id,
                    'old_values' => [
                        'Peran' => $assignee->role_label,
                        'Petugas' => $assignee->assignee_name,
                    ],
                ]
            );
        });

        // 6. CHECKLIST LANGKAH KANDIDAT PSIKOTES, KEHADIRAN, & PENUGASAN (BookingCandidate)
        BookingCandidate::updated(function (BookingCandidate $candidate) {
            $changes = $candidate->getChanges();
            $stepLabels = [
                'step_psikotes_at' => 'Psikotes',
                'step_skoring_at' => 'Skoring',
                'step_surat_keluar_at' => 'Surat Keluar',
                'step_draft_hpp_at' => 'Draft HPP',
                'step_editing_at' => 'Editing',
                'step_approval_at' => 'Approval Admin',
                'step_cetak_at' => 'Cetak Laporan',
                'step_kirim_at' => 'Kirim Laporan',
                'softcopy_sent_at' => 'Kirim Softcopy',
                'kilat_sent_at' => 'Kirim Laporan Kilat',
            ];

            foreach ($stepLabels as $col => $stepLabel) {
                if (! array_key_exists($col, $changes)) {
                    continue;
                }

                $wasChecked = ! empty($candidate->getRawOriginal($col));
                $isNowChecked = ! empty($candidate->{$col});
                if ($wasChecked === $isNowChecked) {
                    continue;
                }

                $title = $isNowChecked
                    ? 'Mencentang Tahap ' . $stepLabel
                    : 'Membatalkan Centang Tahap ' . $stepLabel;
                $desc = ($isNowChecked ? 'Mencentang selesai' : 'Membatalkan centang')
                    . ' tahap ' . $stepLabel . ' untuk kandidat ' . $candidate->candidate_name . ' (Booking #' . $candidate->booking_id . ').';

                ActivityLogger::recordForCurrentUser(
                    'layanan',
                    $isNowChecked ? 'checklist.step_checked' : 'checklist.step_unchecked',
                    $title,
                    $desc,
                    $stepLabel . ' · ' . $candidate->candidate_name,
                    [
                        'subject_type' => 'Booking',
                        'subject_id' => $candidate->booking_id,
                        'old_values' => ['Tahap ' . $stepLabel => $wasChecked ? 'Selesai' : 'Belum Selesai'],
                        'new_values' => ['Tahap ' . $stepLabel => $isNowChecked ? 'Selesai' : 'Belum Selesai'],
                    ]
                );
            }

            // Perubahan kehadiran atau penugasan kandidat
            $diff = ActivityLogger::buildBeforeAfterDiff($candidate, [
                'attendance_status' => 'Status Kehadiran',
                'assigned_psikolog_id' => 'Psikolog Penanggung Jawab',
                'assigned_editor_id' => 'Editor Penanggung Jawab',
                'is_kilat' => 'Kilat',
                'resi_number' => 'No. Resi',
            ], [
                'step_psikotes_at', 'step_psikotes_by',
                'step_skoring_at', 'step_skoring_by',
                'step_surat_keluar_at', 'step_surat_keluar_by',
                'step_draft_hpp_at', 'step_draft_hpp_by',
                'step_editing_at', 'step_editing_by',
                'step_cetak_at', 'step_cetak_by',
                'step_approval_at', 'step_approval_by',
                'step_kirim_at', 'step_kirim_by',
                'softcopy_sent_at', 'softcopy_sent_by',
                'kilat_sent_at', 'kilat_sent_by',
                'psychologist_deadline_date', 'client_deadline_date', 'resi_date',
            ]);

            if ($diff['summary'] !== '') {
                $isAssignmentChange = array_intersect($diff['changed_keys'], ['assigned_psikolog_id', 'assigned_editor_id']) !== [];
                ActivityLogger::recordForCurrentUser(
                    $isAssignmentChange ? 'penugasan' : 'layanan',
                    $isAssignmentChange ? 'candidate.reassigned' : 'candidate.updated',
                    $isAssignmentChange ? 'Memperbarui Penugasan Kandidat' : 'Memperbarui Status Kandidat Psikotes',
                    'Kandidat ' . $candidate->candidate_name . ' (Booking #' . $candidate->booking_id . ') diperbarui: ' . $diff['summary'] . '.',
                    $diff['summary'],
                    [
                        'subject_type' => 'Booking',
                        'subject_id' => $candidate->booking_id,
                        'old_values' => $diff['old_values'],
                        'new_values' => $diff['new_values'],
                    ]
                );
            }
        });

        // 7. MANAJEMEN AKUN USER & KONSELOR
        User::created(function (User $user) {
            $roleLabel = ActivityLogger::formatAuditFieldValue('role', $user->role);
            ActivityLogger::recordForCurrentUser(
                'akun',
                'user.created',
                'Menambahkan Akun Pengguna Baru',
                'Akun ' . $user->name . ' (' . $user->email . ') dibuat dengan peran ' . $roleLabel . '.',
                $roleLabel . ': ' . $user->name,
                [
                    'subject_type' => 'User',
                    'subject_id' => $user->id,
                    'new_values' => [
                        'Nama' => $user->name,
                        'Email' => $user->email,
                        'Peran' => $roleLabel,
                    ],
                ]
            );
        });

        User::updated(function (User $user) {
            if (ActivityLogger::isUserObserverSuppressed()) {
                return;
            }

            $diff = ActivityLogger::buildBeforeAfterDiff($user, [
                'name' => 'Nama Lengkap',
                'email' => 'Email',
                'role' => 'Peran Akun',
                'counselor_id' => 'Profil Psikolog Terhubung',
                'phone' => 'No. Telepon',
                'position' => 'Jabatan',
            ], [
                'avatar', 'hero_banner', 'google_email', 'google_token_expires_at',
                'google_calendar_id', 'google_connected_at', 'notify_incoming_form_email',
                'email_verified_at', 'employee_id', 'gender', 'address',
            ]);

            if ($diff['summary'] === '') {
                return;
            }

            $roleChanged = in_array('role', $diff['changed_keys'], true);
            ActivityLogger::recordForCurrentUser(
                $roleChanged ? 'keamanan' : 'akun',
                $roleChanged ? 'user.role_changed' : 'user.updated',
                $roleChanged ? 'Mengubah Peran Akun Pengguna' : 'Memperbarui Akun Pengguna',
                'Akun ' . $user->name . ' diperbarui: ' . $diff['summary'] . '.',
                $diff['summary'],
                [
                    'subject_type' => 'User',
                    'subject_id' => $user->id,
                    'old_values' => $diff['old_values'],
                    'new_values' => $diff['new_values'],
                ]
            );
        });

        User::deleted(function (User $user) {
            $roleLabel = ActivityLogger::formatAuditFieldValue('role', $user->role);
            ActivityLogger::recordForCurrentUser(
                'akun',
                'user.deleted',
                'Menghapus / Menonaktifkan Akun Pengguna',
                'Akun ' . $user->name . ' (' . $user->email . ', ' . $roleLabel . ') dihapus dari akses aktif.',
                'Hapus Akun ' . $roleLabel,
                [
                    'subject_type' => 'User',
                    'subject_id' => $user->id,
                    'old_values' => [
                        'Nama' => $user->name,
                        'Email' => $user->email,
                        'Peran' => $roleLabel,
                    ],
                ]
            );
        });

        Counselor::created(function (Counselor $counselor) {
            ActivityLogger::recordForCurrentUser(
                'akun',
                'counselor.created',
                'Menambahkan Data Psikolog',
                'Data psikolog ' . $counselor->name . ' ditambahkan ke direktori.',
                $counselor->name,
                [
                    'subject_type' => 'Counselor',
                    'subject_id' => $counselor->id,
                ]
            );
        });

        Counselor::updated(function (Counselor $counselor) {
            $diff = ActivityLogger::buildBeforeAfterDiff($counselor, [
                'name' => 'Nama Psikolog',
                'status' => 'Status Psikolog',
                'specialization' => 'Spesialisasi',
                'email' => 'Email',
                'phone' => 'No. Telepon',
            ], ['photo', 'notes', 'address', 'city', 'province', 'country', 'sipp_number', 'str_number']);

            if ($diff['summary'] === '') {
                return;
            }

            ActivityLogger::recordForCurrentUser(
                'akun',
                'counselor.updated',
                'Memperbarui Data Psikolog',
                'Data psikolog ' . $counselor->name . ' diperbarui: ' . $diff['summary'] . '.',
                $diff['summary'],
                [
                    'subject_type' => 'Counselor',
                    'subject_id' => $counselor->id,
                    'old_values' => $diff['old_values'],
                    'new_values' => $diff['new_values'],
                ]
            );
        });

        Counselor::deleted(function (Counselor $counselor) {
            ActivityLogger::recordForCurrentUser(
                'akun',
                'counselor.deleted',
                'Menghapus Data Psikolog',
                'Data psikolog ' . $counselor->name . ' dihapus dari direktori.',
                'Hapus Psikolog',
                [
                    'subject_type' => 'Counselor',
                    'subject_id' => $counselor->id,
                ]
            );
        });

        // 8. BERKAS FORMULIR KLIEN (Non-followup agar tidak duplikat dengan incoming_form.followup_updated)
        ClientForm::updated(function (ClientForm $form) {
            $diff = ActivityLogger::buildClientFormDiff($form);

            if ($diff['summary'] === '') {
                return;
            }

            $clientName = $form->client?->name ?? ($form->client_name ?: 'Klien');
            ActivityLogger::recordForCurrentUser(
                'klien',
                'client_form.updated',
                'Memperbarui Berkas Formulir Klien',
                'Berkas formulir (' . ($form->form_type_label ?? $form->form_type) . ') milik ' . $clientName . ' diperbarui: ' . $diff['summary'] . '.',
                $diff['summary'],
                [
                    'subject_type' => 'ClientForm',
                    'subject_id' => $form->id,
                    'old_values' => $diff['old_values'],
                    'new_values' => $diff['new_values'],
                ]
            );
        });
    }
}
