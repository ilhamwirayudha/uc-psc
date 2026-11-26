<?php

namespace App\Models;

use App\Services\PublicMediaStorage;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name', 'email', 'password', 'role', 'notify_incoming_form_email', 'email_notification_preferences', 'counselor_id',
    'avatar', 'hero_banner', 'employee_id', 'position', 'phone', 'gender', 'address',
    'google_email', 'google_access_token', 'google_refresh_token',
    'google_token_expires_at', 'google_calendar_id', 'google_connected_at',
])]
#[Hidden(['password', 'remember_token', 'google_access_token', 'google_refresh_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get avatar url or null.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        return PublicMediaStorage::url($this->avatar);
    }

    /**
     * Get hero banner url or null.
     */
    public function getHeroBannerUrlAttribute(): ?string
    {
        return PublicMediaStorage::url($this->hero_banner);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notify_incoming_form_email' => 'boolean',
            'email_notification_preferences' => 'array',
            'google_access_token' => 'encrypted',
            'google_refresh_token' => 'encrypted',
            'google_token_expires_at' => 'datetime',
            'google_connected_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isPsikolog(): bool
    {
        return $this->role === 'psikolog';
    }

    public function hasGoogleCalendarConnected(): bool
    {
        return !empty($this->google_connected_at)
            && (!empty($this->google_refresh_token) || !empty($this->google_access_token));
    }

    public function counselor(): BelongsTo
    {
        return $this->belongsTo(Counselor::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'created_by');
    }

    public function assignedPairings(): HasMany
    {
        return $this->hasMany(Pairing::class, 'assigned_by');
    }

    public function bookingAssignees(): HasMany
    {
        return $this->hasMany(BookingAssignee::class);
    }

    public function googleCalendarEvents(): HasMany
    {
        return $this->hasMany(GoogleCalendarEvent::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(UserActivityLog::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function formNotifications(): HasMany
    {
        return $this->hasMany(FormNotification::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function unreadFormNotificationsCount(): int
    {
        if (!$this->isAdmin() && !$this->isStaff()) {
            return 0;
        }

        return $this->formNotifications()->whereNull('read_at')->count();
    }

    public function wantsIncomingFormEmail(): bool
    {
        if (!$this->isAdmin() && !$this->isStaff()) {
            return false;
        }

        if ($this->notify_incoming_form_email === false) {
            return false;
        }

        return !empty($this->email) && filter_var($this->email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Kembalikan peta preferensi email 5 kategori dengan default aman (hanya incoming_form aktif).
     *
     * @return array<string, bool>
     */
    public function emailNotificationPreferences(): array
    {
        $saved = is_array($this->email_notification_preferences) ? $this->email_notification_preferences : [];
        $result = [];

        foreach (\App\Services\ActivityNotificationService::EMAIL_CATEGORIES as $key => $meta) {
            if ($key === 'incoming_form') {
                $result[$key] = $this->notify_incoming_form_email !== false;
            } else {
                $result[$key] = array_key_exists($key, $saved)
                    ? (bool) $saved[$key]
                    : (bool) $meta['default'];
            }
        }

        return $result;
    }

    public function wantsEmailForCategory(string $categoryKey): bool
    {
        if (!$this->isAdmin() && !$this->isStaff()) {
            return false;
        }

        if (empty($this->email) || filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        if ($categoryKey === 'incoming_form') {
            return $this->wantsIncomingFormEmail();
        }

        $prefs = $this->emailNotificationPreferences();

        return (bool) ($prefs[$categoryKey] ?? false);
    }
}
