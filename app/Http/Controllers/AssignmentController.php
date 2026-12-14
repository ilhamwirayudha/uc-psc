<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\Counselor;
use App\Models\User;
use App\Services\GoogleCalendarService;
use App\Services\PsychotestSlaService;
use App\Services\PsychotestWorkflowService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssignmentController extends Controller
{
    public function __construct(
        private readonly PsychotestSlaService $slaService,
        private readonly GoogleCalendarService $gcalService,
        private readonly PsychotestWorkflowService $workflowService
    ) {
    }

    /**
     * Pusat Rekap & Pengelolaan Beban Tugas (Workload & Task Tracker)
     * Tersinkron otomatis dari Layanan Psikotes dan Layanan Konseling.
     */
    public function index(Request $request)
    {
        $counselors = Counselor::where('status', 'active')
            ->with('user')
            ->orderBy('name')
            ->get();

        $staffUsers = User::where('role', 'staff')
            ->orderBy('name')
            ->get();

        $activeCounselingBookings = Booking::with(['client', 'counselor'])
            ->where('kategori', 'konseling')
            ->whereNotIn('status', ['selesai', 'batal'])
            ->orderBy('tanggal_dijadwalkan')
            ->get();

        $activeCandidates = BookingCandidate::with(['booking.company', 'booking.client', 'assignedPsikolog', 'assignedEditor'])
            ->where('attendance_status', '!=', 'absen')
            ->whereHas('booking', fn ($q) => $q->where('kategori', 'psikotes')->where('status', '!=', 'batal'))
            ->orderBy('psychologist_deadline_date')
            ->get();

        $activeBatchAssignees = BookingAssignee::with(['booking.company', 'booking.client', 'booking.candidates'])
            ->whereIn('role_type', ['tester', 'skorer_manual', 'skorer_software'])
            ->whereHas('booking', fn ($q) => $q->where('kategori', 'psikotes')->whereNotIn('status', ['selesai', 'batal']))
            ->latest()
            ->get();

        // Bangun ringkasan beban per Psikolog
        $psychologistWorkloads = $counselors->map(function (Counselor $counselor) use ($activeCounselingBookings, $activeCandidates) {
            $counselingList = $activeCounselingBookings->where('counselor_id', $counselor->id)->values();
            $candidateList = $activeCandidates->where('assigned_psikolog_id', $counselor->id)
                ->filter(fn ($c) => is_null($c->step_draft_hpp_at) && !($c->is_kilat && $c->kilat_sent_at))
                ->values();

            $kilatCount = $candidateList->where('is_kilat', true)->count();
            $overdueCount = $candidateList->filter(fn ($c) => $c->isPsychologistReportOverdue())->count();

            return [
                'counselor' => $counselor,
                'counseling_tasks' => $counselingList,
                'psychotest_candidates' => $candidateList,
                'active_counseling_count' => $counselingList->count(),
                'active_candidate_count' => $candidateList->count(),
                'kilat_count' => $kilatCount,
                'overdue_count' => $overdueCount,
                'total_active' => $counselingList->count() + $candidateList->count(),
            ];
        });

        // Bangun ringkasan beban per Staff
        $staffWorkloads = $staffUsers->map(function (User $staff) use ($activeBatchAssignees, $activeCandidates) {
            $batchTasks = $activeBatchAssignees->where('user_id', $staff->id)
                ->filter(fn ($a) => is_null($a->batch_completed_at))
                ->values();

            $editorTasks = $activeCandidates->where('assigned_editor_id', $staff->id)
                ->filter(fn ($c) => is_null($c->step_editing_at) && !($c->is_kilat && $c->kilat_sent_at))
                ->values();

            $kilatCount = $editorTasks->where('is_kilat', true)->count()
                + $batchTasks->filter(fn ($b) => $b->booking && $b->booking->candidates->where('is_kilat', true)->isNotEmpty())->count();

            return [
                'staff' => $staff,
                'batch_tasks' => $batchTasks,
                'editor_candidates' => $editorTasks,
                'batch_count' => $batchTasks->count(),
                'editor_count' => $editorTasks->count(),
                'kilat_count' => $kilatCount,
                'total_active' => $batchTasks->count() + $editorTasks->count(),
            ];
        });

        $activeTab = in_array($request->get('tab'), ['psikolog', 'staff', 'rekap_bulanan'], true)
            ? $request->get('tab')
            : 'psikolog';

        // Rekap Fee & Beban Bulanan per Kandidat (Long vs Short) — cut-off tgl 1 s.d. akhir bulan
        $recapMonth = (string) $request->get('month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $recapMonth)) {
            $recapMonth = now()->format('Y-m');
        }
        $monthStart = Carbon::createFromFormat('Y-m', $recapMonth)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $recapMonthLabel = $monthStart->locale('id')->translatedFormat('F Y');
        $currentMonthKey = now()->format('Y-m');
        $previousMonthKey = now()->copy()->subMonthNoOverflow()->format('Y-m');

        $monthlyPsychotestBookings = Booking::with(['candidates.serviceItem', 'assignees', 'company', 'client'])
            ->where('kategori', 'psikotes')
            ->where('status', '!=', 'batal')
            ->whereBetween('tanggal_dijadwalkan', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('tanggal_dijadwalkan')
            ->get();

        $monthlyCounselingBookings = Booking::with(['client'])
            ->where('kategori', 'konseling')
            ->where('status', '!=', 'batal')
            ->whereBetween('tanggal_dijadwalkan', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('tanggal_dijadwalkan')
            ->get();

        $emptyRoleCounts = fn () => ['long' => 0, 'short' => 0, 'total' => 0];

        $staffMonthlyMap = [];
        foreach ($staffUsers as $su) {
            $staffMonthlyMap[$su->id] = [
                'staff' => $su,
                'roles' => [
                    'tester' => $emptyRoleCounts(),
                    'skorer_manual' => $emptyRoleCounts(),
                    'skorer_software' => $emptyRoleCounts(),
                    'editor' => $emptyRoleCounts(),
                ],
                'grand' => $emptyRoleCounts(),
                'details' => [],
            ];
        }

        $psychMonthlyMap = [];
        foreach ($counselors as $co) {
            $psychMonthlyMap[$co->id] = [
                'counselor' => $co,
                'counseling_count' => $monthlyCounselingBookings->where('counselor_id', $co->id)->count(),
                'long' => 0,
                'short' => 0,
                'kilat' => 0,
                'psychotest_total' => 0,
                'grand_total' => $monthlyCounselingBookings->where('counselor_id', $co->id)->count(),
            ];
        }

        $roleLabels = [
            'tester' => 'Tester',
            'skorer_manual' => 'Skorer Manual',
            'skorer_software' => 'Skorer Software',
            'editor' => 'Editor',
        ];

        foreach ($monthlyPsychotestBookings as $booking) {
            $presentCandidates = $booking->candidates
                ->filter(fn (BookingCandidate $cand) => $cand->attendance_status !== 'absen')
                ->values();

            if ($presentCandidates->isEmpty()) {
                continue;
            }

            $bookingLabel = $booking->display_client_name !== '-' ? $booking->display_client_name : ('Booking #' . $booking->id);
            $dateLabel = $booking->tanggal_dijadwalkan ? $booking->tanggal_dijadwalkan->format('d/m/Y') : '-';
            $isOfflineBooking = strtolower((string) ($booking->session_type ?? 'online')) === 'tatap_muka';

            // Distribusi kandidat hadir per peran kolektif sesuai aturan baku poin #1 & #2 (Konfirmasi Kak Ayu 7 Des 2026)
            $roleFormatCounts = [
                'tester' => ['long' => 0, 'short' => 0, 'packages' => []],
                'skorer_manual' => ['long' => 0, 'short' => 0, 'packages' => []],
                'skorer_software' => ['long' => 0, 'short' => 0, 'packages' => []],
            ];

            foreach ($presentCandidates as $cand) {
                $cand->setRelation('booking', $booking);
                $fmt = $this->classifyCandidateFormat($cand, $booking);
                $pkgLabel = $this->describeCandidatePackageForLogbook($cand, $booking);
                $profile = $cand->workflowProfile();

                // Skorer Manual berlaku untuk seluruh paket psikotes
                $roleFormatCounts['skorer_manual'][$fmt]++;
                $roleFormatCounts['skorer_manual']['packages'][$pkgLabel] = ($roleFormatCounts['skorer_manual']['packages'][$pkgLabel] ?? 0) + 1;

                // Tester hanya untuk profil 'full' (Industri & Non-Industri Long / Offline)
                if ($profile === 'full') {
                    $roleFormatCounts['tester'][$fmt]++;
                    $roleFormatCounts['tester']['packages'][$pkgLabel] = ($roleFormatCounts['tester']['packages'][$pkgLabel] ?? 0) + 1;
                }

                // Skorer Software khusus metode Offline dan bukan Konseling Psikotes
                if ($isOfflineBooking && $profile !== 'skorer_only') {
                    $roleFormatCounts['skorer_software'][$fmt]++;
                    $roleFormatCounts['skorer_software']['packages'][$pkgLabel] = ($roleFormatCounts['skorer_software']['packages'][$pkgLabel] ?? 0) + 1;
                }

                // Editor per kandidat (tidak berlaku untuk Konseling Psikotes skorer_only)
                if ($cand->requiresEditor() && $cand->assigned_editor_id && isset($staffMonthlyMap[$cand->assigned_editor_id])) {
                    $uid = $cand->assigned_editor_id;
                    $staffMonthlyMap[$uid]['roles']['editor'][$fmt]++;
                    $staffMonthlyMap[$uid]['roles']['editor']['total']++;
                    $staffMonthlyMap[$uid]['grand'][$fmt]++;
                    $staffMonthlyMap[$uid]['grand']['total']++;
                    $isSameSubject = mb_strtolower(trim((string) $cand->candidate_name)) === mb_strtolower(trim((string) $bookingLabel));
                    $staffMonthlyMap[$uid]['details'][] = [
                        'booking_id' => $booking->id,
                        'date' => $dateLabel,
                        'role' => $roleLabels['editor'],
                        'subject' => $isSameSubject ? $cand->candidate_name : ($cand->candidate_name . ' — ' . $bookingLabel),
                        'package_label' => $pkgLabel,
                        'format_summary' => '1 ' . ucfirst($fmt),
                        'is_kilat' => (bool) $cand->is_kilat,
                    ];
                }

                // Psikolog per kandidat
                if ($cand->requiresPsychologist() && $cand->assigned_psikolog_id && isset($psychMonthlyMap[$cand->assigned_psikolog_id])) {
                    $pid = $cand->assigned_psikolog_id;
                    $psychMonthlyMap[$pid][$fmt]++;
                    $psychMonthlyMap[$pid]['psychotest_total']++;
                    $psychMonthlyMap[$pid]['grand_total']++;
                    if ($cand->is_kilat) {
                        $psychMonthlyMap[$pid]['kilat']++;
                    }
                }
            }

            // Peran kolektif batch (Tester, Skorer Manual, Skorer Software) dihitung per kandidat hadir
            foreach (['tester', 'skorer_manual', 'skorer_software'] as $batchRole) {
                $rc = $roleFormatCounts[$batchRole];
                $roleTotalCand = $rc['long'] + $rc['short'];
                if ($roleTotalCand <= 0) {
                    continue;
                }

                $assignedUserIds = $booking->assignees
                    ->where('role_type', $batchRole)
                    ->pluck('user_id')
                    ->filter()
                    ->unique();

                foreach ($assignedUserIds as $uid) {
                    if (!isset($staffMonthlyMap[$uid])) {
                        continue;
                    }
                    foreach (['long', 'short'] as $fmt) {
                        $cnt = $rc[$fmt];
                        if ($cnt > 0) {
                            $staffMonthlyMap[$uid]['roles'][$batchRole][$fmt] += $cnt;
                            $staffMonthlyMap[$uid]['roles'][$batchRole]['total'] += $cnt;
                            $staffMonthlyMap[$uid]['grand'][$fmt] += $cnt;
                            $staffMonthlyMap[$uid]['grand']['total'] += $cnt;
                        }
                    }

                    $parts = [];
                    if ($rc['long'] > 0) $parts[] = $rc['long'] . ' Long';
                    if ($rc['short'] > 0) $parts[] = $rc['short'] . ' Short';

                    $pkgParts = [];
                    foreach ($rc['packages'] as $pName => $pQty) {
                        $pkgParts[] = "{$pName} ({$pQty})";
                    }

                    $staffMonthlyMap[$uid]['details'][] = [
                        'booking_id' => $booking->id,
                        'date' => $dateLabel,
                        'role' => $roleLabels[$batchRole],
                        'subject' => $bookingLabel . ' (' . $roleTotalCand . ' kandidat hadir)',
                        'package_label' => implode(', ', $pkgParts),
                        'format_summary' => implode(' · ', $parts),
                        'is_kilat' => $presentCandidates->contains('is_kilat', true),
                    ];
                }
            }
        }

        $staffMonthlyRecap = collect(array_values($staffMonthlyMap));
        $psychologistMonthlyRecap = collect(array_values($psychMonthlyMap));

        return view('assignments.staff-assignment-board', compact(
            'psychologistWorkloads',
            'staffWorkloads',
            'staffMonthlyRecap',
            'psychologistMonthlyRecap',
            'recapMonth',
            'recapMonthLabel',
            'currentMonthKey',
            'previousMonthKey',
            'counselors',
            'staffUsers',
            'activeTab'
        ));
    }

    /**
     * Klasifikasikan kelompok tarif fee kandidat ke 'long' atau 'short'
     * (Konfirmasi Kak Ayu Gelombang 4 #3: MNA & Konseling Psikotes mengikuti tarif Short,
     * sementara jenis paket tetap ditampilkan jelas di rincian logbook).
     */
    private function classifyCandidateFormat(BookingCandidate $candidate, ?Booking $booking = null): string
    {
        $item = $candidate->serviceItem;
        $tier = strtolower((string) ($item?->service_tier ?? $booking?->service_tier ?? ''));
        if ($tier === 'non_industri_khusus') {
            return 'short';
        }

        // Prioritaskan paket milik kandidat (serviceItem) agar booking multi-paket (Long + Short) tidak tertimpa header booking
        $itemHaystack = strtolower(trim(implode(' ', [
            (string) ($item?->service_package_key ?? ''),
            (string) ($item?->service_package_name ?? ''),
        ])));

        $haystack = $itemHaystack !== ''
            ? $itemHaystack
            : strtolower(trim(implode(' ', [
                (string) ($booking?->service_package_key ?? ''),
                (string) ($booking?->service_package_name ?? ''),
            ])));

        if (str_contains($haystack, 'short')) {
            return 'short';
        }
        if (str_contains($haystack, 'long')) {
            return 'long';
        }

        return 'short';
    }

    /**
     * Label jenis layanan/paket yang jelas untuk logbook Rekap Fee Bulanan.
     */
    private function describeCandidatePackageForLogbook(BookingCandidate $candidate, ?Booking $booking = null): string
    {
        $item = $candidate->serviceItem;
        $rawName = trim((string) ($item?->service_package_name ?? $booking?->service_package_name ?? ''));
        $tier = strtolower(trim((string) ($item?->service_tier ?? $booking?->service_tier ?? '')));
        $pkgKey = strtolower(trim((string) ($item?->service_package_key ?? $booking?->service_package_key ?? '')));

        if ($pkgKey === 'konseling_ssct_epps' || str_contains(strtolower($rawName), 'konseling psikotes')) {
            return 'Konseling Psikotes (SSCT - EPPS)';
        }

        if ($tier === 'non_industri_khusus') {
            $clean = trim((string) (preg_replace('/\s*\([^)]*Rp[^)]*\)/i', '', $rawName) ?: $rawName));
            if (preg_match_all('/\(\d+\)/', $clean) === 1) {
                $clean = trim((string) preg_replace('/\s*\(\d+\)\s*$/', '', $clean));
            }
            return 'MNA — ' . $clean;
        }

        if ($rawName !== '') {
            $clean = trim((string) (preg_replace('/\s*\([^)]*Rp[^)]*\)/i', '', $rawName) ?: $rawName));
            if (preg_match_all('/\(\d+\)/', $clean) === 1) {
                $clean = trim((string) preg_replace('/\s*\(\d+\)\s*$/', '', $clean));
            }
            return $clean;
        }

        return $tier !== '' ? ucwords(str_replace('_', ' ', $tier)) : 'Psikotes';
    }

    /**
     * Reassign tugas Psikolog atau Staff langsung dari Kelola Penugasan,
     * sinkron otomatis ke Booking, hak centang, SLA, dan Google Calendar.
     */
    public function reassignTask(Request $request)
    {
        $validated = $request->validate([
            'task_type' => 'required|in:counseling_counselor,candidate_psikolog,candidate_editor,batch_assignee',
            'target_id' => 'required|integer',
            'new_assignee_id' => 'required|integer',
        ]);

        $type = $validated['task_type'];
        $targetId = (int) $validated['target_id'];
        $newId = (int) $validated['new_assignee_id'];
        $affectedBooking = null;
        $extraPsychologistIds = [];

        if ($type === 'counseling_counselor') {
            $booking = Booking::findOrFail($targetId);
            $newCounselor = Counselor::findOrFail($newId);
            $booking->update(['counselor_id' => $newCounselor->id]);
            $affectedBooking = $booking;
        } elseif ($type === 'candidate_psikolog') {
            $candidate = BookingCandidate::with('booking')->findOrFail($targetId);
            $newCounselor = Counselor::findOrFail($newId);
            $booking = $candidate->booking;
            if ($candidate->assigned_psikolog_id) {
                $extraPsychologistIds[] = (int) $candidate->assigned_psikolog_id;
            }

            DB::transaction(function () use ($candidate, $booking, $newCounselor) {
                $oldPsychId = $candidate->assigned_psikolog_id;
                $candidate->update(['assigned_psikolog_id' => $newCounselor->id]);

                if ($booking) {
                    if ($oldPsychId && !$booking->candidates()->where('assigned_psikolog_id', $oldPsychId)->exists()) {
                        $booking->assignees()->where('role_type', 'psikolog')->where('counselor_id', $oldPsychId)->delete();
                    }
                    BookingAssignee::firstOrCreate([
                        'booking_id' => $booking->id,
                        'role_type' => 'psikolog',
                        'counselor_id' => $newCounselor->id,
                    ]);
                }
            });
            $affectedBooking = $booking;
        } elseif ($type === 'candidate_editor') {
            $candidate = BookingCandidate::with('booking')->findOrFail($targetId);
            $newStaff = User::where('role', 'staff')->findOrFail($newId);
            $booking = $candidate->booking;

            DB::transaction(function () use ($candidate, $booking, $newStaff) {
                $oldEditorId = $candidate->assigned_editor_id;
                $candidate->update(['assigned_editor_id' => $newStaff->id]);

                if ($booking) {
                    if ($oldEditorId && !$booking->candidates()->where('assigned_editor_id', $oldEditorId)->exists()) {
                        $booking->assignees()->where('role_type', 'editor')->where('user_id', $oldEditorId)->delete();
                    }
                    BookingAssignee::firstOrCreate([
                        'booking_id' => $booking->id,
                        'role_type' => 'editor',
                        'user_id' => $newStaff->id,
                    ]);
                }
            });
            $affectedBooking = $booking;
        } elseif ($type === 'batch_assignee') {
            $assignee = BookingAssignee::with('booking')->findOrFail($targetId);
            $newStaff = User::where('role', 'staff')->findOrFail($newId);
            $assignee->update([
                'user_id' => $newStaff->id,
                'batch_completed_at' => null,
                'completed_by_user_id' => null,
            ]);
            $affectedBooking = $assignee->booking;
            if ($affectedBooking && in_array($assignee->role_type, ['skorer_manual', 'skorer_software'], true)) {
                $this->workflowService->syncScorerCompletionState($affectedBooking, auth()->user());
            }
        }

        if ($affectedBooking) {
            if ($affectedBooking->kategori === 'psikotes') {
                $this->slaService->recalculateForBooking($affectedBooking, $extraPsychologistIds);
            }
            $this->gcalService->syncBooking($affectedBooking);
        }

        return back()->with('success', 'Penugasan berhasil dialihkan dan tersinkron ke jadwal layanan.');
    }
}
