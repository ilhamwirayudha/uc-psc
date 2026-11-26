<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UserActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'actor_name',
        'actor_role',
        'category',
        'action',
        'subject_type',
        'subject_id',
        'title',
        'description',
        'meta',
        'old_values',
        'new_values',
        'reason',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Catat entri log aktivitas baru (append-only) dengan snapshot pelaku, IP, dan metadata audit.
     *
     * @param  array<string, mixed>  $context
     */
    public static function record(
        ?int $userId,
        string $category,
        string $action,
        string $title,
        string $description,
        ?string $meta = null,
        array $context = []
    ): self {
        $actorName = $context['actor_name'] ?? null;
        $actorRole = $context['actor_role'] ?? null;

        if (($actorName === null || $actorRole === null) && $userId !== null) {
            $authUser = auth()->user();
            if ($authUser && (int) $authUser->id === (int) $userId) {
                $actorName = $actorName ?? $authUser->name;
                $actorRole = $actorRole ?? $authUser->role;
            } else {
                $foundUser = User::withTrashed()->find($userId, ['id', 'name', 'role']);
                if ($foundUser) {
                    $actorName = $actorName ?? $foundUser->name;
                    $actorRole = $actorRole ?? $foundUser->role;
                }
            }
        }

        $req = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
        $ipAddress = $context['ip_address'] ?? ($req?->ip() ?: null);
        $rawUa = $context['user_agent'] ?? ($req?->userAgent() ?: null);
        $userAgent = $rawUa ? Str::limit((string) $rawUa, 250, '') : null;

        $reason = isset($context['reason']) && trim((string) $context['reason']) !== ''
            ? trim((string) $context['reason'])
            : null;

        $entry = static::create([
            'user_id' => $userId,
            'actor_name' => $actorName ? Str::limit((string) $actorName, 150, '') : null,
            'actor_role' => $actorRole ? Str::limit((string) $actorRole, 32, '') : null,
            'category' => $category,
            'action' => $action,
            'subject_type' => $context['subject_type'] ?? null,
            'subject_id' => isset($context['subject_id']) ? (int) $context['subject_id'] : null,
            'title' => $title,
            'description' => $description,
            'meta' => $meta !== null ? Str::limit($meta, 250) : null,
            'old_values' => ! empty($context['old_values']) ? $context['old_values'] : null,
            'new_values' => ! empty($context['new_values']) ? $context['new_values'] : null,
            'reason' => $reason,
            'ip_address' => $ipAddress ? Str::limit((string) $ipAddress, 45, '') : null,
            'user_agent' => $userAgent,
        ]);

        \App\Services\ActivityNotificationService::dispatchEmailIfUrgent($entry);

        return $entry;
    }
}
