<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'client_id',
        'company_id',
        'pic_name',
        'client_form_id',
        'kategori',
        'service_tier',
        'service_package_key',
        'service_package_name',
        'price',
        'final_price',
        'overtime_price',
        'billing_scheme',
        'requires_outgoing_letter',
        'delivery_mode',
        'tanggal_booking_dibuat',
        'tanggal_dijadwalkan',
        'status',
        'staff_penguji_id',
        'staff_koreksi_id',
        'staff_pelapor_id',
        'counselor_id',
        'follow_up_of_booking_id',
        'payment_transaction_id',
        'notes',
        // Realisasi sesi & kalkulasi overtime
        'session_start',
        'session_end',
        'session_duration_standard',
        'overtime_minutes',
        'overtime_units',
        'actual_duration_minutes',
        'is_overtime',
        'payment_workflow_status',
        'va_number',
        'finance_invoice_number',
        'payment_proof_notes',
        'payment_proof_path',
        'paid_at',
        'overtime_payment_status',
        'overtime_finance_invoice_number',
        'overtime_va_number',
        'overtime_final_price',
        'is_payment_forfeited',
        'forfeited_amount',
        'forfeited_reason',
        'rescheduled_at',
        'rescheduled_by',
        'gcal_sync_status',
        'last_gcal_synced_at',
        'session_notes',
        'session_type',
        'location',
    ];

    /**
     * Buat data booking awal otomatis ketika formulir layanan klien disubmit.
     * Detail penugasan konselor/staff, jadwal, waktu, lokasi, status, dan catatan
     * dibiarkan kosong/default agar dapat diisi menyusul oleh admin/user.
     */
    public static function createInitialForForm(Client $client, string $formType, ?string $servicePreference = null, ?int $clientFormId = null): self
    {
        $isKonseling = in_array($formType, ['dewasa', 'anak', 'pra_nikah', 'pernikahan']);
        $isPsikotes = in_array($formType, ['industri', 'non_industri']);
        $isBiography = ($formType === 'biography_en');

        $kategori = null;
        $serviceTier = null;

        if ($isKonseling) {
            $kategori = 'konseling';
        } elseif ($isPsikotes) {
            $kategori = 'psikotes';
            $serviceTier = ($formType === 'industri' ? 'industri' : 'non_industri_bakat_minat');
        } elseif ($isBiography) {
            // Biography Form (English) fleksibel untuk WNA (Konseling WNA atau Psikotes)
            $kategori = 'pending';
        }

        $sessionType = null;
        if ($isKonseling && !empty($servicePreference)) {
            $sessionType = str_contains(strtolower($servicePreference), 'online') ? 'online' : 'tatap_muka';
        }

        $booking = self::create([
            'client_id' => $client->id,
            'client_form_id' => $clientFormId,
            'kategori' => $kategori,
            'service_tier' => $serviceTier,
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => null,
            'session_start' => null,
            'session_end' => null,
            'session_duration_standard' => 60,
            'overtime_minutes' => 0,
            'session_notes' => null,
            'session_type' => $sessionType,
            'location' => null,
            'status' => $isPsikotes ? 'baru' : 'data_masuk',
            'staff_penguji_id' => null,
            'staff_koreksi_id' => null,
            'staff_pelapor_id' => null,
            'counselor_id' => null,
            'notes' => null,
        ]);

        if ($formType === 'industri' && !empty($client->name)) {
            BookingParticipant::create([
                'booking_id' => $booking->id,
                'nama_peserta' => $client->name,
            ]);
            ClientParticipant::firstOrCreate([
                'client_id' => $client->id,
                'nama_peserta' => $client->name,
            ]);
        }

        return $booking;
    }

    protected function casts(): array
    {
        return [
            'tanggal_booking_dibuat' => 'date',
            'tanggal_dijadwalkan' => 'date',
            'requires_outgoing_letter' => 'boolean',
            'is_overtime' => 'boolean',
            'is_payment_forfeited' => 'boolean',
            'overtime_units' => 'integer',
            'price' => 'decimal:2',
            'final_price' => 'decimal:2',
            'overtime_price' => 'decimal:2',
            'overtime_final_price' => 'decimal:2',
            'forfeited_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'rescheduled_at' => 'datetime',
            'last_gcal_synced_at' => 'datetime',
        ];
    }

    // --- Computed Attributes untuk Realisasi Sesi ---

    /**
     * Nama tampilan klien pada daftar sesi & kalender.
     * Untuk sesi Konseling Pra-Nikah / Pernikahan, tampilkan nama pasangan ("Pengisi & Pasangan")
     * dari formulir terkait agar langsung terlihat sebagai 1 pasang klien.
     */
    public function getDisplayClientNameAttribute(): string
    {
        $form = $this->relationLoaded('clientForm') ? $this->clientForm : $this->clientForm()->first();
        if ($form && in_array($form->form_type, ['pra_nikah', 'pernikahan'], true) && !empty(trim((string) $form->client_name))) {
            return trim((string) $form->client_name);
        }

        if ($this->kategori === 'psikotes') {
            if ($this->company?->name) {
                return $this->company->name;
            }
            if ($this->client?->name) {
                return $this->client->name;
            }
            if ($this->isSpecialNonIndustri()) {
                $pkgLabel = trim((string) ($this->service_package_name ?: 'MNA'));
                return $this->pic_name ? "MNA — {$this->pic_name}" : "MNA — {$pkgLabel}";
            }
            $firstCand = $this->relationLoaded('candidates')
                ? $this->candidates->first()?->candidate_name
                : $this->candidates()->value('candidate_name');
            if ($firstCand) {
                return $firstCand;
            }
        }

        return $this->client?->name ?? $this->company?->name ?? '-';
    }

    /**
     * Hitung nominal dasar overtime untuk keperluan rekap/tagihan.
     */
    public function getOvertimeRecapBaseAmountAttribute(): float
    {
        if (!$this->is_overtime) {
            return 0.0;
        }
        $units = max(1, (int) ($this->overtime_units ?: 1));
        $unitPrice = (float) ($this->overtime_price ?? $this->price ?? 0);

        return $units * $unitPrice;
    }

    /**
     * Hitung nominal final overtime untuk keperluan Rekap Bulanan (I).
     */
    public function getOvertimeRecapFinalAmountAttribute(): float
    {
        if (!$this->is_overtime) {
            return 0.0;
        }

        return $this->overtime_final_price !== null
            ? (float) $this->overtime_final_price
            : $this->overtime_recap_base_amount;
    }

    /**
     * Biaya penalti reschedule mendadak (< 24 jam) klien Internal UC (I) yang ikut masuk Rekap Bulanan (konfirmasi UC PSC #12).
     */
    public function getReschedulePenaltyRecapAmountAttribute(): float
    {
        if ($this->kategori !== 'konseling' || $this->billing_scheme !== 'I' || !$this->is_payment_forfeited) {
            return 0.0;
        }

        return (float) ($this->forfeited_amount ?? $this->final_price ?? $this->price ?? 0);
    }

    /**
     * Apakah sesi sudah direalisasikan (jam masuk & keluar sudah diinput).
     */
    public function getIsRealizedAttribute(): bool
    {
        return !is_null($this->session_start) && !is_null($this->session_end);
    }

    /**
     * Total durasi sesi dalam menit (berdasarkan session_start & session_end).
     */
    public function getSessionDurationMinutesAttribute(): ?int
    {
        if (!$this->is_realized) return null;
        [$sh, $sm] = explode(':', substr($this->session_start, 0, 5));
        [$eh, $em] = explode(':', substr($this->session_end, 0, 5));
        $startMin = (int)$sh * 60 + (int)$sm;
        $endMin   = (int)$eh * 60 + (int)$em;
        return max(0, $endMin - $startMin);
    }

    /**
     * Apakah sesi ini overtime (standar 60 menit + toleransi 30 menit = > 90 menit).
     * Hanya berlaku pada sesi konseling yang telah masuk tahap realisasi / pasca-sesi.
     */
    public function getIsOvertimeAttribute(): bool
    {
        if ($this->kategori !== 'konseling' || !in_array($this->status, ['perlu_bayar_overtime', 'perlu_sesi_lanjutan', 'selesai'], true)) {
            return (bool) ($this->attributes['is_overtime'] ?? false);
        }

        $duration = $this->session_duration_minutes;
        if ($duration === null) {
            return (bool) ($this->attributes['is_overtime'] ?? false);
        }
        $standard = (int) ($this->session_duration_standard ?: 60);
        return $duration > ($standard + 30);
    }

    /**
     * Label durasi sesi untuk tampilan (misal: "1 jam 40 menit").
     */
    public function getSessionDurationLabelAttribute(): ?string
    {
        $total = $this->session_duration_minutes;
        if ($total === null) return null;
        $hours   = intdiv($total, 60);
        $minutes = $total % 60;
        $parts   = [];
        if ($hours > 0) $parts[] = $hours . ' jam';
        if ($minutes > 0) $parts[] = $minutes . ' menit';
        return implode(' ', $parts) ?: '0 menit';
    }

    /**
     * Menit overtime (dihitung dari standar 60 menit apabila durasi melewati batas toleransi 90 menit).
     */
    public function getOvertimeMinutesComputedAttribute(): int
    {
        if ($this->kategori !== 'konseling' || !in_array($this->status, ['perlu_bayar_overtime', 'perlu_sesi_lanjutan', 'selesai'], true)) {
            return (int) ($this->attributes['overtime_minutes'] ?? 0);
        }

        $total = $this->session_duration_minutes;
        if ($total === null) return 0;
        $standard = (int) ($this->session_duration_standard ?: 60);
        if ($total <= ($standard + 30)) {
            return 0;
        }
        return max(0, $total - $standard);
    }

    /**
     * Hitung kelipatan blok jam overtime sesuai aturan UC PSC (Opsi A):
     * Standar 60 mnt + toleransi 30 mnt (> 90 mnt baru overtime), lalu tiap blok 60 mnt = +1x tarif overtime.
     */
    public static function calculateOvertimeUnits(int $totalMinutes, int $standardMinutes = 60): int
    {
        $standard = max(1, $standardMinutes);
        if ($totalMinutes <= ($standard + 30)) {
            return 0;
        }

        return (int) ceil(($totalMinutes - $standard) / 60);
    }

    /**
     * Kelipatan unit overtime terhitung (91-120 mnt = 1x, 121-180 mnt = 2x, dst.).
     */
    public function getOvertimeUnitsComputedAttribute(): int
    {
        if ($this->kategori !== 'konseling' || !in_array($this->status, ['perlu_bayar_overtime', 'perlu_sesi_lanjutan', 'selesai'], true)) {
            return (int) ($this->attributes['overtime_units'] ?? 0);
        }

        $total = $this->session_duration_minutes;
        if ($total === null) {
            return (int) ($this->attributes['overtime_units'] ?? ($this->is_overtime ? 1 : 0));
        }

        $standard = (int) ($this->session_duration_standard ?: 60);
        return self::calculateOvertimeUnits($total, $standard);
    }

    /**
     * Total nominal biaya overtime (tarif overtime x kelipatan unit).
     */
    public function getOvertimeTotalAmountAttribute(): float
    {
        return (float) (($this->overtime_price ?? 0) * $this->overtime_units_computed);
    }

    // --- Relasi ke model lain ---

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function staffPenguji(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_penguji_id');
    }

    public function staffKoreksi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_koreksi_id');
    }

    public function staffPelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_pelapor_id');
    }

    public function counselor(): BelongsTo
    {
        return $this->belongsTo(Counselor::class);
    }

    public function paymentTransaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    // --- Self-referencing relasi (follow-up chain) ---

    public function followUpOf(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'follow_up_of_booking_id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(Booking::class, 'follow_up_of_booking_id');
    }

    // --- Relasi ke peserta ---

    public function participants(): HasMany
    {
        return $this->hasMany(BookingParticipant::class);
    }

    // --- Relasi ke hasil psikotes / assessment ---

    // --- Relasi ke formulir klien & workflow psikotes ---

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function serviceItems(): HasMany
    {
        return $this->hasMany(BookingServiceItem::class);
    }

    public function assignees(): HasMany
    {
        return $this->hasMany(BookingAssignee::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(BookingCandidate::class);
    }

    public function googleCalendarEvents(): HasMany
    {
        return $this->hasMany(GoogleCalendarEvent::class);
    }

    public function clientForms(): HasMany
    {
        return $this->hasMany(ClientForm::class);
    }

    public function clientForm(): BelongsTo
    {
        return $this->belongsTo(ClientForm::class, 'client_form_id');
    }

    // --- Helper Bisnis UC PSC ---

    public function isPaid(): bool
    {
        return in_array($this->payment_workflow_status, ['lunas', 'lunas_overtime'], true)
            || !is_null($this->paid_at);
    }

    /**
     * Kunci perubahan finansial/penghapusan untuk transaksi Lunas bagi non-Admin.
     */
    public function isFinancialLockedFor(?User $user): bool
    {
        return $this->isPaid() && (! $user || ! $user->isAdmin());
    }

    /**
     * Deteksi apakah payload update menurunkan tarif/nominal.
     *
     * @param  array<string, mixed>  $validated
     */
    public function isLoweringPrice(array $validated): bool
    {
        $incomingPackageName = trim((string) ($validated['service_package_name'] ?? $validated['counseling_type'] ?? ''));
        $currentPackageName = trim((string) ($this->service_package_name ?? $this->client?->counseling_type ?? ''));
        $isSwitchingCounselingPackage = $incomingPackageName !== ''
            && $incomingPackageName !== $currentPackageName;

        if (array_key_exists('final_price', $validated) && $validated['final_price'] !== null && $validated['final_price'] !== '') {
            $newFinal = (float) $validated['final_price'];
            if ($this->final_price !== null && $newFinal < (float) $this->final_price) {
                return true;
            }
            if ($this->final_price === null) {
                $effectiveBasePrice = ($isSwitchingCounselingPackage && array_key_exists('price', $validated) && $validated['price'] !== null && $validated['price'] !== '')
                    ? (float) $validated['price']
                    : ($this->price !== null ? (float) $this->price : null);
                if ($effectiveBasePrice !== null && $newFinal < $effectiveBasePrice) {
                    return true;
                }
            }
        }

        if (! $isSwitchingCounselingPackage && array_key_exists('price', $validated) && $validated['price'] !== null && $validated['price'] !== '') {
            $newPrice = (float) $validated['price'];
            if ($this->price !== null && $newPrice < (float) $this->price) {
                return true;
            }
        }

        if (array_key_exists('overtime_final_price', $validated) && $validated['overtime_final_price'] !== null && $validated['overtime_final_price'] !== '') {
            $newOtFinal = (float) $validated['overtime_final_price'];
            if ($this->overtime_final_price !== null && $newOtFinal < (float) $this->overtime_final_price) {
                return true;
            }
        }

        return false;
    }

    /**
     * Deteksi apakah payload update mengubah data finansial pada booking yang sudah berstatus Lunas.
     *
     * @param  array<string, mixed>  $validated
     */
    public function isModifyingPaidFinancials(array $validated): bool
    {
        if (! $this->isPaid()) {
            return false;
        }

        if (array_key_exists('final_price', $validated) && (float) ($validated['final_price'] ?? 0) !== (float) ($this->final_price ?? 0)) {
            if ($validated['final_price'] !== null || $this->final_price !== null) {
                return true;
            }
        }

        if (array_key_exists('price', $validated) && (float) ($validated['price'] ?? 0) !== (float) ($this->price ?? 0)) {
            return true;
        }

        if (isset($validated['billing_scheme']) && $validated['billing_scheme'] !== $this->billing_scheme) {
            return true;
        }

        if (isset($validated['payment_workflow_status']) && $validated['payment_workflow_status'] !== $this->payment_workflow_status) {
            return true;
        }

        return false;
    }

    /**
     * Konfirmasi Kak Ayu Gelombang 7 #2 (9 Des 2026):
     * Seluruh metode pengiriman (Softcopy, Hardcopy, maupun Keduanya) pada semua skema (v, I, R, -)
     * diperbolehkan dikirim sebelum Lunas karena Hardcopy justru dikirim bersamaan dengan Invoice.
     */
    public function allowsDeliveryBeforePayment(): bool
    {
        return true;
    }

    public function isSpecialNonIndustri(): bool
    {
        return $this->service_tier === 'non_industri_khusus';
    }

    /**
     * Matriks peran baku aktif per paket & metode pelaksanaan (Konfirmasi Kak Ayu Gelombang 4 & 5).
     *
     * @return array{psikolog: bool, tester: bool, skorer_manual: bool, skorer_software: bool, editor: bool}
     */
    public function activeRoleMatrix(): array
    {
        $profiles = [];

        $candidates = $this->relationLoaded('candidates') ? $this->candidates : collect();
        foreach ($candidates as $cand) {
            if ($cand->relationLoaded('booking') === false) {
                $cand->setRelation('booking', $this);
            }
            $profiles[] = $cand->workflowProfile();
        }

        if (empty($profiles)) {
            $items = $this->relationLoaded('serviceItems') ? $this->serviceItems : $this->serviceItems()->get();
            foreach ($items as $item) {
                $profiles[] = self::resolveWorkflowProfileFromMeta(
                    (string) ($item->service_tier ?? ''),
                    (string) ($item->service_package_key ?? ''),
                    (string) ($item->service_package_name ?? ''),
                    (string) ($this->session_type ?? 'online')
                );
            }
        }

        if (empty($profiles)) {
            $profiles[] = self::resolveWorkflowProfileFromMeta(
                (string) ($this->service_tier ?? ''),
                (string) ($this->service_package_key ?? ''),
                (string) ($this->service_package_name ?? ''),
                (string) ($this->session_type ?? 'online')
            );
        }

        $hasFull = in_array('full', $profiles, true);
        $hasEditorNeed = $hasFull || in_array('skorer_editor', $profiles, true);
        $allSkorerOnly = !empty($profiles) && count(array_unique($profiles)) === 1 && $profiles[0] === 'skorer_only';
        $isOffline = strtolower((string) ($this->session_type ?? 'online')) === 'tatap_muka';

        return [
            'psikolog' => $hasFull,
            'tester' => $hasFull,
            'skorer_manual' => true,
            'skorer_software' => $isOffline && !$allSkorerOnly,
            'editor' => $hasEditorNeed,
        ];
    }

    public static function resolveWorkflowProfileFromMeta(string $tier, string $pkgKey, string $pkgName, string $sessionType = 'online'): string
    {
        $tierNorm = strtolower(trim($tier));
        $keyNorm = strtolower(trim($pkgKey));
        $nameNorm = strtolower(trim($pkgName));
        $sessionNorm = strtolower(trim($sessionType));

        if ($keyNorm === 'konseling_ssct_epps' || str_contains($nameNorm, 'konseling psikotes') || str_contains($nameNorm, 'ssct')) {
            return 'skorer_only';
        }

        if ($tierNorm === 'non_industri_khusus') {
            return 'skorer_editor';
        }

        if (
            $tierNorm === 'non_industri_bakat_minat'
            && $sessionNorm === 'online'
            && (str_starts_with($keyNorm, 'short_') || str_contains($nameNorm, 'short'))
        ) {
            return 'skorer_editor';
        }

        return 'full';
    }

    public function getBillingSchemeLabelAttribute(): string
    {
        return match ($this->billing_scheme) {
            'I' => 'Rekap Internal UCS (I)',
            'R' => 'Rekap Perusahaan (R)',
            '-' => 'Tanpa Invoice Finance (-)',
            default => 'Reguler / Invoice (v)',
        };
    }

    public function getDeliveryModeLabelAttribute(): string
    {
        return match ($this->delivery_mode) {
            'hardcopy' => 'Hardcopy',
            'both' => 'Softcopy & Hardcopy',
            default => 'Softcopy',
        };
    }

    public function getEffectivePriceAttribute(): float
    {
        return (float) ($this->final_price ?? $this->price ?? 0);
    }

    /**
     * Format ringkasan petugas per peran (misal: "Sasa (2) Sisi (2)").
     */
    public function formatPsychologistQuotaSummary(): string
    {
        $candidates = $this->relationLoaded('candidates') ? $this->candidates : $this->candidates()->with('assignedPsikolog')->get();
        if ($candidates->isEmpty()) {
            $assignees = $this->relationLoaded('assignees')
                ? $this->assignees->where('role_type', 'psikolog')
                : $this->assignees()->where('role_type', 'psikolog')->with('counselor')->get();
            return $assignees->map(fn ($a) => $a->counselor?->name)->filter()->implode(', ') ?: '-';
        }

        $grouped = $candidates->whereNotNull('assigned_psikolog_id')->groupBy('assigned_psikolog_id');
        if ($grouped->isEmpty()) {
            return '-';
        }

        return $grouped->map(function ($items) {
            $name = $items->first()->assignedPsikolog?->name ?? 'Psikolog';
            return "{$name} ({$items->count()})";
        })->implode(', ');
    }

    public function formatAssigneeSummary(string $roleType): string
    {
        if ($roleType === 'psikolog') {
            return $this->formatPsychologistQuotaSummary();
        }

        if ($roleType === 'editor') {
            $candidates = $this->relationLoaded('candidates') ? $this->candidates : $this->candidates()->with('assignedEditor')->get();
            $grouped = $candidates->whereNotNull('assigned_editor_id')->groupBy('assigned_editor_id');
            if ($grouped->isNotEmpty()) {
                return $grouped->map(function ($items) {
                    $name = $items->first()->assignedEditor?->name ?? 'Editor';
                    return "{$name} ({$items->count()})";
                })->implode(', ');
            }
        }

        $assignees = $this->relationLoaded('assignees')
            ? $this->assignees->where('role_type', $roleType)
            : $this->assignees()->where('role_type', $roleType)->with('user')->get();

        return $assignees->map(fn ($a) => $a->user?->name)->filter()->implode(', ') ?: '-';
    }

    public function syncOverallCompletionStatus(): void
    {
        if ($this->kategori !== 'psikotes' || $this->status === 'batal') {
            return;
        }

        $candidates = $this->candidates()->with('serviceItem')->get();
        if ($candidates->isEmpty()) {
            return;
        }

        foreach ($candidates as $cand) {
            $cand->setRelation('booking', $this);
        }

        $allDelivered = $candidates->every(fn (BookingCandidate $c) => $c->isCompletedForDelivery());

        if ($allDelivered && $this->status !== 'selesai') {
            $this->update(['status' => 'selesai']);
        } elseif (!$allDelivered && $this->status === 'selesai') {
            $this->update(['status' => 'baru']);
        }
    }
}

