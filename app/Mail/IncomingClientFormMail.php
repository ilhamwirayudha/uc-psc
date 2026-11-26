<?php

namespace App\Mail;

use App\Http\Middleware\EnforceDomainBoundary;
use App\Models\ClientForm;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class IncomingClientFormMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $portalDetailUrl;
    public string $incomingLogUrl;
    public string $resultsUrl;
    public ?string $clientWhatsappUrl;
    public string $submittedAtFormatted;
    public string $clientEmail;

    public function __construct(
        public readonly ClientForm $clientForm,
        public readonly User $recipient
    ) {
        $this->clientForm->loadMissing(['client', 'booking']);

        $this->portalDetailUrl = $this->resolvePortalDetailUrl();
        $this->incomingLogUrl = EnforceDomainBoundary::buildAppUrl('incoming-forms.index', [
            'search' => $this->clientForm->ticket_number,
            'open' => $this->clientForm->id,
        ]);
        $this->resultsUrl = EnforceDomainBoundary::buildAppUrl('client-forms.results', [
            'category' => $this->clientForm->form_type,
        ]);
        $this->clientWhatsappUrl = $this->clientForm->client_whatsapp_url;
        $this->submittedAtFormatted = ($this->clientForm->created_at ?? now())
            ->locale('id')
            ->isoFormat('D MMMM Y, HH:mm');
        $this->clientEmail = trim((string) ($this->clientForm->answers['email'] ?? $this->clientForm->client?->email ?? ''));
    }

    public function envelope(): Envelope
    {
        $clientName = trim((string) ($this->clientForm->client_name ?: ($this->clientForm->client?->name ?? 'Klien Baru')));
        $formLabel = $this->clientForm->form_type_label;

        $replyTo = [];
        if ($this->clientEmail !== '' && filter_var($this->clientEmail, FILTER_VALIDATE_EMAIL)) {
            $replyTo[] = new Address($this->clientEmail, $clientName);
        }

        return new Envelope(
            subject: "[UC PSC] Formulir Masuk: {$formLabel} — {$clientName}",
            replyTo: $replyTo,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.incoming-client-form',
            text: 'emails.incoming-client-form-text',
        );
    }

    private function resolvePortalDetailUrl(): string
    {
        if ($this->clientForm->booking_id) {
            if ($this->clientForm->booking?->kategori === 'psikotes') {
                return EnforceDomainBoundary::buildAppUrl('psychotest-bookings.show', [
                    'booking' => $this->clientForm->booking_id,
                ]);
            }

            return EnforceDomainBoundary::buildAppUrl('bookings.show', [
                'booking' => $this->clientForm->booking_id,
            ]);
        }

        if ($this->clientForm->client_id) {
            return EnforceDomainBoundary::buildAppUrl('clients.show', [
                'client' => $this->clientForm->client_id,
            ]);
        }

        return EnforceDomainBoundary::buildAppUrl('incoming-forms.index', [
            'search' => $this->clientForm->ticket_number,
            'open' => $this->clientForm->id,
        ]);
    }
}

