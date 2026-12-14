<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Counselor;
use App\Models\User;
use App\Models\UserActivityLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityLogger
{
    private static bool $suppressUserObserver = false;

    /**
     * Jalankan callback tanpa memicu observer otomatis User::updated (mencegah duplikasi log).
     */
    public static function withoutUserObserver(callable $callback): mixed
    {
        $prev = self::$suppressUserObserver;
        self::$suppressUserObserver = true;
        try {
            return $callback();
        } finally {
            self::$suppressUserObserver = $prev;
        }
    }

    public static function isUserObserverSuppressed(): bool
    {
        return self::$suppressUserObserver;
    }

    /**
     * Ambil alasan audit (audit_reason) dari request aktif jika ada.
     */
    public static function currentReason(): ?string
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return null;
        }

        $raw = request()?->input('audit_reason');
        $trimmed = trim((string) ($raw ?? ''));

        return $trimmed !== '' ? Str::limit($trimmed, 500, '') : null;
    }

    /**
     * Catat aktivitas untuk user yang sedang login jika sesi autentikasi aktif.
     *
     * @param  array<string, mixed>  $context
     */
    public static function recordForCurrentUser(
        string $category,
        string $action,
        string $title,
        string $description,
        ?string $meta = null,
        array $context = []
    ): void {
        $req = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
        if ($req && $req->routeIs('public.client-form.*')) {
            $context['actor_name'] = $context['actor_name'] ?? 'Formulir Publik';
            $context['actor_role'] = $context['actor_role'] ?? 'client';

            UserActivityLog::record(null, $category, $action, $title, $description, $meta, $context);
            return;
        }

        $userId = auth()->id();
        if (! $userId) {
            return;
        }

        $reason = $context['reason'] ?? self::currentReason();
        if ($reason !== null && $reason !== '') {
            $context['reason'] = $reason;
            if (! str_contains($description, 'Alasan:')) {
                $description = rtrim($description, '. ') . '. Alasan: ' . $reason . '.';
            }
        }

        UserActivityLog::record((int) $userId, $category, $action, $title, $description, $meta, $context);
    }

    /**
     * Catat aktivitas dengan user_id eksplisit (atau null untuk guest/gagal login).
     *
     * @param  array<string, mixed>  $context
     */
    public static function recordExplicit(
        ?int $userId,
        string $category,
        string $action,
        string $title,
        string $description,
        ?string $meta = null,
        array $context = []
    ): void {
        UserActivityLog::record($userId, $category, $action, $title, $description, $meta, $context);
    }

    /**
     * Catat aktivitas baca/akses sensitif dengan deduplikasi singkat (default 5 menit per user+subjek)
     * agar refresh halaman berulang tidak membanjiri tabel log, namun tetap mencatat setiap akses unik.
     *
     * @param  array<string, mixed>  $context
     */
    public static function recordOnceWithinMinutes(
        string $category,
        string $action,
        string $title,
        string $description,
        ?string $meta = null,
        array $context = [],
        int $minutes = 5
    ): void {
        $userId = auth()->id();
        if (! $userId) {
            return;
        }

        $query = UserActivityLog::query()
            ->where('user_id', (int) $userId)
            ->where('action', $action)
            ->where('created_at', '>=', now()->subMinutes($minutes));

        if (! empty($context['subject_type'])) {
            $query->where('subject_type', $context['subject_type']);
        }
        if (isset($context['subject_id'])) {
            $query->where('subject_id', (int) $context['subject_id']);
        }

        if ($query->exists()) {
            return;
        }

        self::recordForCurrentUser($category, $action, $title, $description, $meta, $context);
    }

    /**
     * Bandingkan perubahan field profil user sekecil apa pun dan catat entri log terbaru.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  array<string, string>  $mediaChanges
     */
    public static function logUserProfileUpdate(
        User $user,
        array $before,
        array $after,
        array $mediaChanges = [],
        bool $passwordChanged = false
    ): void {
        $labels = [
            'name' => 'Nama Lengkap',
            'email' => 'Email',
            'employee_id' => 'NIP',
            'position' => 'Jabatan',
            'phone' => 'No. Telepon / WhatsApp',
            'gender' => 'Jenis Kelamin',
        ];

        $changes = [];
        $oldValues = [];
        $newValues = [];

        foreach ($labels as $field => $label) {
            $oldVal = self::normalizeProfileValue($field, $before[$field] ?? null);
            $newVal = self::normalizeProfileValue($field, $after[$field] ?? null);

            if ($oldVal !== $newVal) {
                $changes[] = $label . ' ("' . $oldVal . '" → "' . $newVal . '")';
                $oldValues[$label] = $oldVal;
                $newValues[$label] = $newVal;
            }
        }

        foreach ($mediaChanges as $mediaNote) {
            $changes[] = $mediaNote;
        }

        if ($passwordChanged) {
            $changes[] = 'Kata Sandi diperbarui';
        }

        if ($changes === []) {
            UserActivityLog::record(
                $user->id,
                'akun',
                'profile.saved',
                'Menyimpan Profil Akun',
                'Formulir profil akun disimpan ulang tanpa perubahan nilai field.',
                $user->email,
                [
                    'subject_type' => 'User',
                    'subject_id' => $user->id,
                ]
            );

            return;
        }

        UserActivityLog::record(
            $user->id,
            'akun',
            'profile.updated',
            'Memperbarui Profil Akun',
            'Perubahan tersimpan pada: ' . implode(', ', $changes) . '.',
            implode(', ', array_slice($changes, 0, 2)),
            [
                'subject_type' => 'User',
                'subject_id' => $user->id,
                'old_values' => $oldValues,
                'new_values' => $newValues,
            ]
        );
    }

    /**
     * Bangun diff Before → After terstruktur untuk event Eloquent `updated`.
     *
     * @param  array<string, string>  $fieldLabels
     * @param  array<int, string>  $ignoreKeys
     * @return array{summary: string, old_values: array<string, string>, new_values: array<string, string>, changed_keys: array<int, string>}
     */
    public static function buildBeforeAfterDiff(
        Model $model,
        array $fieldLabels = [],
        array $ignoreKeys = []
    ): array {
        $defaultIgnore = ['updated_at', 'created_at', 'deleted_at', 'remember_token', 'password', 'google_access_token', 'google_refresh_token'];
        $ignored = array_flip(array_merge($defaultIgnore, $ignoreKeys));

        $changes = array_diff_key($model->getChanges(), $ignored);
        if ($changes === []) {
            return [
                'summary' => '',
                'old_values' => [],
                'new_values' => [],
                'changed_keys' => [],
            ];
        }

        $parts = [];
        $oldValues = [];
        $newValues = [];
        $changedKeys = [];

        foreach ($changes as $key => $rawNew) {
            $rawOld = $model->getRawOriginal($key);
            $oldFormatted = self::formatAuditFieldValue($key, $rawOld);
            $newFormatted = self::formatAuditFieldValue($key, $rawNew);

            if ($oldFormatted === $newFormatted) {
                continue;
            }

            $label = $fieldLabels[$key] ?? Str::title(str_replace('_', ' ', $key));
            $parts[] = "{$label} ({$oldFormatted} → {$newFormatted})";
            $oldValues[$label] = $oldFormatted;
            $newValues[$label] = $newFormatted;
            $changedKeys[] = $key;
        }

        return [
            'summary' => implode(', ', $parts),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'changed_keys' => $changedKeys,
        ];
    }

    /**
     * Bangun diff Before → After khusus untuk perubahan ClientForm (termasuk isian JSON `answers`).
     *
     * @return array{summary: string, old_values: array<string, string>, new_values: array<string, string>, changed_keys: array<int, string>}
     */
    public static function buildClientFormDiff(Model $form): array
    {
        $ignored = array_flip([
            'updated_at',
            'created_at',
            'followup_status',
            'followed_up_by',
            'followed_up_at',
            'admin_notes',
            'booking_id',
            'booking_status',
        ]);

        $changes = array_diff_key($form->getChanges(), $ignored);
        if ($changes === []) {
            return [
                'summary' => '',
                'old_values' => [],
                'new_values' => [],
                'changed_keys' => [],
            ];
        }

        $parts = [];
        $oldValues = [];
        $newValues = [];
        $changedKeys = [];
        $capturedPairs = [];

        // 1. Diff isi JSON `answers` secara per-field agar nilai Sebelum → Sesudah persis terbaca
        if (array_key_exists('answers', $changes)) {
            $rawOld = $form->getRawOriginal('answers');
            $oldAnswers = is_array($rawOld)
                ? $rawOld
                : (is_string($rawOld) ? (json_decode($rawOld, true) ?: []) : []);
            $newAnswers = is_array($form->answers) ? $form->answers : [];

            $allAnswerKeys = array_values(array_unique(array_merge(array_keys($oldAnswers), array_keys($newAnswers))));
            foreach ($allAnswerKeys as $ansKey) {
                $oldFmt = self::formatFormAnswerValue($oldAnswers[$ansKey] ?? null);
                $newFmt = self::formatFormAnswerValue($newAnswers[$ansKey] ?? null);

                if ($oldFmt === $newFmt) {
                    continue;
                }

                $label = Str::title(str_replace('_', ' ', (string) $ansKey));
                $parts[] = "{$label} ({$oldFmt} → {$newFmt})";
                $oldValues[$label] = $oldFmt;
                $newValues[$label] = $newFmt;
                $changedKeys[] = 'answers.' . $ansKey;
                $capturedPairs[$oldFmt . '|||' . $newFmt] = true;
            }
        }

        // 2. Diff kolom skalar non-answers
        $scalarLabels = [
            'form_type' => 'Jenis Formulir',
            'client_name' => 'Nama Klien di Formulir',
            'client_phone' => 'No. Telepon di Formulir',
            'company_name' => 'Nama Perusahaan di Formulir',
            'service_preference' => 'Preferensi Layanan',
        ];

        foreach ($changes as $key => $rawNew) {
            if ($key === 'answers') {
                continue;
            }
            $rawOld = $form->getRawOriginal($key);
            $oldFmt = self::formatAuditFieldValue($key, $rawOld);
            $newFmt = self::formatAuditFieldValue($key, $rawNew);

            if ($oldFmt === $newFmt) {
                continue;
            }
            // Hindari duplikasi jika transisi nilai persis sama sudah tercatat dari field `answers`
            if (isset($capturedPairs[$oldFmt . '|||' . $newFmt])) {
                continue;
            }

            $label = $scalarLabels[$key] ?? Str::title(str_replace('_', ' ', (string) $key));
            $parts[] = "{$label} ({$oldFmt} → {$newFmt})";
            $oldValues[$label] = $oldFmt;
            $newValues[$label] = $newFmt;
            $changedKeys[] = $key;
        }

        return [
            'summary' => implode(', ', $parts),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'changed_keys' => $changedKeys,
        ];
    }

    protected static function formatFormAnswerValue(mixed $value): string
    {
        if ($value === null) {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_scalar($value)) {
            $str = trim((string) $value);
            return $str === '' ? '-' : Str::limit($str, 200);
        }

        if (is_array($value)) {
            if ($value === []) {
                return '-';
            }

            $isFlatScalarList = array_is_list($value) && collect($value)->every(fn ($v) => is_scalar($v) || $v === null);
            if ($isFlatScalarList) {
                $clean = array_values(array_filter(array_map(fn ($v) => trim((string) ($v ?? '')), $value), fn ($s) => $s !== ''));
                return $clean === [] ? '-' : Str::limit(implode(', ', $clean), 200);
            }

            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
            return $encoded ? Str::limit($encoded, 200) : '-';
        }

        return '-';
    }

    /**
     * Format daftar atribut model yang berubah pada event Eloquent `updated`.
     *
     * @param  array<string, string>  $fieldLabels
     */
    public static function summarizeDirtyFields(Model $model, array $fieldLabels = []): string
    {
        return self::buildBeforeAfterDiff($model, $fieldLabels)['summary'];
    }

    /**
     * Format nilai field ke bentuk ramah baca untuk catatan Before → After audit.
     */
    public static function formatAuditFieldValue(string $key, mixed $value): string
    {
        if ($value === null || trim((string) $value) === '') {
            return '-';
        }

        // Format nominal uang / tarif
        if (in_array($key, ['price', 'final_price', 'overtime_price', 'overtime_final_price', 'forfeited_amount', 'jumlah'], true)) {
            return self::formatRupiah($value);
        }

        // Format boolean
        if (in_array($key, ['is_overtime', 'is_kilat', 'requires_outgoing_letter', 'is_payment_forfeited', 'is_active'], true)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Ya' : 'Tidak';
        }

        // Format status pembayaran
        if ($key === 'payment_workflow_status') {
            return match ((string) $value) {
                'menunggu_sesi_selesai' => 'Belum Ada Tagihan',
                'draft_ke_finance' => 'Pengajuan Nota (Finance)',
                'menunggu_bayar' => 'Menunggu Pembayaran (VA)',
                'lunas' => 'Lunas',
                'lunas_overtime' => 'Lunas (Overtime)',
                default => (string) $value,
            };
        }

        if ($key === 'overtime_payment_status') {
            return match ((string) $value) {
                'tidak_ada' => 'Tidak Ada',
                'menunggu_nota' => 'Menunggu Nota Overtime',
                'menunggu_bayar' => 'Menunggu Bayar Overtime',
                'lunas' => 'Overtime Lunas',
                default => (string) $value,
            };
        }

        if ($key === 'billing_scheme') {
            return match ((string) $value) {
                'v' => 'Reguler (v)',
                'I' => 'Rekap Internal UCS (I)',
                'R' => 'Rekap Perusahaan (R)',
                '-' => 'Tanpa Invoice Finance (-)',
                default => (string) $value,
            };
        }

        if ($key === 'delivery_mode') {
            return match ((string) $value) {
                'softcopy' => 'Softcopy',
                'hardcopy' => 'Hardcopy',
                'both' => 'Softcopy & Hardcopy',
                default => (string) $value,
            };
        }

        if ($key === 'status') {
            return match ((string) $value) {
                'data_masuk' => 'Data Masuk',
                'waiting_list' => 'Waiting List',
                'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
                'terjadwal_gocal' => 'Terjadwal (GCal)',
                'reminder_h1' => 'Reminder H-1',
                'perlu_bayar_overtime' => 'Perlu Bayar Overtime',
                'perlu_sesi_lanjutan' => 'Perlu Sesi Lanjutan',
                'baru' => 'Berjalan',
                'selesai' => 'Selesai',
                'batal' => 'Dibatalkan',
                'active' => 'Aktif',
                'inactive' => 'Nonaktif',
                'paid' => 'Lunas',
                'unpaid' => 'Belum Lunas',
                default => Str::title(str_replace('_', ' ', (string) $value)),
            };
        }

        if ($key === 'attendance_status') {
            return match ((string) $value) {
                'hadir' => 'Hadir',
                'absen' => 'Absen',
                'pending' => 'Menunggu',
                default => Str::title((string) $value),
            };
        }

        if ($key === 'role') {
            return match ((string) $value) {
                'admin' => 'Administrator',
                'staff' => 'Staff',
                'psikolog' => 'Psikolog',
                default => Str::title((string) $value),
            };
        }

        if ($key === 'category') {
            return match ((string) $value) {
                'kerja_sama' => 'Kerja Sama',
                'umum' => 'Umum',
                default => Str::title(str_replace('_', ' ', (string) $value)),
            };
        }

        if ($key === 'gender') {
            return self::normalizeProfileValue('gender', $value);
        }

        // Resolve foreign key ID ke nama
        if (in_array($key, ['counselor_id', 'assigned_psikolog_id'], true) && is_numeric($value)) {
            $name = Counselor::find((int) $value)?->name;
            return $name ?: ('Konselor #' . (int) $value);
        }

        if (in_array($key, ['user_id', 'assigned_editor_id', 'staff_penguji_id', 'staff_koreksi_id', 'staff_pelapor_id'], true) && is_numeric($value)) {
            $name = User::withTrashed()->find((int) $value)?->name;
            return $name ?: ('User #' . (int) $value);
        }

        if ($key === 'company_id' && is_numeric($value)) {
            $name = Company::withTrashed()->find((int) $value)?->name;
            return $name ?: ('Perusahaan #' . (int) $value);
        }

        if (in_array($key, ['tanggal_dijadwalkan', 'tanggal_booking_dibuat', 'tanggal', 'dob'], true)) {
            try {
                return Carbon::parse($value)->format('d/m/Y');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if ($key === 'notes' || str_starts_with(ltrim((string) $value), '[{"id":"note_')) {
            return self::formatNotesValue($value);
        }

        return Str::limit(trim((string) $value), 120);
    }

    /**
     * Ubah nilai catatan terstruktur (JSON array) menjadi teks ringkas ramah baca untuk log audit.
     */
    public static function formatNotesValue(mixed $value): string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '' || $raw === '[]' || $raw === 'null') {
            return '-';
        }

        if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $texts = [];
                foreach ($decoded as $item) {
                    if (is_array($item)) {
                        $txt = trim((string) ($item['note'] ?? $item['content'] ?? $item['text'] ?? ''));
                        if ($txt !== '') {
                            $texts[] = $txt;
                        }
                    }
                }

                if ($texts !== []) {
                    if (count($texts) === 1) {
                        return Str::limit($texts[0], 120);
                    }

                    return count($texts) . ' catatan (terbaru: ' . Str::limit($texts[0], 90) . ')';
                }

                return '-';
            }

            // Fallback untuk string JSON catatan lama yang sempat terpotong (truncated)
            if (preg_match('/"(?:note|content|text)"\s*:\s*"([^"]+)"/u', $raw, $m)) {
                return Str::limit(stripslashes($m[1]), 120);
            }

            if (str_contains($raw, '"id":"note_')) {
                return 'Catatan klien diperbarui';
            }
        }

        return Str::limit($raw, 120);
    }

    public static function formatRupiah(mixed $amount): string
    {
        if ($amount === null || $amount === '') {
            return '-';
        }

        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    protected static function normalizeProfileValue(string $field, mixed $value): string
    {
        $str = trim((string) ($value ?? ''));
        if ($str === '') {
            return '-';
        }

        if ($field === 'gender') {
            return match ($str) {
                'l' => 'Laki-laki',
                'p' => 'Perempuan',
                default => $str,
            };
        }

        return Str::limit($str, 40);
    }
}
