<?php

namespace App\Models;

use App\Services\PublicMediaStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'name',
        'avatar',
        'category',
        'email',
        'phone',
        'address',
        'nib',
        'npwp',
        'notes',
        'pic_name',
        'pic_phone',
        'pic_email',
        'pic_notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return PublicMediaStorage::url($this->avatar);
    }

    public function getCategoryLabelAttribute(): string
    {
        return $this->category === 'kerja_sama' ? 'Kerja Sama' : 'Umum';
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function psychotestBookings(): HasMany
    {
        return $this->hasMany(Booking::class)->where('kategori', 'psikotes');
    }

    public function bookingCandidates(): HasManyThrough
    {
        return $this->hasManyThrough(BookingCandidate::class, Booking::class);
    }
}
