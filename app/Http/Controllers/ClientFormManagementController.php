<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnforceDomainBoundary;
use App\Models\ClientForm;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class ClientFormManagementController extends Controller
{
    /**
     * Display a listing of client form links (List view matching Data Klien & Data Konselor style).
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        // Count & latest submission across all 7 form types in a single aggregate query
        $formTypes = ['anak', 'dewasa', 'pra_nikah', 'pernikahan', 'biography_en', 'non_industri', 'industri'];
        $summaryRows = ClientForm::whereHas('client', fn ($cq) => $cq->visibleToUser($user))
            ->whereIn('form_type', $formTypes)
            ->groupBy('form_type')
            ->selectRaw('form_type, count(*) as total, max(created_at) as latest_at')
            ->get()
            ->keyBy('form_type');

        $counts = [];
        $latestSubmissions = [];
        foreach ($formTypes as $ft) {
            $row = $summaryRows->get($ft);
            $counts[$ft] = (int) ($row->total ?? 0);
            $latestSubmissions[$ft] = !empty($row?->latest_at) ? \Carbon\Carbon::parse($row->latest_at) : null;
        }

        // Forms list
        $forms = [
            [
                'id' => 1,
                'key' => 'anak',
                'title' => 'Formulir Riwayat Hidup Konseling - Anak',
                'short_title' => 'Konseling - Anak',
                'description' => 'Khusus anak-anak yang didaftarkan oleh orang tua/wali dengan data riwayat keluarga dan tumbuh kembang.',
                'target_client' => 'Anak & Remaja (Orang Tua/Wali)',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.anak'),
                'icon' => '🧒',
                'badge' => 'Aktif & Siap Digunakan',
                'status' => 'active',
                'status_label' => 'Aktif',
                'fields_count' => '58 Pertanyaan',
                'responses_count' => $counts['anak'] ?? 0,
                'last_submission' => $latestSubmissions['anak'] ? $latestSubmissions['anak']->diffForHumans() : 'Belum ada respon',
                'created_at' => '25 Sep 2026',
            ],
            [
                'id' => 2,
                'key' => 'dewasa',
                'title' => 'Formulir Riwayat Hidup Konseling - Dewasa',
                'short_title' => 'Konseling - Dewasa',
                'description' => 'Untuk klien dewasa perorangan dengan evaluasi kondisi psikologis, relasi interpersonal, trauma, dan latar belakang.',
                'target_client' => 'Klien Dewasa Umum (Perorangan)',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.dewasa'),
                'icon' => '👤',
                'badge' => 'Aktif & Siap Digunakan',
                'status' => 'active',
                'status_label' => 'Aktif',
                'fields_count' => '36 Pertanyaan',
                'responses_count' => $counts['dewasa'] ?? 0,
                'last_submission' => $latestSubmissions['dewasa'] ? $latestSubmissions['dewasa']->diffForHumans() : 'Belum ada respon',
                'created_at' => '26 Sep 2026',
            ],
            [
                'id' => 3,
                'key' => 'pra_nikah',
                'title' => 'Formulir Riwayat Hidup Konseling - Pra Nikah',
                'short_title' => 'Konseling - Pra Nikah',
                'description' => 'Evaluasi kesiapan mental, komunikasi, ekspektasi bersama, dan dinamika hubungan sebelum menikah.',
                'target_client' => 'Calon Pasangan Pengantin',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.pra-nikah'),
                'icon' => '💍',
                'badge' => 'Aktif & Siap Digunakan',
                'status' => 'active',
                'status_label' => 'Aktif',
                'fields_count' => '49 Pertanyaan',
                'responses_count' => $counts['pra_nikah'] ?? 0,
                'last_submission' => $latestSubmissions['pra_nikah'] ? $latestSubmissions['pra_nikah']->diffForHumans() : 'Belum ada respon',
                'created_at' => '26 Sep 2026',
            ],
            [
                'id' => 4,
                'key' => 'pernikahan',
                'title' => 'Formulir Riwayat Hidup Konseling - Pernikahan',
                'short_title' => 'Konseling - Pernikahan',
                'description' => 'Konseling evaluasi dinamika hubungan suami istri, resolusi konflik, dan keharmonisan perkawinan.',
                'target_client' => 'Pasangan Suami Istri',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.pernikahan'),
                'icon' => '❤️',
                'badge' => 'Aktif & Siap Digunakan',
                'status' => 'active',
                'status_label' => 'Aktif',
                'fields_count' => '63 Pertanyaan',
                'responses_count' => $counts['pernikahan'] ?? 0,
                'last_submission' => $latestSubmissions['pernikahan'] ? $latestSubmissions['pernikahan']->diffForHumans() : 'Belum ada respon',
                'created_at' => '26 Sep 2026',
            ],
            [
                'id' => 5,
                'key' => 'biography_en',
                'title' => 'Biography Form (English)',
                'short_title' => 'Biography Form (English)',
                'description' => 'English biography and intake questionnaire for international clients and non-Indonesian speakers.',
                'target_client' => 'International / Expatriate Clients',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.biography-en'),
                'icon' => '🌐',
                'badge' => 'Aktif & Siap Digunakan',
                'status' => 'active',
                'status_label' => 'Aktif',
                'fields_count' => '123 Questions',
                'responses_count' => $counts['biography_en'] ?? 0,
                'last_submission' => $latestSubmissions['biography_en'] ? $latestSubmissions['biography_en']->diffForHumans() : 'Belum ada respon',
                'created_at' => '26 Sep 2026',
            ],
            [
                'id' => 6,
                'key' => 'non_industri',
                'title' => 'Formulir Riwayat Hidup - Non-Industri',
                'short_title' => 'Riwayat Hidup - Non-Industri',
                'description' => 'Layanan asesmen umum untuk komunitas, sekolah, penelusuran bakat minat, dan institusi pendidikan.',
                'target_client' => 'Siswa / Pendidikan / Komunitas',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.non-industri'),
                'icon' => '🎓',
                'badge' => 'Aktif & Siap Digunakan',
                'status' => 'active',
                'status_label' => 'Aktif',
                'fields_count' => '122 Pertanyaan',
                'responses_count' => $counts['non_industri'] ?? 0,
                'last_submission' => $latestSubmissions['non_industri'] ? $latestSubmissions['non_industri']->diffForHumans() : 'Belum ada respon',
                'created_at' => '26 Sep 2026',
            ],
            [
                'id' => 7,
                'key' => 'industri',
                'title' => 'Formulir Riwayat Hidup - Industri',
                'short_title' => 'Riwayat Hidup - Industri',
                'description' => 'Formulir asesmen rekam jejak untuk karyawan perusahaan, korporat, rekrutmen institusi, dan tes stres PSS.',
                'target_client' => 'Karyawan / Rekrutmen Korporat',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.industri'),
                'icon' => '🏢',
                'badge' => 'Aktif & Siap Digunakan',
                'status' => 'active',
                'status_label' => 'Aktif',
                'fields_count' => '190 Pertanyaan',
                'responses_count' => $counts['industri'] ?? 0,
                'last_submission' => $latestSubmissions['industri'] ? $latestSubmissions['industri']->diffForHumans() : 'Belum ada respon',
                'created_at' => '26 Sep 2026',
            ],
        ];

        // Search filtering
        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $forms = array_filter($forms, function ($f) use ($search) {
                return str_contains(strtolower($f['title']), $search) || 
                       str_contains(strtolower($f['description']), $search) ||
                       str_contains(strtolower($f['target_client']), $search);
            });
        }

        // Status filtering
        if ($request->filled('status')) {
            $status = $request->status;
            $forms = array_filter($forms, function ($f) use ($status) {
                return $f['status'] === $status;
            });
        }

        return view('client-forms.client-forms-incoming-table', compact('forms'));
    }

    /**
     * Display the Google Sheets responses spreadsheet for a form category.
     */
    public function results(Request $request)
    {
        // 7 Categories from Real UC PSC Google Forms
        $categories = [
            'anak' => [
                'key' => 'anak',
                'title' => 'Formulir Riwayat Hidup Konseling - Anak',
                'short_title' => 'Konseling - Anak',
                'description' => 'Khusus anak-anak yang didaftarkan oleh orang tua/wali dengan data riwayat keluarga dan tumbuh kembang.',
                'badge' => 'Aktif & Siap Digunakan',
                'badge_color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.anak'),
                'icon' => '🧒',
                'fields_count' => '58 Pertanyaan',
                'is_ready' => true,
            ],
            'dewasa' => [
                'key' => 'dewasa',
                'title' => 'Formulir Riwayat Hidup Konseling - Dewasa',
                'short_title' => 'Konseling - Dewasa',
                'description' => 'Untuk klien dewasa umum dengan evaluasi kondisi psikologis, relasi, trauma, dan pekerjaan.',
                'badge' => 'Aktif & Siap Digunakan',
                'badge_color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.dewasa'),
                'icon' => '👤',
                'fields_count' => '36 Pertanyaan',
                'is_ready' => true,
            ],
            'pra_nikah' => [
                'key' => 'pra_nikah',
                'title' => 'Formulir Riwayat Hidup Konseling - Pra Nikah',
                'short_title' => 'Konseling - Pra Nikah',
                'description' => 'Evaluasi kesiapan mental, komunikasi, dan ekspektasi pasangan sebelum melangkah ke pernikahan.',
                'badge' => 'Aktif & Siap Digunakan',
                'badge_color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.pra-nikah'),
                'icon' => '💍',
                'fields_count' => 'Calon Pengantin',
                'is_ready' => true,
            ],
            'pernikahan' => [
                'key' => 'pernikahan',
                'title' => 'Formulir Riwayat Hidup Konseling - Pernikahan',
                'short_title' => 'Konseling - Pernikahan',
                'description' => 'Konseling evaluasi dinamika hubungan, resolusi konflik, dan keharmonisan suami istri.',
                'badge' => 'Aktif & Siap Digunakan',
                'badge_color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.pernikahan'),
                'icon' => '❤️',
                'fields_count' => 'Pasangan Suami Istri',
                'is_ready' => true,
            ],
            'biography_en' => [
                'key' => 'biography_en',
                'title' => 'Biography Form',
                'short_title' => 'Biography Form (English)',
                'description' => 'English biography and intake questionnaire for international clients and non-Indonesian speakers.',
                'badge' => 'Aktif & Siap Digunakan',
                'badge_color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.biography-en'),
                'icon' => '🌐',
                'fields_count' => 'English Version',
                'is_ready' => true,
            ],
            'non_industri' => [
                'key' => 'non_industri',
                'title' => 'Formulir Riwayat Hidup - Non-Industri',
                'short_title' => 'Riwayat Hidup - Non-Industri',
                'description' => 'Layanan asesmen umum untuk komunitas, sekolah, yayasan, atau institusi non-profit.',
                'badge' => 'Aktif & Siap Digunakan',
                'badge_color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.non-industri'),
                'icon' => '🎓',
                'fields_count' => 'Sosial & Komunitas',
                'is_ready' => true,
            ],
            'industri' => [
                'key' => 'industri',
                'title' => 'Formulir Riwayat Hidup - Industri',
                'short_title' => 'Riwayat Hidup - Industri',
                'description' => 'Formulir asesmen rekam jejak untuk karyawan perusahaan, korporat, atau rekrutmen institusi.',
                'badge' => 'Aktif & Siap Digunakan',
                'badge_color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'url' => EnforceDomainBoundary::buildFormUrl('public.client-form.industri'),
                'icon' => '🏢',
                'fields_count' => 'Asesmen Industri',
                'is_ready' => true,
            ],
        ];

        // Count responses per category for badge display
        $user = auth()->user();
        $scopedFormQuery = ClientForm::whereHas('client', fn ($cq) => $cq->visibleToUser($user));

        $counts = (clone $scopedFormQuery)
            ->groupBy('form_type')
            ->selectRaw('form_type, count(*) as total')
            ->pluck('total', 'form_type')
            ->toArray();

        foreach ($categories as $k => &$cat) {
            $cat['responses_count'] = $counts[$k] ?? 0;
        }
        unset($cat);

        // Determine active category from query parameter, default to 'anak'
        $activeKey = $request->get('category', 'anak');
        if (!array_key_exists($activeKey, $categories)) {
            $activeKey = 'anak';
        }
        $activeCategory = $categories[$activeKey];

        // Query Submissions for the active category
        $query = (clone $scopedFormQuery)->with(['client', 'booking'])
            ->where('form_type', $activeKey)
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('client_name', 'like', "%{$search}%")
                  ->orWhere('client_phone', 'like', "%{$search}%")
                  ->orWhere('ticket_number', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhereHas('client', fn ($cq) => $cq->where('company_name', 'like', "%{$search}%"));
            });
        }

        $allowedPerPage = [15, 25, 50, 100];
        $perPage = in_array((int) $request->query('per_page'), $allowedPerPage, true) ? (int) $request->query('per_page') : 15;
        $submissions = $query->paginate($perPage)->withQueryString();

        return view('client-forms.client-forms-summary-results', compact('categories', 'activeKey', 'activeCategory', 'submissions'));
    }

    /**
     * Export seluruh respon formulir pada kategori & pencarian aktif ke CSV (tidak terpotong pagination).
     */
    public function exportResultsCsv(Request $request)
    {
        $validTypes = ['anak', 'dewasa', 'pra_nikah', 'pernikahan', 'biography_en', 'non_industri', 'industri'];
        $activeKey = (string) $request->get('category', 'anak');
        if (!in_array($activeKey, $validTypes, true)) {
            $activeKey = 'anak';
        }

        $user = auth()->user();
        $query = ClientForm::whereHas('client', fn ($cq) => $cq->visibleToUser($user))
            ->with(['client'])
            ->where('form_type', $activeKey)
            ->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('client_name', 'like', "%{$search}%")
                    ->orWhere('client_phone', 'like', "%{$search}%")
                    ->orWhere('ticket_number', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('company_name', 'like', "%{$search}%"));
            });
        }

        $submissions = $query->get();

        // Kumpulkan seluruh key jawaban unik sesuai urutan kemunculan agar ekspor lengkap 1-to-1
        $answerKeys = [];
        foreach ($submissions as $sub) {
            if (!is_array($sub->answers)) {
                continue;
            }
            foreach (array_keys($sub->answers) as $key) {
                if ($key === 'consent_agree') {
                    continue;
                }
                if (!in_array($key, $answerKeys, true)) {
                    $answerKeys[] = $key;
                }
            }
        }

        $filename = 'Respon_' . $activeKey . '_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($submissions, $answerKeys) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $headers = array_merge(
                ['No', 'Tanggal', 'Waktu', 'No. Tiket', 'Informed Consent', 'Nama Lengkap', 'No. Telepon', 'Perusahaan'],
                array_map(fn ($k) => ucwords(str_replace('_', ' ', (string) $k)), $answerKeys)
            );
            fputcsv($out, $headers);

            foreach ($submissions as $idx => $sub) {
                $ans = is_array($sub->answers) ? $sub->answers : [];
                $row = [
                    $idx + 1,
                    $sub->created_at ? $sub->created_at->format('d/m/Y') : '-',
                    $sub->created_at ? $sub->created_at->format('H:i') : '-',
                    $sub->ticket_number ?: '-',
                    $sub->consent_agreed ? 'Setuju' : 'Tidak',
                    $sub->client_name ?: '-',
                    $sub->client_phone ?: '-',
                    $sub->company_name ?: ($sub->client?->company_name ?: '-'),
                ];

                foreach ($answerKeys as $k) {
                    $val = $ans[$k] ?? '';
                    if (is_array($val)) {
                        $val = implode(', ', array_filter(array_map(
                            fn ($item) => is_scalar($item) ? trim((string) $item) : json_encode($item),
                            $val
                        ), fn ($s) => $s !== ''));
                    } elseif (is_bool($val)) {
                        $val = $val ? 'Ya' : 'Tidak';
                    }
                    $row[] = trim((string) $val) !== '' ? trim((string) $val) : '-';
                }

                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Show detailed dossier submission.
     */
    public function show(ClientForm $clientForm)
    {
        if (auth()->user()->isPsikolog() && (!$clientForm->client || !$clientForm->client->isHandledByUser(auth()->user()))) {
            abort(403, 'Anda hanya dapat mengakses formulir klien yang Anda tangani.');
        }

        $clientForm->load(['client', 'booking']);

        $clientLabel = $clientForm->client_name ?: ($clientForm->client?->name ?? 'Klien');
        ActivityLogger::recordOnceWithinMinutes(
            'privasi',
            'client_form.viewed',
            'Membuka Berkas Formulir Klien',
            "Membuka berkas formulir {$clientForm->form_type_label} ({$clientForm->ticket_number}) milik {$clientLabel}.",
            $clientForm->ticket_number,
            [
                'subject_type' => 'ClientForm',
                'subject_id' => $clientForm->id,
            ]
        );

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $clientForm,
            ]);
        }

        return view('client-forms.client-form-print-dossier', compact('clientForm'));
    }

    /**
     * Tampilkan dan cetak / download laporan PDF resmi untuk berkas jawaban formulir klien.
     */
    public function downloadPdf(ClientForm $clientForm)
    {
        if (auth()->user()->isPsikolog() && (!$clientForm->client || !$clientForm->client->isHandledByUser(auth()->user()))) {
            abort(403, 'Anda hanya dapat mengakses formulir klien yang Anda tangani.');
        }

        $clientForm->load(['client', 'booking']);

        $clientLabel = $clientForm->client_name ?: ($clientForm->client?->name ?? 'Klien');
        ActivityLogger::recordForCurrentUser(
            'privasi',
            'client_form.exported_pdf',
            'Mengunduh / Mencetak PDF Formulir Klien',
            "Mencetak atau mengunduh PDF berkas formulir {$clientForm->form_type_label} ({$clientForm->ticket_number}) milik {$clientLabel}.",
            $clientForm->ticket_number,
            [
                'subject_type' => 'ClientForm',
                'subject_id' => $clientForm->id,
            ]
        );

        return view('client-forms.client-form-print-dossier', compact('clientForm'));
    }

    /**
     * Arsip formulir klien yang telah dikirim bersifat permanen (immutable snapshot) dan tidak dapat diubah.
     */
    public function update(Request $request, ClientForm $clientForm)
    {
        $message = 'Arsip formulir klien yang telah dikirim bersifat permanen dan tidak dapat diubah. Lakukan perubahan data pada tab Biodata Klien.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        abort(403, $message);
    }

    /**
     * Hitung signature ringan formulir & klien terbaru yang terlihat oleh user saat ini.
     * Dipakai baik saat SSR (baseline awal halaman) maupun endpoint polling JSON.
     *
     * @return array{latest_id: int, total_forms: int, latest_client_id: int, signature: string}
     */
    public static function computeLatestSignature(?\App\Models\User $user): array
    {
        $formQuery = ClientForm::query();
        $clientQuery = \App\Models\Client::query();

        if ($user && $user->isPsikolog()) {
            $formQuery->whereHas('client', fn ($cq) => $cq->visibleToUser($user));
            $clientQuery->visibleToUser($user);
        }

        $latestFormId = (int) ($formQuery->max('id') ?? 0);
        $totalForms = (int) $formQuery->count();
        $latestClientId = (int) ($clientQuery->max('id') ?? 0);

        return [
            'latest_id' => $latestFormId,
            'total_forms' => $totalForms,
            'latest_client_id' => $latestClientId,
            'signature' => "{$latestFormId}:{$totalForms}:{$latestClientId}",
        ];
    }

    /**
     * Endpoint ringan untuk mendeteksi formulir publik baru masuk (auto-refresh khusus Dashboard & Daftar Klien).
     */
    public function latestSignature(Request $request)
    {
        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        return response()
            ->json(self::computeLatestSignature(auth()->user()))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
