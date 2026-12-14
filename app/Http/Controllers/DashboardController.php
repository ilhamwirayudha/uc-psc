<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\BookingServiceItem;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Company;
use App\Models\Counselor;
use App\Models\FormNotification;
use App\Models\UserActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Dashboard Operasional & Executive Analytics UC PSC sesuai peran pengguna.
     * Dioptimasi agar hanya menjalankan ~6–7 kueri database total (nol duplikasi / N+1).
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $counselorId = (int) ($user->counselor_id ?? 0);
        $isAdminOrStaff = $user->isAdmin() || $user->isStaff();
        $todayStr = now()->toDateString();
        $next2Date = now()->addDays(2)->endOfDay();
        $next7Str = now()->addDays(7)->toDateString();

        // 0. Default Periode Awal untuk Section Analitik & Visualisasi Bawah (Preset Cepat Tanpa Reload)
        $period = (string) $request->query('period', 'bulan_ini');
        $allowedPeriods = ['7_hari', 'bulan_ini', '3_bulan', '6_bulan', 'semua'];
        if (!in_array($period, $allowedPeriods, true)) {
            $period = 'bulan_ini';
        }

        // 1. Kueri #1: Seluruh Booking aktif/selesai (kecuali batal) tanpa filter tanggal
        $bookingsQuery = Booking::query()
            ->where('status', '!=', 'batal')
            ->select([
                'id', 'client_id', 'company_id', 'counselor_id', 'client_form_id',
                'staff_penguji_id', 'staff_koreksi_id', 'staff_pelapor_id',
                'kategori', 'status', 'billing_scheme', 'delivery_mode',
                'service_tier', 'service_package_key', 'service_package_name', 'session_type',
                'price', 'final_price', 'overtime_price', 'overtime_units',
                'overtime_final_price', 'is_overtime', 'payment_workflow_status',
                'overtime_payment_status', 'gcal_sync_status', 'tanggal_dijadwalkan',
                'session_start', 'session_end', 'tanggal_booking_dibuat', 'created_at', 'updated_at',
            ]);

        if ($user->isPsikolog()) {
            $bookingsQuery->where(function ($q) use ($counselorId) {
                $q->where('counselor_id', $counselorId)
                  ->orWhereHas('assignees', fn ($aq) => $aq->where('counselor_id', $counselorId))
                  ->orWhereHas('candidates', fn ($cq) => $cq->where('assigned_psikolog_id', $counselorId));
            });
        }
        $allBookings = $bookingsQuery->get();

        // 2. Kueri #2: Seluruh ClientForm tanpa filter tanggal (hindari menarik kolom JSON answers penuh di PostgreSQL)
        $dbDriver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $formSelectColumns = [
            'id', 'ticket_number', 'client_id', 'booking_id', 'booking_status',
            'form_type', 'client_name', 'company_name', 'followup_status',
            'service_preference', 'created_at',
        ];
        $formsQuery = ClientForm::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($dbDriver === 'pgsql') {
            $formsQuery->select($formSelectColumns)
                ->selectRaw("COALESCE(answers->>'sumber_info', answers->>'info_source', '') as answer_sumber_info")
                ->selectRaw("COALESCE(answers->>'preferensi_konseling', '') as answer_preferensi_konseling");
        } else {
            $formsQuery->select(array_merge($formSelectColumns, ['answers']));
        }

        if ($user->isPsikolog()) {
            $formsQuery->whereHas('client', fn ($cq) => $cq->visibleToUser($user));
        }
        $allForms = $formsQuery->get();

        // 3. Kueri #3: Seluruh BookingCandidate non-absen pada booking psikotes aktif
        $activePsikotesBookingIds = $allBookings
            ->where('kategori', 'psikotes')
            ->pluck('id')
            ->all();

        $allPsikotesCandidates = collect();
        $allPsikotesAssignees = collect();
        $allPsikotesServiceItems = collect();
        if (!empty($activePsikotesBookingIds)) {
            $candQuery = BookingCandidate::query()
                ->whereIn('booking_id', $activePsikotesBookingIds)
                ->where('attendance_status', '!=', 'absen')
                ->select([
                    'id', 'booking_id', 'booking_service_item_id', 'candidate_name', 'assigned_psikolog_id',
                    'assigned_editor_id', 'is_kilat', 'attendance_status',
                    'client_deadline_date', 'psychologist_deadline_date',
                    'step_psikotes_at', 'step_skoring_at', 'step_draft_hpp_at',
                    'step_editing_at', 'step_approval_at', 'step_cetak_at',
                    'step_kirim_at', 'kilat_sent_at',
                ]);

            if ($user->isPsikolog()) {
                $candQuery->where('assigned_psikolog_id', $counselorId);
            }
            $allPsikotesCandidates = $candQuery->get();

            $allPsikotesAssignees = BookingAssignee::query()
                ->whereIn('booking_id', $activePsikotesBookingIds)
                ->get(['id', 'booking_id', 'role_type', 'user_id', 'counselor_id']);

            $allPsikotesServiceItems = BookingServiceItem::query()
                ->whereIn('booking_id', $activePsikotesBookingIds)
                ->get(['id', 'booking_id', 'service_tier', 'service_package_key', 'service_package_name']);
        }

        // 4. Kueri #4–#6 (masing-masing 1x saja): Hydrate relasi Clients, Companies, Counselors di memori
        $clientIds = $allBookings->pluck('client_id')
            ->merge($allForms->pluck('client_id'))
            ->filter()->unique()->values()->all();
        $clientsById = !empty($clientIds)
            ? Client::whereIn('id', $clientIds)->get(['id', 'name', 'company_name', 'counseling_type'])->keyBy('id')
            : collect();

        $companyIds = $allBookings->pluck('company_id')->filter()->unique()->values()->all();
        $companiesById = !empty($companyIds)
            ? Company::whereIn('id', $companyIds)->get(['id', 'name'])->keyBy('id')
            : collect();

        $counselorIds = $allBookings->pluck('counselor_id')
            ->merge($allPsikotesCandidates->pluck('assigned_psikolog_id'))
            ->merge($allPsikotesAssignees->pluck('counselor_id'))
            ->filter()->unique()->values()->all();
        $counselorsById = !empty($counselorIds)
            ? Counselor::whereIn('id', $counselorIds)->get(['id', 'name'])->keyBy('id')
            : collect();

        $bookingsById = $allBookings->keyBy('id');
        $serviceItemsById = $allPsikotesServiceItems->keyBy('id');
        $serviceItemsByBookingId = $allPsikotesServiceItems->groupBy('booking_id');
        $candidatesByBookingIdPreload = $allPsikotesCandidates->groupBy('booking_id');

        foreach ($allBookings as $b) {
            $b->setRelation('client', $b->client_id ? $clientsById->get($b->client_id) : null);
            $b->setRelation('company', $b->company_id ? $companiesById->get($b->company_id) : null);
            $b->setRelation('counselor', $b->counselor_id ? $counselorsById->get($b->counselor_id) : null);
            if ($b->kategori === 'psikotes') {
                $b->setRelation('serviceItems', $serviceItemsByBookingId->get($b->id, collect()));
                $b->setRelation('candidates', $candidatesByBookingIdPreload->get($b->id, collect()));
            }
        }
        foreach ($allForms as $f) {
            $f->setRelation('client', $f->client_id ? $clientsById->get($f->client_id) : null);
        }
        foreach ($allPsikotesCandidates as $c) {
            $c->setRelation('booking', $c->booking_id ? $bookingsById->get($c->booking_id) : null);
            $c->setRelation('serviceItem', $c->booking_service_item_id ? $serviceItemsById->get($c->booking_service_item_id) : null);
            $c->setRelation('assignedPsikolog', $c->assigned_psikolog_id ? $counselorsById->get($c->assigned_psikolog_id) : null);
        }

        // --- Derivasi Panel Operasional & KPI (Seluruh Data Tercatat — Tanpa Filter Tanggal) ---
        $bookingRefDate = function ($b) {
            if ($b->status === 'selesai') {
                return $b->updated_at ?? $b->tanggal_dijadwalkan ?? $b->created_at;
            }

            return $b->tanggal_dijadwalkan ?? $b->tanggal_booking_dibuat ?? $b->created_at;
        };

        // A. Panel Prioritas KILAT & SLA Psikolog (Seluruh Data Aktif)
        $kilatCandidates = $allPsikotesCandidates
            ->filter(fn ($c) => (bool) $c->is_kilat && is_null($c->kilat_sent_at) && is_null($c->step_kirim_at))
            ->sortBy('client_deadline_date')
            ->values();

        $slaCandidates = $allPsikotesCandidates
            ->filter(fn ($c) => is_null($c->step_draft_hpp_at) && is_null($c->kilat_sent_at) && !is_null($c->psychologist_deadline_date))
            ->sortBy('psychologist_deadline_date')
            ->values();

        $kilatIdsMap = $kilatCandidates->pluck('id')->flip();
        $slaIdsMap = $slaCandidates->pluck('id')->flip();
        $kilatSlaCandidates = $kilatCandidates
            ->merge($slaCandidates)
            ->unique('id')
            ->map(function ($c) use ($kilatIdsMap, $slaIdsMap) {
                $c->is_kilat_queue = $kilatIdsMap->has($c->id);
                $c->is_sla_queue = $slaIdsMap->has($c->id);

                return $c;
            })
            ->sortBy(function ($c) {
                $dl = $c->is_kilat_queue ? ($c->client_deadline_date ?? $c->psychologist_deadline_date) : $c->psychologist_deadline_date;

                return $dl ? Carbon::parse($dl)->format('Y-m-d') : '9999-12-31';
            })
            ->values();

        // B. Antrean Semua Formulir Belum Dibooking + Legacy Pending Biography (Seluruh Data)
        $unbookedForms = collect();
        $unbookedFormsCount = 0;
        $unbookedKonselingCount = 0;
        $unbookedPsikotesCount = 0;
        $unbookedBioFormCount = 0;
        $unbookedIndustriCount = 0;
        $unbookedNonIndustriCount = 0;
        $pendingBiographyBookings = collect();
        $pendingBiographyCount = 0;
        $incomingBaruCount = 0;

        if ($isAdminOrStaff) {
            $unbookedAll = $allForms->filter(
                fn ($f) => $f->client !== null && ($f->booking_status === 'belum_dibooking' || is_null($f->booking_id))
            );
            $unbookedFormsCount = $unbookedAll->count();
            $unbookedKonselingCount = $unbookedAll->whereIn('form_type', ['anak', 'dewasa', 'pra_nikah', 'pernikahan'])->count();
            $unbookedIndustriCount = $unbookedAll->where('form_type', 'industri')->count();
            $unbookedNonIndustriCount = $unbookedAll->where('form_type', 'non_industri')->count();
            $unbookedPsikotesCount = $unbookedIndustriCount + $unbookedNonIndustriCount;
            $unbookedBioFormCount = $unbookedAll->where('form_type', 'biography_en')->count();
            $unbookedForms = $unbookedAll->values();

            $pendingBioAll = $allBookings
                ->where('kategori', 'pending')
                ->sortByDesc('created_at');
            $pendingBiographyCount = $pendingBioAll->count();
            $pendingBiographyBookings = $pendingBioAll->values();

            $incomingBaruCount = $allForms->where('followup_status', ClientForm::FOLLOWUP_BARU)->count();
        }

        // C. Pengingat Pembayaran H-1 & Overtime Konseling (Seluruh Data)
        $counselingReminders = $allBookings
            ->filter(function ($b) use ($next2Date) {
                if ($b->kategori !== 'konseling' || $b->status === 'selesai') {
                    return false;
                }
                if ($b->is_overtime && $b->overtime_payment_status !== 'lunas') {
                    return true;
                }

                return !is_null($b->tanggal_dijadwalkan)
                    && Carbon::parse($b->tanggal_dijadwalkan)->lte($next2Date)
                    && ($b->billing_scheme === null || $b->billing_scheme !== 'I')
                    && !in_array($b->payment_workflow_status, ['lunas', 'lunas_overtime'], true);
            })
            ->sortBy('tanggal_dijadwalkan')
            ->values();

        // D. Status Sinkronisasi Google Calendar (Seluruh Data)
        $gcalPendingBookings = $allBookings
            ->filter(fn ($b) => in_array($b->gcal_sync_status, ['pending_auth', 'failed'], true) && !is_null($b->tanggal_dijadwalkan))
            ->sortByDesc('tanggal_dijadwalkan')
            ->values();

        // E. Agenda Mendatang (Hari Ini, 7 Hari ke Depan, + Fallback Jadwal Terdekat)
        $futureAgendaAll = $allBookings
            ->filter(function ($b) use ($todayStr) {
                return in_array($b->kategori, ['konseling', 'psikotes'], true)
                    && $b->status !== 'selesai'
                    && !is_null($b->tanggal_dijadwalkan)
                    && Carbon::parse($b->tanggal_dijadwalkan)->toDateString() >= $todayStr;
            })
            ->sortBy(fn ($b) => Carbon::parse($b->tanggal_dijadwalkan)->toDateString() . ' ' . ($b->session_start ?: '99:99'))
            ->values();

        $todayAgendaCount = $futureAgendaAll
            ->filter(fn ($b) => Carbon::parse($b->tanggal_dijadwalkan)->toDateString() === $todayStr)
            ->count();

        $next7Agenda = $futureAgendaAll
            ->filter(fn ($b) => Carbon::parse($b->tanggal_dijadwalkan)->toDateString() <= $next7Str)
            ->values();
        $upcoming7DaysCount = $next7Agenda->count();
        $upcomingAgenda = $next7Agenda->take(8)->values();

        $agendaScopeLabel = '7 hari ke depan';
        if ($upcomingAgenda->isEmpty()) {
            $upcomingAgenda = $futureAgendaAll->take(6)->values();
            if ($upcomingAgenda->isNotEmpty()) {
                $agendaScopeLabel = 'Jadwal terdekat';
            }
        }

        // F–J. Precompute Seluruh 5 Preset Analitik di Memori (0 Kueri Tambahan → Instant Client-Side Switch Tanpa Reload)
        $formTypeMeta = [
            'anak' => ['label' => 'Anak', 'color' => '#14B8A6'],
            'dewasa' => ['label' => 'Dewasa', 'color' => '#2563EB'],
            'pra_nikah' => ['label' => 'Pra-Nikah', 'color' => '#EC4899'],
            'pernikahan' => ['label' => 'Pernikahan', 'color' => '#6366F1'],
            'biography_en' => ['label' => 'Biography', 'color' => '#F59E0B'],
            'non_industri' => ['label' => 'Non-Industri', 'color' => '#06B6D4'],
            'industri' => ['label' => 'Industri', 'color' => '#64748B'],
        ];

        $buildAnalyticsForPeriod = function (string $pKey) use ($allForms, $allBookings, $allPsikotesCandidates, $bookingRefDate, $formTypeMeta, $counselorsById): array {
            $pStart = null;
            $pEnd = null;
            $pLabel = 'Bulan Ini';

            if ($pKey === '7_hari') {
                $pStart = now()->subDays(6)->startOfDay();
                $pEnd = now()->endOfDay();
                $pLabel = '7 Hari Terakhir';
            } elseif ($pKey === 'bulan_ini') {
                $pStart = now()->startOfMonth()->startOfDay();
                $pEnd = now()->endOfMonth()->endOfDay();
                $pLabel = 'Bulan Ini';
            } elseif ($pKey === '3_bulan') {
                $pStart = now()->startOfMonth()->subMonths(2)->startOfDay();
                $pEnd = now()->endOfMonth()->endOfDay();
                $pLabel = '3 Bulan Terakhir';
            } elseif ($pKey === '6_bulan') {
                $pStart = now()->startOfMonth()->subMonths(5)->startOfDay();
                $pEnd = now()->endOfMonth()->endOfDay();
                $pLabel = '6 Bulan Terakhir';
            } elseif ($pKey === 'semua') {
                $pStart = null;
                $pEnd = null;
                $pLabel = 'Semua Waktu';
            }

            $pRangeText = ($pStart && $pEnd)
                ? $pStart->locale('id')->isoFormat('D MMMM Y') . ' – ' . $pEnd->locale('id')->isoFormat('D MMMM Y')
                : 'Seluruh riwayat data';

            $inP = function ($dt) use ($pStart, $pEnd): bool {
                if (!$pStart || !$pEnd) {
                    return true;
                }
                if (!$dt) {
                    return false;
                }
                $c = $dt instanceof Carbon ? $dt : Carbon::parse($dt);

                return $c->between($pStart, $pEnd);
            };

            $cForms = $allForms->filter(fn ($f) => $inP($f->created_at))->values();
            $cBookings = $allBookings->filter(fn ($b) => $inP($bookingRefDate($b)))->values();
            $cBookingIds = $cBookings->pluck('id')->all();
            $cPsikotesCandidates = $allPsikotesCandidates
                ->filter(fn ($c) => in_array($c->booking_id, $cBookingIds, true))
                ->values();

            // Grafik 1 — Tren Aktivitas (Per Hari ≤ 45 hari, Per Bulan > 45 hari)
            $useMonthlyTrend = !$pStart || !$pEnd || ($pStart->diffInDays($pEnd) + 1) > 45;
            $trendBuckets = [];

            if ($useMonthlyTrend) {
                if ($pStart && $pEnd) {
                    $mCursor = $pStart->copy()->startOfMonth();
                    $mLimit = $pEnd->copy()->startOfMonth();
                } else {
                    $earliestForm = $cForms->filter(fn ($f) => !is_null($f->created_at))->min('created_at');
                    $earliestBooking = $cBookings
                        ->map(fn ($b) => $bookingRefDate($b))
                        ->filter()
                        ->min();
                    $candidatesMin = collect([$earliestForm, $earliestBooking])
                        ->filter()
                        ->map(fn ($d) => $d instanceof Carbon ? $d : Carbon::parse($d))
                        ->min();
                    $defaultSixMonthsAgo = now()->startOfMonth()->subMonths(5);
                    $mCursor = $candidatesMin
                        ? ($candidatesMin->copy()->startOfMonth()->lt($defaultSixMonthsAgo) ? $candidatesMin->copy()->startOfMonth() : $defaultSixMonthsAgo)
                        : $defaultSixMonthsAgo;
                    $mLimit = now()->startOfMonth();
                    $latestBooking = $cBookings->map(fn ($b) => $bookingRefDate($b))->filter()->max();
                    if ($latestBooking) {
                        $latestBookingMonth = Carbon::parse($latestBooking)->startOfMonth();
                        if ($latestBookingMonth->gt($mLimit)) {
                            $mLimit = $latestBookingMonth;
                        }
                    }
                }

                while ($mCursor->lte($mLimit)) {
                    $key = $mCursor->format('Y-m');
                    $trendBuckets[$key] = [
                        'label' => $mCursor->locale('id')->isoFormat('MMM YY'),
                        'forms' => 0,
                        'konseling' => 0,
                        'psikotes' => 0,
                    ];
                    $mCursor->addMonth();
                }
            } else {
                $dCursor = $pStart->copy()->startOfDay();
                $dLimit = $pEnd->copy()->startOfDay();
                if ($pKey === 'bulan_ini') {
                    $latestBookingInMonth = $cBookings
                        ->map(fn ($b) => $bookingRefDate($b))
                        ->filter()
                        ->map(fn ($d) => ($d instanceof Carbon ? $d : Carbon::parse($d))->startOfDay())
                        ->max();
                    $capDay = now()->startOfDay();
                    if ($latestBookingInMonth && $latestBookingInMonth->gt($capDay)) {
                        $capDay = $latestBookingInMonth;
                    }
                    if ($capDay->lt($dLimit) && $capDay->gte($dCursor)) {
                        $dLimit = $capDay;
                    }
                }

                while ($dCursor->lte($dLimit)) {
                    $key = $dCursor->format('Y-m-d');
                    $trendBuckets[$key] = [
                        'label' => $dCursor->locale('id')->isoFormat('D MMM'),
                        'forms' => 0,
                        'konseling' => 0,
                        'psikotes' => 0,
                    ];
                    $dCursor->addDay();
                }
            }

            foreach ($cForms as $f) {
                if (!$f->created_at) {
                    continue;
                }
                $key = $useMonthlyTrend ? $f->created_at->format('Y-m') : $f->created_at->format('Y-m-d');
                if (isset($trendBuckets[$key])) {
                    $trendBuckets[$key]['forms']++;
                }
            }

            foreach ($cBookings as $b) {
                $refDate = $bookingRefDate($b);
                if (!$refDate || !in_array($b->kategori, ['konseling', 'psikotes'], true)) {
                    continue;
                }
                $cDate = $refDate instanceof Carbon ? $refDate : Carbon::parse($refDate);
                $key = $useMonthlyTrend ? $cDate->format('Y-m') : $cDate->format('Y-m-d');
                if (isset($trendBuckets[$key])) {
                    $trendBuckets[$key][$b->kategori]++;
                }
            }

            $pActivityTrend = [
                'granularity' => $useMonthlyTrend ? 'monthly' : 'daily',
                'granularity_label' => $useMonthlyTrend ? 'Per Bulan' : 'Per Hari',
                'labels' => array_values(array_column($trendBuckets, 'label')),
                'forms' => array_values(array_column($trendBuckets, 'forms')),
                'konseling' => array_values(array_column($trendBuckets, 'konseling')),
                'psikotes' => array_values(array_column($trendBuckets, 'psikotes')),
            ];

            // Grafik 2 — Komposisi 7 Jenis Formulir
            $formTypeCounts = $cForms->groupBy('form_type')->map->count();
            $pFormDistribution = [
                'total' => $cForms->count(),
                'items' => [],
            ];
            foreach ($formTypeMeta as $ftKey => $meta) {
                $cnt = (int) ($formTypeCounts[$ftKey] ?? 0);
                $pFormDistribution['items'][] = [
                    'key' => $ftKey,
                    'label' => $meta['label'],
                    'count' => $cnt,
                    'pct' => $cForms->count() > 0 ? round(($cnt / $cForms->count()) * 100) : 0,
                    'color' => $meta['color'],
                ];
            }

            // Breakdown Kategori Layanan & Skema Penagihan (v / I / R)
            $pServiceBreakdown = [
                'labels' => ['Konseling', 'Psikotes', 'Pending Bio'],
                'reguler_v' => [0, 0, 0],
                'internal_i' => [0, 0, 0],
                'rekap_r' => [0, 0, 0],
            ];
            foreach ($cBookings as $b) {
                $catIdx = match ($b->kategori) {
                    'konseling' => 0,
                    'psikotes' => 1,
                    default => 2,
                };
                $scheme = $b->billing_scheme ?: 'v';
                if ($scheme === 'I') {
                    $pServiceBreakdown['internal_i'][$catIdx]++;
                } elseif ($scheme === 'R') {
                    $pServiceBreakdown['rekap_r'][$catIdx]++;
                } else {
                    $pServiceBreakdown['reguler_v'][$catIdx]++;
                }
            }

            $totalKonseling = $pServiceBreakdown['reguler_v'][0] + $pServiceBreakdown['internal_i'][0] + $pServiceBreakdown['rekap_r'][0];
            $totalPsikotes = $pServiceBreakdown['reguler_v'][1] + $pServiceBreakdown['internal_i'][1] + $pServiceBreakdown['rekap_r'][1];
            $totalPendingBio = $pServiceBreakdown['reguler_v'][2] + $pServiceBreakdown['internal_i'][2] + $pServiceBreakdown['rekap_r'][2];

            $onlinePref = $cForms->filter(fn ($f) => stripos((string) $f->service_preference, 'online') !== false)->count();
            $offlinePref = $cForms->filter(fn ($f) => stripos((string) $f->service_preference, 'offline') !== false)->count();
            $modePrefTotal = $onlinePref + $offlinePref;
            $pModePrefItems = [
                [
                    'label' => 'Online (Zoom)',
                    'count' => $onlinePref,
                    'pct' => $modePrefTotal > 0 ? round(($onlinePref / $modePrefTotal) * 100) : 0,
                    'color' => '#0EA5E9',
                ],
                [
                    'label' => 'Offline (UC PSC)',
                    'count' => $offlinePref,
                    'pct' => $modePrefTotal > 0 ? round(($offlinePref / $modePrefTotal) * 100) : 0,
                    'color' => '#10B981',
                ],
            ];

            $serviceCatTotal = $totalKonseling + $totalPsikotes + $totalPendingBio;
            $pServiceCatItems = [
                [
                    'label' => 'Konseling',
                    'count' => $totalKonseling,
                    'pct' => $serviceCatTotal > 0 ? round(($totalKonseling / $serviceCatTotal) * 100) : 0,
                    'color' => '#0F766E',
                ],
                [
                    'label' => 'Psikotes',
                    'count' => $totalPsikotes,
                    'pct' => $serviceCatTotal > 0 ? round(($totalPsikotes / $serviceCatTotal) * 100) : 0,
                    'color' => '#3A82B8',
                ],
                [
                    'label' => 'Pending Biography',
                    'count' => $totalPendingBio,
                    'pct' => $serviceCatTotal > 0 ? round(($totalPendingBio / $serviceCatTotal) * 100) : 0,
                    'color' => '#D4942A',
                ],
            ];

            // Grafik 3 — Sumber Informasi Pendaftar
            $sourceCounts = [];
            foreach ($cForms as $f) {
                $raw = trim((string) ($f->answer_sumber_info ?? ($f->answers['sumber_info'] ?? $f->answers['info_source'] ?? '')));
                if ($raw === '') {
                    continue;
                }
                foreach (explode(',', $raw) as $part) {
                    $clean = trim($part);
                    if ($clean === '') {
                        continue;
                    }
                    if (stripos($clean, 'Yang lain:') === 0 || stripos($clean, 'Other:') === 0) {
                        $clean = 'Referensi / Alumni';
                    } elseif (stripos($clean, 'Instagram') !== false || stripos($clean, 'Media Sosial') !== false) {
                        $clean = 'Media Sosial';
                    } elseif (stripos($clean, 'Website') !== false) {
                        $clean = 'Website';
                    } elseif (stripos($clean, 'Kerabat') !== false || stripos($clean, 'Teman') !== false || stripos($clean, 'Friend') !== false) {
                        $clean = 'Referensi Kerabat';
                    }
                    $sourceCounts[$clean] = ($sourceCounts[$clean] ?? 0) + 1;
                }
            }
            arsort($sourceCounts);
            $sourceTop = array_slice($sourceCounts, 0, 5, true);
            $pSourceChannels = [
                'labels' => array_keys($sourceTop),
                'counts' => array_values($sourceTop),
            ];

            // Grafik 3B — Beban Tim Psikolog (Stacked Horizontal Bar: Konseling + Psikotes)
            $psychologistCounts = [];
            $candidatesByBooking = $cPsikotesCandidates->groupBy('booking_id');
            foreach ($cBookings as $b) {
                if ($b->kategori === 'konseling') {
                    if ($b->counselor_id) {
                        $pid = (int) $b->counselor_id;
                        if (!isset($psychologistCounts[$pid])) {
                            $psychologistCounts[$pid] = ['konseling' => 0, 'psikotes' => 0];
                        }
                        $psychologistCounts[$pid]['konseling']++;
                    }
                } elseif ($b->kategori === 'psikotes') {
                    $bCands = $candidatesByBooking->get($b->id, collect())->filter(fn ($c) => !empty($c->assigned_psikolog_id));
                    if ($bCands->isNotEmpty()) {
                        foreach ($bCands as $cand) {
                            $pid = (int) $cand->assigned_psikolog_id;
                            if (!isset($psychologistCounts[$pid])) {
                                $psychologistCounts[$pid] = ['konseling' => 0, 'psikotes' => 0];
                            }
                            $psychologistCounts[$pid]['psikotes']++;
                        }
                    } elseif ($b->counselor_id) {
                        $pid = (int) $b->counselor_id;
                        if (!isset($psychologistCounts[$pid])) {
                            $psychologistCounts[$pid] = ['konseling' => 0, 'psikotes' => 0];
                        }
                        $psychologistCounts[$pid]['psikotes']++;
                    }
                }
            }
            uasort($psychologistCounts, fn ($a, $b) => ($b['konseling'] + $b['psikotes']) <=> ($a['konseling'] + $a['psikotes']));
            $psychologistHandledTotal = 0;
            foreach ($psychologistCounts as $pc) {
                $psychologistHandledTotal += ($pc['konseling'] + $pc['psikotes']);
            }
            $psychologistTop = array_slice($psychologistCounts, 0, 5, true);
            $pPsychologistWorkload = [
                'labels' => [],
                'konseling' => [],
                'psikotes' => [],
                'total_handled' => $psychologistHandledTotal,
                'psychologist_count' => count($psychologistCounts),
            ];
            foreach ($psychologistTop as $pid => $counts) {
                $rawName = trim((string) ($counselorsById->get($pid)?->name ?? 'Psikolog #' . $pid));
                $shortName = mb_strlen($rawName) > 22 ? mb_substr($rawName, 0, 20) . '…' : $rawName;
                $pPsychologistWorkload['labels'][] = $shortName;
                $pPsychologistWorkload['konseling'][] = $counts['konseling'];
                $pPsychologistWorkload['psikotes'][] = $counts['psikotes'];
            }

            // Grafik 3C — Klien Perusahaan Teraktif (Top 5 Perusahaan / Instansi)
            $companyCounts = [];
            foreach ($cBookings as $b) {
                $compName = trim((string) ($b->company?->name ?? $b->client?->getRawOriginal('company_name') ?? ''));
                if ($compName === '' || strtolower($compName) === 'individu' || $compName === '-') {
                    continue;
                }
                $companyCounts[$compName] = ($companyCounts[$compName] ?? 0) + 1;
            }
            foreach ($cForms as $f) {
                if (!is_null($f->booking_id)) {
                    continue;
                }
                $compName = trim((string) ($f->company_name ?: ($f->client?->getRawOriginal('company_name') ?? '')));
                if ($compName === '' || strtolower($compName) === 'individu' || $compName === '-') {
                    continue;
                }
                $companyCounts[$compName] = ($companyCounts[$compName] ?? 0) + 1;
            }
            arsort($companyCounts);
            $topCompaniesTotal = array_sum($companyCounts);
            $companyTop = array_slice($companyCounts, 0, 5, true);
            $pTopCompanies = [
                'labels' => array_map(
                    fn ($name) => mb_strlen($name) > 22 ? mb_substr($name, 0, 20) . '…' : $name,
                    array_keys($companyTop)
                ),
                'counts' => array_values($companyTop),
                'total_services' => $topCompaniesTotal,
                'company_count' => count($companyCounts),
            ];

            // Funnel Tindak Lanjut (tetap disimpan untuk kompatibilitas view/controller)
            $pFollowupCounts = [
                'baru' => $cForms->where('followup_status', ClientForm::FOLLOWUP_BARU)->count(),
                'sudah_dibaca' => $cForms->where('followup_status', ClientForm::FOLLOWUP_SUDAH_DIBACA)->count(),
                'konfirmasi_jadwal' => $cForms->where('followup_status', ClientForm::FOLLOWUP_KONFIRMASI_JADWAL)->count(),
                'sudah_dibooking' => $cForms->where('followup_status', ClientForm::FOLLOWUP_SUDAH_DIBOOKING)->count(),
            ];

            // Pipeline Produksi Psikotes & Konseling
            $cActivePsikotes = $cPsikotesCandidates
                ->filter(fn ($c) => is_null($c->step_kirim_at) && is_null($c->kilat_sent_at));
            $pPsychotestPipeline = [
                'total_active' => $cActivePsikotes->count(),
                'tes_skoring' => $cActivePsikotes->filter(fn ($c) => !$c->step_psikotes_at || !$c->step_skoring_at)->count(),
                'hpp_editing' => $cActivePsikotes->filter(fn ($c) => $c->step_psikotes_at && $c->step_skoring_at && (!$c->step_draft_hpp_at || !$c->step_editing_at))->count(),
                'approval' => $cActivePsikotes->filter(fn ($c) => $c->step_draft_hpp_at && $c->step_editing_at && !$c->step_approval_at)->count(),
                'siap_kirim' => $cActivePsikotes->filter(fn ($c) => (bool) $c->step_approval_at && !$c->step_kirim_at)->count(),
            ];

            $cCounseling = $cBookings->where('kategori', 'konseling');
            $pCounselingPipeline = [
                'waiting' => $cCounseling->whereIn('status', ['data_masuk', 'waiting_list', 'menunggu_konfirmasi'])->count(),
                'terjadwal' => $cCounseling->whereIn('status', ['terjadwal_gocal', 'reminder_h1'])->count(),
                'overtime_lanjutan' => $cCounseling->whereIn('status', ['perlu_bayar_overtime', 'perlu_sesi_lanjutan'])->count(),
                'selesai' => $cCounseling->where('status', 'selesai')->count(),
                'total_active' => $cCounseling->where('status', '!=', 'selesai')->count(),
            ];

            return [
                'label' => $pLabel,
                'range_text' => $pRangeText,
                'summary' => [
                    'total_forms' => $cForms->count(),
                    'total_bookings' => $cBookings->count(),
                    'total_konseling' => $totalKonseling,
                    'total_psikotes' => $totalPsikotes,
                    'total_pending_bio' => $totalPendingBio,
                    'online_pref' => $onlinePref,
                    'offline_pref' => $offlinePref,
                    'mode_pref_total' => $modePrefTotal,
                    'funnel_total' => array_sum($pFollowupCounts),
                    'source_total_hits' => array_sum($pSourceChannels['counts']),
                    'pipeline_active_total' => $pCounselingPipeline['total_active'] + $pPsychotestPipeline['total_active'],
                    'psychologist_handled_total' => $psychologistHandledTotal,
                    'top_companies_total' => $topCompaniesTotal,
                ],
                'activity_trend' => $pActivityTrend,
                'form_distribution' => $pFormDistribution,
                'service_breakdown' => $pServiceBreakdown,
                'mode_pref_items' => $pModePrefItems,
                'service_cat_items' => $pServiceCatItems,
                'source_channels' => $pSourceChannels,
                'psychologist_workload' => $pPsychologistWorkload,
                'top_companies' => $pTopCompanies,
                'followup_counts' => $pFollowupCounts,
                'psychotest_pipeline' => $pPsychotestPipeline,
                'counseling_pipeline' => $pCounselingPipeline,
            ];
        };

        $analyticsByPeriod = [];
        foreach ($allowedPeriods as $pKey) {
            $analyticsByPeriod[$pKey] = $buildAnalyticsForPeriod($pKey);
        }

        $activeAnalytics = $analyticsByPeriod[$period];
        $periodLabel = $activeAnalytics['label'];
        $periodRangeText = $activeAnalytics['range_text'];
        $activityTrend = $activeAnalytics['activity_trend'];
        $formDistribution = $activeAnalytics['form_distribution'];
        $serviceBreakdown = $activeAnalytics['service_breakdown'];
        $sourceChannels = $activeAnalytics['source_channels'];
        $followupCounts = $activeAnalytics['followup_counts'];
        $psychotestPipeline = $activeAnalytics['psychotest_pipeline'];
        $counselingPipeline = $activeAnalytics['counseling_pipeline'];
        $analyticsSummary = $activeAnalytics['summary'];

        // K. 7 KPI Siklus Hidup Klien ↔ Sinkron 1-to-1 dengan Layanan Konseling, Layanan Psikotes, & 7 Tab Tabel Rincian
        $nowServerMs = (int) (now('Asia/Jakarta')->getTimestamp() * 1000);
        $overtimeToleranceMinutes = 30;

        $allCounselingBookings = $allBookings->where('kategori', 'konseling');
        $allPsychotestBookings = $allBookings->where('kategori', 'psikotes');
        $candidatesByBookingId = $allPsikotesCandidates->groupBy('booking_id');
        $assigneesByBookingId = $allPsikotesAssignees->groupBy('booking_id');

        $waitingScheduleKonselingList = collect();
        $bookedKonselingList = collect();
        $activeServiceKonselingList = collect();
        $completedKonselingList = collect();

        foreach ($allCounselingBookings as $b) {
            $b->dashboard_psychologist_label = $b->counselor?->name ?: '-';
            $statusKey = (string) ($b->status ?: 'data_masuk');

            $scheme = $b->billing_scheme ?: 'v';
            $isBasePaid = in_array($b->payment_workflow_status, ['lunas', 'lunas_overtime'], true);
            $isOtUnpaid = (bool) $b->is_overtime && $b->overtime_payment_status !== 'lunas';
            $isUnpaidDirect = !in_array($scheme, ['I', 'R'], true) && ($isOtUnpaid || !$isBasePaid);

            $startTs = null;
            $endTs = null;
            if ($b->tanggal_dijadwalkan && $b->session_start) {
                $dateStr = $b->tanggal_dijadwalkan->format('Y-m-d');
                $startTimeStr = substr((string) $b->session_start, 0, 5);
                $startCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$startTimeStr}", 'Asia/Jakarta');
                $startTs = (int) ($startCarbon->getTimestamp() * 1000);

                if ($b->session_end) {
                    $endTimeStr = substr((string) $b->session_end, 0, 5);
                    $endCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$endTimeStr}", 'Asia/Jakarta');
                    if ($endCarbon->lessThan($startCarbon)) {
                        $endCarbon->addDay();
                    }
                    $endTs = (int) ($endCarbon->getTimestamp() * 1000);
                }
            }

            $isRealizedOrCompleted = in_array($statusKey, ['selesai', 'perlu_bayar_overtime', 'perlu_sesi_lanjutan'], true);
            $hasSchedulePairing = !empty($b->tanggal_dijadwalkan) && !empty($b->session_start) && !empty($b->counselor_id);
            $isWaitingBooking = !$isRealizedOrCompleted && !$hasSchedulePairing;

            if ($isWaitingBooking) {
                $waitingScheduleKonselingList->push($b);
            } else {
                $started = $startTs !== null && $nowServerMs >= $startTs;
                $hasEndedByTime = $endTs !== null && $nowServerMs > $endTs;
                $isSessionFinished = $hasEndedByTime || $isRealizedOrCompleted;

                if ($isSessionFinished) {
                    if (!$isUnpaidDirect || !$user->isAdmin()) {
                        $completedKonselingList->push($b);
                    }
                } elseif ($started) {
                    $activeServiceKonselingList->push($b);
                } else {
                    $bookedKonselingList->push($b);
                }
            }
        }

        $waitingSchedulePsikotesList = collect();
        $bookedPsikotesList = collect();
        $activeServicePsikotesList = collect();
        $completedPsikotesList = collect();

        foreach ($allPsychotestBookings as $b) {
            $bCandidates = $candidatesByBookingId->get($b->id, collect());
            $bAssignees = $assigneesByBookingId->get($b->id, collect());

            // Label psikolog ringkas untuk tampilan tabel dashboard (tanpa kueri tambahan)
            $psyNames = collect();
            if ($b->counselor?->name) {
                $psyNames->push($b->counselor->name);
            }
            foreach ($bAssignees as $a) {
                if ($a->role_type === 'psikolog' && $a->counselor_id) {
                    $cName = $counselorsById->get($a->counselor_id)?->name;
                    if ($cName) {
                        $psyNames->push($cName);
                    }
                }
            }
            foreach ($bCandidates as $cand) {
                if ($cand->assignedPsikolog?->name) {
                    $psyNames->push($cand->assignedPsikolog->name);
                }
            }
            $uniquePsyNames = $psyNames->filter()->unique()->values();
            $b->dashboard_psychologist_label = $uniquePsyNames->isNotEmpty()
                ? ($uniquePsyNames->count() > 1
                    ? $uniquePsyNames->first() . ' (+' . ($uniquePsyNames->count() - 1) . ')'
                    : $uniquePsyNames->first())
                : '-';

            $statusKey = (string) ($b->status ?: 'data_masuk');
            $isDelivered = $statusKey === 'selesai'
                || ($bCandidates->isNotEmpty() && $bCandidates->every(fn ($c) => $c->isCompletedForDelivery()));

            $hasDate = !empty($b->tanggal_dijadwalkan);
            $hasPsikolog = !empty($b->counselor_id)
                || $bAssignees->contains(fn ($a) => $a->role_type === 'psikolog' && (!empty($a->counselor_id) || !empty($a->user_id)))
                || $bCandidates->contains(fn ($c) => !empty($c->assigned_psikolog_id));
            $hasStaff = !empty($b->staff_penguji_id)
                || !empty($b->staff_koreksi_id)
                || !empty($b->staff_pelapor_id)
                || $bAssignees->contains(fn ($a) => in_array($a->role_type, ['tester', 'skorer_manual', 'skorer_software', 'editor'], true) && !empty($a->user_id));
            $roleMatrix = $b->activeRoleMatrix();
            $requiresPsikolog = (bool) ($roleMatrix['psikolog'] ?? true);
            $hasFullPairing = $hasDate && $hasStaff && (!$requiresPsikolog || $hasPsikolog);

            $startTs = null;
            if ($b->tanggal_dijadwalkan) {
                $dateStr = $b->tanggal_dijadwalkan->format('Y-m-d');
                $startTimeStr = !empty($b->session_start) ? substr((string) $b->session_start, 0, 5) : '00:00';
                $startCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$startTimeStr}", 'Asia/Jakarta');
                $startTs = (int) ($startCarbon->getTimestamp() * 1000);
            }

            if ($isDelivered) {
                $completedPsikotesList->push($b);
            } elseif (!$hasFullPairing) {
                $waitingSchedulePsikotesList->push($b);
            } elseif ($startTs !== null && $nowServerMs >= $startTs) {
                $activeServicePsikotesList->push($b);
            } else {
                $bookedPsikotesList->push($b);
            }
        }

        $waitingSchedulePsikotes = $waitingSchedulePsikotesList->count();
        $waitingScheduleKonseling = $waitingScheduleKonselingList->count();
        $waitingScheduleBookings = $waitingScheduleKonselingList
            ->merge($waitingSchedulePsikotesList)
            ->sortByDesc(fn ($b) => $b->tanggal_dijadwalkan ?? $b->tanggal_booking_dibuat ?? $b->created_at)
            ->values();

        $bookedPsikotes = $bookedPsikotesList->count();
        $bookedKonseling = $bookedKonselingList->count();
        $bookedBookings = $bookedKonselingList
            ->merge($bookedPsikotesList)
            ->sortBy(fn ($b) => ($b->tanggal_dijadwalkan ? Carbon::parse($b->tanggal_dijadwalkan)->format('Y-m-d') : '9999-12-31') . ' ' . ($b->session_start ?: '99:99'))
            ->values();

        $activeServicePsikotes = $activeServicePsikotesList->count();
        $activeServiceKonseling = $activeServiceKonselingList->count();
        $activeServiceBookings = $activeServiceKonselingList
            ->merge($activeServicePsikotesList)
            ->sortBy(fn ($b) => ($b->tanggal_dijadwalkan ? Carbon::parse($b->tanggal_dijadwalkan)->format('Y-m-d') : '9999-12-31') . ' ' . ($b->session_start ?: '99:99'))
            ->values();

        $completedCurrentYm = now('Asia/Jakarta')->format('Y-m');
        $completedPrevYm = now('Asia/Jakarta')->subMonth()->format('Y-m');
        $completedCurrentMonthLabel = now('Asia/Jakarta')->locale('id')->isoFormat('MMM Y');

        $isInCompletedMonth = function ($b, string $targetYm): bool {
            $ref = $b->tanggal_dijadwalkan ?? $b->updated_at ?? $b->created_at;
            if (!$ref) {
                return false;
            }

            return Carbon::parse($ref)->timezone('Asia/Jakarta')->format('Y-m') === $targetYm;
        };

        $completedBookingsAll = $completedKonselingList
            ->merge($completedPsikotesList)
            ->sortByDesc(fn ($b) => $b->tanggal_dijadwalkan ?? $b->updated_at ?? $b->created_at)
            ->values();

        $completedKonselingMonthList = $completedKonselingList->filter(fn ($b) => $isInCompletedMonth($b, $completedCurrentYm))->values();
        $completedPsikotesMonthList = $completedPsikotesList->filter(fn ($b) => $isInCompletedMonth($b, $completedCurrentYm))->values();

        // Default tampilan Dashboard: Layanan Selesai menampilkan bulan kalender berjalan (tgl 1 s.d. akhir bulan)
        $completedBookings = $completedBookingsAll;
        $completedKonselingCount = $completedKonselingMonthList->count();
        $completedPsikotesCount = $completedPsikotesMonthList->count();

        // L. Rekap Klien & Billing (Seluruh Data Tercatat)
        // Kueri Terpadu #4 (khusus Psikolog): daftar klien ditugaskan (seluruh data tercatat)
        $myPeriodClients = collect();
        if ($user->isPsikolog()) {
            $allClientIds = $allBookings->pluck('client_id')
                ->merge($allForms->pluck('client_id'))
                ->filter()
                ->unique()
                ->values();
            $myPeriodClients = $allClientIds->map(function ($cid) use ($clientsById, $allBookings, $allForms) {
                $clientObj = $clientsById->get($cid);
                if (!$clientObj) {
                    return null;
                }
                $cBookings = $allBookings->where('client_id', $cid)->sortByDesc(fn ($b) => $b->tanggal_dijadwalkan ?? $b->created_at);
                $latestBooking = $cBookings->first();
                $cForms = $allForms->where('client_id', $cid);

                return [
                    'id' => $cid,
                    'name' => $clientObj->name,
                    'company_name' => $clientObj->getRawOriginal('company_name') ?: null,
                    'sessions_count' => $cBookings->count(),
                    'forms_count' => $cForms->count(),
                    'last_service' => $latestBooking ? ucfirst($latestBooking->kategori) : 'Formulir Masuk',
                    'last_date' => $latestBooking?->tanggal_dijadwalkan
                        ? Carbon::parse($latestBooking->tanggal_dijadwalkan)->format('d/m/Y')
                        : ($cForms->first()?->created_at?->format('d/m/Y') ?? '-'),
                    'url' => route('clients.show', $cid),
                ];
            })->filter()->values();
            $totalClientCount = $myPeriodClients->count();
        } else {
            $totalClientCount = $allForms->pluck('client_id')->merge($allBookings->pluck('client_id'))->filter()->unique()->count();
        }
        $totalCompanyCount = 0;
        $companyCoopCount = 0;

        $paidAmount = 0.0;
        $outstandingAmount = 0.0;
        $paidBookingsCount = 0;
        $unpaidBookingsCount = 0;
        $unpaidDirectCount = 0;
        $unpaidDirectBookings = collect();
        $scheduledBookingsCount = 0;
        $syncedGcalCount = 0;

        $billingSchemes = [
            'reguler_v' => ['count' => 0, 'paid' => 0.0, 'pending' => 0.0],
            'internal_i' => ['count' => 0, 'total' => 0.0],
            'rekap_r' => ['count' => 0, 'total' => 0.0],
            'tanpa_invoice' => ['count' => 0],
        ];

        foreach ($allBookings as $b) {
            if ($b->tanggal_dijadwalkan) {
                $scheduledBookingsCount++;
                if ($b->gcal_sync_status === 'synced') {
                    $syncedGcalCount++;
                }
            }

            $baseAmt = (float) ($b->final_price ?: $b->price ?: 0);
            $otAmt = (float) ($b->overtime_final_price ?: (((float) $b->overtime_price) * ((int) $b->overtime_units)));
            $isBasePaid = in_array($b->payment_workflow_status, ['lunas', 'lunas_overtime'], true);
            $isOtPaid = !$b->is_overtime || $b->overtime_payment_status === 'lunas';
            $scheme = $b->billing_scheme ?: 'v';

            if ($scheme === 'I') {
                $billingSchemes['internal_i']['count']++;
                $billingSchemes['internal_i']['total'] += $baseAmt + ($b->is_overtime ? $otAmt : 0);
            } elseif ($scheme === 'R') {
                $billingSchemes['rekap_r']['count']++;
                $billingSchemes['rekap_r']['total'] += $baseAmt + ($b->is_overtime ? $otAmt : 0);
            } else {
                if ($scheme === '-') {
                    $billingSchemes['tanpa_invoice']['count']++;
                } else {
                    $billingSchemes['reguler_v']['count']++;
                }
                $hasDirectPending = false;
                $pendingAmtForRow = 0.0;
                $pendingReasons = [];
                if ($baseAmt > 0) {
                    if ($isBasePaid) {
                        $billingSchemes['reguler_v']['paid'] += $baseAmt;
                    } else {
                        $billingSchemes['reguler_v']['pending'] += $baseAmt;
                        $pendingAmtForRow += $baseAmt;
                        $pendingReasons[] = 'Biaya Layanan';
                        $hasDirectPending = true;
                    }
                } elseif (
                    $b->kategori === 'konseling'
                    && $b->status !== 'selesai'
                    && !in_array($b->payment_workflow_status, ['lunas', 'lunas_overtime'], true)
                    && $b->tanggal_dijadwalkan
                    && Carbon::parse($b->tanggal_dijadwalkan)->lte($next2Date)
                ) {
                    $pendingReasons[] = 'Tagih H-1';
                    $hasDirectPending = true;
                }
                if ($b->is_overtime && $otAmt > 0) {
                    if ($isOtPaid) {
                        $billingSchemes['reguler_v']['paid'] += $otAmt;
                    } else {
                        $billingSchemes['reguler_v']['pending'] += $otAmt;
                        $pendingAmtForRow += $otAmt;
                        $pendingReasons[] = 'Overtime';
                        $hasDirectPending = true;
                    }
                } elseif ($b->is_overtime && !$isOtPaid) {
                    $pendingReasons[] = 'Overtime';
                    $hasDirectPending = true;
                }
                if ($hasDirectPending) {
                    $unpaidDirectCount++;
                    $b->unpaid_amount_calc = $pendingAmtForRow;
                    $b->unpaid_reason_label = implode(' + ', $pendingReasons);
                    $unpaidDirectBookings->push($b);
                }
            }

            if ($baseAmt > 0) {
                if ($isBasePaid) {
                    $paidAmount += $baseAmt;
                    $paidBookingsCount++;
                } else {
                    $outstandingAmount += $baseAmt;
                    $unpaidBookingsCount++;
                }
            }

            if ($b->is_overtime && $otAmt > 0) {
                if ($isOtPaid) {
                    $paidAmount += $otAmt;
                } else {
                    $outstandingAmount += $otAmt;
                }
            }
        }

        $unpaidDirectBookings = $unpaidDirectBookings
            ->sortBy('tanggal_dijadwalkan')
            ->values();

        $totalActiveCandidates = $allPsikotesCandidates->count();
        $slaOverdueCount = $slaCandidates->filter(fn ($c) => $c->isPsychologistReportOverdue())->count();
        $slaOnTimePct = $totalActiveCandidates > 0
            ? max(0, (int) round((($totalActiveCandidates - $slaOverdueCount) / $totalActiveCandidates) * 100))
            : 100;
        $gcalSyncedPct = $scheduledBookingsCount > 0
            ? (int) round(($syncedGcalCount / $scheduledBookingsCount) * 100)
            : 100;

        $executiveRecap = [
            'paid_amount' => $paidAmount,
            'outstanding_amount' => $outstandingAmount,
            'paid_count' => $paidBookingsCount,
            'unpaid_count' => $unpaidBookingsCount,
            'sla_on_time_pct' => $slaOnTimePct,
            'gcal_synced_pct' => $gcalSyncedPct,
            'scheduled_count' => $scheduledBookingsCount,
            'online_pref' => $analyticsSummary['online_pref'],
            'offline_pref' => $analyticsSummary['offline_pref'],
            'total_bookings' => $allBookings->count(),
            'completed_bookings' => $completedBookings->count(),
        ];

        $teamWorkloadTop = collect();
        $personalWorkload = [];
        if (!$isAdminOrStaff) {
            $myActiveCounseling = $allCounselingBookings->where('status', '!=', 'selesai')->count();
            $myDraftHppCount = $slaCandidates->count();
            $myKilatCount = $kilatCandidates->count();
            $maxPersonal = max(1, $myActiveCounseling, $myDraftHppCount, $myKilatCount);

            $personalWorkload = [
                [
                    'label' => 'Sesi Konseling Aktif',
                    'total' => $myActiveCounseling,
                    'unit' => 'sesi',
                    'percent' => (int) round(($myActiveCounseling / $maxPersonal) * 100),
                ],
                [
                    'label' => 'Draft HPP Menunggu',
                    'total' => $myDraftHppCount,
                    'unit' => 'laporan',
                    'percent' => (int) round(($myDraftHppCount / $maxPersonal) * 100),
                ],
                [
                    'label' => 'Kandidat Kilat Aktif',
                    'total' => $myKilatCount,
                    'unit' => 'kandidat',
                    'percent' => (int) round(($myKilatCount / $maxPersonal) * 100),
                ],
            ];
        }

        // Sapaan & Tanggal Lokal
        $hour = (int) now()->format('H');
        $greeting = match (true) {
            $hour < 11 => 'Selamat Pagi',
            $hour < 15 => 'Selamat Siang',
            $hour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
        $todayFormatted = now()->locale('id')->isoFormat('dddd, D MMMM Y');

        $kilatSlaUniqueCount = $kilatSlaCandidates->count();

        $stats = [
            'kilat_active' => $kilatCandidates->count(),
            'sla_active' => $slaCandidates->count(),
            'sla_overdue' => $slaOverdueCount,
            'kilat_sla_total' => $kilatSlaUniqueCount,
            'unbooked_forms' => $unbookedFormsCount + $pendingBiographyCount,
            'unbooked_konseling' => $unbookedKonselingCount,
            'unbooked_psikotes' => $unbookedPsikotesCount,
            'unbooked_industri' => $unbookedIndustriCount,
            'unbooked_non_industri' => $unbookedNonIndustriCount,
            'pending_biography' => $unbookedBioFormCount + $pendingBiographyCount,
            'waiting_schedule_total' => $waitingScheduleKonseling + $waitingSchedulePsikotes,
            'waiting_schedule_konseling' => $waitingScheduleKonseling,
            'waiting_schedule_psikotes' => $waitingSchedulePsikotes,
            'booked_total' => $bookedKonseling + $bookedPsikotes,
            'booked_konseling' => $bookedKonseling,
            'booked_psikotes' => $bookedPsikotes,
            'active_service_total' => $activeServiceKonseling + $activeServicePsikotes,
            'active_service_konseling' => $activeServiceKonseling,
            'active_service_psikotes' => $activeServicePsikotes,
            'unpaid_direct_count' => $unpaidDirectCount,
            'unpaid_direct_amount' => $billingSchemes['reguler_v']['pending'],
            'recap_ir_count' => $billingSchemes['internal_i']['count'] + $billingSchemes['rekap_r']['count'],
            'completed_total' => $completedKonselingCount + $completedPsikotesCount,
            'completed_konseling' => $completedKonselingCount,
            'completed_psikotes' => $completedPsikotesCount,
            'completed_month_total' => $completedKonselingCount + $completedPsikotesCount,
            'completed_month_konseling' => $completedKonselingCount,
            'completed_month_psikotes' => $completedPsikotesCount,
            'incoming_baru' => $incomingBaruCount,
            'gcal_pending' => $gcalPendingBookings->count(),
            'today_agenda' => $todayAgendaCount,
            'upcoming_7d' => $upcoming7DaysCount,
            'counseling_reminders' => $counselingReminders->count(),
            'total_clients' => $totalClientCount,
            'total_forms' => $allForms->count(),
            'total_companies' => $totalCompanyCount,
            'coop_companies' => $companyCoopCount,
        ];

        $operationalActionCount = ($isAdminOrStaff ? $stats['unbooked_forms'] : 0)
            + $stats['kilat_active']
            + $stats['sla_overdue']
            + $stats['gcal_pending']
            + ($user->isAdmin() ? $stats['counseling_reminders'] : 0);

        // 5. Kueri #7 (1x saja): Log 5 Formulir Terbaru (Dalam Periode) + Jumlah Unread Akun (Global agar Lonceng Real-Time Akurat)
        $recentFormNotifications = collect();
        $unreadNotificationCount = 0;
        if ($isAdminOrStaff) {
            $unreadNotificationCount = FormNotificationController::countUnreadForUser($user);

            $latestForms = $allForms->take(5);
            $latestFormIds = $latestForms->pluck('id')->all();

            $userNotifs = !empty($latestFormIds)
                ? FormNotification::where('user_id', $user->id)
                    ->whereIn('client_form_id', $latestFormIds)
                    ->get(['id', 'client_form_id', 'read_at', 'email_status'])
                : collect();

            $notifByFormId = $userNotifs->keyBy('client_form_id');

            $recentFormNotifications = $latestForms->map(function (ClientForm $form) use ($notifByFormId) {
                $notif = $notifByFormId->get($form->id);

                return [
                    'id' => $notif?->id,
                    'form_id' => $form->id,
                    'client_name' => $form->client_name ?: ($form->client?->name ?? '-'),
                    'form_type' => $form->form_type ?? '',
                    'category_group' => in_array($form->form_type, ['industri', 'non_industri'], true)
                        ? 'psikotes'
                        : ($form->form_type === 'biography_en' ? 'pending' : 'konseling'),
                    'form_type_label' => $form->form_type_label,
                    'ticket_number' => $form->ticket_number,
                    'followup_status' => $form->followup_status ?? ClientForm::FOLLOWUP_BARU,
                    'followup_status_label' => $form->followup_status_label,
                    'email_status_label' => $notif?->email_status_label ?? 'Riwayat Formulir',
                    'is_read' => $notif ? $notif->isRead() : ($form->followup_status !== ClientForm::FOLLOWUP_BARU),
                    'time_formatted' => $form->created_at ? $form->created_at->format('d/m/Y H:i') : '-',
                    'time_human' => $form->created_at ? $form->created_at->locale('id')->diffForHumans() : '-',
                    'url' => route('incoming-forms.index', ['search' => $form->ticket_number, 'open' => $form->id]),
                ];
            });
        }

        // 5b. Antrean Tugas Psikotes Khusus Staff (Tester / Skorer Manual / Skorer Software / Editor)
        $myStaffPsychotestTasks = collect();
        if ($user->isStaff()) {
            $roleNameMap = [
                'tester' => 'Tester',
                'skorer_manual' => 'Skorer Manual',
                'skorer_software' => 'Skorer Software',
                'editor' => 'Editor',
            ];
            foreach ($allPsychotestBookings as $b) {
                $statusKey = (string) ($b->status ?: 'baru');
                if (in_array($statusKey, ['selesai', 'batal'], true)) {
                    continue;
                }
                $bCandidates = $candidatesByBookingId->get($b->id, collect());
                $bAssignees = $assigneesByBookingId->get($b->id, collect());
                $allDelivered = $bCandidates->isNotEmpty() && $bCandidates->every(fn ($c) => $c->isCompletedForDelivery());
                if ($allDelivered) {
                    continue;
                }

                $myRoles = $bAssignees
                    ->where('user_id', $user->id)
                    ->whereIn('role_type', ['tester', 'skorer_manual', 'skorer_software'])
                    ->pluck('role_type')
                    ->map(fn ($r) => $roleNameMap[$r] ?? ucfirst((string) $r))
                    ->unique()
                    ->values();

                $myEditorCount = $bCandidates->where('assigned_editor_id', $user->id)->count();
                if ($myEditorCount > 0) {
                    $myRoles->push('Editor (' . $myEditorCount . ')');
                }

                if ($myRoles->isEmpty()) {
                    continue;
                }

                $totalC = $bCandidates->count();
                $doneC = $bCandidates->filter(fn ($c) => $c->isCompletedForDelivery())->count();

                $myStaffPsychotestTasks->push([
                    'booking_id' => $b->id,
                    'url' => route('psychotest-bookings.show', $b),
                    'date_text' => $b->tanggal_dijadwalkan ? $b->tanggal_dijadwalkan->format('d/m/Y') : '-',
                    'date_sort' => $b->tanggal_dijadwalkan ? $b->tanggal_dijadwalkan->format('Y-m-d') : '9999-12-31',
                    'target' => $b->company?->name ?? $b->client?->name ?? ('Booking #' . $b->id),
                    'roles_label' => $myRoles->implode(', '),
                    'progress' => $totalC > 0 ? "{$doneC}/{$totalC} selesai" : 'Proses',
                    'has_kilat' => $bCandidates->contains(fn ($c) => (bool) $c->is_kilat && is_null($c->kilat_sent_at) && is_null($c->step_kirim_at)),
                ]);
            }
            $myStaffPsychotestTasks = $myStaffPsychotestTasks
                ->sortBy([['has_kilat', 'desc'], ['date_sort', 'asc']])
                ->values();
        }
        $stats['my_staff_tasks_count'] = $myStaffPsychotestTasks->count();
        $stats['my_staff_tasks_kilat'] = $myStaffPsychotestTasks->where('has_kilat', true)->count();

        // 6. Log Aktivitas Terpadu — Versi Ringkas 1-to-1 dari Halaman Log Aktivitas Users (15 entri terbaru)
        $recentActivityLogs = collect();
        if ($isAdminOrStaff) {
            $activityQuery = UserActivityLog::with('user:id,name,role')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(15);
            if ($user->isStaff()) {
                $activityQuery->whereNotIn('category', ['keuangan', 'keamanan']);
            }
            $systemActivityItems = $activityQuery->get()->map(function (UserActivityLog $entry) use ($user) {
                $actionLower = strtolower((string) $entry->action);
                $tone = match (true) {
                    str_contains($actionLower, 'delete') || str_contains($actionLower, 'destroy') || str_contains($actionLower, 'hapus') => 'delete',
                    str_contains($actionLower, 'create') || str_contains($actionLower, 'store') || str_contains($actionLower, 'tambah') => 'create',
                    default => 'update',
                };
                $actorName = trim((string) ($entry->actor_name ?: ($entry->user?->name ?? '')));
                $desc = trim((string) ($entry->description ?: ($entry->meta ?: 'Aktivitas sistem')));
                if (!$user->isAdmin()) {
                    $desc = trim((string) preg_replace('/\s*\((?:Tarif(?:\s+dasar)?|Nominal|Harga|Biaya)[^)]*\)/i', '', $desc));
                    $desc = trim((string) preg_replace('/\s*\(Rp\s*[0-9.,]+\)/i', '', $desc));
                }
                $createdAt = $entry->created_at ? Carbon::parse($entry->created_at)->timezone(config('app.timezone', 'Asia/Jakarta')) : null;

                return [
                    'tone' => $tone,
                    'title' => $entry->title ?: 'Aktivitas Sistem',
                    'subtitle' => $actorName !== '' ? ($actorName . ' · ' . $desc) : $desc,
                    'time_formatted' => $createdAt ? $createdAt->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                    'url' => $user->isAdmin()
                        ? route('activity-logs.index', ['highlight' => 'act-' . $entry->id])
                        : route('profile.edit', ['tab' => 'log-aktivitas']),
                    'ts' => $createdAt ? $createdAt->timestamp : 0,
                ];
            });

            $formActivityItems = $allForms->take(10)->map(function (ClientForm $form) use ($user) {
                $clientName = $form->client_name ?: ($form->client?->name ?? '-');
                $createdAt = $form->created_at ? $form->created_at->copy()->timezone(config('app.timezone', 'Asia/Jakarta')) : null;

                return [
                    'tone' => 'form',
                    'title' => 'Formulir Masuk · ' . $clientName,
                    'subtitle' => $form->form_type_label . ' · ' . $form->followup_status_label,
                    'time_formatted' => $createdAt ? $createdAt->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                    'url' => $user->isAdmin()
                        ? route('activity-logs.index', ['highlight' => 'form-' . $form->id])
                        : route('incoming-forms.index', ['search' => $form->ticket_number, 'open' => $form->id]),
                    'ts' => $createdAt ? $createdAt->timestamp : 0,
                ];
            });

            $recentActivityLogs = $systemActivityItems
                ->concat($formActivityItems)
                ->sortByDesc('ts')
                ->take(15)
                ->values();
        }

        // Tab Default Pusat Rincian Status & Tindak Lanjut
        if ($user->isPsikolog()) {
            if ($bookedBookings->isNotEmpty()) {
                $defaultQueueTab = 'terbooking';
            } elseif ($activeServiceBookings->isNotEmpty()) {
                $defaultQueueTab = 'sedang_berjalan';
            } elseif ($myPeriodClients->isNotEmpty()) {
                $defaultQueueTab = 'klien_saya';
            } else {
                $defaultQueueTab = 'selesai';
            }
        } elseif ($user->isStaff() && $myStaffPsychotestTasks->isNotEmpty() && $unbookedForms->isEmpty() && $pendingBiographyBookings->isEmpty()) {
            $defaultQueueTab = 'tugas_saya';
        } elseif ($isAdminOrStaff && ($unbookedForms->isNotEmpty() || $pendingBiographyBookings->isNotEmpty())) {
            $defaultQueueTab = 'antrean';
        } elseif ($waitingScheduleBookings->isNotEmpty()) {
            $defaultQueueTab = 'menunggu_jadwal';
        } elseif ($bookedBookings->isNotEmpty()) {
            $defaultQueueTab = 'terbooking';
        } elseif ($activeServiceBookings->isNotEmpty()) {
            $defaultQueueTab = 'sedang_berjalan';
        } elseif ($kilatSlaCandidates->isNotEmpty()) {
            $defaultQueueTab = 'kilat_sla';
        } elseif ($user->isAdmin() && $unpaidDirectBookings->isNotEmpty()) {
            $defaultQueueTab = 'belum_bayar';
        } elseif ($user->isStaff() && $myStaffPsychotestTasks->isNotEmpty()) {
            $defaultQueueTab = 'tugas_saya';
        } elseif ($completedBookings->isNotEmpty()) {
            $defaultQueueTab = 'selesai';
        } else {
            $defaultQueueTab = 'antrean';
        }

        return view('dashboard.main-overview', compact(
            'period',
            'periodLabel',
            'periodRangeText',
            'analyticsSummary',
            'analyticsByPeriod',
            'stats',
            'operationalActionCount',
            'kilatCandidates',
            'slaCandidates',
            'kilatSlaCandidates',
            'unbookedForms',
            'pendingBiographyBookings',
            'myPeriodClients',
            'myStaffPsychotestTasks',
            'waitingScheduleBookings',
            'bookedBookings',
            'activeServiceBookings',
            'unpaidDirectBookings',
            'completedBookings',
            'completedCurrentYm',
            'completedPrevYm',
            'completedCurrentMonthLabel',
            'counselingReminders',
            'gcalPendingBookings',
            'upcomingAgenda',
            'todayAgendaCount',
            'upcoming7DaysCount',
            'agendaScopeLabel',
            'activityTrend',
            'formDistribution',
            'serviceBreakdown',
            'sourceChannels',
            'followupCounts',
            'psychotestPipeline',
            'counselingPipeline',
            'billingSchemes',
            'executiveRecap',
            'teamWorkloadTop',
            'personalWorkload',
            'recentFormNotifications',
            'recentActivityLogs',
            'unreadNotificationCount',
            'greeting',
            'todayFormatted',
            'defaultQueueTab'
        ));
    }
}
