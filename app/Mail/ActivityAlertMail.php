<?php

namespace App\Mail;

use App\Http\Middleware\EnforceDomainBoundary;
use App\Models\User;
use App\Models\UserActivityLog;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ActivityAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $actorDisplayName;
    public string $occurredAtFormatted;
    public string $portalUrl;
    public string $settingsUrl;

    public function __construct(
        public readonly UserActivityLog $activityLog,
        public readonly User $recipient,
        public readonly string $categoryLabel
    ) {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $createdAt = $this->activityLog->created_at
            ? Carbon::parse($this->activityLog->created_at)->timezone($tz)
            : now()->timezone($tz);

        $this->actorDisplayName = trim((string) ($this->activityLog->actor_name ?: ($this->activityLog->user?->name ?? 'Sistem / Tamu')));
        $this->occurredAtFormatted = $createdAt->locale('id')->isoFormat('D MMMM Y, HH:mm');
        $this->portalUrl = $this->recipient->isAdmin()
            ? EnforceDomainBoundary::buildAppUrl('activity-logs.index', ['highlight' => 'act-' . $this->activityLog->id])
            : EnforceDomainBoundary::buildAppUrl('profile.edit', ['tab' => 'log-aktivitas']);
        $this->settingsUrl = EnforceDomainBoundary::buildAppUrl('profile.edit', ['tab' => 'pengaturan']);
    }

    public function envelope(): Envelope
    {
        $title = trim((string) ($this->activityLog->title ?: 'Aktivitas Penting'));

        return new Envelope(
            subject: "[UC PSC] {$this->categoryLabel}: {$title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.activity-alert',
            text: 'emails.activity-alert-text',
        );
    }
}
