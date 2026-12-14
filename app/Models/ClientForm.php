<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientForm extends Model
{
    public const FOLLOWUP_BARU = 'baru';
    public const FOLLOWUP_SUDAH_DIBACA = 'sudah_dibaca';
    public const FOLLOWUP_KONFIRMASI_JADWAL = 'konfirmasi_jadwal';
    public const FOLLOWUP_SUDAH_DIBOOKING = 'sudah_dibooking';

    public const FOLLOWUP_STATUSES = [
        self::FOLLOWUP_BARU => 'Baru',
        self::FOLLOWUP_SUDAH_DIBACA => 'Sudah Dibaca',
        self::FOLLOWUP_KONFIRMASI_JADWAL => 'Konfirmasi Jadwal',
        self::FOLLOWUP_SUDAH_DIBOOKING => 'Sudah Dibooking',
    ];

    protected $fillable = [
        'ticket_number',
        'form_type',
        'client_id',
        'booking_id',
        'client_name',
        'client_phone',
        'company_name',
        'consent_agreed',
        'consent_agreed_at',
        'service_preference',
        'booking_status',
        'followup_status',
        'followed_up_by',
        'followed_up_at',
        'answers',
        'admin_notes',
        'ip_address',
    ];

    protected $casts = [
        'consent_agreed' => 'boolean',
        'consent_agreed_at' => 'datetime',
        'followed_up_at' => 'datetime',
        'answers' => 'array',
    ];

    protected $appends = [
        'form_type_label',
        'followup_status_label',
        'pdf_filename',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function followedUpBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'followed_up_by');
    }

    public function formNotifications(): HasMany
    {
        return $this->hasMany(FormNotification::class);
    }

    public function getFollowupStatusLabelAttribute(): string
    {
        $status = $this->followup_status ?: self::FOLLOWUP_BARU;

        return self::FOLLOWUP_STATUSES[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Kategori layanan yang dipilih pada Biography Form (English) via field `answers.service_interest`.
     * Mengembalikan 'konseling', 'psikotes', atau null (untuk data lama sebelum pilihan ini ditambahkan).
     */
    public function getBiographyServiceCategoryAttribute(): ?string
    {
        if ($this->form_type !== 'biography_en') {
            return null;
        }
        $answers = is_array($this->answers) ? $this->answers : [];
        $raw = strtolower(trim((string) ($answers['service_interest'] ?? '')));
        if ($raw === 'counseling' || $raw === 'konseling') {
            return 'konseling';
        }
        if ($raw === 'psychotest' || $raw === 'psikotes') {
            return 'psikotes';
        }

        return null;
    }

    public function isEligibleForCounselingQueue(): bool
    {
        if (in_array($this->form_type, ['anak', 'dewasa', 'pra_nikah', 'pernikahan'], true)) {
            return true;
        }

        return $this->form_type === 'biography_en' && $this->biography_service_category === 'konseling';
    }

    public function isEligibleForPsychotestQueue(): bool
    {
        if (in_array($this->form_type, ['industri', 'non_industri'], true)) {
            return true;
        }

        // Untuk Biography Form (English): masuk antrean Psikotes kecuali klien secara eksplisit memilih Counseling.
        return $this->form_type === 'biography_en' && $this->biography_service_category !== 'konseling';
    }

    public function markFollowupStatus(string $status, ?int $userId = null, array $extraAttributes = []): void
    {
        if (!array_key_exists($status, self::FOLLOWUP_STATUSES)) {
            return;
        }

        $payload = array_merge($extraAttributes, [
            'followup_status' => $status,
        ]);

        if ($userId !== null) {
            $payload['followed_up_by'] = $userId;
        }

        if ($status !== self::FOLLOWUP_BARU) {
            $payload['followed_up_at'] = now();
        }

        $this->update($payload);
    }

    public function syncFollowupBooked(?int $userId = null): void
    {
        $this->markFollowupStatus(self::FOLLOWUP_SUDAH_DIBOOKING, $userId);
    }

    /**
     * Normalisasi nomor HP Indonesia/internasional menjadi digit siap pakai untuk tautan wa.me.
     */
    public static function normalizeWhatsappDigits(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) ($phone ?? ''));
        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return $digits;
    }

    /**
     * Tautan cepat WhatsApp (wa.me) langsung ke pendaftar dengan pesan pembuka resmi UC PSC.
     */
    public function getClientWhatsappUrlAttribute(): ?string
    {
        $digits = self::normalizeWhatsappDigits($this->client_phone ?: $this->client?->phone);
        if (!$digits) {
            return null;
        }

        $clientName = trim((string) ($this->client_name ?: ($this->client?->name ?? 'Bapak/Ibu')));
        $formLabel = $this->form_type_label;
        $ticket = $this->ticket_number;

        if ($this->form_type === 'biography_en') {
            $text = "Hello {$clientName}, we are from Universitas Ciputra Psychological Service Center (UC PSC). We have received your {$formLabel} submission (Ticket: {$ticket}) and would like to coordinate your schedule.";
        } else {
            $text = "Halo {$clientName}, kami dari Universitas Ciputra Psychological Service Center (UC PSC). Kami telah menerima {$formLabel} Anda (No. Tiket: {$ticket}) dan ingin mengonfirmasi penjadwalan layanan Anda.";
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
    }

    /**
     * Tautan cepat WhatsApp (wa.me) berisi ringkasan formulir masuk siap kirim ke tim/psikolog internal.
     */
    public function getTeamCoordinationWhatsappUrlAttribute(): string
    {
        $clientName = trim((string) ($this->client_name ?: ($this->client?->name ?? '-')));
        $formLabel = $this->form_type_label;
        $ticket = $this->ticket_number;
        $prefLine = !empty($this->service_preference)
            ? "\n- Preferensi: " . ucfirst((string) $this->service_preference)
            : '';
        $companyPart = !empty($this->company_name) ? "\nPerusahaan: {$this->company_name}" : '';

        $text = "Halo tim UC PSC, ada formulir masuk baru:\n"
            . "- Layanan: {$formLabel}\n"
            . "- Nama: {$clientName}{$companyPart}\n"
            . "- No. Tiket: {$ticket}{$prefLine}\n\n"
            . "Mohon konfirmasi ketersediaan jadwal/tim ya. Terima kasih.";

        return 'https://wa.me/?text=' . rawurlencode($text);
    }

    public function getPdfFilenameAttribute(): string
    {
        $clientName = trim($this->client_name ?? $this->client?->name ?? ($this->answers['nama_lengkap'] ?? ''));
        if (empty($clientName)) {
            $clientName = $this->answers['nama_lengkap'] 
                ?? $this->answers['fullname'] 
                ?? $this->answers['full_name'] 
                ?? $this->answers['nama'] 
                ?? ($this->client?->name ?? 'Pasien');
        }

        $serviceLabel = $this->form_type_label ?? 'Layanan Konseling';

        $dateSource = $this->created_at ?? $this->consent_agreed_at ?? now();
        // Format tanggal dan jam: dd-mm-yyyy HH.ii.ss (contoh: 07-10-2026 15.06.55)
        // Catatan: Karakter '/' dan ':' dilarang oleh OS Windows/Mac/Linux pada nama file, sehingga digunakan '-' dan '.'
        $dateFormatted = $dateSource->format('d-m-Y H.i.s');

        // Bersihkan karakter yang dilarang pada penamaan file Windows: / \ : * ? " < > |
        $cleanName = trim(str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', $clientName));
        $cleanService = trim(str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', $serviceLabel));

        if (empty($cleanName)) {
            $cleanName = 'Pasien';
        }
        if (empty($cleanService)) {
            $cleanService = 'Layanan Konseling';
        }

        return "{$cleanName} - {$cleanService} - {$dateFormatted}";
    }

    public function getFormTypeLabelAttribute(): string
    {
        return match($this->form_type) {
            'anak' => 'Konseling Anak',
            'dewasa' => 'Konseling Dewasa',
            'pra_nikah' => 'Konseling Pra-Nikah',
            'pernikahan' => 'Konseling Pernikahan',
            'industri' => 'Layanan Industri',
            'non_industri' => 'Layanan Non-Industri',
            'biography_en' => 'Biography Form (English)',
            default => ucfirst(str_replace('_', ' ', $this->form_type)),
        };
    }

    public static function generateTicketNumber(string $formType): string
    {
        $prefix = match($formType) {
            'anak' => 'ANK',
            'dewasa' => 'DWS',
            'pra_nikah' => 'PRN',
            'pernikahan' => 'NIK',
            'industri' => 'IND',
            'non_industri' => 'NIN',
            'biography_en' => 'BIO',
            default => 'PSC',
        };

        $dateStr = now()->format('ymd');
        $random = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        return "PSC-{$prefix}-{$dateStr}-{$random}";
    }
}
