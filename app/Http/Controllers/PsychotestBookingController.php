<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\BookingParticipant;
use App\Models\BookingServiceItem;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Company;
use App\Models\Counselor;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GoogleCalendarService;
use App\Services\IncomingFormNotificationService;
use App\Services\PsychotestSlaService;
use App\Services\PsychotestWorkflowService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PsychotestBookingController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly PsychotestSlaService $slaService,
        private readonly PsychotestWorkflowService $workflowService,
        private readonly GoogleCalendarService $gcalService
    ) {
    }

    public function create(Request $request)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat membuat booking psikotes.');
        }

        $companies = Company::where('is_active', true)->orderBy('name')->get();
        $unbookedForms = ClientForm::with('client')
            ->whereIn('form_type', ['industri', 'non_industri', 'biography_en'])
            ->where(function ($q) {
                $q->where('booking_status', 'belum_dibooking')
                    ->orWhereNull('booking_id');
            })
            ->latest()
            ->get()
            ->filter(fn (ClientForm $f) => $f->isEligibleForPsychotestQueue())
            ->values();

        // Daftar klien konseling terdaftar untuk layanan Konseling Psikotes (SSCT - EPPS) tanpa isi FRH psikotes ulang
        $counselingClients = Client::query()
            ->where(function ($q) {
                $q->whereHas('bookings', fn ($bq) => $bq->where('kategori', 'konseling'))
                    ->orWhereHas('clientForms', fn ($fq) => $fq->whereIn('form_type', ['anak', 'dewasa', 'pra_nikah', 'pernikahan']));
            })
            ->with(['bookings' => fn ($q) => $q->where('kategori', 'konseling')->latest('tanggal_dijadwalkan')->limit(1)])
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email', 'created_at']);

        // Saran autocomplete Nama PIC dari riwayat booking psikotes & perusahaan
        $existingPicNames = Booking::where('kategori', 'psikotes')
            ->whereNotNull('pic_name')
            ->where('pic_name', '!=', '')
            ->pluck('pic_name')
            ->merge(
                Company::whereNotNull('pic_name')
                    ->where('pic_name', '!=', '')
                    ->pluck('pic_name')
            )
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $counselors = Counselor::where('status', 'active')->orderBy('name')->get();
        $staffs = User::where('role', 'staff')->orderBy('name')->get();
        $catalog = config('service_catalog.psikotes');

        $preselectedCompanyId = $request->filled('company_id') ? (int) $request->query('company_id') : null;
        $preselectedCompany = $preselectedCompanyId ? $companies->firstWhere('id', $preselectedCompanyId) : null;

        $preselectedFormId = $request->filled('form_id') ? (int) $request->query('form_id') : null;
        $preselectedForm = $preselectedFormId ? $unbookedForms->firstWhere('id', $preselectedFormId) : null;

        $formCompanyName = $preselectedForm
            ? trim((string) ($preselectedForm->company_name ?: ($preselectedForm->client?->getRawOriginal('company_name') ?? '')))
            : '';

        $defaultMode = 'industri';
        if ($preselectedForm && ($preselectedForm->form_type === 'non_industri' || ($preselectedForm->form_type === 'biography_en' && $formCompanyName === ''))) {
            $defaultMode = 'non_industri';
        }
        if (!$preselectedCompany && $formCompanyName !== '') {
            $preselectedCompany = $companies->first(
                fn ($c) => mb_strtolower(trim((string) $c->name)) === mb_strtolower($formCompanyName)
            );
        }

        return view('bookings.psychotest-create', compact(
            'companies',
            'unbookedForms',
            'counselingClients',
            'existingPicNames',
            'counselors',
            'staffs',
            'catalog',
            'preselectedCompany',
            'preselectedForm',
            'defaultMode'
        ));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat membuat booking psikotes.');
        }

        $validated = $request->validate([
            'mode' => 'required|in:industri,non_industri',
            'company_id' => 'nullable|required_if:mode,industri|exists:companies,id',
            'pic_name' => 'nullable|string|max:255',
            'tanggal_dijadwalkan' => 'required|date',
            'session_start' => 'nullable|string',
            'session_end' => 'nullable|string',
            'session_type' => 'required|in:tatap_muka,online',
            'location' => 'nullable|string|max:255',
            'billing_scheme' => 'required|in:v,I,R,-',
            'requires_outgoing_letter' => 'nullable|boolean',
            'delivery_mode' => 'required|in:softcopy,hardcopy,both',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.service_tier' => 'required|in:industri,non_industri_bakat_minat,non_industri_khusus',
            'items.*.service_package_key' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'candidates' => 'required|array|min:1',
            'candidates.*.client_id' => 'nullable|exists:clients,id',
            'candidates.*.client_form_id' => 'nullable|exists:client_forms,id',
            'candidates.*.candidate_name' => 'required|string|max:255',
            'candidates.*.target_position' => 'nullable|string|max:255',
            'candidates.*.job_level' => 'nullable|string|max:100',
            'candidates.*.service_item_index' => 'nullable|integer|min:0',
            'candidates.*.is_kilat' => 'nullable|boolean',
            'candidates.*.assigned_psikolog_id' => 'nullable|exists:counselors,id',
            'candidates.*.assigned_editor_id' => 'nullable|exists:users,id',
            'tester_ids' => 'nullable|array',
            'tester_ids.*' => 'exists:users,id',
            'skorer_manual_ids' => 'nullable|array',
            'skorer_manual_ids.*' => 'exists:users,id',
            'skorer_software_ids' => 'nullable|array',
            'skorer_software_ids.*' => 'exists:users,id',
            'allow_custom_roles' => 'nullable|boolean',
        ], [
            'items.required' => 'Minimal pilih 1 paket layanan psikotes.',
            'candidates.required' => 'Minimal pilih atau tambahkan 1 kandidat peserta.',
        ]);

        $totalItemQty = collect($validated['items'])->sum(fn ($it) => (int) ($it['quantity'] ?? 0));
        $candidateCount = count($validated['candidates']);
        if ($totalItemQty !== $candidateCount) {
            return back()->withInput()->withErrors([
                'items' => "Total jumlah peserta pada paket ({$totalItemQty}) harus sama dengan jumlah kandidat yang didaftarkan ({$candidateCount}).",
            ]);
        }

        $countsByItem = [];
        foreach ($validated['candidates'] as $cand) {
            $itemIdx = (int) ($cand['service_item_index'] ?? 0);
            if (!isset($validated['items'][$itemIdx])) {
                return back()->withInput()->withErrors([
                    'candidates' => 'Setiap kandidat wajib dipetakan ke baris paket layanan yang valid.',
                ]);
            }
            $countsByItem[$itemIdx] = ($countsByItem[$itemIdx] ?? 0) + 1;
        }

        foreach ($validated['items'] as $idx => $it) {
            $expectedQty = (int) ($it['quantity'] ?? 0);
            $mappedQty = $countsByItem[$idx] ?? 0;
            if ($mappedQty !== $expectedQty) {
                return back()->withInput()->withErrors([
                    'items' => 'Jumlah peserta pada paket baris #' . ($idx + 1) . " ({$expectedQty}) harus sama dengan jumlah kandidat yang memilih paket tersebut ({$mappedQty}).",
                ]);
            }
        }

        // Validasi anti-double booking untuk formulir kandidat yang dipilih
        $requestedFormIds = collect($validated['candidates'])->pluck('client_form_id')->filter()->map(fn ($id) => (int) $id);
        if ($requestedFormIds->count() !== $requestedFormIds->unique()->count()) {
            return back()->withInput()->withErrors([
                'candidates' => 'Formulir kandidat yang sama tidak boleh dipilih lebih dari satu kali dalam satu booking.',
            ]);
        }
        if ($requestedFormIds->isNotEmpty()) {
            $alreadyBookedForm = ClientForm::whereIn('id', $requestedFormIds->all())
                ->where(function ($q) {
                    $q->where('booking_status', 'sudah_dibooking')
                        ->orWhereNotNull('booking_id');
                })
                ->first();
            if ($alreadyBookedForm) {
                return back()->withInput()->withErrors([
                    'candidates' => "Formulir kandidat {$alreadyBookedForm->client_name} ({$alreadyBookedForm->ticket_number}) sudah dibooking sebelumnya.",
                ]);
            }
        }

        $catalog = config('service_catalog.psikotes');

        $booking = DB::transaction(function () use ($validated, $catalog, $request) {
            $company = !empty($validated['company_id']) ? Company::find($validated['company_id']) : null;
            $picName = trim((string) ($validated['pic_name'] ?? $company?->pic_name ?? ''));

            // Untuk Psikotes Industri & MNA (Non-Industri Khusus tanpa FRH), tidak membuat record Client bayangan
            // agar Daftar Klien tetap murni berisi individu yang sudah terdaftar / mengisi formulir.
            $allSpecialSelected = collect($validated['items'])->every(fn ($it) => ($it['service_tier'] ?? '') === 'non_industri_khusus');
            if ($validated['mode'] === 'industri' && $company) {
                $client = null;
            } else {
                $firstFormId = collect($validated['candidates'])->pluck('client_form_id')->filter()->first();
                $firstForm = $firstFormId ? ClientForm::find($firstFormId) : null;
                $firstDirectClientId = collect($validated['candidates'])->pluck('client_id')->filter()->first();
                $client = $firstForm?->client ?: ($firstDirectClientId ? Client::find($firstDirectClientId) : null);

                if (!$client && !$allSpecialSelected) {
                    $firstCandidateName = $validated['candidates'][0]['candidate_name'] ?? 'Klien Psikotes';
                    $client = Client::create([
                        'name' => $firstCandidateName,
                        'jenis' => 'individu',
                        'service_type' => 'psikotes',
                        'source' => 'whatsapp',
                        'status' => 'assigned',
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            // Susun item paket & hitung harga dasar pricelist
            $itemsPayload = [];
            $totalPrice = 0;
            $summaryParts = [];
            $allSpecial = true;

            foreach ($validated['items'] as $idx => $item) {
                $tier = $item['service_tier'];
                $pkgKey = $item['service_package_key'];
                $qty = (int) $item['quantity'];

                if ($tier !== 'non_industri_khusus') {
                    $allSpecial = false;
                }

                $pkgInfo = $catalog[$tier]['packages'][$pkgKey] ?? null;
                $unitPrice = (float) ($pkgInfo['price'] ?? 0);
                $pkgName = $pkgInfo['label'] ?? ($tier . ' - ' . $pkgKey);
                if ($tier === 'industri' && $pkgInfo) {
                    $pkgName = "Industri {$pkgInfo['format']} {$pkgInfo['level']} ({$pkgInfo['kategori']})";
                } elseif ($tier === 'non_industri_bakat_minat' && $pkgInfo) {
                    $pkgName = "Non-Industri {$pkgInfo['format']} ({$pkgInfo['kategori']})";
                } elseif ($tier === 'non_industri_khusus' && $pkgInfo) {
                    $pkgName = "{$pkgInfo['format']} {$pkgInfo['kategori']}";
                }

                $subtotal = $unitPrice * $qty;
                $totalPrice += $subtotal;
                $summaryParts[] = "{$pkgName} ({$qty})";
                $itemsPayload[$idx] = [
                    'service_tier' => $tier,
                    'service_package_key' => $pkgKey,
                    'service_package_name' => $pkgName,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal_price' => $subtotal,
                ];
            }

            $firstItem = reset($itemsPayload);
            $billingScheme = $validated['billing_scheme'];

            $booking = Booking::create([
                'client_id' => $client?->id,
                'company_id' => $company?->id,
                'pic_name' => $picName ?: null,
                'kategori' => 'psikotes',
                'service_tier' => $allSpecial ? 'non_industri_khusus' : $firstItem['service_tier'],
                'service_package_key' => $firstItem['service_package_key'],
                'service_package_name' => implode(', ', $summaryParts),
                'price' => $totalPrice,
                'billing_scheme' => $billingScheme,
                'requires_outgoing_letter' => $request->boolean('requires_outgoing_letter'),
                'delivery_mode' => $validated['delivery_mode'],
                'tanggal_booking_dibuat' => now()->toDateString(),
                'tanggal_dijadwalkan' => $validated['tanggal_dijadwalkan'],
                'session_start' => $validated['session_start'] ?? null,
                'session_end' => $validated['session_end'] ?? null,
                'session_type' => $validated['session_type'],
                'location' => ($validated['location'] ?? null) ?: ($validated['session_type'] === 'online' ? 'Online' : 'UC PSC'),
                'status' => 'baru',
                'payment_workflow_status' => 'menunggu_sesi_selesai',
                'paid_at' => null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $createdItems = [];
            foreach ($itemsPayload as $idx => $payload) {
                $createdItems[$idx] = BookingServiceItem::create(array_merge($payload, [
                    'booking_id' => $booking->id,
                ]));
            }

            $allowCustomRoles = (bool) ($validated['allow_custom_roles'] ?? false);
            $psikologIds = collect();
            $editorIds = collect();

            foreach ($validated['candidates'] as $cand) {
                $itemIdx = (int) ($cand['service_item_index'] ?? 0);
                $serviceItem = $createdItems[$itemIdx] ?? reset($createdItems);
                $isCandSpecial = ($serviceItem?->service_tier === 'non_industri_khusus') || $allSpecial;
                $candProfile = Booking::resolveWorkflowProfileFromMeta(
                    (string) ($serviceItem?->service_tier ?? $booking->service_tier ?? ''),
                    (string) ($serviceItem?->service_package_key ?? $booking->service_package_key ?? ''),
                    (string) ($serviceItem?->service_package_name ?? $booking->service_package_name ?? ''),
                    (string) $validated['session_type']
                );
                $form = !empty($cand['client_form_id']) ? ClientForm::find($cand['client_form_id']) : null;

                $assignedPsikologId = ($allowCustomRoles || $candProfile === 'full')
                    ? (!empty($cand['assigned_psikolog_id']) ? (int) $cand['assigned_psikolog_id'] : null)
                    : null;
                $assignedEditorId = ($allowCustomRoles || $candProfile !== 'skorer_only')
                    ? (!empty($cand['assigned_editor_id']) ? (int) $cand['assigned_editor_id'] : null)
                    : null;

                if ($assignedPsikologId) {
                    $psikologIds->push($assignedPsikologId);
                }
                if ($assignedEditorId) {
                    $editorIds->push($assignedEditorId);
                }

                $candDirectClientId = !empty($cand['client_id']) ? (int) $cand['client_id'] : null;
                $resolvedCandidateClientId = $form?->client_id ?? $candDirectClientId;

                // Untuk peserta MNA (Non-Industri Khusus tanpa FRH), catat setiap peserta ke Daftar Klien
                // agar staf dapat melacak seluruh klien pengguna layanan per bulan untuk laporan bulanan.
                if (!$resolvedCandidateClientId && $validated['mode'] === 'non_industri' && $isCandSpecial) {
                    $mnaName = trim((string) $cand['candidate_name']);
                    $mnaProdi = trim((string) ($cand['target_position'] ?? ''));
                    $mnaClient = Client::create([
                        'name' => $mnaName,
                        'jenis' => 'individu',
                        'pic_name' => $picName ?: null,
                        'company_name' => 'MNA (Universitas Ciputra)',
                        'service_type' => $serviceItem?->service_package_name ?: 'Psikotes Non-Industri Khusus (MNA)',
                        'source' => 'other',
                        'status' => 'assigned',
                        'notes' => $mnaProdi !== '' ? ('Prodi / Keterangan: ' . $mnaProdi) : null,
                        'created_by' => auth()->id(),
                    ]);
                    $resolvedCandidateClientId = $mnaClient->id;
                }

                BookingCandidate::create([
                    'booking_id' => $booking->id,
                    'client_id' => $resolvedCandidateClientId ?? $client?->id,
                    'client_form_id' => $form?->id,
                    'booking_service_item_id' => $serviceItem?->id,
                    'candidate_name' => trim($cand['candidate_name']),
                    'target_position' => $cand['target_position'] ?? ($form?->answers['posisi_dituju'] ?? null),
                    'job_level' => $cand['job_level'] ?? null,
                    'is_kilat' => !empty($cand['is_kilat']),
                    'attendance_status' => 'pending',
                    'assigned_psikolog_id' => $assignedPsikologId,
                    'assigned_editor_id' => $assignedEditorId,
                ]);

                BookingParticipant::create([
                    'booking_id' => $booking->id,
                    'nama_peserta' => trim($cand['candidate_name']),
                ]);

                if ($form) {
                    $formUpdates = [
                        'booking_id' => $booking->id,
                        'booking_status' => 'sudah_dibooking',
                        'followup_status' => ClientForm::FOLLOWUP_SUDAH_DIBOOKING,
                        'followed_up_by' => auth()->id(),
                        'followed_up_at' => now(),
                    ];
                    if ($company && empty(trim((string) $form->company_name))) {
                        $formUpdates['company_name'] = $company->name;
                    }
                    $form->update($formUpdates);

                    if (auth()->user()) {
                        app(IncomingFormNotificationService::class)->markReadForUser(auth()->user(), $form->id);
                    }

                    if ($company && $form->client && empty(trim((string) $form->client->company_name))) {
                        $form->client->update(['company_name' => $company->name]);
                    }
                }
            }

            // Simpan 5 peran penugasan ke booking_assignees
            foreach ($psikologIds->unique() as $cId) {
                BookingAssignee::create([
                    'booking_id' => $booking->id,
                    'role_type' => 'psikolog',
                    'counselor_id' => $cId,
                ]);
            }
            foreach ($editorIds->unique() as $uId) {
                BookingAssignee::create([
                    'booking_id' => $booking->id,
                    'role_type' => 'editor',
                    'user_id' => $uId,
                ]);
            }
            $booking->load('candidates.serviceItem');
            $roleMatrix = $booking->activeRoleMatrix();

            if ($allowCustomRoles || $roleMatrix['tester']) {
                foreach (collect($validated['tester_ids'] ?? [])->unique() as $uId) {
                    BookingAssignee::create([
                        'booking_id' => $booking->id,
                        'role_type' => 'tester',
                        'user_id' => (int) $uId,
                    ]);
                }
            }
            foreach (collect($validated['skorer_manual_ids'] ?? [])->unique() as $uId) {
                BookingAssignee::create([
                    'booking_id' => $booking->id,
                    'role_type' => 'skorer_manual',
                    'user_id' => (int) $uId,
                ]);
            }
            if ($allowCustomRoles || $roleMatrix['skorer_software']) {
                foreach (collect($validated['skorer_software_ids'] ?? [])->unique() as $uId) {
                    BookingAssignee::create([
                        'booking_id' => $booking->id,
                        'role_type' => 'skorer_software',
                        'user_id' => (int) $uId,
                    ]);
                }
            }

            return $booking;
        });

        $this->slaService->recalculateForBooking($booking);
        $this->gcalService->syncBooking($booking);

        return redirect()->route('psychotest-bookings.show', $booking)
            ->with('success', 'Booking Layanan Psikotes berhasil dibuat dengan pelacakan per kandidat.');
    }

    public function show(Booking $booking)
    {
        if ($booking->kategori !== 'psikotes') {
            return redirect()->route('bookings.show', $booking);
        }

        $this->authorize('view', $booking);

        $booking->load([
            'company',
            'client',
            'serviceItems',
            'assignees.user',
            'assignees.counselor',
            'candidates.assignedPsikolog',
            'candidates.assignedEditor',
            'candidates.clientForm',
            'candidates.serviceItem',
            'googleCalendarEvents.user',
        ]);

        $counselors = Counselor::where('status', 'active')->orderBy('name')->get();
        $staffs = User::where('role', 'staff')->orderBy('name')->get();

        // Daftar formulir psikotes yang belum tertaut ke booking (untuk fitur "Tautkan Formulir" susulan — konfirmasi Kak Ayu #4)
        $unbookedPsychotestForms = auth()->user()->isAdmin()
            ? ClientForm::with('client')
                ->whereIn('form_type', ['industri', 'non_industri', 'biography_en'])
                ->whereNull('booking_id')
                ->where('booking_status', '!=', 'sudah_dibooking')
                ->latest()
                ->get()
                ->map(fn (ClientForm $f) => [
                    'id' => $f->id,
                    'client_name' => $f->client_name ?: ($f->client?->name ?? 'Tanpa Nama'),
                    'client_phone' => $f->client_phone ?: ($f->client?->phone ?? '-'),
                    'company_name' => $f->company_name ?: ($f->client?->company_name ?? ''),
                    'form_type_label' => match ($f->form_type) {
                        'industri' => 'Psikotes Industri',
                        'biography_en' => 'Biography (EN)',
                        default => 'Psikotes Non-Industri',
                    },
                    'created_at' => $f->created_at ? $f->created_at->format('d/m/Y H:i') : '-',
                ])
                ->values()
            : collect();

        return view('bookings.psychotest-detail', compact('booking', 'counselors', 'staffs', 'unbookedPsychotestForms'));
    }

    /**
     * Tautkan formulir kandidat yang baru diisi belakangan ke kandidat manual
     * pada jadwal batch Psikotes perusahaan (konfirmasi Kak Ayu #4).
     */
    public function linkCandidateForm(Request $request, Booking $booking, BookingCandidate $candidate)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menautkan formulir kandidat.');
        }

        if ($booking->kategori !== 'psikotes' || (int) $candidate->booking_id !== (int) $booking->id) {
            abort(404);
        }

        $validated = $request->validate([
            'client_form_id' => 'required|integer|exists:client_forms,id',
        ]);

        $form = ClientForm::with('client')->findOrFail((int) $validated['client_form_id']);

        if (!in_array($form->form_type, ['industri', 'non_industri', 'biography_en'], true)) {
            return back()->withErrors(['client_form_id' => 'Hanya formulir Psikotes (Industri, Non-Industri, atau Biography EN) yang dapat ditautkan ke kandidat Psikotes.']);
        }

        if ($form->booking_id !== null || $form->booking_status === 'sudah_dibooking') {
            return back()->withErrors(['client_form_id' => 'Formulir ini sudah tertaut ke booking lain.']);
        }

        $booking->loadMissing('company');
        $companyName = $booking->company?->name;

        DB::transaction(function () use ($booking, $candidate, $form, $companyName) {
            $answers = is_array($form->answers) ? $form->answers : [];
            $formTargetPos = trim((string) ($answers['posisi_dilamar'] ?? $answers['jabatan'] ?? $answers['position_applied'] ?? ''));

            $candidateUpdates = [
                'client_form_id' => $form->id,
                'client_id' => $form->client_id,
            ];
            if (empty($candidate->target_position) && $formTargetPos !== '') {
                $candidateUpdates['target_position'] = $formTargetPos;
            }
            $candidate->update($candidateUpdates);

            $formUpdates = [
                'booking_id' => $booking->id,
                'booking_status' => 'sudah_dibooking',
                'followup_status' => ClientForm::FOLLOWUP_SUDAH_DIBOOKING,
                'followed_up_by' => auth()->id(),
                'followed_up_at' => now(),
            ];
            if (empty($form->company_name) && $companyName) {
                $formUpdates['company_name'] = $companyName;
            }
            $form->update($formUpdates);

            if ($form->client && empty($form->client->company_name) && $companyName) {
                $form->client->update(['company_name' => $companyName]);
            }
        });

        app(\App\Services\IncomingFormNotificationService::class)->syncBookedFromBooking($booking, auth()->id());

        ActivityLogger::recordForCurrentUser(
            'psikotes',
            'psychotest.candidate_form_linked',
            'Menautkan Formulir Susulan Kandidat Psikotes',
            "Menautkan formulir #{$form->id} ({$form->client_name}) ke kandidat {$candidate->candidate_name} pada Booking Psikotes #{$booking->id}.",
            $candidate->candidate_name,
            [
                'subject_type' => 'Booking',
                'subject_id' => $booking->id,
                'client_form_id' => $form->id,
                'candidate_id' => $candidate->id,
            ]
        );

        return back()->with('success', "Formulir {$form->client_name} berhasil ditautkan ke kandidat {$candidate->candidate_name}.");
    }

    public function updateMeta(Request $request, Booking $booking)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengubah detail jadwal, penugasan, atau pembayaran.');
        }

        $section = $request->input('section', 'all');

        if ($section === 'finance') {
            $validated = $request->validate([
                'billing_scheme' => 'required|in:v,I,R,-',
                'payment_workflow_status' => 'required|string|max:60',
                'delivery_mode' => 'nullable|in:softcopy,hardcopy,both',
                'requires_outgoing_letter' => 'nullable|boolean',
                'notes' => 'nullable|string',
                'audit_reason' => 'nullable|string|max:500',
            ]);

            $isModifyingPaid = $booking->isModifyingPaidFinancials($validated);
            if ($booking->isFinancialLockedFor(auth()->user()) && $isModifyingPaid) {
                abort(403, 'Transaksi yang sudah berstatus Lunas tidak dapat diubah oleh non-Admin.');
            }

            unset($validated['audit_reason']);

            $hasDeliveryFields = $request->has('delivery_mode') || $request->has('requires_outgoing_letter_present');
            if ($hasDeliveryFields) {
                $validated['delivery_mode'] = $validated['delivery_mode'] ?? $booking->delivery_mode;
                $validated['requires_outgoing_letter'] = $request->boolean('requires_outgoing_letter');

                $booking->loadMissing('candidates');
                if ($validated['requires_outgoing_letter'] && !$booking->requires_outgoing_letter) {
                    $blockedByDraft = $booking->candidates
                        ->where('attendance_status', '!=', 'absen')
                        ->first(fn ($c) => is_null($c->step_surat_keluar_at) && (!is_null($c->step_draft_hpp_at) || !is_null($c->step_editing_at) || !is_null($c->step_cetak_at) || !is_null($c->step_approval_at) || !is_null($c->step_kirim_at)));
                    if ($blockedByDraft) {
                        return back()->with('error', 'Tidak dapat mengaktifkan wajib Surat Keluar karena ada kandidat yang sudah melewati tahap Draft HPP ke atas. Batalkan tahap tersebut terlebih dahulu.')->with('active_tab', 'jadwal');
                    }
                }

                if (in_array($validated['delivery_mode'], ['hardcopy', 'both'], true) && $booking->delivery_mode === 'softcopy') {
                    $blockedByKirim = $booking->candidates
                        ->where('attendance_status', '!=', 'absen')
                        ->first(fn ($c) => is_null($c->step_cetak_at) && !is_null($c->step_kirim_at));
                    if ($blockedByKirim) {
                        return back()->with('error', 'Tidak dapat mengubah metode pengiriman ke Hardcopy/Keduanya karena sudah ada kandidat yang melewati tahap Kirim tanpa Cetak. Batalkan tahap Kirim terlebih dahulu.')->with('active_tab', 'jadwal');
                    }
                }
            } else {
                unset($validated['delivery_mode'], $validated['requires_outgoing_letter']);
            }

            if (!$request->has('notes_present') && !$request->has('notes')) {
                unset($validated['notes']);
            }

            if (in_array($validated['payment_workflow_status'], ['lunas', 'lunas_overtime'], true) && !$booking->paid_at) {
                $validated['paid_at'] = now();
            } elseif (!in_array($validated['payment_workflow_status'], ['lunas', 'lunas_overtime'], true)) {
                $validated['paid_at'] = null;
            }

            DB::transaction(function () use ($booking, $validated, $hasDeliveryFields) {
                $booking->update($validated);

                if ($hasDeliveryFields && !$validated['requires_outgoing_letter']) {
                    $booking->candidates()->whereNotNull('step_surat_keluar_at')->update([
                        'step_surat_keluar_at' => null,
                        'step_surat_keluar_by' => null,
                    ]);
                }

                if ($hasDeliveryFields && $validated['delivery_mode'] === 'softcopy') {
                    $booking->candidates()->whereNotNull('step_cetak_at')->update([
                        'step_cetak_at' => null,
                        'step_cetak_by' => null,
                    ]);
                }
            });

            if ($hasDeliveryFields) {
                $booking->refresh();
                if ($booking->status !== 'batal') {
                    $booking->syncOverallCompletionStatus();
                }
            }

            return back()->with('success', 'Penagihan & pengiriman hasil berhasil diperbarui.')->with('active_tab', 'jadwal');
        }

        if ($section === 'schedule') {
            $validated = $request->validate([
                'tanggal_dijadwalkan' => 'required|date',
                'session_start' => 'nullable|string',
                'session_end' => 'nullable|string',
                'session_type' => 'required|in:tatap_muka,online',
                'location' => 'nullable|string|max:255',
                'requires_outgoing_letter' => 'nullable|boolean',
                'delivery_mode' => 'nullable|in:softcopy,hardcopy,both',
                'status' => 'nullable|in:baru,selesai,batal',
                'notes' => 'nullable|string',
                'audit_reason' => 'nullable|string|max:500',
            ]);

            unset($validated['audit_reason']);
            $hasDeliveryInSchedule = $request->has('delivery_mode') || $request->has('requires_outgoing_letter_present');
            if ($hasDeliveryInSchedule) {
                $validated['delivery_mode'] = $validated['delivery_mode'] ?? $booking->delivery_mode;
                $validated['requires_outgoing_letter'] = $request->boolean('requires_outgoing_letter');
            } else {
                $validated['delivery_mode'] = $booking->delivery_mode;
                $validated['requires_outgoing_letter'] = (bool) $booking->requires_outgoing_letter;
            }

            $booking->loadMissing('candidates');
            if ($validated['requires_outgoing_letter'] && !$booking->requires_outgoing_letter) {
                $blockedByDraft = $booking->candidates
                    ->where('attendance_status', '!=', 'absen')
                    ->first(fn ($c) => is_null($c->step_surat_keluar_at) && (!is_null($c->step_draft_hpp_at) || !is_null($c->step_editing_at) || !is_null($c->step_cetak_at) || !is_null($c->step_approval_at) || !is_null($c->step_kirim_at)));
                if ($blockedByDraft) {
                    return back()->with('error', 'Tidak dapat mengaktifkan wajib Surat Keluar karena ada kandidat yang sudah melewati tahap Draft HPP ke atas. Batalkan tahap tersebut terlebih dahulu.')->with('active_tab', 'jadwal');
                }
            }

            if (in_array($validated['delivery_mode'], ['hardcopy', 'both'], true) && $booking->delivery_mode === 'softcopy') {
                $blockedByKirim = $booking->candidates
                    ->where('attendance_status', '!=', 'absen')
                    ->first(fn ($c) => is_null($c->step_cetak_at) && !is_null($c->step_kirim_at));
                if ($blockedByKirim) {
                    return back()->with('error', 'Tidak dapat mengubah metode pengiriman ke Hardcopy/Keduanya karena sudah ada kandidat yang melewati tahap Kirim tanpa Cetak. Batalkan tahap Kirim terlebih dahulu.')->with('active_tab', 'jadwal');
                }
            }

            $oldDate = $booking->tanggal_dijadwalkan ? Carbon::parse($booking->tanggal_dijadwalkan) : null;
            $oldPsychIds = $booking->candidates->pluck('assigned_psikolog_id')->filter()->unique()->values()->all();

            if (!isset($validated['status'])) {
                unset($validated['status']);
            }

            DB::transaction(function () use ($booking, $validated) {
                $booking->update($validated);

                if (!$validated['requires_outgoing_letter']) {
                    $booking->candidates()->whereNotNull('step_surat_keluar_at')->update([
                        'step_surat_keluar_at' => null,
                        'step_surat_keluar_by' => null,
                    ]);
                }

                if ($validated['delivery_mode'] === 'softcopy') {
                    $booking->candidates()->whereNotNull('step_cetak_at')->update([
                        'step_cetak_at' => null,
                        'step_cetak_by' => null,
                    ]);
                }

                if (($validated['status'] ?? null) === 'batal') {
                    ClientForm::where('booking_id', $booking->id)->update([
                        'booking_id' => null,
                        'booking_status' => 'belum_dibooking',
                        'followup_status' => ClientForm::FOLLOWUP_KONFIRMASI_JADWAL,
                    ]);
                }
            });

            $booking->refresh();
            if ($booking->status !== 'batal') {
                $booking->syncOverallCompletionStatus();
            }

            $this->slaService->recalculateForBooking($booking, $oldPsychIds, $oldDate);
            $this->gcalService->syncBooking($booking);

            $msg = $booking->status === 'batal'
                ? 'Booking psikotes berhasil dibatalkan; antrean SLA dan Google Calendar telah diperbarui.'
                : 'Jadwal & konfigurasi pengiriman psikotes diperbarui.';

            return back()->with('success', $msg)->with('active_tab', 'jadwal');
        }

        if ($section === 'clients') {
            $validated = $request->validate([
                'candidate_kilat' => 'nullable|array',
            ]);

            $booking->loadMissing('candidates');
            $oldPsychIds = $booking->candidates->pluck('assigned_psikolog_id')->filter()->unique()->values()->all();
            $oldDate = $booking->tanggal_dijadwalkan ? Carbon::parse($booking->tanggal_dijadwalkan) : null;

            DB::transaction(function () use ($booking, $validated) {
                foreach ($booking->candidates as $cand) {
                    $cand->update([
                        'is_kilat' => isset($validated['candidate_kilat'][$cand->id]),
                    ]);
                }
            });

            $booking->refresh();
            $this->slaService->recalculateForBooking($booking, $oldPsychIds, $oldDate);

            return back()->with('success', 'Prioritas layanan peserta berhasil diperbarui.')->with('active_tab', 'klien');
        }

        if ($section === 'assignees') {
            $validated = $request->validate([
                'tester_ids' => 'nullable|array',
                'tester_ids.*' => 'exists:users,id',
                'skorer_manual_ids' => 'nullable|array',
                'skorer_manual_ids.*' => 'exists:users,id',
                'skorer_software_ids' => 'nullable|array',
                'skorer_software_ids.*' => 'exists:users,id',
                'candidate_psikolog' => 'nullable|array',
                'candidate_psikolog.*' => 'nullable|exists:counselors,id',
                'candidate_editor' => 'nullable|array',
                'candidate_editor.*' => 'nullable|exists:users,id',
                'candidate_kilat' => 'nullable|array',
                'allow_custom_roles' => 'nullable|boolean',
            ]);

            $allowCustomRoles = (bool) ($validated['allow_custom_roles'] ?? false);
            $booking->loadMissing('candidates.serviceItem');
            $roleMatrix = $booking->activeRoleMatrix();
            $oldPsychIds = $booking->candidates->pluck('assigned_psikolog_id')->filter()->unique()->values()->all();

            DB::transaction(function () use ($booking, $validated, $allowCustomRoles, $roleMatrix) {
                $psikologIds = collect();
                $editorIds = collect();

                $hasKilatPayload = $request->has('candidate_kilat');

                foreach ($booking->candidates as $cand) {
                    $cand->setRelation('booking', $booking);
                    $candProfile = $cand->workflowProfile();
                    $pId = ($allowCustomRoles || $candProfile === 'full')
                        ? ($validated['candidate_psikolog'][$cand->id] ?? null)
                        : null;
                    $eId = ($allowCustomRoles || $candProfile !== 'skorer_only')
                        ? ($validated['candidate_editor'][$cand->id] ?? null)
                        : null;

                    $updateData = [
                        'assigned_psikolog_id' => $pId ?: null,
                        'assigned_editor_id' => $eId ?: null,
                    ];

                    if ($hasKilatPayload) {
                        $updateData['is_kilat'] = isset($validated['candidate_kilat'][$cand->id]);
                    }

                    $cand->update($updateData);

                    if ($pId) {
                        $psikologIds->push((int) $pId);
                    }
                    if ($eId) {
                        $editorIds->push((int) $eId);
                    }
                }

                // Sinkronkan ulang booking_assignees sambil mempertahankan status batch_completed_at untuk skorer yang tetap
                $existingCompleted = $booking->assignees()
                    ->whereNotNull('batch_completed_at')
                    ->get()
                    ->keyBy(fn ($a) => $a->role_type . ':' . ($a->user_id ?? $a->counselor_id));

                $booking->assignees()->delete();

                foreach ($psikologIds->unique() as $cId) {
                    BookingAssignee::create([
                        'booking_id' => $booking->id,
                        'role_type' => 'psikolog',
                        'counselor_id' => $cId,
                    ]);
                }
                foreach ($editorIds->unique() as $uId) {
                    BookingAssignee::create([
                        'booking_id' => $booking->id,
                        'role_type' => 'editor',
                        'user_id' => $uId,
                    ]);
                }

                $batchRoleMap = [
                    'tester' => ($allowCustomRoles || $roleMatrix['tester']) ? ($validated['tester_ids'] ?? []) : [],
                    'skorer_manual' => $validated['skorer_manual_ids'] ?? [],
                    'skorer_software' => ($allowCustomRoles || $roleMatrix['skorer_software']) ? ($validated['skorer_software_ids'] ?? []) : [],
                ];

                foreach ($batchRoleMap as $roleType => $userIds) {
                    foreach (collect($userIds)->unique() as $uId) {
                        $prev = $existingCompleted->get($roleType . ':' . (int) $uId);
                        BookingAssignee::create([
                            'booking_id' => $booking->id,
                            'role_type' => $roleType,
                            'user_id' => (int) $uId,
                            'batch_completed_at' => $prev?->batch_completed_at,
                            'completed_by_user_id' => $prev?->completed_by_user_id,
                        ]);
                    }
                }

                $this->workflowService->syncScorerCompletionState($booking, auth()->user());
            });

            $this->slaService->recalculateForBooking($booking, $oldPsychIds);
            $this->gcalService->syncBooking($booking);

            return back()->with('success', 'Penugasan Psikolog dan Staff berhasil diperbarui dan tersinkron ke Kelola Penugasan.')->with('active_tab', 'tim');
        }

        return back();
    }

    public function updateAttendance(Request $request, Booking $booking, BookingCandidate $candidate)
    {
        if ($candidate->booking_id !== $booking->id) {
            abort(404);
        }

        $this->authorize('view', $booking);

        $user = auth()->user();
        if (!$this->workflowService->canUserManageCandidateAttendance($user, $booking, $candidate)) {
            abort(403, 'Anda tidak berhak mengubah status kehadiran kandidat ini.');
        }

        $validated = $request->validate([
            'attendance_status' => 'required|in:pending,hadir,absen',
        ]);

        $this->workflowService->updateAttendance($booking, $candidate, $validated['attendance_status']);

        return back()->with('success', "Status kehadiran {$candidate->candidate_name} diperbarui.");
    }

    public function toggleAssigneeBatch(Booking $booking, BookingAssignee $assignee)
    {
        if ($assignee->booking_id !== $booking->id) {
            abort(404);
        }

        $actor = auth()->user();
        if (!$this->workflowService->canUserToggleAssignee($actor, $assignee)) {
            abort(403, 'Anda hanya dapat mengonfirmasi tugas yang di-assign kepada Anda.');
        }

        [$ok, $message] = $this->workflowService->toggleBatchAssigneeCompletion($booking, $assignee, $actor);

        return back()->with($ok ? 'success' : 'error', $message);
    }

    public function toggleCandidateStep(Request $request, Booking $booking, BookingCandidate $candidate)
    {
        if ($candidate->booking_id !== $booking->id) {
            abort(404);
        }

        $validated = $request->validate([
            'step' => 'required|in:psikotes,skoring,surat_keluar,draft_hpp,editing,cetak,approval,kirim',
            'resi_date' => 'nullable|date',
            'resi_number' => 'nullable|string|max:100',
        ]);

        [$ok, $message] = $this->workflowService->toggleCandidateStep(
            $booking,
            $candidate,
            $validated['step'],
            auth()->user(),
            [
                'resi_date' => $validated['resi_date'] ?? null,
                'resi_number' => $validated['resi_number'] ?? null,
            ]
        );

        return back()->with($ok ? 'success' : 'error', $message);
    }

    public function toggleSoftcopySent(Booking $booking, BookingCandidate $candidate)
    {
        if ($candidate->booking_id !== $booking->id) {
            abort(404);
        }

        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menandai pengiriman Softcopy.');
        }

        [$ok, $message] = $this->workflowService->toggleSoftcopySent($booking, $candidate, auth()->user());

        return back()->with($ok ? 'success' : 'error', $message);
    }

    public function toggleKilatSent(Booking $booking, BookingCandidate $candidate)
    {
        if ($candidate->booking_id !== $booking->id) {
            abort(404);
        }

        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menandai laporan Kilat terkirim.');
        }

        [$ok, $message] = $this->workflowService->markKilatSent($booking, $candidate, auth()->user());

        return back()->with($ok ? 'success' : 'error', $message);
    }

    public function deliverBatch(Request $request, Booking $booking)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menandai pengiriman batch.');
        }

        $validated = $request->validate([
            'resi_date' => 'required|date',
            'resi_number' => 'nullable|string|max:100',
        ], [
            'resi_date.required' => 'Tanggal Kirim / Ambil wajib diisi.',
        ]);

        [$ok, $message] = $this->workflowService->deliverBatchWithResi(
            $booking,
            auth()->user(),
            $validated['resi_date'],
            $validated['resi_number'] ?? null
        );

        return back()->with($ok ? 'success' : 'error', $message);
    }

    public function monthlyRecap(Request $request)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengakses Rekap Bulanan.');
        }

        [$recapBookings, $month, $scheme, $service, $start] = $this->buildMonthlyRecapData($request);

        return view('bookings.psychotest-monthly-recap', compact('recapBookings', 'month', 'scheme', 'service', 'start'));
    }

    public function exportMonthlyRecap(Request $request)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengekspor Rekap Bulanan.');
        }

        [$recapBookings, $month, $scheme, $service, $start] = $this->buildMonthlyRecapData($request);

        $headers = [
            'No',
            'Tanggal',
            'Nama',
            'Jenis Psikotes / Layanan',
            'Biaya (Rp)',
        ];

        $rows = [];
        $rowNo = 1;
        foreach ($recapBookings as $b) {
            // Opsi A + Konfirmasi Gelombang 7 #1: nominal selalu terkunci tarif resmi katalog UC PSC (skema '-' tetap berbayar tanpa invoice Finance).
            $orderFinalAmount = (float) ($b->price ?? 0);

            if ($b->kategori === 'psikotes' && $b->candidates->isNotEmpty()) {
                $billableCount = $b->candidates->where('attendance_status', '!=', 'absen')->count();
                foreach ($b->candidates as $cand) {
                    $unitPrice = $cand->isAbsent()
                        ? 0.0
                        : (float) ($cand->serviceItem?->unit_price ?? ($billableCount > 0 ? ((float) ($b->price ?? 0) / $billableCount) : 0));

                    $nameDisplay = $cand->candidate_name
                        . ($b->company?->name ? ' (' . $b->company->name . ')' : '')
                        . ($cand->is_kilat ? ' [Kilat]' : '')
                        . ($cand->isAbsent() ? ' [Absen]' : '');

                    $rows[] = [
                        $rowNo++,
                        $b->tanggal_dijadwalkan ? $b->tanggal_dijadwalkan->format('d/m/Y') : '-',
                        $nameDisplay,
                        $cand->serviceItem?->service_package_name ?: ($b->service_package_name ?: 'Psikotes'),
                        $unitPrice,
                    ];
                }
            } else {
                $nameDisplay = $b->client?->name
                    ?: ($b->company?->name ?? '-');
                if ($b->client?->name && $b->company?->name) {
                    $nameDisplay = $b->client->name . ' (' . $b->company->name . ')';
                }

                $baseServiceLabel = $b->service_package_name ?: ($b->kategori === 'psikotes' ? 'Psikotes' : 'Konseling');
                $dateLabel = $b->tanggal_dijadwalkan ? $b->tanggal_dijadwalkan->format('d/m/Y') : '-';

                $rows[] = [
                    $rowNo++,
                    $dateLabel,
                    $nameDisplay,
                    $baseServiceLabel,
                    $orderFinalAmount,
                ];

                // Masukkan baris Overtime Konseling (semua skema) & Penalti Reschedule < 24 Jam (Internal UC I) ke ekspor Rekap Bulanan
                if ($b->kategori === 'konseling') {
                    $otAmount = $b->overtime_recap_base_amount;
                    if ($b->is_overtime && $otAmount > 0) {
                        $otUnits = max(1, (int) ($b->overtime_units ?: 1));
                        $rows[] = [
                            $rowNo++,
                            $dateLabel,
                            $nameDisplay,
                            "Overtime Konseling ({$otUnits} blok) — {$baseServiceLabel}",
                            $otAmount,
                        ];
                    }

                    $reschedulePenalty = $b->reschedule_penalty_recap_amount;
                    if ($reschedulePenalty > 0) {
                        $rows[] = [
                            $rowNo++,
                            $dateLabel,
                            $nameDisplay,
                            "Penalti Reschedule < 24 Jam — {$baseServiceLabel}",
                            $reschedulePenalty,
                        ];
                    }
                }
            }
        }

        $sheetLabel = 'Rekap ' . $start->format('Y-m');
        $xlsxBinary = app(\App\Services\SimpleXlsxExporter::class)->generate($sheetLabel, $headers, $rows);
        $serviceSuffix = in_array($service, ['konseling', 'psikotes'], true) ? "_{$service}" : '';
        $schemeSuffix = match ($scheme) {
            'IR' => '_I_R',
            'I' => '_I',
            'R' => '_R',
            'v' => '_reguler',
            '-' => '_tanpa_invoice',
            default => '_semua',
        };
        $filename = "rekap_bulanan_ucpsc_{$month}{$serviceSuffix}{$schemeSuffix}.xlsx";

        ActivityLogger::recordForCurrentUser(
            'keuangan',
            'recap.exported_xlsx',
            'Mengekspor Rekap Bulanan (XLSX)',
            "Mengekspor file {$filename} berisi " . count($rows) . " baris data periode {$month}"
                . ($service ? " (layanan {$service})" : '')
                . ($scheme ? " (skema {$scheme})" : '') . '.',
            $filename
        );

        return response($xlsxBinary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Query bersama untuk Rekap Bulanan (berdasarkan tanggal pelaksanaan layanan).
     * Secara default mencakup seluruh pelayanan Konseling & Psikotes (semua skema non-batal),
     * dan dapat disaring berdasarkan jenis layanan serta skema penagihan (termasuk Rekap Finance I & R).
     *
     * @return array{0: \Illuminate\Support\Collection, 1: string, 2: ?string, 3: ?string, 4: Carbon}
     */
    private function buildMonthlyRecapData(Request $request): array
    {
        $rawMonth = (string) $request->input('month', '');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth)
            ? $rawMonth
            : now('Asia/Jakarta')->format('Y-m');

        $rawScheme = (string) $request->input('scheme', '');
        $scheme = in_array($rawScheme, ['IR', 'v', 'I', 'R', '-'], true) ? $rawScheme : null;

        $rawService = (string) $request->input('service', '');
        $service = in_array($rawService, ['konseling', 'psikotes'], true) ? $rawService : null;

        try {
            $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        } catch (\Throwable) {
            $month = now('Asia/Jakarta')->format('Y-m');
            $start = now('Asia/Jakarta')->copy()->startOfMonth();
        }
        $end = $start->copy()->endOfMonth();

        $query = Booking::with(['company', 'client', 'counselor', 'candidates.assignedPsikolog', 'candidates.serviceItem', 'serviceItems'])
            ->whereIn('kategori', ['konseling', 'psikotes'])
            ->where('status', '!=', 'batal')
            ->whereBetween('tanggal_dijadwalkan', [$start->toDateString(), $end->toDateString()])
            ->orderBy('tanggal_dijadwalkan')
            ->orderBy('id');

        if ($service !== null) {
            $query->where('kategori', $service);
        }

        if ($scheme === 'IR') {
            $query->where(function ($q) {
                $q->where(function ($p) {
                    $p->where('kategori', 'psikotes')
                      ->whereIn('billing_scheme', ['I', 'R']);
                })->orWhere(function ($c) {
                    $c->where('kategori', 'konseling')
                      ->where('billing_scheme', 'I');
                });
            });
        } elseif ($scheme === 'v') {
            $query->where(function ($q) {
                $q->where('billing_scheme', 'v')->orWhereNull('billing_scheme');
            });
        } elseif (in_array($scheme, ['I', 'R', '-'], true)) {
            $query->where('billing_scheme', $scheme);
        }

        return [$query->get(), $month, $scheme, $service, $start];
    }
}
