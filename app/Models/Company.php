<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Company extends Model
{
    protected $fillable = [
        'name',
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
