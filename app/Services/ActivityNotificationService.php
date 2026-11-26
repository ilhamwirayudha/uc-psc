<?php

namespace App\Services;

use App\Mail\ActivityAlertMail;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ActivityNotificationService
{
    private static bool $isDispatching = false;

    /**
     * Katalog 5 kategori notifikasi email yang dapat diatur per akun Admin/Staff.
     * Default: hanya `incoming_form` yang aktif (kategori lain opt-in untuk mencegah spam).
     *
     * @var array<string, array{label: string, description: string, default: bool}>
     */
    public const EMAIL_CATEGORIES = [
        'incoming_form' => [
            'label' => 'Formulir Masuk Baru',
            'description' => 'Klien baru mengisi salah satu dari 7 formulir publik UC PSC.',
            'default' => true,
        ],
        'booking_schedule' => [
            'label' => 'Jadwal & Layanan',
            'description' => 'Booking baru dibuat, perubahan jadwal/status, pembatalan, atau penghapusan booking.',
            'default' => false,
        ],
        'finance_payment' => [
            'label' => 'Pembayaran & Keuangan',
            'description' => 'Perubahan tarif/status pembayaran, overtime, serta transaksi pembayaran.',
            'default' => false,
        ],
        'assignment_psychotest' => [
            'label' => 'Penugasan & Progres Psikotes',
            'description' => 'Penugasan/pengalihan psikolog, staff, editor, kandidat KILAT, dan checklist selesai.',
            'default' => false,
        ],
        'security_sensitive' => [
            'label' => 'Keamanan & Penghapusan Data Sensitif',
            'description' => 'Login diblokir (brute-force), perubahan peran/tambah/hapus akun tim, serta hapus klien/perusahaan.',
            'default' => false,
        ],
    ];

    /**
     * Pemetaan aksi UserActivityLog yang layak masuk Bell Icon Notifikasi & alert email
     * ke kategori preferensi email masing-masing.
     *
     * @var array<string, string>
     */
    public const URGENT_ACTION_TO_CATEGORY = [
        // Jadwal & Layanan
        'booking.created' => 'booking_schedule',
        'booking.updated' => 'booking_schedule',
        'booking.cancelled' => 'booking_schedule',
        'booking.deleted' => 'booking_schedule',

        // Pembayaran & Keuangan
        'booking.finance_updated' => 'finance_payment',
        'payment.created' => 'finance_payment',
        'payment.updated' => 'finance_payment',
        'payment.deleted' => 'finance_payment',

        // Penugasan & Progres Psikotes
        'assignee.created' => 'assignment_psychotest',
        'assignee.updated' => 'assignment_psychotest',
        'assignee.deleted' => 'assignment_psychotest',
        'candidate.reassigned' => 'assignment_psychotest',
        'checklist.step_checked' => 'assignment_psychotest',
        'checklist.batch_checked' => 'assignment_psychotest',

        // Keamanan & Penghapusan Data Sensitif
        'auth.login_locked' => 'security_sensitive',
        'user.created' => 'security_sensitive',
        'user.role_changed' => 'security_sensitive',
        'user.deleted' => 'security_sensitive',
        'client.deleted' => 'security_sensitive',
        'company.deleted' => 'security_sensitive',
    ];

    /**
     * Daftar aksi urgent yang layak tampil di Bell Icon Notifikasi.
     *
     * @return array<int, string>
     */
    public static function urgentActions(): array
    {
        return array_keys(self::URGENT_ACTION_TO_CATEGORY);
    }

    /**
     * Resolve kategori preferensi email dari kode aksi UserActivityLog.
     */
    public static function categoryForAction(?string $action): ?string
    {
        if (!$action) {
            return null;
        }

        return self::URGENT_ACTION_TO_CATEGORY[$action] ?? null;
    }

    /**
     * Kirim email alert non-blocking ke Admin/Staff yang mengaktifkan kategori terkait.
     * Aksi yang dilakukan oleh diri sendiri tidak dikirim ke email pelaku sendiri.
     */
    public static function dispatchEmailIfUrgent(UserActivityLog $log): void
    {
        if (self::$isDispatching) {
            return;
        }

        $categoryKey = self::categoryForAction($log->action);
        if ($categoryKey === null) {
            return;
        }

        if (!config('mail.incoming_form_email_enabled', true)) {
            return;
        }

        if (app()->runningInConsole() && !app()->runningUnitTests()) {
            return;
        }

        self::$isDispatching = true;
        try {
            $categoryLabel = self::EMAIL_CATEGORIES[$categoryKey]['label'] ?? 'Aktivitas Penting';

            $recipients = User::query()
                ->whereIn('role', ['admin', 'staff'])
                ->whereNotNull('email')
                ->get();

            foreach ($recipients as $recipient) {
                // Jangan kirim email untuk aksi yang dilakukan oleh user itu sendiri
                if ($log->user_id !== null && (int) $recipient->id === (int) $log->user_id) {
                    continue;
                }

                if (!$recipient->wantsEmailForCategory($categoryKey)) {
                    continue;
                }

                try {
                    Mail::to($recipient->email)->send(new ActivityAlertMail($log, $recipient, $categoryLabel));
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengirim email alert aktivitas: ' . $e->getMessage(), [
                        'activity_log_id' => $log->id,
                        'action' => $log->action,
                        'recipient_id' => $recipient->id,
                        'recipient_email' => $recipient->email,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal memproses pengiriman email alert aktivitas: ' . $e->getMessage(), [
                'activity_log_id' => $log->id ?? null,
                'action' => $log->action ?? null,
            ]);
        } finally {
            self::$isDispatching = false;
        }
    }
}
