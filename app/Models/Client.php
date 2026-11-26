<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes;


    protected $fillable = [
        'name',
        'pic_name',
        'company_name',
        'jenis',
        'phone',
        'email',
        'gender',
        'birth_place',
        'dob',
        'religion',
        'occupation',
        'education',
        'marital_status',
        'address',
        'source',
        'service_type',
        'counseling_type',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'dob' => 'date',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Client $client) {
            if ($client->isForceDeleting()) {
                $client->clientForms()->delete();
            }
        });

        static::updated(function (Client $client) {
            $client->syncToClientForms();
        });
    }

    public function getPicNameAttribute(): ?string
    {
        if (!empty($this->attributes['pic_name'])) {
            return $this->attributes['pic_name'];
        }

        if (!empty($this->notes) && preg_match('/(?:PIC \/ Perwakilan Kelompok|PIC Perusahaan|Nama PIC|PIC)\s*:\s*([^\n\r]+)/i', $this->notes, $matches)) {
            return trim($matches[1]);
        }



        return null;
    }

    public function getCompanyNameAttribute(): ?string
    {
        // 1. Cek kolom resmi clients.company_name (diisi saat penjadwalan Psikotes / edit biodata staf)
        if (!empty($this->attributes['company_name'])) {
            return trim($this->attributes['company_name']);
        }

        // 2. Cek perusahaan pemesan dari riwayat booking psikotes klien (jika ada)
        if ($this->exists) {
            if ($this->relationLoaded('bookings')) {
                $booking = $this->bookings->first(fn ($b) => $b->kategori === 'psikotes' && !empty($b->company_id));
                if ($booking && $booking->relationLoaded('company') && $booking->company) {
                    return trim($booking->company->name);
                }
            } else {
                $companyName = Booking::query()
                    ->where('kategori', 'psikotes')
                    ->whereNotNull('company_id')
                    ->where(function ($q) {
                        $q->where('client_id', $this->id)
                            ->orWhereHas('candidates', fn ($cq) => $cq->where('client_id', $this->id));
                    })
                    ->with('company:id,name')
                    ->latest('id')
                    ->first()
                    ?->company?->name;

                if (!empty($companyName)) {
                    return trim($companyName);
                }
            }
        }

        // 3. Cek kolom resmi client_forms.company_name (hanya bila secara eksplisit diisi pemesan)
        if ($this->relationLoaded('clientForms') || $this->exists) {
            $industriForm = $this->relationLoaded('clientForms')
                ? $this->clientForms->first(fn ($f) => $f->form_type === 'industri' && !empty($f->company_name))
                : $this->clientForms()->where('form_type', 'industri')->whereNotNull('company_name')->latest()->first();

            if ($industriForm && !empty($industriForm->company_name)) {
                return trim($industriForm->company_name);
            }
        }

        return null;
    }

    public function getJenisLabelAttribute(): string
    {
        return in_array(strtolower($this->jenis ?? ''), ['industri', 'company', 'perusahaan'])
            ? 'Industri'
            : 'Individu';
    }

    public function isIndustri(): bool
    {
        return in_array(strtolower($this->jenis ?? ''), ['industri', 'company', 'perusahaan']);
    }

    public function isIndividu(): bool
    {
        return !$this->isIndustri();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope daftar klien sesuai aturan visibilitas role (Admin/Staff: semua; Psikolog: yang ditangani langsung maupun via kandidat batch).
     */
    public function scopeVisibleToUser(Builder $query, User $user): Builder
    {
        if ($user->isAdmin() || $user->isStaff()) {
            return $query;
        }

        if ($user->isPsikolog()) {
            $counselorId = (int) ($user->counselor_id ?? 0);
            if ($counselorId <= 0) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where(function ($q) use ($counselorId) {
                $q->whereHas('bookings', fn ($bq) => $bq->where('counselor_id', $counselorId))
                  ->orWhereHas('pairings', fn ($pq) => $pq->where('counselor_id', $counselorId))
                  ->orWhereHas('bookings.candidates', fn ($cq) => $cq->where('assigned_psikolog_id', $counselorId))
                  ->orWhereHas('bookingCandidates', fn ($cq) => $cq->where('assigned_psikolog_id', $counselorId));
            });
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Tentukan apakah Psikolog terkait menangani klien ini (Konseling maupun Psikotes).
     */
    public function isHandledByUser(User $user): bool
    {
        if ($user->isAdmin() || $user->isStaff()) {
            return true;
        }

        if ($user->isPsikolog() && $user->counselor_id) {
            $counselorId = (int) $user->counselor_id;
            return $this->bookings()->where('counselor_id', $counselorId)->exists()
                || $this->pairings()->where('counselor_id', $counselorId)->exists()
                || BookingCandidate::where(function ($q) {
                    $q->where('client_id', $this->id)
                      ->orWhereHas('booking', fn ($bq) => $bq->where('client_id', $this->id));
                })->where('assigned_psikolog_id', $counselorId)->exists();
        }

        return false;
    }

    public function clientParticipants(): HasMany
    {
        return $this->hasMany(ClientParticipant::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingCandidates(): HasMany
    {
        return $this->hasMany(BookingCandidate::class);
    }

    /**
     * Kumpulkan seluruh booking terkait klien ini, termasuk booking batch Psikotes Industri
     * di mana klien terdaftar sebagai kandidat (BookingCandidate) meskipun client_id induk
     * pada tabel bookings mengarah ke profil perusahaan.
     */
    public function allRelatedBookings(): \Illuminate\Support\Collection
    {
        $direct = $this->relationLoaded('bookings') ? $this->bookings : $this->bookings()->get();
        $candidateBookings = $this->relationLoaded('bookingCandidates')
            ? $this->bookingCandidates->pluck('booking')->filter()
            : $this->bookingCandidates()->with('booking')->get()->pluck('booking')->filter();

        return $direct->merge($candidateBookings)->unique('id')->values();
    }

    /**
     * Temukan atau buat record Client baru untuk pengisian formulir tanpa menimpa klien lain
     * yang kebetulan berbagi nomor HP (mis. orang tua/saudara atau nomor PIC/HRD perusahaan).
     */
    public static function resolveForFormSubmission(
        string $phone,
        string $name,
        string $jenis = 'individu',
        ?int $existingClientId = null,
        ?string $companyName = null
    ): self {
        if ($existingClientId) {
            $existing = self::find($existingClientId);
            if ($existing) {
                return $existing;
            }
        }

        $cleanPhone = trim($phone);
        $cleanName = mb_strtolower(trim($name));
        $normalizedJenis = in_array(strtolower($jenis), ['industri', 'company', 'perusahaan'], true) ? 'industri' : 'individu';

        $candidates = self::where('phone', $cleanPhone)->get();
        if ($candidates->isNotEmpty()) {
            $match = $candidates->first(function (self $candidate) use ($cleanName, $normalizedJenis, $companyName) {
                $candJenis = $candidate->isIndustri() ? 'industri' : 'individu';
                if ($candJenis !== $normalizedJenis) {
                    return false;
                }

                $candName = mb_strtolower(trim((string) $candidate->name));
                if ($candName !== '' && $candName !== $cleanName) {
                    return false;
                }

                if ($normalizedJenis === 'industri' && $companyName !== null && trim($companyName) !== '') {
                    $candCompany = mb_strtolower(trim((string) ($candidate->attributes['company_name'] ?? '')));
                    if ($candCompany !== '' && $candCompany !== mb_strtolower(trim($companyName))) {
                        return false;
                    }
                }

                return true;
            });

            if ($match) {
                return $match;
            }
        }

        return new self(['phone' => $cleanPhone]);
    }

    public function clientForms(): HasMany
    {
        return $this->hasMany(ClientForm::class);
    }


    public function pairings(): HasMany
    {
        return $this->hasMany(Pairing::class);
    }

    /**
     * Menentukan apakah profil klien ini berasal dari Biography Form (English / internasional).
     */
    public function isBiographyClient(): bool
    {
        if ($this->relationLoaded('clientForms')) {
            $latest = $this->clientForms->sortByDesc('id')->first();
            if ($latest) {
                return $latest->form_type === 'biography_en';
            }
        } elseif ($this->exists) {
            $latestType = $this->clientForms()->latest('id')->value('form_type');
            if ($latestType !== null) {
                return $latestType === 'biography_en';
            }
        }

        return strtolower(trim((string) ($this->service_type ?? ''))) === 'biography form (english)';
    }

    public function getIsBiographyClientAttribute(): bool
    {
        return $this->isBiographyClient();
    }

    public static function normalizeEducationForLocale(?string $raw, bool $isEnglish): string
    {
        $clean = trim((string) ($raw ?? ''));
        if ($clean === '') {
            return '';
        }

        $lower = strtolower($clean);

        if ($isEnglish) {
            return match ($lower) {
                'sd', 'sd / sederajat', 'elementary school', 'elementary school (sd)' => 'Elementary School',
                'smp', 'smp / sederajat', 'junior high school', 'junior high school (smp)' => 'Junior High School',
                'sma', 'smk', 'sma_smk', 'sma / smk', 'high school / vocational', 'senior high school / vocational (sma/smk)' => 'High School / Vocational',
                'd3', 'd4', 'diploma', 'diploma / d3', 'diploma (d3/d4)', 'associate degree / diploma' => 'Associate Degree / Diploma',
                's1', 'sarjana', 'sarjana / s1', 'sarjana (s1)', 'bachelor', 'bachelor (s1)', "bachelor's degree", "bachelor's degree (s1)" => "Bachelor's Degree",
                's2', 'magister', 'magister / s2', 'magister (s2)', 'master', "master's degree", "master's degree (s2)" => "Master's Degree",
                's3', 'doktor', 'doktor / s3', 'doktor (s3)', 'doctorate', 'doctorate (s3)', 'doctorate / phd', 'phd' => 'Doctorate / PhD',
                'lainnya', 'other' => 'Other',
                default => $clean,
            };
        }

        return match ($lower) {
            'tk', 'paud', 'paud_tk', 'paud / tk', 'tk / paud', 'kindergarten (tk)' => 'TK / PAUD',
            'sd', 'sd / sederajat', 'elementary school', 'elementary school (sd)' => 'SD',
            'smp', 'smp / sederajat', 'junior high school', 'junior high school (smp)' => 'SMP',
            'sma_smk', 'sma / smk', 'sma', 'smk', 'high school / vocational', 'senior high school / vocational (sma/smk)' => 'SMA / SMK',
            'd3', 'd4', 'diploma / d3', 'diploma (d3/d4)', 'diploma', 'associate degree / diploma' => 'Diploma (D3/D4)',
            's1', 'sarjana / s1', 'sarjana (s1)', 'sarjana', 'bachelor', 'bachelor (s1)', "bachelor's degree", "bachelor's degree (s1)" => 'Sarjana (S1)',
            's2', 'magister / s2', 'magister (s2)', 'magister', 'master', "master's degree", "master's degree (s2)" => 'Magister (S2)',
            's3', 'doktor / s3', 'doktor (s3)', 'doktor', 'doctorate', 'doctorate (s3)', 'doctorate / phd', 'phd' => 'Doktor (S3)',
            'lainnya', 'other' => 'Lainnya',
            default => $clean,
        };
    }

    public static function normalizeReligionForLocale(?string $raw, bool $isEnglish): string
    {
        $clean = trim((string) ($raw ?? ''));
        if ($clean === '') {
            return '';
        }

        $lower = strtolower($clean);

        if ($isEnglish) {
            return match ($lower) {
                'islam' => 'Islam',
                'kristen', 'kristen protestan', 'christian', 'protestant', 'protestant christian' => 'Protestant Christian',
                'katolik', 'catholic' => 'Catholic',
                'hindu', 'hinduism' => 'Hindu',
                'buddha', 'buddhism', 'buddhist' => 'Buddhist',
                'konghucu', 'khonghucu', 'confucian', 'confucianism' => 'Confucian',
                'lainnya', 'other' => 'Other',
                default => $clean,
            };
        }

        return match ($lower) {
            'islam' => 'Islam',
            'kristen', 'kristen protestan', 'christian', 'protestant', 'protestant christian' => 'Kristen Protestan',
            'katolik', 'catholic' => 'Katolik',
            'hindu', 'hinduism' => 'Hindu',
            'buddha', 'buddhism', 'buddhist' => 'Buddha',
            'konghucu', 'khonghucu', 'confucian', 'confucianism' => 'Konghucu',
            'lainnya', 'other' => 'Lainnya',
            default => $clean,
        };
    }

    public function getGenderLabelAttribute(): string
    {
        if ($this->isBiographyClient()) {
            return match($this->gender) {
                'l' => 'Male',
                'p' => 'Female',
                'non_binary' => 'Non-binary',
                'transgender' => 'Transgender',
                'prefer_not_to_say' => 'Prefer not to say',
                'other' => 'Other',
                default => '-',
            };
        }

        return match($this->gender) {
            'l' => 'Laki-laki',
            'p' => 'Perempuan',
            'non_binary' => 'Non-biner',
            'transgender' => 'Transgender',
            'prefer_not_to_say' => 'Memilih Tidak Menyebutkan',
            'other' => 'Lainnya',
            default => '-',
        };
    }

    public function getEducationLabelAttribute(): string
    {
        $normalized = self::normalizeEducationForLocale($this->education, $this->isBiographyClient());
        return $normalized !== '' ? $normalized : '-';
    }

    public function getReligionLabelAttribute(): string
    {
        $normalized = self::normalizeReligionForLocale($this->religion, $this->isBiographyClient());
        return $normalized !== '' ? $normalized : '-';
    }

    public function getMaritalStatusLabelAttribute(): string
    {
        return match($this->marital_status) {
            'belum_menikah' => 'Belum Menikah',
            'menikah' => 'Menikah',
            'cerai_hidup' => 'Cerai Hidup',
            'cerai_mati' => 'Cerai Mati',
            default => $this->marital_status ?: '-',
        };
    }

    public function getFullAddressAttribute(): string
    {
        $rawAddress = trim((string) ($this->address ?? ''));

        if ($rawAddress === '') {
            return '-';
        }

        // Ekstrak 5 digit kode pos jika terdapat dalam raw address agar selalu berada di akhir
        $postalCode = null;
        if (preg_match('/(?:kode\s*pos\s*[:.-]?\s*)?(\b\d{5}\b)/i', $rawAddress, $matches)) {
            $postalCode = $matches[1];
            $cleanedRaw = preg_replace('/,?\s*(?:kode\s*pos\s*[:.-]?\s*)?\b' . $postalCode . '\b/i', '', $rawAddress);
            $rawAddress = trim((string) preg_replace('/\s*,\s*/', ', ', (string) $cleanedRaw), " ,\t\n\r\0\x0B");
        }

        $parts = [];
        if ($rawAddress !== '') {
            $parts[] = rtrim($rawAddress, ',');
        }
        if ($postalCode !== null && $postalCode !== '') {
            $parts[] = $postalCode;
        }

        return !empty($parts) ? implode(', ', $parts) : '-';
    }

    /**
     * Perbarui email klien hanya bila nilai baru terisi (tidak menimpa email lama menjadi null).
     */
    public function applyOptionalEmail(?string $email): void
    {
        $clean = trim((string) ($email ?? ''));
        if ($clean !== '') {
            $this->email = $clean;
        }
    }

    /**
     * Tetapkan status awal hanya untuk klien baru atau belum memiliki status aktif.
     */
    public function ensureInitialStatus(string $default = 'unassigned'): void
    {
        if (!$this->exists || empty($this->status)) {
            $this->status = $default;
        }
    }

    /**
     * Mengambil daftar seluruh catatan klien terstruktur per entri tanggal.
     * Mendukung data JSON array, teks terformat [tanggal] catatan, maupun legacy plain text.
     */
    public function getNotesListAttribute(): array
    {
        if (empty($this->notes)) {
            return [];
        }

        $raw = trim($this->notes);

        // 1. Coba decode sebagai JSON
        if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $list = [];
                foreach ($decoded as $index => $item) {
                    if (is_array($item)) {
                        $dateStr = $item['date'] ?? null;
                        try {
                            $carbonDate = $dateStr ? \Carbon\Carbon::parse($dateStr) : ($this->created_at ?? now());
                        } catch (\Exception $e) {
                            $carbonDate = $this->created_at ?? now();
                        }

                        $content = trim($item['note'] ?? ($item['content'] ?? ($item['text'] ?? '')));
                        if (!empty($content)) {
                            $list[] = [
                                'id' => (string) ($item['id'] ?? ('note_' . ($index + 1))),
                                'date' => $carbonDate->format('Y-m-d H:i:s'),
                                'date_display' => $carbonDate->format('d M Y, H:i') . ' WIB',
                                'date_input' => $carbonDate->format('Y-m-d\TH:i'),
                                'note' => $content,
                            ];
                        }
                    }
                }
                if (!empty($list)) {
                    usort($list, fn($a, $b) => strcmp($b['date'], $a['date']));
                    return $list;
                }
            }
        }

        // 2. Cek apakah ada penanda waktu bertanda kurung siku, misal: [07/10/2026 15:06] atau [07 Oct 2026, 15:06]
        $pattern = '/(?:^|\n\s*|\r\n\s*)\[([0-9]{1,2}[-\/][0-9]{1,2}[-\/][0-9]{2,4}[^\]]*|[0-9]{1,2}\s+[A-Za-z]{3,}\s+[0-9]{2,4}[^\]]*)\]\s*/u';
        $splits = preg_split($pattern, $raw, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        if (count($splits) > 1) {
            $list = [];
            for ($i = 0; $i < count($splits); $i += 2) {
                $datePart = $splits[$i] ?? '';
                $textPart = trim($splits[$i + 1] ?? '');

                try {
                    $cleanDatePart = trim(str_replace(['WIB', 'WITA', 'WIT'], '', $datePart));
                    $carbonDate = \Carbon\Carbon::parse($cleanDatePart);
                } catch (\Exception $e) {
                    $carbonDate = $this->created_at ?? now();
                }

                if (!empty($textPart)) {
                    $list[] = [
                        'id' => 'note_' . ($i / 2 + 1),
                        'date' => $carbonDate->format('Y-m-d H:i:s'),
                        'date_display' => $carbonDate->format('d M Y, H:i') . ' WIB',
                        'date_input' => $carbonDate->format('Y-m-d\TH:i'),
                        'note' => $textPart,
                    ];
                }
            }
            if (!empty($list)) {
                usort($list, fn($a, $b) => strcmp($b['date'], $a['date']));
                return $list;
            }
        }

        // 3. Fallback: Data tunggal konvensional
        $singleDate = $this->updated_at ?? ($this->created_at ?? now());
        return [
            [
                'id' => 'note_1',
                'date' => $singleDate->format('Y-m-d H:i:s'),
                'date_display' => $singleDate->format('d M Y, H:i') . ' WIB',
                'date_input' => $singleDate->format('Y-m-d\TH:i'),
                'note' => $raw,
            ]
        ];
    }

    /**
     * Representasi teks bersih dari seluruh catatan klien.
     */
    public function getNotesTextAttribute(): string
    {
        $list = $this->notes_list;
        if (empty($list)) {
            return '';
        }
        if (count($list) === 1 && !str_starts_with(trim($this->notes ?? ''), '[') && !str_starts_with(trim($this->notes ?? ''), '{')) {
            return $list[0]['note'];
        }
        $lines = [];
        foreach ($list as $item) {
            $lines[] = "[{$item['date_display']}]\n{$item['note']}";
        }
        return implode("\n\n", $lines);
    }

    /**
     * Mengekstrak intisari catatan/keluhan/alasan pendaftaran dari data formulir klien.
     */
    public function extractFormNoteContent($form): ?string
    {
        if (!$form) {
            return null;
        }

        $answers = $form->answers ?? [];
        $formType = $form->form_type ?? '';
        $formTitle = $form->form_type_label ?? 'Formulir Pendaftaran';

        $items = [];

        // 1. Ekstraksi spesifik per jenis formulir
        if ($formType === 'dewasa') {
            if (!empty($answers['alasan_konseling'])) {
                $items[] = "Alasan Konseling: " . trim($answers['alasan_konseling']);
            }
            if (!empty($answers['kondisi_saat_ini'])) {
                $items[] = "Kondisi Saat Ini: " . trim($answers['kondisi_saat_ini']);
            }
            if (!empty($answers['pikiran_negatif'])) {
                $items[] = "Keluhan / Pikiran Mengganggu: " . trim($answers['pikiran_negatif']);
            }
            if (!empty($answers['hal_ingin_ditingkatkan'])) {
                $items[] = "Harapan / Hal yang Ingin Ditingkatkan: " . trim($answers['hal_ingin_ditingkatkan']);
            }
        } elseif ($formType === 'anak') {
            if (!empty($answers['alasan_konseling'])) {
                $items[] = "Alasan Konseling: " . trim($answers['alasan_konseling']);
            }
            if (!empty($answers['kondisi_anak_saat_ini'])) {
                $items[] = "Kondisi Anak Saat Ini: " . trim($answers['kondisi_anak_saat_ini']);
            }
            if (!empty($answers['hal_ingin_ditingkatkan'])) {
                $items[] = "Harapan / Hal yang Ingin Ditingkatkan: " . trim($answers['hal_ingin_ditingkatkan']);
            }
        } elseif ($formType === 'pra_nikah') {
            if (!empty($answers['alasan_konseling'])) {
                $items[] = "Alasan Konseling: " . trim($answers['alasan_konseling']);
            }
            if (!empty($answers['keluhan_hubungan'])) {
                $items[] = "Dinamika / Keluhan Relasi: " . trim($answers['keluhan_hubungan']);
            }
            if (!empty($answers['hal_ingin_ditingkatkan'])) {
                $items[] = "Target Pembahasan: " . trim($answers['hal_ingin_ditingkatkan']);
            }
        } elseif ($formType === 'pernikahan') {
            if (!empty($answers['alasan_konseling'])) {
                $items[] = "Alasan Konseling: " . trim($answers['alasan_konseling']);
            }
            if (!empty($answers['keluhan_utama'])) {
                $items[] = "Keluhan Utama: " . trim($answers['keluhan_utama']);
            }
            if (!empty($answers['hal_ingin_ditingkatkan'])) {
                $items[] = "Harapan Perbaikan: " . trim($answers['hal_ingin_ditingkatkan']);
            }
        } elseif ($formType === 'industri') {
            if (!empty($answers['posisi_dituju'])) {
                $items[] = "Posisi yang Dituju: " . trim($answers['posisi_dituju']);
            }
            if (!empty($answers['tujuan_pemeriksaan'])) {
                $items[] = "Tujuan Asesmen: " . trim($answers['tujuan_pemeriksaan']);
            }
            if (!empty($answers['alasan_melamar'])) {
                $items[] = "Alasan Melamar: " . trim($answers['alasan_melamar']);
            }
            if (!empty($answers['instansi_1_alasan_berhenti'])) {
                $items[] = "Alasan Berhenti Kerja Terakhir: " . trim($answers['instansi_1_alasan_berhenti']);
            }
        } elseif ($formType === 'non_industri') {
            if (!empty($answers['cita_cita'])) {
                $items[] = "Cita-cita / Peminatan: " . trim($answers['cita_cita']);
            }
            if (!empty($answers['rencana_cita_cita'])) {
                $items[] = "Rencana Karir/Studi: " . trim($answers['rencana_cita_cita']);
            }
            if (!empty($answers['usaha_cita_cita'])) {
                $items[] = "Usaha yang Dilakukan: " . trim($answers['usaha_cita_cita']);
            }
            if (!empty($answers['tujuan_pemeriksaan'])) {
                $items[] = "Tujuan Asesmen: " . trim($answers['tujuan_pemeriksaan']);
            }
        } elseif ($formType === 'biography_en') {
            if (!empty($answers['dream_job'])) {
                $items[] = "Career Goal / Dream Job: " . trim($answers['dream_job']);
            }
            if (!empty($answers['dream_job_future'])) {
                $items[] = "Future Aspirations: " . trim($answers['dream_job_future']);
            }
            if (!empty($answers['purpose_of_assessment'])) {
                $items[] = "Purpose of Assessment: " . trim($answers['purpose_of_assessment']);
            }
        }

        // 2. Fallback generic
        if (empty($items)) {
            $candidates = [
                'alasan_konseling' => 'Alasan Konseling',
                'keluhan_utama' => 'Keluhan Utama',
                'keluhan' => 'Keluhan',
                'kondisi_saat_ini' => 'Kondisi Saat Ini',
                'tujuan_pemeriksaan' => 'Tujuan Pemeriksaan',
                'posisi_dituju' => 'Posisi Dituju',
                'dream_job' => 'Career Goal',
                'notes' => 'Catatan',
                'catatan' => 'Catatan',
            ];
            foreach ($candidates as $k => $lbl) {
                if (!empty($answers[$k]) && is_string($answers[$k])) {
                    $items[] = "{$lbl}: " . trim($answers[$k]);
                }
            }
        }

        if (empty($items)) {
            if (!empty($form->admin_notes)) {
                return "Formulir {$formTitle}:\n• " . trim($form->admin_notes);
            }
            return "Pendaftaran formulir {$formTitle} telah terisi lengkap.";
        }

        return "Formulir {$formTitle}:\n• " . implode("\n• ", $items);
    }

    /**
     * Synchronize updated client biodata to all associated client forms (dossier & spreadsheet answers).
     */
    public function syncToClientForms(): void
    {
        $this->loadMissing('clientForms');

        $genderId = match(strtolower((string)$this->gender)) {
            'l', 'male', 'laki-laki', 'pria' => 'Laki-Laki',
            'p', 'female', 'perempuan', 'wanita' => 'Perempuan',
            default => null,
        };

        $genderEn = match(strtolower((string)$this->gender)) {
            'l', 'male', 'laki-laki', 'pria' => 'Male',
            'p', 'female', 'perempuan', 'wanita' => 'Female',
            default => null,
        };

        $dobFormatted = $this->dob ? $this->dob->format('Y-m-d') : null;
        $dobLocaleId = $this->dob ? $this->dob->locale('id')->isoFormat('D MMMM Y') : null;
        $dobLocaleEn = $this->dob ? $this->dob->locale('en')->isoFormat('D MMMM Y') : null;

        foreach ($this->clientForms as $form) {
            $isBioForm = ($form->form_type === 'biography_en');
            $answers = $form->answers ?? [];
            if (!is_array($answers)) {
                $answers = [];
            }

            // 1. Nama Lengkap
            if (!empty($this->name)) {
                if (array_key_exists('nama_lengkap', $answers) || !isset($answers['full_name'])) {
                    $answers['nama_lengkap'] = $this->name;
                }
                if (array_key_exists('full_name', $answers)) {
                    $answers['full_name'] = $this->name;
                }
                if (array_key_exists('nama', $answers)) {
                    $answers['nama'] = $this->name;
                }

                $partnerName = trim((string) ($answers['nama_pasangan'] ?? ''));
                if (in_array($form->form_type, ['pra_nikah', 'pernikahan']) && $partnerName !== '') {
                    $form->client_name = $this->name . ' & ' . $partnerName;
                } else {
                    $form->client_name = $this->name;
                }
            }

            // 2. Tanggal Lahir & Tempat Lahir
            if ($dobFormatted !== null) {
                if (array_key_exists('tanggal_lahir', $answers) || !isset($answers['date_of_birth'])) {
                    $answers['tanggal_lahir'] = $dobFormatted;
                }
                if (array_key_exists('date_of_birth', $answers)) {
                    $answers['date_of_birth'] = $dobFormatted;
                }
                if (array_key_exists('dob', $answers)) {
                    $answers['dob'] = $dobFormatted;
                }
            }

            if (!empty($this->birth_place)) {
                if (array_key_exists('tempat_lahir', $answers) || !isset($answers['place_of_birth'])) {
                    $answers['tempat_lahir'] = $this->birth_place;
                }
                if (array_key_exists('place_of_birth', $answers)) {
                    $answers['place_of_birth'] = $this->birth_place;
                }
                if (array_key_exists('birth_place', $answers)) {
                    $answers['birth_place'] = $this->birth_place;
                }
            }

            // Kombinasi tempat_tanggal_lahir / birth_place_date
            if (!empty($this->birth_place) && $dobLocaleId !== null) {
                $combinedId = "{$this->birth_place}, {$dobLocaleId}";
                $combinedEn = "{$this->birth_place}, {$dobLocaleEn}";
                if (array_key_exists('tempat_tanggal_lahir', $answers)) {
                    $answers['tempat_tanggal_lahir'] = $combinedId;
                }
                if (array_key_exists('birth_place_date', $answers)) {
                    $answers['birth_place_date'] = $isBioForm ? $combinedEn : $combinedId;
                }
            }

            // 3. Jenis Kelamin
            if ($genderId !== null) {
                if (array_key_exists('jenis_kelamin', $answers) || !isset($answers['gender'])) {
                    $answers['jenis_kelamin'] = $genderId;
                }
            }
            if ($genderEn !== null && (array_key_exists('gender', $answers) || $form->form_type === 'biography_en')) {
                $answers['gender'] = ($form->form_type === 'biography_en') ? $genderEn : $genderId;
            }

            // 4. No. Telepon / WhatsApp
            if (!empty($this->phone)) {
                $answers['phone'] = $this->phone;
                if (array_key_exists('no_telepon', $answers)) $answers['no_telepon'] = $this->phone;
                if (array_key_exists('no_hp', $answers)) $answers['no_hp'] = $this->phone;
                if (array_key_exists('nomor_whatsapp', $answers)) $answers['nomor_whatsapp'] = $this->phone;
                if (array_key_exists('telephone_number', $answers)) $answers['telephone_number'] = $this->phone;
                $form->client_phone = $this->phone;
            }

            // 5. Alamat Email
            if (!empty($this->email)) {
                $answers['email'] = $this->email;
            }

            // 6. Alamat Lengkap
            if ($this->address !== null) {
                if (array_key_exists('alamat', $answers) || (!isset($answers['address']) && !in_array($form->form_type, ['industri', 'non_industri', 'biography_en'], true))) {
                    $answers['alamat'] = $this->address;
                }
                if (array_key_exists('address', $answers)) {
                    $answers['address'] = $this->address;
                }
                if (array_key_exists('alamat_sekarang', $answers) || in_array($form->form_type, ['industri', 'non_industri'], true)) {
                    $answers['alamat_sekarang'] = $this->address;
                }
                if (array_key_exists('current_address', $answers) || $form->form_type === 'biography_en') {
                    $answers['current_address'] = $this->address;
                }
            }

            // 7. Agama
            if (!empty($this->religion)) {
                $relForForm = self::normalizeReligionForLocale($this->religion, $isBioForm);
                if (array_key_exists('agama', $answers) || (!$isBioForm && !isset($answers['religion']))) {
                    $answers['agama'] = self::normalizeReligionForLocale($this->religion, false);
                }
                if (array_key_exists('religion', $answers) || $isBioForm) {
                    $answers['religion'] = $relForForm;
                }
            }

            // 8. Pendidikan Terakhir
            if (!empty($this->education)) {
                $eduForForm = self::normalizeEducationForLocale($this->education, $isBioForm);
                if (array_key_exists('pendidikan_terakhir', $answers) || (!isset($answers['education']) && !$isBioForm)) {
                    $answers['pendidikan_terakhir'] = self::normalizeEducationForLocale($this->education, false);
                }
                if (array_key_exists('education', $answers)) {
                    $answers['education'] = $eduForForm;
                }
                if (array_key_exists('pendidikan', $answers)) {
                    $answers['pendidikan'] = self::normalizeEducationForLocale($this->education, false);
                }
                if (array_key_exists('last_education', $answers) || $isBioForm) {
                    $answers['last_education'] = self::normalizeEducationForLocale($this->education, true);
                }
            }

            // 9. Pekerjaan
            if ($this->occupation !== null) {
                if (array_key_exists('pekerjaan', $answers) || (!$isBioForm && !isset($answers['occupation']))) {
                    $answers['pekerjaan'] = $this->occupation;
                }
                if (array_key_exists('occupation', $answers)) {
                    $answers['occupation'] = $this->occupation;
                }
            }

            // 10. Perusahaan / Instansi
            if ($this->company_name !== null) {
                if (array_key_exists('nama_perusahaan', $answers)) {
                    $answers['nama_perusahaan'] = $this->company_name;
                }
                if (array_key_exists('company_name', $answers)) {
                    $answers['company_name'] = $this->company_name;
                }
                if (array_key_exists('perusahaan', $answers)) {
                    $answers['perusahaan'] = $this->company_name;
                }
                if (array_key_exists('instansi', $answers)) {
                    $answers['instansi'] = $this->company_name;
                }
            }

            $form->answers = $answers;
            $form->save();
        }
    }
}
