<?php

namespace App\Http\Controllers;

use App\Models\ClientForm;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ActivityLogController extends Controller
{
    public const CATEGORY_LABELS = [
        'keuangan' => 'Keuangan / Tarif',
        'layanan' => 'Layanan',
        'klien' => 'Klien',
        'perusahaan' => 'Perusahaan',
        'penugasan' => 'Penugasan',
        'formulir' => 'Formulir',
        'akun' => 'Akun',
        'privasi' => 'Privasi & Akses',
        'keamanan' => 'Keamanan & Login',
    ];

    public const ROLE_LABELS = [
        'admin' => 'Administrator',
        'staff' => 'Staff',
        'psikolog' => 'Psikolog',
        'client' => 'Klien',
        'guest' => 'Tamu / Non-Login',
        'system' => 'Sistem',
    ];

    public function index(Request $request)
    {
        $filters = $this->extractFilters($request);
        $logs = $this->buildAuditEntries($filters, 800, 300);
        $categoryLabels = self::CATEGORY_LABELS;
        $roleLabels = self::ROLE_LABELS;
        $users = User::withTrashed()->orderBy('name')->get(['id', 'name', 'role', 'deleted_at']);

        return view('activity-logs.index', compact(
            'logs',
            'categoryLabels',
            'roleLabels',
            'users',
            'filters'
        ));
    }

    /**
     * Ekspor Laporan Audit Log Aktivitas dalam format CSV (UTF-8 BOM untuk Excel).
     */
    public function exportCsv(Request $request)
    {
        $filters = $this->extractFilters($request);
        $logs = $this->buildAuditEntries($filters, 2000, 500);

        $filename = 'laporan_audit_log_ucpsc_' . now()->format('Ymd_His') . '.csv';

        ActivityLogger::recordForCurrentUser(
            'keamanan',
            'activity_log.exported_csv',
            'Mengekspor Laporan Audit Log (CSV)',
            'Mengekspor ' . count($logs) . ' baris log aktivitas ke file CSV (' . $filename . ').',
            $filename
        );

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter Indonesia & panah (→) terbaca sempurna di Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'No',
                'Waktu',
                'User',
                'Peran',
                'Kategori',
                'Kode Aksi',
                'Aktivitas',
                'Keterangan',
                'Nilai Sebelum',
                'Nilai Sesudah',
                'Alasan Audit',
                'IP Address',
            ]);

            foreach ($logs as $index => $row) {
                fputcsv($out, [
                    $index + 1,
                    $row['time_table'],
                    $row['actor_name'],
                    $row['actor_role'],
                    $row['category_label'],
                    $row['action'],
                    $row['title'],
                    $row['description'],
                    $row['old_values_text'],
                    $row['new_values_text'],
                    $row['reason'] ?: '-',
                    $row['ip_address'] ?: '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Tampilan Laporan Audit Log Aktivitas siap cetak / Simpan sebagai PDF (A4 Landscape).
     */
    public function exportPdf(Request $request)
    {
        $filters = $this->extractFilters($request);
        $logs = $this->buildAuditEntries($filters, 1000, 300);

        ActivityLogger::recordForCurrentUser(
            'keamanan',
            'activity_log.exported_pdf',
            'Mencetak / Unduh Laporan Audit Log (PDF)',
            'Membuka laporan audit PDF berisi ' . count($logs) . ' catatan aktivitas.',
            count($logs) . ' entri'
        );

        $categoryLabels = self::CATEGORY_LABELS;
        $roleLabels = self::ROLE_LABELS;
        $generatedAt = now()->timezone(config('app.timezone', 'Asia/Jakarta'))->locale('id')->isoFormat('D MMMM Y, HH:mm');
        $generatedBy = auth()->user()?->name ?? 'Administrator';

        $actorFilterLabel = 'Semua User';
        if ($filters['actor'] === 'client') {
            $actorFilterLabel = 'Klien (Formulir Publik)';
        } elseif ($filters['actor'] === 'guest') {
            $actorFilterLabel = 'Tamu / Non-Login';
        } elseif (str_starts_with($filters['actor'], 'user:')) {
            $uid = (int) substr($filters['actor'], 5);
            $actorFilterLabel = User::withTrashed()->find($uid)?->name ?? ('User #' . $uid);
        }

        return view('activity-logs.export-pdf', compact(
            'logs',
            'filters',
            'categoryLabels',
            'roleLabels',
            'actorFilterLabel',
            'generatedAt',
            'generatedBy'
        ));
    }

    /**
     * @return array{search: string, category: string, actor: string, role: string, date_from: string, date_to: string}
     */
    private function extractFilters(Request $request): array
    {
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        if ($dateFrom !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $dateFrom = '';
        }
        if ($dateTo !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $dateTo = '';
        }

        return [
            'search' => trim((string) $request->query('search', '')),
            'category' => trim((string) $request->query('category', '')),
            'actor' => trim((string) $request->query('actor', '')),
            'role' => trim((string) $request->query('role', '')),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    /**
     * Bangun daftar entri audit terpadu (System Audit Logs + Formulir Masuk Publik) dengan filter tanggal & atribut.
     *
     * @param  array{search: string, category: string, actor: string, role: string, date_from: string, date_to: string}  $filters
     * @return array<int, array<string, mixed>>
     */
    private function buildAuditEntries(array $filters, int $systemLimit, int $formLimit): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $categoryLabels = self::CATEGORY_LABELS;
        $roleLabels = self::ROLE_LABELS;

        $startBound = $filters['date_from'] !== ''
            ? Carbon::createFromFormat('Y-m-d', $filters['date_from'], $tz)->startOfDay()->timezone(config('app.timezone', 'UTC'))
            : null;
        $endBound = $filters['date_to'] !== ''
            ? Carbon::createFromFormat('Y-m-d', $filters['date_to'], $tz)->endOfDay()->timezone(config('app.timezone', 'UTC'))
            : null;

        // 1. Seluruh Log Aktivitas User / Admin / Staff / Psikolog / Keamanan
        $systemQuery = UserActivityLog::with(['user' => fn ($q) => $q->withTrashed()->select('id', 'name', 'role', 'deleted_at')])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($startBound) {
            $systemQuery->where('created_at', '>=', $startBound);
        }
        if ($endBound) {
            $systemQuery->where('created_at', '<=', $endBound);
        }
        if ($filters['category'] !== '' && $filters['category'] !== 'formulir') {
            $systemQuery->where('category', $filters['category']);
        }
        if (str_starts_with($filters['actor'], 'user:')) {
            $systemQuery->where('user_id', (int) substr($filters['actor'], 5));
        } elseif ($filters['actor'] === 'guest') {
            $systemQuery->whereNull('user_id');
        }

        $includeSystem = ($filters['actor'] !== 'client' && $filters['role'] !== 'client');

        $systemLogs = $includeSystem
            ? $systemQuery->limit($systemLimit)->get()->map(function (UserActivityLog $entry) use ($tz, $categoryLabels, $roleLabels) {
                $catKey = strtolower((string) ($entry->category ?: 'sistem'));
                $createdAt = $entry->created_at ? Carbon::parse($entry->created_at)->timezone($tz) : null;

                $rawActorName = trim((string) ($entry->actor_name ?: ($entry->user?->name ?? 'Sistem')));
                if ($entry->user && $entry->user->trashed() && ! str_contains($rawActorName, '(Nonaktif)')) {
                    $rawActorName .= ' (Nonaktif)';
                }

                $rawRoleKey = strtolower((string) ($entry->actor_role ?: ($entry->user?->role ?? ($entry->user_id ? 'staff' : 'guest'))));
                $actorRoleLabel = $roleLabels[$rawRoleKey] ?? Str::title($rawRoleKey ?: 'Pengguna');
                $actorKey = $entry->user_id ? ('user:' . $entry->user_id) : 'guest';

                $oldValues = $this->sanitizeDiffMap(is_array($entry->old_values) ? $entry->old_values : []);
                $newValues = $this->sanitizeDiffMap(is_array($entry->new_values) ? $entry->new_values : []);
                $cleanDescription = $this->sanitizeDescriptionText(trim((string) ($entry->description ?: ($entry->meta ?: '-'))));

                return [
                    'id' => 'act-' . $entry->id,
                    'source' => 'system',
                    'category_key' => $catKey,
                    'category_label' => $categoryLabels[$catKey] ?? Str::title($catKey),
                    'action' => (string) ($entry->action ?: '-'),
                    'actor_key' => $actorKey,
                    'actor_name' => $rawActorName,
                    'actor_role_key' => $rawRoleKey,
                    'actor_role' => $actorRoleLabel,
                    'title' => $entry->title ?: 'Aktivitas Sistem',
                    'description' => $cleanDescription,
                    'reason' => trim((string) ($entry->reason ?? '')),
                    'old_values' => $oldValues,
                    'new_values' => $newValues,
                    'old_values_text' => $this->formatKeyValueMap($oldValues),
                    'new_values_text' => $this->formatKeyValueMap($newValues),
                    'ip_address' => (string) ($entry->ip_address ?? ''),
                    'user_agent' => (string) ($entry->user_agent ?? ''),
                    'subject_label' => $entry->subject_type
                        ? ($entry->subject_type . ($entry->subject_id ? ' #' . $entry->subject_id : ''))
                        : '',
                    'date_iso' => $createdAt ? $createdAt->format('Y-m-d') : '',
                    'time_table' => $createdAt ? $createdAt->format('d/m/Y H:i') : '-',
                    'time_full' => $createdAt ? $createdAt->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                    'ts' => $createdAt ? $createdAt->timestamp : 0,
                    'url' => $this->resolveSubjectUrl($entry),
                ];
            })
            : collect();

        // 2. Seluruh Aktivitas Formulir Masuk (Publik / Klien)
        $includeForms = ($filters['category'] === '' || $filters['category'] === 'formulir')
            && ($filters['actor'] === '' || $filters['actor'] === 'client')
            && ($filters['role'] === '' || $filters['role'] === 'client');

        $formLogs = collect();
        if ($includeForms) {
            $formQuery = ClientForm::with(['client' => fn ($q) => $q->withTrashed()->select('id', 'name')])
                ->orderByDesc('created_at')
                ->orderByDesc('id');

            if ($startBound) {
                $formQuery->where('created_at', '>=', $startBound);
            }
            if ($endBound) {
                $formQuery->where('created_at', '<=', $endBound);
            }

            $formLogs = $formQuery
                ->limit($formLimit)
                ->get([
                    'id', 'ticket_number', 'client_id', 'form_type',
                    'client_name', 'company_name', 'followup_status', 'ip_address', 'created_at',
                ])
                ->map(function (ClientForm $form) use ($tz) {
                    $createdAt = $form->created_at ? $form->created_at->copy()->timezone($tz) : null;
                    $clientName = $form->client_name ?: ($form->client?->name ?? '-');
                    $descParts = array_filter([
                        $form->form_type_label,
                        $form->company_name ? ('Instansi: ' . $form->company_name) : null,
                        'Status: ' . $form->followup_status_label,
                    ]);

                    return [
                        'id' => 'form-' . $form->id,
                        'source' => 'form',
                        'category_key' => 'formulir',
                        'category_label' => 'Formulir',
                        'action' => 'public_form.submitted',
                        'actor_key' => 'client',
                        'actor_name' => $clientName,
                        'actor_role_key' => 'client',
                        'actor_role' => 'Klien',
                        'title' => 'Formulir Masuk · ' . $form->form_type_label,
                        'description' => implode(' · ', $descParts),
                        'reason' => '',
                        'old_values' => [],
                        'new_values' => [],
                        'old_values_text' => '-',
                        'new_values_text' => '-',
                        'ip_address' => (string) ($form->ip_address ?? ''),
                        'user_agent' => '',
                        'subject_label' => 'Formulir ' . ($form->ticket_number ?: ('#' . $form->id)),
                        'date_iso' => $createdAt ? $createdAt->format('Y-m-d') : '',
                        'time_table' => $createdAt ? $createdAt->format('d/m/Y H:i') : '-',
                        'time_full' => $createdAt ? $createdAt->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                        'ts' => $createdAt ? $createdAt->timestamp : 0,
                        'url' => route('incoming-forms.index', ['search' => $form->ticket_number, 'open' => $form->id]),
                    ];
                });
        }

        $merged = $systemLogs->concat($formLogs)->sortByDesc('ts')->values();

        // Filter tambahan in-memory (search, role, category, actor, date_from/date_to konsisten)
        $q = mb_strtolower($filters['search']);
        $filtered = $merged->filter(function (array $r) use ($filters, $q) {
            if ($filters['category'] !== '' && $r['category_key'] !== $filters['category']) {
                return false;
            }
            if ($filters['actor'] !== '' && $r['actor_key'] !== $filters['actor']) {
                return false;
            }
            if ($filters['role'] !== '' && $r['actor_role_key'] !== $filters['role']) {
                return false;
            }
            if ($filters['date_from'] !== '' && $r['date_iso'] !== '' && $r['date_iso'] < $filters['date_from']) {
                return false;
            }
            if ($filters['date_to'] !== '' && $r['date_iso'] !== '' && $r['date_iso'] > $filters['date_to']) {
                return false;
            }
            if ($q !== '') {
                $hay = mb_strtolower(
                    "{$r['actor_name']} {$r['actor_role']} {$r['category_label']} {$r['title']} {$r['description']} {$r['reason']} {$r['ip_address']} {$r['action']}"
                );
                if (! str_contains($hay, $q)) {
                    return false;
                }
            }

            return true;
        });

        return $filtered->values()->all();
    }

    /**
     * Rapikan nilai JSON catatan mentah pada log historis agar selalu terbaca rapi di UI & export.
     *
     * @param  array<string, mixed>  $map
     * @return array<string, mixed>
     */
    private function sanitizeDiffMap(array $map): array
    {
        foreach ($map as $k => $v) {
            if (is_string($v) && (str_starts_with(ltrim($v), '[{"id":"note_') || (strtolower((string) $k) === 'catatan' && str_starts_with(ltrim($v), '[')))) {
                $map[$k] = ActivityLogger::formatNotesValue($v);
            }
        }

        return $map;
    }

    private function sanitizeDescriptionText(string $text): string
    {
        if (! str_contains($text, '[{"id":"note_')) {
            return $text;
        }

        return (string) preg_replace_callback('/\[\{"id":"note_[^)]+/u', function (array $m) {
            return ActivityLogger::formatNotesValue($m[0]);
        }, $text);
    }

    /**
     * @param  array<string, mixed>  $map
     */
    private function formatKeyValueMap(array $map): string
    {
        if ($map === []) {
            return '-';
        }

        $parts = [];
        foreach ($map as $k => $v) {
            $valStr = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
            $parts[] = "{$k}: {$valStr}";
        }

        return implode('; ', $parts);
    }

    private function resolveSubjectUrl(UserActivityLog $entry): ?string
    {
        if (! $entry->subject_type || ! $entry->subject_id) {
            return null;
        }

        // Jangan arahkan ke resource yang baru dihapus
        if (str_ends_with((string) $entry->action, '.deleted')) {
            return null;
        }

        return match ($entry->subject_type) {
            'Booking' => route('bookings.show', $entry->subject_id),
            'Client' => route('clients.show', $entry->subject_id),
            'Company' => route('companies.show', $entry->subject_id),
            default => null,
        };
    }
}
