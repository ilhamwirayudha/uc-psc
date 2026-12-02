<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\BookingParticipant;
use App\Models\BookingServiceItem;
use App\Models\Counselor;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Company;
use App\Models\User;
use App\Models\Pairing;
use App\Services\GoogleCalendarService;
use App\Services\IncomingFormNotificationService;
use App\Services\PsychotestSlaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class BookingController extends Controller
{
    use AuthorizesRequests;

    /**
     * Format data klien untuk konsumsi modal booking (Buat & Detail/Edit).
     */
    private function formatClientForModal(Client $client): array
    {
        $latestForm = $client->clientForms->first();
        $jobTitle = $client->occupation;
        if ($jobTitle && str_contains($jobTitle, ' - ')) {
            $parts = explode(' - ', $jobTitle);
            $jobTitle = trim($parts[0]);
        }
        $formattedDob = ($client->birth_place ?? '-') . ($client->dob ? ', ' . $client->dob->locale('id')->isoFormat('D MMMM Y') : '');

        return [
            'id' => $client->id,
            'name' => $client->name,
            'pic_name' => $client->pic_name,
            'company_name' => $client->company_name,
            'company_name_display' => $client->company_name ?? ($client->pic_name ?? '-'),
            'jenis' => $client->jenis,
            'phone' => $client->phone,
            'email' => $client->email,
            'occupation' => $client->occupation,
            'occupation_display' => $jobTitle ?: '-',
            'gender_display' => $client->gender_label ?: '-',
            'birth_place_display' => $client->birth_place ?: '-',
            'dob_display' => $client->dob ? $client->dob->locale('id')->isoFormat('D MMMM Y') : '-',
            'formatted_dob' => $formattedDob ?: '-',
            'education_display' => $client->education_label ?? ($client->education ?? '-'),
            'religion_display' => $client->religion_label ?: '-',
            'address_display' => $client->address ?? '-',
            'latest_form_type_label' => $latestForm ? $latestForm->form_type_label : null,
            'latest_form_date' => $latestForm && $latestForm->created_at ? $latestForm->created_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : null,
            'latest_form_raw_type' => $latestForm ? $latestForm->form_type : null,
        ];
    }

    /**
     * Endpoint JSON ringan untuk lazy-load data modal Buat Booking saat modal dibuka.
     */
    public function modalData(Request $request)
    {
        $user = auth()->user();

        $clientQuery = Client::select([
            'id', 'name', 'pic_name', 'company_name', 'jenis', 'phone', 'email',
            'occupation', 'gender', 'birth_place', 'dob', 'education', 'religion', 'address', 'notes', 'created_at',
        ])->with(['clientForms' => function ($q) {
            $q->select(['id', 'client_id', 'form_type', 'created_at'])->latest();
        }])->latest();

        if ($user->isPsikolog()) {
            $clientQuery->visibleToUser($user);
        }

        $clients = $clientQuery->get()->map(fn (Client $client) => $this->formatClientForModal($client))->values();

        $counselors = Counselor::where('status', 'active')->orderBy('name')->get(['id', 'name']);
        $staffs = User::whereIn('role', ['staff', 'admin'])->orderBy('name')->get(['id', 'name']);
        $companies = \App\Models\Company::where('is_active', true)->orderBy('name')->get(['id', 'name', 'pic_name', 'category']);

        return response()->json([
            'clients' => $clients,
            'counselors' => $counselors,
            'staffs' => $staffs,
            'companies' => $companies,
        ]);
    }

    /**
     * Endpoint JSON detail booking konseling untuk mode Detail/Edit pada modal booking terpadu.
     */
    public function detailJson(Booking $booking)
    {
        $this->authorize('view', $booking);

        $booking->load([
            'clientForm:id,client_id,form_type,service_preference,created_at',
            'client.clientForms' => fn ($q) => $q->select(['id', 'client_id', 'form_type', 'service_preference', 'created_at'])->latest(),
            'counselor:id,name',
        ]);

        $user = auth()->user();
        $isAdmin = $user->isAdmin();

        $formEntryLabel = $booking->clientForm?->created_at
            ? $booking->clientForm->created_at->locale('id')->isoFormat('D MMMM Y, HH:mm')
            : ($booking->tanggal_booking_dibuat
                ? $booking->tanggal_booking_dibuat->locale('id')->isoFormat('D MMMM Y')
                : '-');

        $rawPkg = trim((string) ($booking->service_package_name ?? ''));
        $counselingJenis = '';
        $counselingMetode = '';
        $counselingKlien = '';
        $counselingKategori = '';
        if ($rawPkg !== '' && preg_match('/^Konseling\s+(Pro|Reguler)\s*-\s*(Offline|Online)\s*-\s*(WNI|WNA)\s*-\s*(Umum|Kerja Sama)$/i', $rawPkg, $m)) {
            $counselingJenis = strcasecmp($m[1], 'Pro') === 0 ? 'Pro' : 'Reguler';
            $counselingMetode = strcasecmp($m[2], 'Online') === 0 ? 'Online' : 'Offline';
            $counselingKlien = strtoupper($m[3]) === 'WNA' ? 'WNA' : 'WNI';
            $counselingKategori = strcasecmp($m[4], 'Kerja Sama') === 0 ? 'Kerja Sama' : 'Umum';
        }

        $startTime = $booking->session_start ? substr($booking->session_start, 0, 5) : '';
        $endTime = $booking->session_end ? substr($booking->session_end, 0, 5) : '';
        if ((empty($startTime) || empty($endTime)) && !empty($booking->notes) && preg_match('/(?:Waktu|Jam)\s*:\s*([0-9]{1,2}:[0-9]{2})(?:\s*-\s*([0-9]{1,2}:[0-9]{2}))?/i', $booking->notes, $matches)) {
            if (empty($startTime)) $startTime = $matches[1] ?? '';
            if (empty($endTime)) $endTime = $matches[2] ?? '';
        }

        $rawFormPref = trim((string) ($booking->clientForm?->service_preference ?? $booking->client?->clientForms?->first()?->service_preference ?? ''));
        $servicePrefLabel = $rawFormPref !== '' ? ucfirst(strtolower($rawFormPref)) : '-';

        return response()->json([
            'booking' => [
                'id' => $booking->id,
                'kategori' => $booking->kategori,
                'client_id' => $booking->client_id,
                'display_client_name' => $booking->display_client_name,
                'form_type_label' => $booking->clientForm?->form_type_label,
                'service_preference_label' => $servicePrefLabel,
                'counselor_id' => $booking->counselor_id ? (string) $booking->counselor_id : '',
                'counselor_name' => $booking->counselor?->name,
                'service_package_name' => $rawPkg,
                'counseling_jenis' => $counselingJenis,
                'counseling_metode' => $counselingMetode,
                'counseling_klien' => $counselingKlien,
                'counseling_kategori' => $counselingKategori,
                'price' => $booking->price !== null ? (int) $booking->price : null,
                'final_price' => $isAdmin && $booking->final_price !== null ? (int) $booking->final_price : '',
                'overtime_price' => $booking->overtime_price !== null ? (int) $booking->overtime_price : null,
                'billing_scheme' => $booking->billing_scheme ?: 'v',
                'tanggal_booking_dibuat' => $booking->tanggal_booking_dibuat ? $booking->tanggal_booking_dibuat->format('Y-m-d') : '',
                'tanggal_formulir_masuk_label' => $formEntryLabel,
                'tanggal_dijadwalkan' => $booking->tanggal_dijadwalkan ? $booking->tanggal_dijadwalkan->format('Y-m-d') : '',
                'start_time' => $startTime,
                'end_time' => $endTime,
                'session_type' => $booking->session_type ?? '',
                'location' => $booking->location ?? '',
                'status' => $booking->status ?: 'data_masuk',
                'notes' => $booking->notes ?? '',
                'session_notes' => $booking->session_notes ?? '',
                'payment_workflow_status' => $isAdmin ? ($booking->payment_workflow_status ?: 'menunggu_sesi_selesai') : 'menunggu_sesi_selesai',
                'va_number' => $isAdmin ? ($booking->va_number ?? '') : '',
                'finance_invoice_number' => $isAdmin ? ($booking->finance_invoice_number ?? '') : '',
                'payment_proof_notes' => $isAdmin ? ($booking->payment_proof_notes ?? '') : '',
                'is_overtime' => (bool) $booking->is_overtime,
                'overtime_minutes' => (int) ($booking->overtime_minutes ?? 0),
                'overtime_units' => (int) ($booking->overtime_units ?? 0),
                'overtime_payment_status' => $isAdmin ? ($booking->overtime_payment_status ?: 'tidak_ada') : 'tidak_ada',
                'overtime_finance_invoice_number' => $isAdmin ? ($booking->overtime_finance_invoice_number ?? '') : '',
                'overtime_va_number' => $isAdmin ? ($booking->overtime_va_number ?? '') : '',
                'overtime_final_price' => $isAdmin && $booking->overtime_final_price !== null ? (int) $booking->overtime_final_price : '',
                'is_paid' => $isAdmin ? $booking->isPaid() : false,
                'is_payment_forfeited' => (bool) $booking->is_payment_forfeited,
                'forfeited_reason' => $booking->forfeited_reason ?? '',
                'rescheduled_by' => $booking->rescheduled_by ?: 'client',
                'paid_at_label' => $isAdmin && $booking->paid_at ? $booking->paid_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : null,
            ],
            'client' => $booking->client ? $this->formatClientForModal($booking->client) : null,
            'permissions' => [
                'can_update' => $user->can('update', $booking),
                'can_delete' => $user->can('delete', $booking),
                'can_view_billing' => $isAdmin,
                'is_financial_locked' => $booking->isFinancialLockedFor($user),
            ],
            'urls' => [
                'update_url' => route('bookings.update', $booking),
                'delete_url' => route('bookings.destroy', $booking),
                'client_url' => $booking->client ? route('clients.show', $booking->client) : null,
            ],
        ]);
    }

    /**
     * Helper query builder ringan untuk halaman daftar layanan booking.
     */
    private function buildScopedBookingQuery(Request $request, string $kategori, ?array $with = null)
    {
        $relations = $with ?? [
            'company',
            'client.pairings.counselor',
            'client.clientParticipants',
            'client.bookings.counselor',
            'client.bookings.staffPenguji',
            'client.bookings.staffKoreksi',
            'client.bookings.staffPelapor',
            'counselor',
            'staffPenguji',
            'staffKoreksi',
            'staffPelapor',
            'assignees.user',
            'assignees.counselor',
            'candidates.assignedPsikolog',
            'candidates.assignedEditor',
            'serviceItems',
            'followUpOf',
            'followUps',
            'participants',
            'paymentTransaction',
            'googleCalendarEvents',
        ];

        $query = Booking::with($relations)->where('kategori', $kategori);

        $user = auth()->user();
        if ($user->isPsikolog()) {
            $counselorId = (int) ($user->counselor_id ?? 0);
            if ($counselorId > 0) {
                $query->where(function ($q) use ($counselorId) {
                    $q->where('counselor_id', $counselorId)
                      ->orWhereHas('assignees', fn ($aq) => $aq->where('counselor_id', $counselorId))
                      ->orWhereHas('candidates', fn ($cq) => $cq->where('assigned_psikolog_id', $counselorId));
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // Filter pencarian nama klien, perusahaan, PIC, kandidat, atau nama pasangan pada formulir
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('pic_name', 'like', "%{$search}%")
                  ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('clientForm', fn ($fq) => $fq->where('client_name', 'like', "%{$search}%"))
                  ->orWhereHas('company', fn ($coq) => $coq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('candidates', fn ($kq) => $kq->where('candidate_name', 'like', "%{$search}%"));
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query;
    }

    /**
     * Halaman Booking Layanan Konseling
     */
    public function counseling(Request $request)
    {
        $query = $this->buildScopedBookingQuery($request, 'konseling', [
            'client:id,name,phone,email,counseling_type,notes',
            'counselor:id,name',
            'clientForm:id,form_type,client_name,created_at',
        ]);

        $cSort = $request->input('c_sort');
        $cDir = strtolower($request->input('c_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($cSort === 'id') {
            $query->orderBy('id', $cDir);
        } elseif ($cSort === 'klien') {
            $query->leftJoin('clients', 'bookings.client_id', '=', 'clients.id')
                  ->orderBy('clients.name', $cDir)
                  ->select('bookings.*');
        } elseif ($cSort === 'kewarganegaraan') {
            $query->leftJoin('clients', 'bookings.client_id', '=', 'clients.id')
                  ->orderByRaw("CASE WHEN (UPPER(COALESCE(clients.counseling_type, '')) LIKE '%WNA%' OR UPPER(COALESCE(bookings.service_package_name, '')) LIKE '%WNA%' OR UPPER(COALESCE(bookings.notes, '')) LIKE '%WNA%' OR UPPER(COALESCE(clients.notes, '')) LIKE '%WNA%') THEN 1 ELSE 0 END {$cDir}")
                  ->orderBy('bookings.id', 'desc')
                  ->select('bookings.*');
        } elseif ($cSort === 'psikolog') {
            $query->leftJoin('counselors', 'bookings.counselor_id', '=', 'counselors.id')
                  ->orderByRaw("COALESCE(counselors.name, 'zzzz') {$cDir}")
                  ->orderBy('bookings.id', 'desc')
                  ->select('bookings.*');
        } elseif ($cSort === 'tipe') {
            $query->leftJoin('clients', 'bookings.client_id', '=', 'clients.id')
                  ->orderByRaw("COALESCE(NULLIF(bookings.service_package_name, ''), clients.counseling_type, 'zzzz') {$cDir}")
                  ->orderBy('bookings.id', 'desc')
                  ->select('bookings.*');
        } elseif ($cSort === 'status') {
            $query->orderBy('bookings.status', $cDir)
                  ->orderBy('bookings.id', 'desc');
        } elseif ($cSort === 'pembayaran') {
            $query->orderByRaw("COALESCE(bookings.payment_workflow_status, 'zzzz') {$cDir}")
                  ->orderBy('bookings.id', 'desc');
        } elseif ($cSort === 'tanggal') {
            $query->orderByRaw('COALESCE(bookings.tanggal_dijadwalkan, bookings.tanggal_booking_dibuat, bookings.created_at) ' . $cDir)
                  ->orderBy('bookings.id', $cDir);
        } else {
            // Default: tanggal terbaru
            $query->orderByRaw('COALESCE(bookings.tanggal_dijadwalkan, bookings.tanggal_booking_dibuat, bookings.created_at) desc')
                  ->orderBy('bookings.id', 'desc');
        }

        $counselingBookings = $query->get();

        $user = auth()->user();
        $isAdmin = $user->isAdmin();
        $isAdminOrStaff = $isAdmin || $user->isStaff();
        $pendingBiographyCount = $isAdmin
            ? Booking::where('kategori', 'pending')->where('status', '!=', 'batal')->count()
            : 0;

        // Daftar Formulir Konseling yang belum dibuatkan booking (khusus Admin & Staf)
        // Termasuk Biography Form (English) yang secara eksplisit memilih layanan Counseling (konfirmasi Kak Ayu Gelombang 3 #6).
        $unbookedCounselingForms = collect();
        if ($isAdminOrStaff) {
            $unbookedCounselingForms = ClientForm::with('client:id,name,pic_name,company_name,phone,email,counseling_type,notes,occupation,gender,birth_place,dob,education,religion,address')
                ->whereHas('client')
                ->whereIn('form_type', ['dewasa', 'anak', 'pra_nikah', 'pernikahan', 'biography_en'])
                ->where(fn ($q) => $q->where('booking_status', 'belum_dibooking')->orWhereNull('booking_id'))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get([
                    'id', 'ticket_number', 'client_id', 'form_type', 'client_name', 'service_preference', 'answers', 'created_at',
                ])
                ->filter(fn (ClientForm $f) => $f->isEligibleForCounselingQueue())
                ->values();
        }
        $unbookedCounselingCount = $unbookedCounselingForms->count();

        $statusLabels = [
            'data_masuk' => 'Data Masuk',
            'waiting_list' => 'Waiting List',
            'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
            'terjadwal_gocal' => 'Terjadwal (GCal)',
            'reminder_h1' => 'Reminder H-1',
            'perlu_bayar_overtime' => 'Perlu Bayar Overtime',
            'perlu_sesi_lanjutan' => 'Perlu Sesi Lanjutan',
            'selesai' => 'Selesai',
            'batal' => 'Dibatalkan',
        ];

        $monthStart = now()->startOfMonth()->startOfDay();
        $monthEnd = now()->endOfMonth()->endOfDay();

        $kpiStats = [
            'total' => $counselingBookings->count(),
            'belum_dibooking' => $unbookedCounselingCount,
            'sedang_berjalan' => $counselingBookings->filter(fn (Booking $b) => !in_array($b->status, ['selesai', 'batal'], true))->count(),
            'belum_lunas' => $counselingBookings->filter(function (Booking $b) {
                if ($b->status === 'batal') {
                    return false;
                }
                if (in_array($b->billing_scheme, ['I', 'R', '-'], true)) {
                    return false;
                }
                $isBasePaid = in_array($b->payment_workflow_status, ['lunas', 'lunas_overtime'], true);
                $isOtUnpaid = (bool) $b->is_overtime && $b->overtime_payment_status !== 'lunas';

                return !$isBasePaid || $isOtUnpaid;
            })->count(),
            'bulan_ini' => $counselingBookings->filter(function (Booking $b) use ($monthStart, $monthEnd) {
                $dt = $b->tanggal_dijadwalkan ?? $b->created_at;

                return $dt && $dt->between($monthStart, $monthEnd);
            })->count(),
            'selesai' => $counselingBookings->where('status', 'selesai')->count(),
        ];

        $counselorFilterOptions = $counselingBookings
            ->filter(fn (Booking $b) => $b->counselor !== null)
            ->mapWithKeys(fn (Booking $b) => [$b->counselor->id => $b->counselor->name])
            ->sort()
            ->all();

        $allRegisteredCounselors = Counselor::orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'status']);

        $activeCounselors = $allRegisteredCounselors
            ->where('status', 'active')
            ->values();

        // Daftar klien konseling lama untuk tombol "+ Buat Booking" sesi lanjutan (khusus Admin, konfirmasi UC PSC #9)
        $returningCounselingClients = collect();
        if ($isAdmin) {
            $latestCounselingByClient = Booking::where('kategori', 'konseling')
                ->where('status', '!=', 'batal')
                ->orderByDesc('tanggal_dijadwalkan')
                ->orderByDesc('id')
                ->get(['id', 'client_id', 'counselor_id', 'service_package_name', 'session_type', 'billing_scheme'])
                ->groupBy('client_id');

            $latestFormByClient = ClientForm::whereIn('form_type', ['dewasa', 'anak', 'pra_nikah', 'pernikahan'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get(['id', 'client_id', 'form_type', 'service_preference', 'created_at'])
                ->groupBy('client_id');

            $returningCounselingClients = Client::query()
                ->orderBy('name')
                ->get([
                    'id', 'name', 'pic_name', 'company_name', 'phone', 'email',
                    'counseling_type', 'occupation', 'gender', 'birth_place', 'dob',
                    'education', 'religion', 'address',
                ])
                ->map(function (Client $cl) use ($latestCounselingByClient, $latestFormByClient) {
                    $cBookings = $latestCounselingByClient->get($cl->id, collect());
                    $lastBooking = $cBookings->first();
                    $lastForm = $latestFormByClient->get($cl->id, collect())->first();

                    $jobTitle = $cl->occupation;
                    if ($jobTitle && str_contains($jobTitle, ' - ')) {
                        $jobTitle = trim(explode(' - ', $jobTitle)[0]);
                    }
                    $formattedDob = trim(
                        ($cl->birth_place ?? '')
                        . ($cl->dob ? (($cl->birth_place ? ', ' : '') . $cl->dob->locale('id')->isoFormat('D MMMM Y')) : '')
                    ) ?: '-';

                    $prefRaw = trim((string) ($lastForm?->service_preference ?? ($lastBooking?->session_type === 'online' ? 'Online' : ($lastBooking?->session_type === 'tatap_muka' ? 'Offline' : ($cl->counseling_type ?? '')))));

                    return [
                        'id' => (int) $cl->id,
                        'name' => $cl->name,
                        'phone' => $cl->phone ?: '-',
                        'email' => $cl->email ?: '-',
                        'gender' => $cl->gender_label ?: '-',
                        'birth_place' => $cl->birth_place ?: '-',
                        'dob_only' => $cl->dob ? $cl->dob->locale('id')->isoFormat('D MMMM Y') : '-',
                        'dob' => $formattedDob,
                        'education' => $cl->education_label ?? ($cl->education ?: '-'),
                        'religion' => $cl->religion_label ?: '-',
                        'company' => $cl->company_name ?: ($cl->pic_name ?: '-'),
                        'occupation' => $jobTitle ?: '-',
                        'address' => $cl->address ?: '-',
                        'profile_url' => route('clients.show', $cl->id),
                        'sessions_count' => $cBookings->count(),
                        'last_booking_id' => $lastBooking?->id ? (int) $lastBooking->id : null,
                        'last_counselor_id' => $lastBooking?->counselor_id ? (string) $lastBooking->counselor_id : '',
                        'last_package' => (string) ($lastBooking?->service_package_name ?? ''),
                        'last_session_type' => (string) ($lastBooking?->session_type ?? 'tatap_muka'),
                        'last_billing_scheme' => (string) ($lastBooking?->billing_scheme ?? 'v'),
                        'last_form_type_label' => $lastForm?->form_type_label ?? 'Sesi Lanjutan (Tanpa Formulir Ulang)',
                        'last_form_date' => $lastForm?->created_at ? $lastForm->created_at->locale('id')->isoFormat('D MMMM Y, HH:mm') : '-',
                        'pref_label' => $prefRaw !== '' ? ucfirst(strtolower($prefRaw)) : '-',
                    ];
                })
                ->values();
        }

        return view('bookings.booking-counseling-list', compact(
            'counselingBookings',
            'unbookedCounselingForms',
            'cSort',
            'cDir',
            'pendingBiographyCount',
            'statusLabels',
            'kpiStats',
            'counselorFilterOptions',
            'allRegisteredCounselors',
            'activeCounselors',
            'returningCounselingClients'
        ));
    }

    /**
     * Aksi cepat 1-klik untuk Layanan Konseling (Tandai Lunas H-1, Selesaikan Sesi Sekarang, Tandai Overtime Lunas).
     */
    public function quickAction(Request $request, Booking $booking)
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'action' => 'required|in:mark_base_paid,finish_session_now,mark_overtime_paid',
            'end_time' => 'nullable|date_format:H:i',
        ]);

        $user = auth()->user();
        $action = $validated['action'];

        if (in_array($action, ['mark_base_paid', 'mark_overtime_paid'], true) && !$user->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat memperbarui pembayaran.');
        }

        if ($action === 'mark_base_paid') {
            $booking->update([
                'payment_workflow_status' => 'lunas',
                'paid_at' => $booking->paid_at ?? now(),
            ]);

            return $this->redirectAfterMutation($request, (string) $booking->kategori, 'success', 'Pembayaran konseling berhasil ditandai Lunas.');
        }

        if ($action === 'mark_overtime_paid') {
            $booking->update([
                'overtime_payment_status' => 'lunas',
            ]);

            return $this->redirectAfterMutation($request, (string) $booking->kategori, 'success', 'Pembayaran overtime berhasil ditandai Lunas.');
        }

        // finish_session_now: catat jam selesai sekarang & hitung durasi/overtime otomatis
        $endTime = !empty($validated['end_time'])
            ? $validated['end_time']
            : now('Asia/Jakarta')->format('H:i');

        $updatePayload = [
            'session_end' => $endTime,
        ];

        $otNotice = '';
        if ($booking->session_start) {
            $sh = (int) substr((string) $booking->session_start, 0, 2);
            $sm = (int) substr((string) $booking->session_start, 3, 2);
            $eh = (int) substr($endTime, 0, 2);
            $em = (int) substr($endTime, 3, 2);
            $totalMins = ($eh * 60 + $em) - ($sh * 60 + $sm);
            if ($totalMins <= 0) {
                $totalMins += 1440;
            }
            $updatePayload['actual_duration_minutes'] = $totalMins;
            $standard = (int) ($booking->session_duration_standard ?: 60);
            $otUnits = $totalMins > ($standard + 30)
                ? Booking::calculateOvertimeUnits($totalMins, $standard)
                : 0;
            if ($otUnits > 0) {
                $updatePayload['is_overtime'] = true;
                $updatePayload['overtime_minutes'] = $totalMins - $standard;
                $updatePayload['overtime_units'] = $otUnits;
                if ($booking->overtime_payment_status === 'tidak_ada' || empty($booking->overtime_payment_status)) {
                    $updatePayload['overtime_payment_status'] = 'menunggu_nota';
                }
                $otNotice = " — terdeteksi Overtime ({$otUnits} blok).";
            } else {
                $updatePayload['is_overtime'] = false;
                $updatePayload['overtime_minutes'] = 0;
                $updatePayload['overtime_units'] = 0;
                $updatePayload['overtime_payment_status'] = 'tidak_ada';
            }
        }

        $booking->update($updatePayload);
        app(GoogleCalendarService::class)->syncBooking($booking);

        return $this->redirectAfterMutation($request, (string) $booking->kategori, 'success', "Jam selesai sesi dicatat ({$endTime}){$otNotice}");
    }

    /**
     * Halaman Booking Layanan Psikotes
     */
    public function psychotest(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->isAdmin();
        $isAdminOrStaff = $isAdmin || $user->isStaff();
        $counselorId = (int) ($user->counselor_id ?? 0);

        $query = $this->buildScopedBookingQuery($request, 'psikotes', [
            'company:id,name',
            'client:id,name,pic_name,notes',
            'candidates:id,booking_id,candidate_name,assigned_psikolog_id,is_kilat,kilat_sent_at,step_psikotes_at,step_skoring_at,step_draft_hpp_at,step_editing_at,step_approval_at,step_cetak_at,step_kirim_at,attendance_status,client_deadline_date,psychologist_deadline_date',
            'candidates.assignedPsikolog:id,name',
            'assignees:id,booking_id,user_id,counselor_id,role_type',
            'assignees.counselor:id,name',
        ]);

        // Filter Skema Invoice (khusus Admin/Staf)
        $billingFilter = $request->input('billing_scheme');
        if ($isAdminOrStaff && in_array($billingFilter, ['v', 'I', 'R', '-'], true)) {
            if ($billingFilter === 'v') {
                $query->where(fn ($q) => $q->where('bookings.billing_scheme', 'v')->orWhereNull('bookings.billing_scheme'));
            } else {
                $query->where('bookings.billing_scheme', $billingFilter);
            }
        } else {
            $billingFilter = null;
        }

        // Filter Status Bayar (khusus Admin/Staf — Opsi A 3 status + Rekap Bulanan)
        $paymentFilter = $request->input('payment');
        if ($isAdminOrStaff && in_array($paymentFilter, ['belum', 'belum_bayar', 'menunggu_bayar', 'lunas', 'rekap'], true)) {
            if ($paymentFilter === 'lunas') {
                $query->where(fn ($q) => $q
                    ->whereIn('bookings.payment_workflow_status', ['lunas', 'lunas_overtime'])
                    ->orWhere('bookings.billing_scheme', '-'));
            } elseif ($paymentFilter === 'rekap') {
                $query->whereIn('bookings.billing_scheme', ['I', 'R']);
            } elseif ($paymentFilter === 'menunggu_bayar') {
                $query->where(fn ($q) => $q->whereNull('bookings.billing_scheme')->orWhere('bookings.billing_scheme', 'v'))
                    ->whereIn('bookings.payment_workflow_status', ['menunggu_bayar', 'draft_ke_finance']);
            } else {
                // 'belum' atau 'belum_bayar'
                $query->where(fn ($q) => $q->whereNull('bookings.billing_scheme')->orWhere('bookings.billing_scheme', 'v'))
                    ->where(fn ($q) => $q->whereNull('bookings.payment_workflow_status')->orWhereNotIn('bookings.payment_workflow_status', ['menunggu_bayar', 'draft_ke_finance', 'lunas', 'lunas_overtime']));
            }
        } else {
            $paymentFilter = null;
        }

        $pSort = $request->input('p_sort');
        $pDir = strtolower($request->input('p_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($pSort === 'id') {
            $query->orderBy('bookings.id', $pDir);
        } elseif ($pSort === 'klien') {
            $query->leftJoin('companies', 'bookings.company_id', '=', 'companies.id')
                  ->leftJoin('clients', 'bookings.client_id', '=', 'clients.id')
                  ->orderByRaw("COALESCE(companies.name, clients.name, '') {$pDir}")
                  ->orderBy('bookings.id', 'desc')
                  ->select('bookings.*');
        } elseif ($pSort === 'skema') {
            $query->orderByRaw("COALESCE(bookings.billing_scheme, 'v') {$pDir}")
                  ->orderBy('bookings.id', 'desc');
        } elseif ($pSort === 'bayar') {
            $query->orderByRaw("CASE WHEN bookings.billing_scheme = '-' OR bookings.payment_workflow_status IN ('lunas', 'lunas_overtime') THEN 2 WHEN bookings.billing_scheme IN ('I', 'R') THEN 1 ELSE 0 END {$pDir}")
                  ->orderBy('bookings.id', 'desc');
        } else {
            // Default: tanggal
            $query->orderByRaw('COALESCE(bookings.tanggal_dijadwalkan, bookings.tanggal_booking_dibuat, bookings.created_at) ' . $pDir)
                  ->orderBy('bookings.id', $pDir);
        }

        $psikotesBookings = $query->get();
        $activePsychotestBookings = $psikotesBookings->filter(fn ($b) => $b->status !== 'selesai' && $b->status !== 'batal')->values();
        $completedPsychotestBookings = $psikotesBookings->filter(fn ($b) => $b->status === 'selesai')->values();

        // Tab Prioritas KILAT (ikut menyaring berdasarkan skema, bayar, dan pencarian)
        $kilatQuery = BookingCandidate::with(['booking.company:id,name', 'booking.client:id,name', 'assignedPsikolog:id,name'])
            ->where('is_kilat', true)
            ->where('attendance_status', '!=', 'absen')
            ->whereNull('kilat_sent_at')
            ->whereNull('step_kirim_at')
            ->whereHas('booking', function ($q) use ($isAdminOrStaff, $billingFilter, $paymentFilter) {
                $q->where('kategori', 'psikotes')->where('status', '!=', 'batal');
                if ($isAdminOrStaff && $billingFilter) {
                    if ($billingFilter === 'v') {
                        $q->where(fn ($bq) => $bq->where('billing_scheme', 'v')->orWhereNull('billing_scheme'));
                    } else {
                        $q->where('billing_scheme', $billingFilter);
                    }
                }
                if ($isAdminOrStaff && $paymentFilter) {
                    if ($paymentFilter === 'lunas') {
                        $q->where(fn ($pq) => $pq->whereIn('payment_workflow_status', ['lunas', 'lunas_overtime'])->orWhere('billing_scheme', '-'));
                    } elseif ($paymentFilter === 'rekap') {
                        $q->whereIn('billing_scheme', ['I', 'R']);
                    } elseif ($paymentFilter === 'menunggu_bayar') {
                        $q->where(fn ($pq) => $pq->whereNull('billing_scheme')->orWhere('billing_scheme', 'v'))
                          ->whereIn('payment_workflow_status', ['menunggu_bayar', 'draft_ke_finance']);
                    } else {
                        $q->where(fn ($pq) => $pq->whereNull('billing_scheme')->orWhere('billing_scheme', 'v'))
                          ->where(fn ($pq) => $pq->whereNull('payment_workflow_status')->orWhereNotIn('payment_workflow_status', ['menunggu_bayar', 'draft_ke_finance', 'lunas', 'lunas_overtime']));
                    }
                }
            })
            ->orderBy('client_deadline_date');

        if ($user->isPsikolog()) {
            $kilatQuery->where('assigned_psikolog_id', $counselorId);
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $kilatQuery->where(function ($q) use ($search) {
                $q->where('candidate_name', 'like', "%{$search}%")
                  ->orWhereHas('booking.company', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('booking.client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $kilatQueue = $kilatQuery->get();

        // Tab Formulir Psikotes Belum Dibooking (khusus Admin/Staf)
        $unbookedForms = collect();
        if ($isAdminOrStaff) {
            $unbookedQuery = ClientForm::with('client:id,name,company_name')
                ->whereHas('client')
                ->whereIn('form_type', ['industri', 'non_industri', 'biography_en'])
                ->where(fn ($q) => $q->where('booking_status', 'belum_dibooking')->orWhereNull('booking_id'))
                ->orderByDesc('created_at')
                ->orderByDesc('id');

            if ($request->filled('search')) {
                $search = trim((string) $request->search);
                $unbookedQuery->where(function ($q) use ($search) {
                    $q->where('client_name', 'like', "%{$search}%")
                      ->orWhere('company_name', 'like', "%{$search}%")
                      ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('company_name', 'like', "%{$search}%"));
                });
            }

            $unbookedForms = $unbookedQuery->get([
                'id', 'ticket_number', 'client_id', 'form_type', 'client_name', 'company_name', 'answers', 'created_at',
            ])
                ->filter(fn (ClientForm $f) => $f->isEligibleForPsychotestQueue())
                ->values();
        }
        $unbookedFormsCount = $unbookedForms->count();

        $allowedTabs = ['menunggu_jadwal', 'terbooking', 'sedang_berjalan', 'daily_psikotes', 'kilat', 'terkirim', 'semua', 'berjalan', 'selesai'];
        if ($isAdminOrStaff) {
            $allowedTabs[] = 'belum_dibooking';
        }
        if ($isAdmin) {
            $allowedTabs[] = 'belum_bayar';
        }
        $rawTab = (string) $request->query('tab', '');
        $tabAliasMap = [
            'semua' => '',
            'berjalan' => 'sedang_berjalan',
            'selesai' => 'terkirim',
        ];
        $activeTab = $tabAliasMap[$rawTab] ?? $rawTab;
        if ($activeTab !== '' && !in_array($activeTab, $allowedTabs, true)) {
            $activeTab = '';
        }

        return view('bookings.booking-psychotest-list', compact(
            'psikotesBookings',
            'activePsychotestBookings',
            'completedPsychotestBookings',
            'pSort',
            'pDir',
            'billingFilter',
            'paymentFilter',
            'kilatQueue',
            'unbookedForms',
            'unbookedFormsCount',
            'activeTab'
        ));
    }

    /**
     * Daftar semua booking dengan scoping akses.
     */
    public function index(Request $request)
    {
        $query = Booking::with([
            'company',
            'client.pairings.counselor',
            'client.clientParticipants',
            'client.bookings.counselor',
            'client.bookings.staffPenguji',
            'client.bookings.staffKoreksi',
            'client.bookings.staffPelapor',
            'counselor',
            'staffPenguji',
            'staffKoreksi',
            'staffPelapor',
            'assignees.user',
            'assignees.counselor',
            'candidates',
            'followUpOf',
            'followUps',
            'participants',
            'paymentTransaction'
        ])->latest();

        $user = auth()->user();
        if ($user->isPsikolog()) {
            $counselorId = (int) ($user->counselor_id ?? 0);
            $query->where(function ($q) use ($counselorId) {
                $q->where('counselor_id', $counselorId)
                  ->orWhereHas('assignees', fn ($aq) => $aq->where('counselor_id', $counselorId))
                  ->orWhereHas('candidates', fn ($cq) => $cq->where('assigned_psikolog_id', $counselorId));
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('pic_name', 'like', "%{$search}%")
                  ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('company', fn ($coq) => $coq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('candidates', fn ($kq) => $kq->where('candidate_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $bookings = $query->get();
        $clients = Client::orderBy('name')->get();
        $counselors = Counselor::where('status', 'active')->orderBy('name')->get();
        $staffs = User::whereIn('role', ['staff', 'admin'])->orderBy('name')->get();

        return view('bookings.booking-all-overview', compact('bookings', 'clients', 'counselors', 'staffs'));
    }

    /**
     * Form tambah booking baru.
     */
    public function create(Request $request)
    {
        return redirect()->route('dashboard')->with('error', 'Silakan gunakan tombol pop-up Booking pada halaman ini.');
    }

    /**
     * Simpan booking baru.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Booking::class);

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'client_form_id' => 'nullable|exists:client_forms,id',
            'follow_up_of_booking_id' => 'nullable|exists:bookings,id',
            'company_id' => 'nullable|exists:companies,id',
            'pic_name' => 'nullable|string|max:255',
            'kategori' => 'required|in:konseling,psikotes',
            'service_tier' => 'nullable|string|max:60',
            'service_package_key' => 'nullable|string|max:100',
            'billing_scheme' => 'nullable|in:v,I,R,-',
            'delivery_mode' => 'nullable|in:softcopy,hardcopy,both',
            'requires_outgoing_letter' => 'nullable|boolean',
            'is_kilat' => 'nullable|boolean',
            'tanggal_booking_dibuat' => 'nullable|date',
            'tanggal_dijadwalkan' => 'nullable|date',
            'status' => 'nullable|string|max:50',
            'staff_penguji_id' => 'nullable|exists:users,id',
            'staff_koreksi_id' => 'nullable|exists:users,id',
            'staff_koreksi_software_id' => 'nullable|exists:users,id',
            'staff_pelapor_id' => 'nullable|exists:users,id',
            'counselor_id' => 'nullable|exists:counselors,id',
            'payment_transaction_id' => 'nullable|exists:payment_transactions,id',
            'notes' => 'nullable|string',
            'participants' => 'nullable|array',
            'participants.*' => 'nullable|string|max:255',
            'start_time' => 'nullable|string',
            'end_time' => 'nullable|string',
            'session_type' => 'nullable|in:tatap_muka,online,whatsapp',
            'location' => 'nullable|string|max:255',
            'counseling_type' => $request->boolean('require_counseling_package')
                ? 'required|string|max:255'
                : 'nullable|string|max:255',
            'price' => 'nullable|numeric',
            'overtime_price' => 'nullable|numeric',
            'payment_workflow_status' => 'nullable|in:menunggu_sesi_selesai,draft_ke_finance,menunggu_bayar,lunas,lunas_overtime',
            'final_price' => 'nullable|numeric|min:0',
            'finance_invoice_number' => 'nullable|string|max:120',
            'va_number' => 'nullable|string|max:120',
            'payment_proof_notes' => 'nullable|string|max:1000',
            'overtime_payment_status' => 'nullable|string|max:40',
            'overtime_finance_invoice_number' => 'nullable|string|max:100',
            'overtime_va_number' => 'nullable|string|max:50',
            'overtime_final_price' => 'nullable|numeric|min:0',
        ], [
            'counseling_type.required' => 'Lengkapi 4 pilihan Paket Layanan (Jenis, Metode, Klien, Kategori) terlebih dahulu sebelum menyimpan booking.',
        ]);

        if (!empty($validated['company_id']) && empty($validated['pic_name'])) {
            $validated['pic_name'] = \App\Models\Company::find($validated['company_id'])?->pic_name;
        }

        $validated['tanggal_booking_dibuat'] = $validated['tanggal_booking_dibuat'] ?? now()->toDateString();
        $validated['status'] = $validated['status'] ?? ($validated['kategori'] === 'konseling' ? 'data_masuk' : 'baru');
        if ($request->filled('start_time')) {
            $validated['session_start'] = $request->input('start_time');
        }
        if ($request->filled('end_time')) {
            $validated['session_end'] = $request->input('end_time');
        }
        if ($validated['kategori'] === 'konseling' && in_array($validated['status'], ['data_masuk', 'waiting_list'], true)) {
            $hasFullSchedule = !empty($validated['tanggal_dijadwalkan'])
                && !empty($validated['session_start'])
                && !empty($validated['counselor_id']);
            if ($hasFullSchedule) {
                $validated['status'] = 'terjadwal_gocal';
            } elseif (!empty($validated['tanggal_dijadwalkan']) || !empty($validated['counselor_id'])) {
                $validated['status'] = 'waiting_list';
            }
        }
        if ($request->has('counseling_type')) {
            $validated['service_package_name'] = trim((string) $request->input('counseling_type')) ?: null;
            if ($validated['service_package_name'] === null && !$request->filled('price')) {
                $validated['price'] = null;
                $validated['overtime_price'] = null;
            }
        }

        // Resolusi harga katalog resmi untuk Psikotes bila memilih service_tier + service_package_key
        $resolvedUnitPrice = (float) ($validated['price'] ?? 0);
        if ($validated['kategori'] === 'psikotes' && !empty($validated['service_tier']) && !empty($validated['service_package_key'])) {
            $pkgInfo = config("service_catalog.psikotes.{$validated['service_tier']}.packages.{$validated['service_package_key']}");
            if ($pkgInfo) {
                $validated['service_package_name'] = $validated['service_package_name'] ?? ($pkgInfo['label'] ?? $validated['service_package_key']);
                if (!$request->filled('price')) {
                    $resolvedUnitPrice = (float) ($pkgInfo['price'] ?? 0);
                    $validated['price'] = $resolvedUnitPrice;
                }
            }
        }

        $validated['billing_scheme'] = $validated['billing_scheme'] ?? 'v';
        $validated['delivery_mode'] = $validated['delivery_mode'] ?? 'softcopy';
        $validated['requires_outgoing_letter'] = $request->boolean('requires_outgoing_letter');

        // Opsi A (konfirmasi Kak Ayu): nominal terkunci pada tarif resmi katalog UC PSC & field detail Finance dihapus.
        unset(
            $validated['final_price'],
            $validated['finance_invoice_number'],
            $validated['va_number'],
            $validated['payment_proof_notes'],
            $validated['overtime_finance_invoice_number'],
            $validated['overtime_va_number'],
            $validated['overtime_final_price']
        );

        if (!auth()->user()->isAdmin()) {
            unset(
                $validated['payment_workflow_status'],
                $validated['overtime_payment_status']
            );
        } else {
            if (($validated['payment_workflow_status'] ?? null) === 'draft_ke_finance') {
                $validated['payment_workflow_status'] = 'menunggu_bayar';
            } elseif (($validated['payment_workflow_status'] ?? null) === 'lunas_overtime') {
                $validated['payment_workflow_status'] = 'lunas';
            }
            if (($validated['overtime_payment_status'] ?? null) === 'draft_ke_finance') {
                $validated['overtime_payment_status'] = 'menunggu_bayar';
            }
            if (!empty($validated['payment_workflow_status']) && $validated['payment_workflow_status'] === 'lunas') {
                $validated['paid_at'] = now();
            }
        }

        if ($validated['billing_scheme'] === '-') {
            $validated['payment_workflow_status'] = 'lunas';
            $validated['paid_at'] = now();
        }

        // Kalkulasi otomatis overtime konseling bila Jam Mulai & Jam Selesai diisi > 90 menit
        if ($validated['kategori'] === 'konseling' && !empty($validated['session_start']) && !empty($validated['session_end'])) {
            $sh = (int) substr((string) $validated['session_start'], 0, 2);
            $sm = (int) substr((string) $validated['session_start'], 3, 2);
            $eh = (int) substr((string) $validated['session_end'], 0, 2);
            $em = (int) substr((string) $validated['session_end'], 3, 2);
            $totalMins = ($eh * 60 + $em) - ($sh * 60 + $sm);
            if ($totalMins < 0) {
                $totalMins += 1440;
            }
            if ($totalMins > 0) {
                $validated['actual_duration_minutes'] = $totalMins;
                $standard = 60;
                $otUnits = $totalMins > ($standard + 30) ? Booking::calculateOvertimeUnits($totalMins, $standard) : 0;
                if ($otUnits > 0) {
                    $validated['is_overtime'] = true;
                    $validated['overtime_minutes'] = $totalMins - $standard;
                    $validated['overtime_units'] = $otUnits;
                    if (($validated['billing_scheme'] ?? 'v') === '-') {
                        $validated['overtime_payment_status'] = 'lunas';
                    } elseif (empty($validated['overtime_payment_status']) || $validated['overtime_payment_status'] === 'tidak_ada') {
                        $validated['overtime_payment_status'] = 'menunggu_nota';
                    }
                } else {
                    $validated['is_overtime'] = false;
                    $validated['overtime_minutes'] = 0;
                    $validated['overtime_units'] = 0;
                    $validated['overtime_payment_status'] = 'tidak_ada';
                    $validated['overtime_final_price'] = null;
                    $validated['overtime_finance_invoice_number'] = null;
                    $validated['overtime_va_number'] = null;
                }
            }
        }

        $validated['notes'] = isset($validated['notes']) && trim((string) $validated['notes']) !== ''
            ? trim((string) $validated['notes'])
            : null;

        $cleanParticipants = collect($validated['participants'] ?? [])
            ->map(fn ($p) => trim((string) $p))
            ->filter(fn ($p) => $p !== '')
            ->values();

        if ($validated['kategori'] === 'psikotes' && $resolvedUnitPrice > 0 && !$request->filled('price')) {
            $qtyCount = max(1, $cleanParticipants->count());
            $validated['price'] = $resolvedUnitPrice * $qtyCount;
        }

        $booking = Booking::create($validated);

        // Tautkan formulir klien yang belum terbooking (jika dipilih atau milik klien ini) agar berpindah dari antrean Belum Dibooking
        // Kecuali saat Admin secara eksplisit membuat Sesi Lanjutan (is_follow_up=1) tanpa formulir baru (konfirmasi UC PSC #9).
        $linkedForm = null;
        if (!empty($validated['client_form_id'])) {
            $linkedForm = ClientForm::find($validated['client_form_id']);
        } elseif ($validated['kategori'] === 'konseling' && !$request->boolean('is_follow_up')) {
            $linkedForm = ClientForm::where('client_id', $validated['client_id'])
                ->whereIn('form_type', ['anak', 'dewasa', 'pra_nikah', 'pernikahan', 'biography_en'])
                ->where(fn ($q) => $q->where('booking_status', 'belum_dibooking')->orWhereNull('booking_id'))
                ->latest()
                ->first();
        }
        if ($linkedForm) {
            $freezeDate = $linkedForm->created_at
                ? $linkedForm->created_at->toDateString()
                : $booking->tanggal_booking_dibuat;
            $booking->update([
                'client_form_id' => $linkedForm->id,
                'tanggal_booking_dibuat' => $freezeDate,
            ]);
            $linkedForm->update([
                'booking_id' => $booking->id,
                'booking_status' => 'sudah_dibooking',
            ]);
            app(IncomingFormNotificationService::class)->syncBookedFromBooking($booking, auth()->id());
        }

        // Simpan peserta jika ada
        foreach ($cleanParticipants as $nama) {
            BookingParticipant::create([
                'booking_id' => $booking->id,
                'nama_peserta' => $nama,
            ]);
        }

        $client = Client::find($validated['client_id']);

        $clientUpdates = ['service_type' => $validated['kategori']];
        if ($request->filled('jenis')) {
            $rawJ = strtolower($request->input('jenis'));
            $clientUpdates['jenis'] = in_array($rawJ, ['industri', 'company', 'perusahaan']) ? 'industri' : 'individu';
        }
        if ($request->filled('counseling_type')) {
            $clientUpdates['counseling_type'] = $request->input('counseling_type');
        }
        $client->update($clientUpdates);

        // Jika konseling dan konselor dipilih: sinkronkan Pairing
        if ($validated['kategori'] === 'konseling' && !empty($validated['counselor_id'])) {
            Pairing::firstOrCreate([
                'client_id' => $client->id,
                'counselor_id' => $validated['counselor_id'],
            ], [
                'status' => 'active',
                'assigned_by' => auth()->id(),
            ]);
        }

        // Jika psikotes dibuat dari modal global, pastikan masuk workflow kandidat & Kelola Penugasan
        if ($validated['kategori'] === 'psikotes') {
            $candidateNames = $cleanParticipants->isNotEmpty()
                ? $cleanParticipants
                : collect([$client->name]);

            $serviceItem = null;
            if (!empty($validated['service_tier']) && !empty($validated['service_package_key'])) {
                $serviceItem = BookingServiceItem::create([
                    'booking_id' => $booking->id,
                    'service_tier' => $validated['service_tier'],
                    'service_package_key' => $validated['service_package_key'],
                    'service_package_name' => $validated['service_package_name'] ?? $validated['service_package_key'],
                    'quantity' => $candidateNames->count(),
                    'unit_price' => $resolvedUnitPrice,
                    'subtotal_price' => $resolvedUnitPrice * $candidateNames->count(),
                ]);
            }

            $isSpecial = $booking->isSpecialNonIndustri();
            $psikologId = (!$isSpecial && !empty($validated['counselor_id'])) ? (int) $validated['counselor_id'] : null;
            $editorId = !empty($validated['staff_pelapor_id']) ? (int) $validated['staff_pelapor_id'] : null;

            foreach ($candidateNames as $cName) {
                BookingCandidate::create([
                    'booking_id' => $booking->id,
                    'client_id' => $client->id,
                    'booking_service_item_id' => $serviceItem?->id,
                    'candidate_name' => $cName,
                    'is_kilat' => $request->boolean('is_kilat'),
                    'attendance_status' => 'pending',
                    'assigned_psikolog_id' => $psikologId,
                    'assigned_editor_id' => $editorId,
                ]);
            }

            if ($psikologId) {
                BookingAssignee::firstOrCreate([
                    'booking_id' => $booking->id,
                    'role_type' => 'psikolog',
                    'counselor_id' => $psikologId,
                ]);
            }
            if (!$isSpecial && !empty($validated['staff_penguji_id'])) {
                BookingAssignee::firstOrCreate([
                    'booking_id' => $booking->id,
                    'role_type' => 'tester',
                    'user_id' => (int) $validated['staff_penguji_id'],
                ]);
            }
            if (!empty($validated['staff_koreksi_id'])) {
                BookingAssignee::firstOrCreate([
                    'booking_id' => $booking->id,
                    'role_type' => 'skorer_manual',
                    'user_id' => (int) $validated['staff_koreksi_id'],
                ]);
            }
            if (!empty($validated['staff_koreksi_software_id'])) {
                BookingAssignee::firstOrCreate([
                    'booking_id' => $booking->id,
                    'role_type' => 'skorer_software',
                    'user_id' => (int) $validated['staff_koreksi_software_id'],
                ]);
            }
            if ($editorId) {
                BookingAssignee::firstOrCreate([
                    'booking_id' => $booking->id,
                    'role_type' => 'editor',
                    'user_id' => $editorId,
                ]);
            }

            app(PsychotestSlaService::class)->recalculateForBooking($booking);
        }

        app(GoogleCalendarService::class)->syncBooking($booking);

        return $this->redirectAfterMutation($request, $validated['kategori'], 'success', 'Booking berhasil dibuat.');
    }

    /**
     * Detail booking.
     */
    public function show(Booking $booking)
    {
        if ($booking->kategori === 'psikotes') {
            return redirect()->route('psychotest-bookings.show', $booking);
        }

        $this->authorize('view', $booking);

        if ($booking->kategori === 'konseling') {
            return redirect()->route('bookings.counseling', ['open_detail' => $booking->id]);
        }

        $booking->load([
            'client.clientForms' => fn($q) => $q->latest(),
            'client.pairings.counselor',
            'client.clientParticipants',
            'client.bookings.counselor',
            'client.bookings.staffPenguji',
            'client.bookings.staffKoreksi',
            'client.bookings.staffPelapor',
            'counselor',
            'staffPenguji',
            'staffKoreksi',
            'staffPelapor',
            'followUpOf',
            'followUps',
            'participants',
            'paymentTransaction',
            'googleCalendarEvents.user',
        ]);

        $jamDibuat = $booking->created_at ? $booking->created_at->format('H:i') : '-';
        $jamSesi = null;
        $startTime = $booking->session_start ? substr($booking->session_start, 0, 5) : '';
        $endTime = $booking->session_end ? substr($booking->session_end, 0, 5) : '';
        if (!empty($booking->notes) && preg_match('/(?:Waktu|Jam)\s*:\s*([0-9]{1,2}:[0-9]{2})(?:\s*-\s*([0-9]{1,2}:[0-9]{2}))?/i', $booking->notes, $matches)) {
            $jamSesi = trim($matches[0]);
            if (empty($startTime)) $startTime = $matches[1] ?? '';
            if (empty($endTime)) $endTime = $matches[2] ?? '';
        }
        $sessionType = $booking->session_type ?? 'tatap_muka';
        $location = $booking->location ?? '';
        $counselors = Counselor::where('status', 'active')->orderBy('name')->get();
        $staffs = User::whereIn('role', ['staff', 'admin'])->orderBy('name')->get();

        $clientData = $booking->client ? [
            'id' => $booking->client->id,
            'name' => $booking->client->name,
            'jenis' => $booking->client->jenis ?? 'individu',
            'pic_name' => $booking->client->pic_name,
            'phone' => $booking->client->phone ?? '-',
            'email' => $booking->client->email ?? '-',
            'gender' => $booking->client->gender_label ?? '-',
            'dob' => $booking->client->dob ? $booking->client->dob->locale('id')->isoFormat('D MMMM Y') : '-',
            'occupation' => $booking->client->occupation ?? '-',
            'education' => $booking->client->education_label ?? '-',
            'marital_status' => $booking->client->marital_status ?? '-',
            'address' => $booking->client->address ?? '-',
            'status' => $booking->client->status ?? 'unassigned',
            'status_label' => ucfirst(str_replace('_', ' ', $booking->client->status ?? 'unassigned')),
            'service_type' => $booking->client->service_type ?? '-',
            'counseling_type' => $booking->client->counseling_type ?? '-',
            'notes' => $booking->client->notes ?? '',
            'active_counselor' => $booking->client->pairings->where('status', 'active')->first()?->counselor ? [
                'name' => $booking->client->pairings->where('status', 'active')->first()->counselor->name,
                'specialization' => $booking->client->pairings->where('status', 'active')->first()->counselor->specialization,
            ] : null,
            'participants' => $booking->client->clientParticipants->pluck('nama_peserta')->values()->toArray(),
            'bookings' => $booking->client->bookings->map(fn($b) => [
                'id' => $b->id,
                'kategori' => $b->kategori,
                'status' => $b->status,
                'status_label' => ucfirst(str_replace('_', ' ', $b->status)),
                'tanggal_dibuat' => $b->tanggal_booking_dibuat ? $b->tanggal_booking_dibuat->locale('id')->isoFormat('D MMMM Y') : '-',
                'tanggal_dijadwalkan' => $b->tanggal_dijadwalkan ? $b->tanggal_dijadwalkan->locale('id')->isoFormat('D MMMM Y') : 'Belum Dijadwalkan',
                'counselor_name' => $b->counselor?->name,
                'staff_penguji_name' => $b->staffPenguji?->name,
                'notes' => $b->notes,
                'update_url' => route('bookings.update', $b),
            ])->values()->toArray(),
            'show_url' => route('clients.show', $booking->client),
            'edit_url' => route('clients.edit', $booking->client),
        ] : null;

        $companies = $booking->kategori === 'pending'
            ? Company::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('bookings.booking-session-detail', compact('booking', 'jamDibuat', 'jamSesi', 'startTime', 'endTime', 'sessionType', 'location', 'counselors', 'staffs', 'clientData', 'companies'));
    }

    /**
     * Form edit booking.
     */
    public function edit(Booking $booking)
    {
        if ($booking->kategori === 'psikotes') {
            return redirect()->route('psychotest-bookings.show', $booking);
        }

        $this->authorize('update', $booking);

        $booking->load(['participants']);
        $clients = Client::orderBy('name')->get();
        $counselors = Counselor::where('status', 'active')->orderBy('name')->get();
        $staffs = User::whereIn('role', ['staff', 'admin'])->orderBy('name')->get();

        return view('bookings.booking-reschedule-form', compact('booking', 'clients', 'counselors', 'staffs'));
    }

    /**
     * Update booking.
     */
    public function update(Request $request, Booking $booking)
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'kategori' => 'required|in:konseling,psikotes',
            'company_id' => 'nullable|exists:companies,id',
            'service_tier' => 'nullable|string|in:industri,non_industri_bakat_minat,non_industri_khusus',
            'service_package_key' => 'nullable|string|max:100',
            'tanggal_booking_dibuat' => 'nullable|date',
            'tanggal_dijadwalkan' => 'nullable|date',
            'status' => 'nullable|string|max:50',
            'staff_penguji_id' => 'nullable|exists:users,id',
            'staff_koreksi_id' => 'nullable|exists:users,id',
            'staff_pelapor_id' => 'nullable|exists:users,id',
            'counselor_id' => 'nullable|exists:counselors,id',
            'payment_transaction_id' => 'nullable|exists:payment_transactions,id',
            'notes' => 'nullable|string',
            'session_notes' => 'nullable|string',
            'participants' => 'nullable|array',
            'participants.*' => 'nullable|string|max:255',
            'start_time' => 'nullable|string',
            'end_time' => 'nullable|string',
            'session_type' => 'nullable|in:tatap_muka,online,whatsapp',
            'location' => 'nullable|string|max:255',
            'counseling_type' => $request->boolean('require_counseling_package')
                ? 'required|string|max:255'
                : 'nullable|string|max:255',
            'price' => 'nullable|numeric',
            'final_price' => 'nullable|numeric|min:0',
            'overtime_price' => 'nullable|numeric',
            'actual_duration_minutes' => 'nullable|integer|min:0',
            'is_overtime' => 'nullable|boolean',
            'payment_workflow_status' => 'nullable|string|max:60',
            'billing_scheme' => 'nullable|in:v,I,R,-',
            'va_number' => 'nullable|string|max:50',
            'finance_invoice_number' => 'nullable|string|max:100',
            'payment_proof_notes' => 'nullable|string|max:2000',
            'overtime_payment_status' => 'nullable|string|max:40',
            'overtime_finance_invoice_number' => 'nullable|string|max:100',
            'overtime_va_number' => 'nullable|string|max:50',
            'overtime_final_price' => 'nullable|numeric|min:0',
            'rescheduled_by' => 'nullable|in:client,psychologist',
            'audit_reason' => 'nullable|string|max:500',
        ], [
            'counseling_type.required' => 'Lengkapi 4 pilihan Paket Layanan (Jenis, Metode, Klien, Kategori) terlebih dahulu sebelum menyimpan booking.',
        ]);

        // Kunci perubahan finansial pada transaksi Lunas untuk non-Admin
        $isModifyingPaid = $booking->isModifyingPaidFinancials($validated);
        if ($booking->isFinancialLockedFor(auth()->user()) && $isModifyingPaid) {
            abort(403, 'Transaksi yang sudah berstatus Lunas tidak dapat diubah nominal atau status pembayarannya oleh non-Admin.');
        }

        // Konfirmasi UC PSC (Opsi A): tidak ada diskon/penurunan harga manual dan tidak wajib ketik audit_reason
        // (seluruh perubahan tetap tercatat otomatis di Log Aktivitas Users).
        unset(
            $validated['audit_reason'],
            $validated['final_price'],
            $validated['overtime_final_price'],
            $validated['finance_invoice_number'],
            $validated['va_number'],
            $validated['payment_proof_notes'],
            $validated['overtime_finance_invoice_number'],
            $validated['overtime_va_number']
        );

        // Tanggal formulir masuk / pembuatan booking bersifat beku (immutable) setelah tercatat
        $validated['tanggal_booking_dibuat'] = $booking->tanggal_booking_dibuat
            ? $booking->tanggal_booking_dibuat->format('Y-m-d')
            : ($booking->clientForm?->created_at?->toDateString() ?? now()->toDateString());
        $validated['status'] = $validated['status'] ?? $booking->status ?? 'data_masuk';
        if ($request->has('counseling_type')) {
            $validated['service_package_name'] = trim((string) $request->input('counseling_type')) ?: null;
            if ($validated['service_package_name'] === null && !$request->filled('price')) {
                $validated['price'] = null;
                $validated['overtime_price'] = null;
            }
        }

        // Sinkronisasi start_time / end_time ke session_start / session_end
        if ($request->has('start_time')) {
            $validated['session_start'] = $request->input('start_time') ?: null;
        }
        if ($request->has('end_time')) {
            $validated['session_end'] = $request->input('end_time') ?: null;
        }

        // Sinkronisasi otomatis status konseling dengan kelengkapan jadwal (tanggal + jam mulai + psikolog)
        if ($validated['kategori'] === 'konseling') {
            $effectiveDate = array_key_exists('tanggal_dijadwalkan', $validated)
                ? $validated['tanggal_dijadwalkan']
                : $booking->tanggal_dijadwalkan;
            $effectiveStart = array_key_exists('session_start', $validated)
                ? $validated['session_start']
                : $booking->session_start;
            $effectiveCounselor = array_key_exists('counselor_id', $validated)
                ? $validated['counselor_id']
                : $booking->counselor_id;
            $hasFullSchedule = !empty($effectiveDate) && !empty($effectiveStart) && !empty($effectiveCounselor);
            $statusExplicitlyChanged = $request->filled('status') && $validated['status'] !== $booking->status;

            if ($hasFullSchedule && in_array($validated['status'], ['data_masuk', 'waiting_list', 'menunggu_konfirmasi'], true) && !$statusExplicitlyChanged) {
                $validated['status'] = 'terjadwal_gocal';
            } elseif (!$hasFullSchedule && in_array($validated['status'], ['terjadwal_gocal', 'reminder_h1'], true) && !$statusExplicitlyChanged) {
                $validated['status'] = (!empty($effectiveDate) || !empty($effectiveCounselor)) ? 'waiting_list' : 'data_masuk';
            }
        }

        // Deteksi Reschedule Konseling: jika reschedule < 24 jam atau saat sesi dan sudah lunas => HANGUS & BAYAR ULANG
        $forfeitNotice = null;
        $wasPending = $booking->kategori === 'pending';
        $oldDateStr = $booking->tanggal_dijadwalkan ? $booking->tanggal_dijadwalkan->format('Y-m-d') : null;
        $newDateStr = !empty($validated['tanggal_dijadwalkan']) ? Carbon::parse($validated['tanggal_dijadwalkan'])->format('Y-m-d') : $oldDateStr;
        $oldStartStr = $booking->session_start ? substr($booking->session_start, 0, 5) : null;
        $newStartStr = !empty($validated['session_start']) ? substr($validated['session_start'], 0, 5) : $oldStartStr;

        $isScheduleChanged = ($oldDateStr && $newDateStr && $oldDateStr !== $newDateStr)
            || ($oldStartStr && $newStartStr && $oldStartStr !== $newStartStr);

        $isReschedulableStatus = !in_array($booking->status, ['perlu_bayar_overtime', 'perlu_sesi_lanjutan', 'selesai', 'batal'], true);
        $isNonScheduleCard = in_array($request->input('submitted_card'), ['step-1', 'card-paket-layanan', 'step-3', 'card-status-pembayaran', 'step-4', 'card-status-layanan'], true);

        if ($booking->kategori === 'konseling' && $isScheduleChanged && $oldDateStr && $isReschedulableStatus && !$isNonScheduleCard) {
            $originalSessionAt = Carbon::parse($oldDateStr . ' ' . ($oldStartStr ?: '09:00'));
            $rescheduledBy = $validated['rescheduled_by'] ?? 'client';
            $validated['rescheduled_at'] = now();
            $validated['rescheduled_by'] = $rescheduledBy;

            $hoursBeforeSession = now()->diffInMinutes($originalSessionAt, false) / 60;
            $effectiveScheme = $validated['billing_scheme'] ?? $booking->billing_scheme;
            $isInternalScheme = $effectiveScheme === 'I';
            if ($hoursBeforeSession < 24 && ($booking->isPaid() || $isInternalScheme)) {
                if ($rescheduledBy === 'psychologist') {
                    $forfeitNotice = ' Jadwal diperbarui atas permintaan Psikolog — pembayaran klien tetap aman (tidak hangus).';
                } elseif ($isInternalScheme) {
                    $validated['is_payment_forfeited'] = true;
                    $validated['forfeited_amount'] = $booking->final_price ?? $booking->price ?? 0;
                    $validated['forfeited_reason'] = 'Reschedule mendadak oleh klien Internal UC (< 24 jam) — masuk Rekap Bulanan (I)';
                    $forfeitNotice = ' Perhatian: Reschedule dilakukan < 24 jam oleh klien Internal UC (I), sehingga biaya penalti reschedule otomatis ikut masuk ke Rekap Bulanan (I).';
                } else {
                    $validated['is_payment_forfeited'] = true;
                    $validated['forfeited_amount'] = $booking->final_price ?? $booking->price ?? 0;
                    $validated['forfeited_reason'] = 'Reschedule mendadak oleh klien (< 24 jam sebelum sesi atau saat sesi berlangsung)';
                    $validated['payment_workflow_status'] = 'draft_ke_finance';
                    $validated['va_number'] = null;
                    $validated['finance_invoice_number'] = null;
                    $validated['paid_at'] = null;
                    $forfeitNotice = ' Perhatian: Reschedule dilakukan < 24 jam oleh klien / saat sesi berlangsung, sehingga pembayaran sebelumnya HANGUS dan tagihan baru perlu diajukan ke UC Finance.';
                }
            }
        }

        // Catat paid_at otomatis bila status berubah ke lunas
        if (isset($validated['payment_workflow_status'])) {
            if (in_array($validated['payment_workflow_status'], ['lunas', 'lunas_overtime'], true) && !$booking->paid_at && empty($forfeitNotice)) {
                $validated['paid_at'] = now();
            } elseif (!in_array($validated['payment_workflow_status'], ['lunas', 'lunas_overtime'], true)) {
                $validated['paid_at'] = null;
            }
        }

        // Kalkulasi otomatis durasi & overtime konseling kelipatan blok 60 mnt setelah toleransi 30 mnt (> 90 mnt).
        $startTime = array_key_exists('session_start', $validated) ? $validated['session_start'] : $booking->session_start;
        $endTime = array_key_exists('session_end', $validated) ? $validated['session_end'] : $booking->session_end;
        if ($validated['kategori'] === 'konseling' && $startTime && $endTime) {
            $sh = (int) substr((string) $startTime, 0, 2);
            $sm = (int) substr((string) $startTime, 3, 2);
            $eh = (int) substr((string) $endTime, 0, 2);
            $em = (int) substr((string) $endTime, 3, 2);
            $totalMins = ($eh * 60 + $em) - ($sh * 60 + $sm);
            if ($totalMins < 0) {
                $totalMins += 1440;
            }
            if ($totalMins > 0) {
                $validated['actual_duration_minutes'] = $totalMins;
                $standard = (int) ($booking->session_duration_standard ?: 60);
                // Rule UC PSC: 1 sesi = 60 mnt + toleransi 30 mnt (>90 mnt), lalu kelipatan blok 60 mnt
                $otUnits = ($totalMins > ($standard + 30))
                    ? Booking::calculateOvertimeUnits($totalMins, $standard)
                    : 0;
                if ($otUnits > 0) {
                    $validated['is_overtime'] = true;
                    $validated['overtime_minutes'] = $totalMins - $standard;
                    $validated['overtime_units'] = $otUnits;
                    $effectiveScheme = $validated['billing_scheme'] ?? $booking->billing_scheme ?? 'v';
                    $incomingOtStatus = $validated['overtime_payment_status'] ?? $booking->overtime_payment_status;
                    if ($effectiveScheme === '-') {
                        $validated['overtime_payment_status'] = 'lunas';
                    } elseif (empty($incomingOtStatus) || $incomingOtStatus === 'tidak_ada') {
                        $validated['overtime_payment_status'] = 'menunggu_nota';
                    }
                } else {
                    $validated['is_overtime'] = false;
                    $validated['overtime_minutes'] = 0;
                    $validated['overtime_units'] = 0;
                    $validated['overtime_payment_status'] = 'tidak_ada';
                    $validated['overtime_final_price'] = null;
                    $validated['overtime_finance_invoice_number'] = null;
                    $validated['overtime_va_number'] = null;
                }
            }
        } elseif ($validated['kategori'] === 'konseling' && array_key_exists('session_end', $validated) && empty($endTime)) {
            $validated['actual_duration_minutes'] = 0;
            $validated['is_overtime'] = false;
            $validated['overtime_minutes'] = 0;
            $validated['overtime_units'] = 0;
            $validated['overtime_payment_status'] = 'tidak_ada';
            $validated['overtime_final_price'] = null;
            $validated['overtime_finance_invoice_number'] = null;
            $validated['overtime_va_number'] = null;
        }

        if ($wasPending && $validated['kategori'] === 'psikotes' && in_array($validated['status'], ['data_masuk', 'waiting_list', 'menunggu_konfirmasi'], true)) {
            $validated['status'] = 'baru';
        }

        $classifiedPsychotestPkg = null;
        if ($wasPending && $validated['kategori'] === 'psikotes' && !empty($validated['service_tier']) && !empty($validated['service_package_key'])) {
            $tier = $validated['service_tier'];
            $pkgKey = $validated['service_package_key'];
            $pkgInfo = config("service_catalog.psikotes.{$tier}.packages.{$pkgKey}");
            if (is_array($pkgInfo)) {
                $unitPrice = (float) ($pkgInfo['price'] ?? 0);
                if ($tier === 'industri') {
                    $pkgName = "Industri {$pkgInfo['format']} {$pkgInfo['level']} ({$pkgInfo['kategori']})";
                } elseif ($tier === 'non_industri_bakat_minat') {
                    $pkgName = "Non-Industri {$pkgInfo['format']} ({$pkgInfo['kategori']})";
                } else {
                    $pkgName = trim(($pkgInfo['format'] ?? '') . ' ' . ($pkgInfo['kategori'] ?? ''));
                }
                $validated['service_package_name'] = "{$pkgName} (1)";
                $validated['price'] = $unitPrice;
                $classifiedPsychotestPkg = [
                    'service_tier' => $tier,
                    'service_package_key' => $pkgKey,
                    'service_package_name' => $pkgName,
                    'quantity' => 1,
                    'unit_price' => $unitPrice,
                    'subtotal_price' => $unitPrice,
                ];
            }
        }

        $classifiedCompany = null;
        if ($wasPending && $validated['kategori'] === 'psikotes' && !empty($validated['company_id'])) {
            $classifiedCompany = Company::find($validated['company_id']);
            if ($classifiedCompany) {
                $validated['company_id'] = $classifiedCompany->id;
                if (empty($booking->pic_name) && !empty($classifiedCompany->pic_name)) {
                    $validated['pic_name'] = $classifiedCompany->pic_name;
                }
            }
        }

        $booking->update($validated);

        if ($booking->kategori === 'psikotes') {
            if ($classifiedCompany) {
                if ($booking->client && empty(trim((string) $booking->client->company_name))) {
                    $booking->client->update(['company_name' => $classifiedCompany->name]);
                }
                if ($booking->clientForm && empty(trim((string) $booking->clientForm->company_name))) {
                    $booking->clientForm->update(['company_name' => $classifiedCompany->name]);
                }
            }

            $createdServiceItem = null;
            if ($classifiedPsychotestPkg) {
                $createdServiceItem = $booking->serviceItems()->firstOrCreate(
                    [
                        'service_tier' => $classifiedPsychotestPkg['service_tier'],
                        'service_package_key' => $classifiedPsychotestPkg['service_package_key'],
                    ],
                    $classifiedPsychotestPkg
                );
            }

            if ($wasPending && $booking->candidates()->doesntExist()) {
                $booking->loadMissing(['client', 'clientForm']);
                $candForm = $booking->clientForm;
                $booking->candidates()->create([
                    'client_id' => $booking->client_id,
                    'client_form_id' => $candForm?->id,
                    'booking_service_item_id' => $createdServiceItem?->id,
                    'candidate_name' => $candForm?->client_name ?? $booking->client?->name ?? 'Kandidat',
                    'target_position' => $candForm?->answers['posisi_dituju'] ?? ($candForm?->answers['tujuan_asesmen'] ?? null),
                    'attendance_status' => 'pending',
                    'assigned_psikolog_id' => (!$booking->isSpecialNonIndustri() && $booking->counselor_id) ? $booking->counselor_id : null,
                ]);
            }

            if ($booking->status === 'batal') {
                ClientForm::where('booking_id', $booking->id)->update([
                    'booking_id' => null,
                    'booking_status' => 'belum_dibooking',
                    'followup_status' => ClientForm::FOLLOWUP_KONFIRMASI_JADWAL,
                ]);
            }

            if ($isScheduleChanged || $wasPending || $booking->status === 'batal') {
                app(PsychotestSlaService::class)->recalculateForBooking(
                    $booking,
                    [],
                    $oldDateStr ? Carbon::parse($oldDateStr) : null
                );
            }
        }

        // Sinkronisasi otomatis followup_status formulir menjadi sudah_dibooking saat sesi dijadwalkan/aktif
        if ($booking->status !== 'batal' && (
            !empty($booking->tanggal_dijadwalkan)
            || !in_array($booking->status, ['data_masuk', 'belum_assign'], true)
            || ($wasPending && $booking->kategori === 'psikotes')
        )) {
            app(IncomingFormNotificationService::class)->syncBookedFromBooking($booking, auth()->id());
        } elseif ($booking->status === 'batal' && $booking->kategori !== 'psikotes') {
            app(IncomingFormNotificationService::class)->revertBookedForBooking($booking->id);
        }

        // Sinkronisasi Google Calendar jika Konseling memasuki status terkonfirmasi atau di-reschedule/batal
        app(GoogleCalendarService::class)->syncBooking($booking);

        if ($request->filled('counseling_type')) {
            $booking->client?->update([
                'counseling_type' => $request->input('counseling_type'),
            ]);
        }

        // Update peserta hanya bila field participants dikirim oleh form
        if ($request->has('participants')) {
            $booking->participants()->delete();
            if (!empty($validated['participants'])) {
                foreach ($validated['participants'] as $nama) {
                    if (trim((string) $nama) !== '') {
                        BookingParticipant::create([
                            'booking_id' => $booking->id,
                            'nama_peserta' => trim((string) $nama),
                        ]);
                    }
                }
            }
        }

        $cardMessages = [
            'card-paket-layanan' => 'Paket layanan berhasil diperbarui dan disimpan.',
            'step-1' => 'Paket layanan berhasil diperbarui dan disimpan.',
            'card-penugasan-pelaksana' => 'Penjadwalan dan penugasan psikolog berhasil diperbarui.',
            'card-jadwal-sesi' => 'Penjadwalan dan penugasan psikolog berhasil diperbarui.',
            'step-2' => 'Penjadwalan dan penugasan psikolog berhasil diperbarui.',
            'card-status-pembayaran' => 'Status pembayaran finance berhasil diperbarui.',
            'step-3' => 'Status pembayaran finance berhasil diperbarui.',
            'card-status-layanan' => 'Status layanan dan catatan booking berhasil disimpan.',
            'step-4' => 'Status layanan dan catatan booking berhasil disimpan.',
        ];
        $submittedCard = $request->input('submitted_card', '');
        $successMsg = ($cardMessages[$submittedCard] ?? 'Booking berhasil diperbarui.') . ($forfeitNotice ?? '');

        if ($wasPending && $booking->kategori === 'psikotes') {
            $booking->client?->update(['service_type' => 'psikotes']);
            return redirect()->route('psychotest-bookings.show', $booking)
                ->with('success', 'Booking berhasil diklasifikasikan ke Layanan Psikotes.');
        }

        if ($wasPending && $booking->kategori === 'konseling') {
            $booking->client?->update(['service_type' => 'konseling']);
            return $this->redirectAfterMutation(
                $request,
                'konseling',
                'success',
                'Booking berhasil diklasifikasikan ke Layanan Konseling.',
                ['updated_card' => $submittedCard]
            );
        }

        return $this->redirectAfterMutation(
            $request,
            (string) $booking->kategori,
            'success',
            $successMsg,
            ['updated_card' => $submittedCard]
        );
    }

    /**
     * Hapus booking beserta pembersihan event GCal, relasi form, dan antrean SLA terkait.
     */
    public function destroy(Request $request, Booking $booking)
    {
        $this->authorize('delete', $booking);

        if ($booking->isFinancialLockedFor(auth()->user())) {
            abort(403, 'Booking yang sudah berstatus Lunas tidak dapat dihapus oleh non-Admin.');
        }

        $request->validate([
            'audit_reason' => 'nullable|string|max:500',
        ]);

        $kategori = $booking->kategori;
        $oldDate = $booking->tanggal_dijadwalkan ? Carbon::parse($booking->tanggal_dijadwalkan) : null;
        $oldPsychIds = $kategori === 'psikotes'
            ? $booking->candidates()->pluck('assigned_psikolog_id')->filter()->unique()->values()->all()
            : [];

        app(GoogleCalendarService::class)->deleteBookingEvents($booking);

        ClientForm::where('booking_id', $booking->id)->update([
            'booking_id' => null,
            'booking_status' => 'belum_dibooking',
            'followup_status' => ClientForm::FOLLOWUP_KONFIRMASI_JADWAL,
        ]);

        $booking->delete();

        if ($kategori === 'psikotes' && $oldDate && !empty($oldPsychIds)) {
            $slaService = app(PsychotestSlaService::class);
            foreach ($oldPsychIds as $counselorId) {
                $slaService->recalculatePsychologistDay((int) $counselorId, $oldDate);
            }
        }

        return $this->redirectAfterMutation($request, (string) $kategori, 'success', 'Booking berhasil dihapus.');
    }

    /**
     * Redirect setelah mutasi booking agar tetap berada di tab dan filter aktif saat berasal dari modal.
     */
    private function redirectAfterMutation(
        Request $request,
        string $kategori,
        string $flashKey,
        string $flashMessage,
        array $extraFlash = []
    ): \Illuminate\Http\RedirectResponse {
        $validCounselingTabs = [
            'belum_dibooking',
            'menunggu_jadwal',
            'terbooking',
            'sedang_berjalan',
            'belum_bayar',
            'selesai',
        ];
        $returnTab = trim((string) $request->input('return_tab', ''));

        if ($kategori === 'konseling' && in_array($returnTab, $validCounselingTabs, true)) {
            $counselingPath = parse_url(route('bookings.counseling'), PHP_URL_PATH) ?: '/layanan-konseling';
            $previousUrl = url()->previous();
            $query = [];

            if ($previousUrl && parse_url($previousUrl, PHP_URL_PATH) === $counselingPath) {
                $previousQuery = parse_url($previousUrl, PHP_URL_QUERY);
                if (is_string($previousQuery) && $previousQuery !== '') {
                    parse_str($previousQuery, $query);
                    unset($query['open_detail'], $query['open_booking'], $query['client_id']);
                }
            }

            $query['tab'] = $returnTab;
            $response = redirect()->route('bookings.counseling', $query)->with($flashKey, $flashMessage);
        } elseif ($request->filled('from_modal')) {
            $response = redirect()->back()->with($flashKey, $flashMessage);
        } else {
            $response = redirect()
                ->route($kategori === 'psikotes' ? 'bookings.psychotest' : 'bookings.counseling')
                ->with($flashKey, $flashMessage);
        }

        foreach ($extraFlash as $key => $value) {
            $response->with($key, $value);
        }

        return $response;
    }

    /**
     * Tentukan status awal konseling sesuai ketersediaan jadwal dan konselor (PRD 5.1).
     */
    private function resolveFollowUpCounselingStatus(?string $scheduledDate, ?int $counselorId): string
    {
        if (!empty($scheduledDate) && !empty($counselorId)) {
            return 'menunggu_konfirmasi';
        }
        if (!empty($scheduledDate) || !empty($counselorId)) {
            return 'waiting_list';
        }

        return 'data_masuk';
    }

    /**
     * Simpan realisasi sesi (jam masuk, jam keluar, catatan pasca-sesi).
     */
    public function storeRealisasi(Request $request, Booking $booking)
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'session_start'             => 'required|date_format:H:i',
            'session_end'               => 'required|date_format:H:i|after:session_start',
            'session_duration_standard' => 'nullable|integer|min:1|max:480',
            'session_notes'             => 'nullable|string|max:2000',
            'session_type'              => 'nullable|in:tatap_muka,online,whatsapp',
            'location'                  => 'nullable|string|max:255',
            'status'                    => 'nullable|string|max:50',
        ]);

        // Hitung overtime kelipatan blok 60 mnt setelah masa toleransi 30 menit (total > 90 mnt untuk standar 60 mnt, Opsi A)
        [$sh, $sm] = explode(':', $validated['session_start']);
        [$eh, $em] = explode(':', $validated['session_end']);
        $totalMinutes   = ((int)$eh * 60 + (int)$em) - ((int)$sh * 60 + (int)$sm);
        $standard       = (int)($validated['session_duration_standard'] ?? $booking->session_duration_standard ?? 60);
        $overtimeUnits  = Booking::calculateOvertimeUnits(max(0, $totalMinutes), $standard);
        $isOvertime     = $overtimeUnits > 0;
        $overtimeMinutes = $isOvertime ? max(0, $totalMinutes - $standard) : 0;

        $needsFollowUp = $request->boolean('needs_followup');
        $fallbackStatus = $isOvertime ? 'perlu_bayar_overtime' : ($needsFollowUp ? 'perlu_sesi_lanjutan' : $booking->status);

        $booking->update([
            'session_start'             => $validated['session_start'],
            'session_end'               => $validated['session_end'],
            'session_duration_standard' => $standard,
            'actual_duration_minutes'   => max(0, $totalMinutes),
            'is_overtime'               => $isOvertime,
            'overtime_minutes'          => $overtimeMinutes,
            'overtime_units'            => $overtimeUnits,
            'overtime_payment_status'   => $isOvertime
                ? ($booking->overtime_payment_status === 'tidak_ada' ? 'menunggu_nota' : $booking->overtime_payment_status)
                : 'tidak_ada',
            'session_notes'             => $validated['session_notes'] ?? null,
            'session_type'              => $validated['session_type'] ?? null,
            'location'                  => $validated['location'] ?? null,
            'status'                    => $validated['status'] ?? $fallbackStatus,
        ]);

        // Jika diminta follow-up, buat booking lanjutan dengan status resmi PRD 5.1
        if ($needsFollowUp) {
            $followUp = Booking::create([
                'client_id'               => $booking->client_id,
                'kategori'                => $booking->kategori,
                'service_tier'            => $booking->service_tier,
                'service_package_key'     => $booking->service_package_key,
                'service_package_name'    => $booking->service_package_name,
                'price'                   => $booking->price,
                'overtime_price'          => $booking->overtime_price,
                'tanggal_booking_dibuat'  => now()->toDateString(),
                'session_type'            => $booking->session_type,
                'location'                => $booking->location,
                'status'                  => $booking->kategori === 'psikotes'
                    ? 'baru'
                    : $this->resolveFollowUpCounselingStatus(null, $booking->counselor_id),
                'follow_up_of_booking_id' => $booking->id,
                'counselor_id'            => $booking->counselor_id,
                'staff_penguji_id'        => $booking->staff_penguji_id,
            ]);
            app(GoogleCalendarService::class)->syncBooking($followUp);
        }

        return redirect()->back()->with('success', 'Realisasi sesi berhasil disimpan.' .
            ($overtimeMinutes > 0 ? " Overtime: {$overtimeMinutes} menit ({$overtimeUnits}x tarif)." : ''));
    }

    /**
     * Buat booking tindak lanjut (follow-up) dari sesi konseling sebelumnya.
     */
    public function createFollowUp(Request $request, Booking $booking)
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'tanggal_dijadwalkan' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $scheduledDate = $validated['tanggal_dijadwalkan'] ?? null;
        $followUpStatus = $booking->kategori === 'psikotes'
            ? 'baru'
            : $this->resolveFollowUpCounselingStatus($scheduledDate, $booking->counselor_id);

        if ($booking->kategori === 'konseling' && !in_array($booking->status, ['perlu_bayar_overtime', 'batal', 'perlu_sesi_lanjutan'], true)) {
            $booking->update(['status' => 'perlu_sesi_lanjutan']);
        }

        $followUp = Booking::create([
            'client_id' => $booking->client_id,
            'kategori' => $booking->kategori,
            'service_tier' => $booking->service_tier,
            'service_package_key' => $booking->service_package_key,
            'service_package_name' => $booking->service_package_name,
            'price' => $booking->price,
            'overtime_price' => $booking->overtime_price,
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => $scheduledDate,
            'session_type' => $booking->session_type,
            'location' => $booking->location,
            'status' => $followUpStatus,
            'follow_up_of_booking_id' => $booking->id,
            'counselor_id' => $booking->counselor_id,
            'notes' => $validated['notes'] ?? null,
        ]);

        app(GoogleCalendarService::class)->syncBooking($followUp);

        return redirect()->route('bookings.show', $followUp)
            ->with('success', 'Sesi lanjutan (follow-up) berhasil dibuat.');
    }

    /**
     * Tetapkan jadwal dan paket layanan resmi dari formulir pendaftaran klien.
     */
    public function scheduleFromForm(Request $request, ClientForm $clientForm)
    {
        $this->authorize('create', Booking::class);

        $validated = $request->validate([
            'kategori' => 'required|string|in:konseling,psikotes',
            'service_tier' => 'required|string',
            'service_package_key' => 'required|string',
            'tanggal_dijadwalkan' => 'required|date',
            'session_start' => 'required|string',
            'session_end' => 'required|string',
            'session_type' => 'required|string|in:offline,online,tatap_muka',
            'location' => 'nullable|string|max:255',
            'counselor_id' => 'nullable|exists:counselors,id',
            'staff_penguji_id' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
        ]);

        $kategori = $validated['kategori'];
        $tier = $validated['service_tier'];
        $packageKey = $validated['service_package_key'];
        $catalog = config('service_catalog');

        $packageName = '';
        $price = 0;
        $overtimePrice = 0;

        if ($kategori === 'konseling') {
            $parts = explode('_', $packageKey);
            $tierKey = $tier;
            $klien = $parts[1] ?? 'wni';
            $kat = $parts[2] ?? 'umum';
            if (isset($parts[3])) {
                $kat .= '_' . $parts[3];
            }

            $pkgInfo = $catalog['konseling']['tiers'][$tierKey][$klien][$kat] ?? null;
            if ($pkgInfo) {
                $tierLabel = $catalog['konseling']['tiers'][$tierKey]['label'] ?? ucfirst($tierKey);
            $packageName = (str_starts_with($tierLabel, 'Konseling') ? $tierLabel : "Konseling {$tierLabel}") . " - " . strtoupper($klien) . " (" . ucwords(str_replace('_', ' ', $kat)) . ")";
                $price = $pkgInfo['price'] ?? 0;
                $overtimePrice = $pkgInfo['overtime'] ?? $price;
            } else {
                $packageName = "Konseling " . ucfirst($tier);
                $price = 525000;
                $overtimePrice = 525000;
            }
        } else {
            // Psikotes
            if ($tier === 'industri') {
                $pkgInfo = $catalog['psikotes']['industri']['packages'][$packageKey] ?? null;
                if ($pkgInfo) {
                    $packageName = "Psikotes Industri " . ($pkgInfo['format'] ?? '') . " " . ($pkgInfo['level'] ?? '') . " (" . ($pkgInfo['kategori'] ?? '') . ")";
                    $price = $pkgInfo['price'] ?? 0;
                }
            } elseif ($tier === 'non_industri_bakat_minat') {
                $pkgInfo = $catalog['psikotes']['non_industri_bakat_minat']['packages'][$packageKey] ?? null;
                if ($pkgInfo) {
                    $packageName = "Psikotes Non-Industri " . ($pkgInfo['format'] ?? '') . " (" . ($pkgInfo['kategori'] ?? '') . ")";
                    $price = $pkgInfo['price'] ?? 0;
                }
            } elseif ($tier === 'non_industri_khusus') {
                $pkgInfo = $catalog['psikotes']['non_industri_khusus']['packages'][$packageKey] ?? null;
                if ($pkgInfo) {
                    $packageName = "Psikotes Khusus " . ($pkgInfo['label'] ?? $packageKey);
                    $price = $pkgInfo['price'] ?? 0;
                }
            }

            if (!$packageName) {
                $packageName = "Psikotes " . ucwords(str_replace('_', ' ', $tier));
            }
        }

        // Cari atau inisialisasi Booking dengan signature resmi
        $booking = $clientForm->booking;
        if (!$booking) {
            if (!$clientForm->client) {
                abort(404, 'Data klien untuk formulir ini tidak ditemukan.');
            }
            $booking = Booking::createInitialForForm(
                $clientForm->client,
                $clientForm->form_type,
                $clientForm->service_preference,
                $clientForm->id
            );
        }

        $sessionTypeMapped = ($validated['session_type'] === 'offline' || $validated['session_type'] === 'tatap_muka') ? 'tatap_muka' : 'online';
        $targetStatus = $kategori === 'konseling'
            ? (!empty($validated['counselor_id']) ? 'menunggu_konfirmasi' : 'waiting_list')
            : 'baru';

        $booking->update([
            'client_form_id' => $clientForm->id,
            'kategori' => $kategori,
            'service_tier' => $tier,
            'service_package_key' => $packageKey,
            'service_package_name' => $packageName,
            'price' => $price,
            'overtime_price' => $overtimePrice,
            'tanggal_dijadwalkan' => $validated['tanggal_dijadwalkan'],
            'session_start' => $validated['session_start'],
            'session_end' => $validated['session_end'],
            'session_type' => $sessionTypeMapped,
            'location' => !empty($validated['location']) ? $validated['location'] : ($sessionTypeMapped === 'tatap_muka' ? 'Ruang 2133' : 'Online Video Conference'),
            'counselor_id' => !empty($validated['counselor_id']) ? $validated['counselor_id'] : null,
            'staff_penguji_id' => !empty($validated['staff_penguji_id']) ? $validated['staff_penguji_id'] : null,
            'notes' => !empty($validated['notes']) ? $validated['notes'] : null,
            'status' => $targetStatus,
        ]);

        $clientForm->booking_id = $booking->id;
        $clientForm->booking_status = 'sudah_dibooking';
        $clientForm->followup_status = ClientForm::FOLLOWUP_SUDAH_DIBOOKING;
        $clientForm->followed_up_by = auth()->id();
        $clientForm->followed_up_at = now();
        $clientForm->save();

        if (auth()->user()) {
            app(IncomingFormNotificationService::class)->markReadForUser(auth()->user(), $clientForm->id);
        }

        if ($booking->client) {
            $clientUpdates = ['service_type' => $kategori];
            if ($kategori === 'konseling') {
                $clientUpdates['counseling_type'] = $packageName;
            }
            if ($booking->client->status === 'unassigned') {
                $clientUpdates['status'] = (!empty($validated['counselor_id']) || !empty($validated['staff_penguji_id']) || !empty($validated['tanggal_dijadwalkan']))
                    ? 'assigned'
                    : 'unassigned';
            }
            $booking->client->update($clientUpdates);
        }

        if ($kategori === 'psikotes') {
            $serviceItem = $booking->serviceItems()->firstOrCreate(
                ['service_tier' => $tier, 'service_package_key' => $packageKey],
                [
                    'service_package_name' => $packageName,
                    'quantity' => 1,
                    'unit_price' => $price,
                    'subtotal_price' => $price,
                ]
            );

            $isSpecial = $booking->isSpecialNonIndustri();
            $assignedPsikologId = (!$isSpecial && !empty($validated['counselor_id'])) ? (int) $validated['counselor_id'] : null;

            $booking->candidates()->firstOrCreate(
                ['client_form_id' => $clientForm->id],
                [
                    'client_id' => $clientForm->client_id,
                    'booking_service_item_id' => $serviceItem->id,
                    'candidate_name' => $clientForm->client_name ?: ($booking->client?->name ?? 'Kandidat'),
                    'target_position' => $clientForm->answers['posisi_dituju'] ?? ($clientForm->answers['tujuan_asesmen'] ?? null),
                    'attendance_status' => 'pending',
                    'assigned_psikolog_id' => $assignedPsikologId,
                ]
            );

            if ($assignedPsikologId) {
                BookingAssignee::firstOrCreate([
                    'booking_id' => $booking->id,
                    'role_type' => 'psikolog',
                    'counselor_id' => $assignedPsikologId,
                ]);
            }
            if (!$isSpecial && !empty($validated['staff_penguji_id'])) {
                BookingAssignee::firstOrCreate([
                    'booking_id' => $booking->id,
                    'role_type' => 'tester',
                    'user_id' => (int) $validated['staff_penguji_id'],
                ]);
            }

            app(PsychotestSlaService::class)->recalculateForBooking($booking);
        }

        app(GoogleCalendarService::class)->syncBooking($booking);

        return redirect()->back()->with('success', "Jadwal & Paket Layanan berhasil ditetapkan: {$packageName}.");
    }
}
