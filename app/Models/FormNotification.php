<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormNotification extends Model
{
    public const TYPE_INCOMING_FORM = 'incoming_form';

    public const EMAIL_PENDING = 'pending';
    public const EMAIL_SENT = 'sent';
    public const EMAIL_FAILED = 'failed';
    public const EMAIL_SKIPPED = 'skipped';

    protected $fillable = [
        'client_form_id',
        'user_id',
        'type',
        'title',
        'message',
        'read_at',
        'emailed_at',
        'email_status',
        'email_error',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'emailed_at' => 'datetime',
    ];

    public function getEmailStatusLabelAttribute(): string
    {
        return match ($this->email_status) {
            self::EMAIL_SENT => 'Terkirim',
            self::EMAIL_FAILED => 'Gagal',
            self::EMAIL_SKIPPED => 'Dinonaktifkan',
            default => 'Menunggu',
        };
    }

    public function clientForm(): BelongsTo
    {
        return $this->belongsTo(ClientForm::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function isRead(): bool
    {
        return !is_null($this->read_at);
    }

    public function markAsRead(): void
    {
        if (is_null($this->read_at)) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }
}
