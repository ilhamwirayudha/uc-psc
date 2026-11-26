<?php

namespace App\Services;

use App\Mail\IncomingClientFormMail;
use App\Models\Booking;
use App\Models\ClientForm;
use App\Models\FormNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class IncomingFormNotificationService
{
    /**
     * Buat notifikasi in-app dan kirim notifikasi email (non-blocking) untuk seluruh akun Admin & Staff
     * saat formulir publik baru masuk.
     */
    public function notifyNewSubmission(ClientForm $clientForm): void
    {
        try {
            $clientForm->loadMissing(['client', 'booking']);

            $recipients = User::whereIn('role', ['admin', 'staff'])->get();
            if ($recipients->isEmpty()) {
                return;
            }

            $formLabel = $clientForm->form_type_label;
            $clientName = trim((string) ($clientForm->client_name ?: ($clientForm->client?->name ?? 'Klien Baru')));
            $ticket = $clientForm->ticket_number;

            $title = "Formulir Masuk: {$formLabel}";
            $message = "{$clientName} ({$ticket}) baru saja mengirimkan {$formLabel}.";

            foreach ($recipients as $recipient) {
                $notification = FormNotification::firstOrCreate(
                    [
                        'client_form_id' => $clientForm->id,
                        'user_id' => $recipient->id,
                        'type' => FormNotification::TYPE_INCOMING_FORM,
                    ],
                    [
                        'title' => $title,
                        'message' => $message,
                        'email_status' => FormNotification::EMAIL_PENDING,
                    ]
                );

                $this->sendEmailForNotification($notification, $clientForm, $recipient, false);
            }
        } catch (\Throwable $e) {
            Log::error('Gagal membuat notifikasi formulir masuk: ' . $e->getMessage(), [
                'client_form_id' => $clientForm->id ?? null,
                'ticket_number' => $clientForm->ticket_number ?? null,
            ]);
        }
    }

    /**
     * Kirim email notifikasi untuk 1 baris FormNotification dengan pencatatan status (sent/failed/skipped)
     * dan proteksi non-blocking serta idempoten.
     */
    public function sendEmailForNotification(
        FormNotification $notification,
        ClientForm $clientForm,
        User $recipient,
        bool $forceResend = false
    ): string {
        if (
            !$forceResend
            && $notification->email_status === FormNotification::EMAIL_SENT
            && !is_null($notification->emailed_at)
        ) {
            return FormNotification::EMAIL_SENT;
        }

        if (!config('mail.incoming_form_email_enabled', true)) {
            $notification->forceFill([
                'email_status' => FormNotification::EMAIL_SKIPPED,
                'email_error' => 'Notifikasi email dinonaktifkan secara global pada konfigurasi server.',
            ])->save();

            return FormNotification::EMAIL_SKIPPED;
        }

        if (!$recipient->wantsIncomingFormEmail()) {
            $notification->forceFill([
                'email_status' => FormNotification::EMAIL_SKIPPED,
                'email_error' => 'Dinonaktifkan pada preferensi akun pengguna.',
            ])->save();

            return FormNotification::EMAIL_SKIPPED;
        }

        try {
            Mail::to($recipient->email)->send(new IncomingClientFormMail($clientForm, $recipient));

            $notification->forceFill([
                'emailed_at' => now(),
                'email_status' => FormNotification::EMAIL_SENT,
                'email_error' => null,
            ])->save();

            return FormNotification::EMAIL_SENT;
        } catch (\Throwable $e) {
            $errorMsg = Str::limit($e->getMessage(), 500);
            $notification->forceFill([
                'email_status' => FormNotification::EMAIL_FAILED,
                'email_error' => $errorMsg,
            ])->save();

            Log::error('Gagal mengirim email notifikasi formulir masuk: ' . $e->getMessage(), [
                'client_form_id' => $clientForm->id,
                'recipient_id' => $recipient->id,
                'recipient_email' => $recipient->email,
            ]);

            return FormNotification::EMAIL_FAILED;
        }
    }

    /**
     * Kirim ulang email notifikasi untuk formulir tertentu (hanya yang gagal atau belum terkirim, atau paksa ulang).
     *
     * @return array{sent: int, skipped: int, failed: int}
     */
    public function resendEmailsForForm(ClientForm $clientForm, bool $onlyFailedOrPending = true): array
    {
        $summary = ['sent' => 0, 'skipped' => 0, 'failed' => 0];
        $clientForm->loadMissing(['client', 'booking']);

        $recipients = User::whereIn('role', ['admin', 'staff'])->get();
        $formLabel = $clientForm->form_type_label;
        $clientName = trim((string) ($clientForm->client_name ?: ($clientForm->client?->name ?? 'Klien Baru')));
        $ticket = $clientForm->ticket_number;

        foreach ($recipients as $recipient) {
            $notification = FormNotification::firstOrCreate(
                [
                    'client_form_id' => $clientForm->id,
                    'user_id' => $recipient->id,
                    'type' => FormNotification::TYPE_INCOMING_FORM,
                ],
                [
                    'title' => "Formulir Masuk: {$formLabel}",
                    'message' => "{$clientName} ({$ticket}) baru saja mengirimkan {$formLabel}.",
                    'email_status' => FormNotification::EMAIL_PENDING,
                ]
            );

            if ($onlyFailedOrPending && $notification->email_status === FormNotification::EMAIL_SENT && !is_null($notification->emailed_at)) {
                continue;
            }

            $result = $this->sendEmailForNotification($notification, $clientForm, $recipient, !$onlyFailedOrPending);
            if (isset($summary[$result])) {
                $summary[$result]++;
            }
        }

        return $summary;
    }

    /**
     * Tandai notifikasi milik pengguna tertentu sebagai sudah dibaca (1 formulir atau seluruhnya).
     */
    public function markReadForUser(User $user, ?int $clientFormId = null): int
    {
        $query = FormNotification::where('user_id', $user->id)->whereNull('read_at');

        if ($clientFormId !== null) {
            $query->where('client_form_id', $clientFormId);
        }

        return $query->update(['read_at' => now()]);
    }

    /**
     * Sinkronisasi otomatis followup_status formulir menjadi sudah_dibooking saat booking dijadwalkan/dibuat.
     */
    public function syncBookedFromBooking(Booking $booking, ?int $actorUserId = null): void
    {
        $forms = ClientForm::where('booking_id', $booking->id)
            ->when($booking->client_form_id, fn ($q) => $q->orWhere('id', $booking->client_form_id))
            ->get();

        foreach ($forms as $form) {
            $form->syncFollowupBooked($actorUserId);
            if ($actorUserId) {
                FormNotification::where('user_id', $actorUserId)
                    ->where('client_form_id', $form->id)
                    ->whereNull('read_at')
                    ->update(['read_at' => now()]);
            }
        }
    }

    /**
     * Kembalikan status tindak lanjut formulir ketika booking dibatalkan/dihapus agar tetap tampak di antrean tindak lanjut.
     */
    public function revertBookedForBooking(int $bookingId): void
    {
        ClientForm::where('booking_id', $bookingId)
            ->where('followup_status', ClientForm::FOLLOWUP_SUDAH_DIBOOKING)
            ->update([
                'followup_status' => ClientForm::FOLLOWUP_KONFIRMASI_JADWAL,
            ]);
    }
}
