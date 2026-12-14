<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Counselor;
use App\Models\Pairing;
use App\Models\User;
use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\ClientParticipant;
use App\Models\ClientForm;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class ClientController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $query = Client::with('creator');
        $user = auth()->user();

        // Opsi 2: Admin & Staff melihat seluruh Daftar Klien; Psikolog hanya melihat klien yang ditangani
        $query->visibleToUser($user);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('pic_name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%')
                  ->orWhere('address', 'like', '%' . $request->search . '%')
                  ->orWhere('occupation', 'like', '%' . $request->search . '%')
                  ->orWhereHas('clientForms', fn ($fq) => $fq->where('client_name', 'like', '%' . $request->search . '%'));
            });
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        if ($request->filled('jenis')) {
            $j = strtolower($request->jenis);
            if (in_array($j, ['individu', 'individual'])) {
                $query->where(function($q) {
                    $q->whereIn('jenis', ['individu', 'individual', 'group', 'pasangan'])->orWhereNull('jenis');
                });
            } elseif (in_array($j, ['industri', 'company', 'perusahaan'])) {
                $query->whereIn('jenis', ['industri', 'company', 'perusahaan']);
            } else {
                $query->where('jenis', $request->jenis);
            }
        }

        if ($request->filled('service_type')) {
            $query->where('service_type', $request->service_type);
        }

        $sort = $request->get('sort');
        $direction = $request->get('direction', 'desc');

        if (empty($sort)) {
            $query->orderBy('clients.created_at', 'desc');
        } elseif (in_array($sort, ['creator', 'created_by'])) {
            $query->leftJoin('users', 'clients.created_by', '=', 'users.id')
                  ->orderBy('users.name', $direction)
                  ->select('clients.*');
        } elseif ($sort === 'jenis') {
            if ($direction === 'desc') {
                $query->orderByRaw("CASE 
                    WHEN clients.jenis IN ('industri', 'company', 'perusahaan') THEN 1 
                    ELSE 2 END ASC")
                    ->orderBy('clients.created_at', 'desc');
            } else {
                $query->orderByRaw("CASE 
                    WHEN clients.jenis IN ('industri', 'company', 'perusahaan') THEN 2 
                    ELSE 1 END ASC")
                    ->orderBy('clients.created_at', 'desc');
            }
        } elseif (in_array($sort, ['id', 'name', 'created_at', 'updated_at', 'service_type', 'address', 'phone', 'email'])) {
            $query->orderBy('clients.' . $sort, $direction);
        } else {
            $query->orderBy('clients.created_at', $direction);
        }

        $allowedPerPage = [15, 25, 50, 100];
        $perPage = in_array((int) $request->query('per_page'), $allowedPerPage, true) ? (int) $request->query('per_page') : 15;
        $clients = $query->paginate($perPage)->withQueryString();

        return view('clients.client-list-table', compact('clients', 'sort', 'direction'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Client::class);

        $initialJenis = $request->get('jenis', '');
        $initialFormType = $request->get('form_type', '');
        $clientId = $request->get('client_id');
        $existingClient = $clientId ? Client::find($clientId) : null;

        return view('clients.client-registration-form', compact('initialJenis', 'initialFormType', 'existingClient'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Client::class);

        $formType = $request->input('form_type');

        if (empty($formType)) {
            return back()->withInput()->withErrors(['form_type' => 'Silakan pilih formulir layanan klien terlebih dahulu.']);
        }

        if ($formType === 'dewasa') {
            return $this->storeDewasaForm($request);
        } elseif ($formType === 'anak') {
            return $this->storeAnakForm($request);
        } elseif ($formType === 'pra_nikah') {
            return $this->storePraNikahForm($request);
        } elseif ($formType === 'pernikahan') {
            return $this->storePernikahanForm($request);
        } elseif ($formType === 'biography_en') {
            return $this->storeBiographyEnForm($request);
        } elseif ($formType === 'non_industri') {
            return $this->storeNonIndustriForm($request);
        } elseif ($formType === 'industri') {
            return $this->storeIndustriForm($request);
        }

        $rawJenis = $request->input('jenis', 'individu');
        $jenis = in_array(strtolower($rawJenis), ['industri', 'company', 'perusahaan']) ? 'industri' : 'individu';
        $isIndustri = $jenis === 'industri';

        $rules = [
            'service_type' => 'nullable|in:konseling,psikotes',
            'jenis' => 'nullable|in:individu,industri,individual,company,group',
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[^0-9]+$/u',
            ],
            'phone' => [
                'required',
                'string',
                'regex:/^\+?[0-9]+$/',
                function ($attribute, $value, $fail) {
                    $len = strlen((string) $value);
                    if ($len < 10 || $len > 13) {
                        $fail('Jumlah nomor telepon harus berjumlah antara 10 hingga 13 digit angka.');
                    }
                },
            ],
            'email' => 'required|email|max:255',
            'gender' => 'required|in:l,p,non_binary,transgender,prefer_not_to_say,other',
            'dob' => 'required|date',
            'birth_place' => 'required|string|max:255',
            'religion' => 'required|string|max:100',
            'marital_status' => 'nullable|string|max:100',
            'education' => 'required|string|max:100',
            'address' => 'required|string|max:1000',
            'source' => 'nullable|string|max:255',
            'status' => 'nullable|in:unassigned,assigned,ongoing,unpaid,paid,needs_followup,completed',
            'notes' => 'nullable|string',
            'kontak_darurat' => 'nullable|string|max:255',
            'suku_bangsa' => 'nullable|string|max:100',
            'occupation' => $isIndustri ? 'required|string|max:255' : 'nullable|string|max:255',
            'posisi_dituju' => 'nullable|string|max:255',
            'pic_name' => $isIndustri
                ? ['required', 'string', 'max:255', 'regex:/^[^0-9]+$/u']
                : ['nullable', 'string', 'max:255', 'regex:/^[^0-9]+$/u'],
        ];

        $validated = $request->validate($rules, [
            'name.regex' => 'Nama tidak boleh mengandung angka. Hanya teks dan simbol yang diperbolehkan.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'pic_name.required' => 'Nama perusahaan wajib diisi untuk klien industri.',
            'pic_name.regex' => 'Nama perusahaan / PIC tidak boleh mengandung angka.',
            'dob.required' => 'Tanggal lahir wajib diisi.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'religion.required' => 'Agama wajib dipilih.',
            'education.required' => 'Pendidikan terakhir wajib dipilih.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'occupation.required' => 'Pekerjaan saat ini wajib diisi untuk klien industri.',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['jenis'] = $jenis;
        $validated['status'] = $validated['status'] ?? 'unassigned';

        if ($isIndustri && empty($validated['service_type'])) {
            $validated['service_type'] = 'psikotes';
        }

        $extraNotes = [];
        if (!empty($validated['suku_bangsa'])) {
            $extraNotes[] = "Suku Bangsa: " . $validated['suku_bangsa'];
        }
        if (!empty($validated['posisi_dituju'])) {
            $extraNotes[] = "Posisi yang Dituju: " . $validated['posisi_dituju'];
        }
        if (!empty($validated['kontak_darurat'])) {
            $extraNotes[] = "Kontak Darurat: " . $validated['kontak_darurat'];
        }

        if (!empty($extraNotes)) {
            $currentNotes = trim($validated['notes'] ?? '');
            $validated['notes'] = implode("\n\n", array_filter([$currentNotes, implode("\n", $extraNotes)]));
        }

        unset($validated['suku_bangsa'], $validated['kontak_darurat'], $validated['posisi_dituju'], $validated['participants']);

        $client = Client::create($validated);

        return redirect()->route('clients.index')
            ->with('success', 'Data klien berhasil ditambahkan.');
    }

    /**
     * Aturan validasi opsional untuk checkbox sumber_info[] + sumber_info_lainnya
     * (mendukung array checkbox seperti formulir web publik maupun string legacy).
     */
    protected function sumberInfoOptionalRules(): array
    {
        $rawSumber = request()->input('sumber_info');
        $hasOther = false;
        if (is_array($rawSumber)) {
            $hasOther = in_array('Yang lain', $rawSumber, true) || in_array('Lainnya', $rawSumber, true);
        } elseif (is_string($rawSumber)) {
            $hasOther = in_array(trim($rawSumber), ['Yang lain', 'Lainnya'], true);
        }

        return [
            'sumber_info' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (!is_array($value) && !is_string($value)) {
                        $fail('Format sumber informasi tidak valid.');
                    }
                },
            ],
            'sumber_info_lainnya' => $hasOther
                ? ['required', 'string', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Normalisasi jawaban checkbox sumber_info[] + sumber_info_lainnya menjadi string rapi (1-to-1 dengan PublicClientFormController).
     */
    protected function formatSumberInfo(Request $request): string
    {
        $raw = $request->input('sumber_info');
        $otherText = trim((string) $request->input('sumber_info_lainnya', ''));

        if (is_array($raw)) {
            $items = [];
            foreach ($raw as $item) {
                $v = trim((string) $item);
                if ($v === '') {
                    continue;
                }
                if ($v === 'Yang lain' || $v === 'Lainnya') {
                    $items[] = $otherText !== '' ? ('Yang lain: ' . $otherText) : 'Yang lain';
                } else {
                    $items[] = $v;
                }
            }
            return implode(', ', array_unique($items));
        }

        $str = trim((string) $raw);
        if (($str === 'Yang lain' || $str === 'Lainnya') && $otherText !== '') {
            return 'Yang lain: ' . $otherText;
        }
        return $str;
    }

    protected function resolveSourceEnum(string $sumberInfo): string
    {
        $lower = strtolower($sumberInfo);
        if (str_contains($lower, 'referensi') || str_contains($lower, 'rujukan') || str_contains($lower, 'teman') || str_contains($lower, 'kerabat')) {
            return 'referral';
        }
        if (str_contains($lower, 'walk_in') || str_contains($lower, 'langsung')) {
            return 'walk_in';
        }
        return 'other';
    }

    protected function storeDewasaForm(Request $request)
    {
        $request->validate(array_merge([
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'alamat' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:255',
            'agama' => 'required|string|max:50',
            'pendidikan_terakhir' => 'required|string|max:100',
            'consent_agree' => 'required|in:Setuju',
            'urutan_kelahiran' => 'nullable|string|max:100',
            'suku_bangsa' => 'nullable|string|max:50',
            'pekerjaan' => 'nullable|string|max:150',
            'hobi' => 'nullable|string',
            'alasan_konseling' => 'nullable|string',
            'kondisi_saat_ini' => 'nullable|string',
            'pikiran_negatif' => 'nullable|string',
            'hal_ingin_ditingkatkan' => 'nullable|string',
            'karakter_kepribadian' => 'nullable|string',
            'ketakutan_phobia' => 'nullable|string',
            'jam_tidur' => 'nullable|string|max:50',
            'riwayat_trauma' => 'nullable|string',
            'riwayat_kesehatan' => 'nullable|string',
            'relasi_ayah' => 'nullable|string',
            'relasi_ibu' => 'nullable|string',
            'relasi_saudara' => 'nullable|string',
            'relasi_pasangan' => 'nullable|string',
            'relasi_anak' => 'nullable|string',
            'pernah_konseling' => 'nullable|string',
            'nama_konselor' => 'nullable|string|max:150',
            'kontak_darurat' => 'nullable|string|max:500',
            'preferensi_konseling' => 'required|string',
        ], $this->sumberInfoOptionalRules()), [
            'preferensi_konseling.required' => 'Preferensi proses konseling wajib dipilih.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'alamat.required' => 'Alamat tempat tinggal saat ini wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / HP aktif wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp / HP hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif wajib diisi.',
            'agama.required' => 'Agama / kepercayaan wajib dipilih atau diisi.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir wajib dipilih atau diisi.',
            'consent_agree.required' => 'Lembar persetujuan (informed consent) wajib disetujui.',
            'consent_agree.in' => 'Untuk melanjutkan pendaftaran, Anda harus memilih Setuju pada lembar persetujuan.',
            'sumber_info_lainnya.required' => 'Mohon tuliskan keterangan pada kolom "Yang lain".',
        ]);

        return DB::transaction(function () use ($request) {
            $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';
            $counselingType = $request->filled('preferensi_konseling') ? (str_contains(strtolower($request->preferensi_konseling), 'online') ? 'online' : 'offline') : null;
            $sumberInfoNormalized = $this->formatSumberInfo($request);

            $client = Client::resolveForFormSubmission(
                (string) $request->phone,
                (string) $request->nama_lengkap,
                'individu',
                $request->filled('existing_client_id') ? (int) $request->input('existing_client_id') : null,
                null,
                $request->email,
                $request->tanggal_lahir
            );
            $client->applyFormBiodata([
                'name' => trim((string) $request->nama_lengkap),
                'jenis' => 'individu',
                'gender' => $gender,
                'birth_place' => $request->tempat_lahir,
                'dob' => $request->tanggal_lahir,
                'address' => $request->alamat,
                'religion' => $request->agama,
                'education' => $request->pendidikan_terakhir,
                'occupation' => $request->pekerjaan,
                'email' => $request->email,
                'service_type' => 'Konseling Dewasa',
                'counseling_type' => $counselingType,
                'source' => $this->resolveSourceEnum($sumberInfoNormalized),
            ]);
            $client->ensureInitialStatus();
            $client->created_by = $client->created_by ?: auth()->id();
            $client->save();

            $ticketNumber = ClientForm::generateTicketNumber('dewasa');
            $answers = $request->except(['_token', 'from_client_modal', 'form_type', 'consent_agree', 'sumber_info_lainnya']);
            $answers['sumber_info'] = $sumberInfoNormalized;

            $clientForm = ClientForm::create([
                'ticket_number' => $ticketNumber,
                'form_type' => 'dewasa',
                'client_id' => $client->id,
                'booking_id' => null,
                'client_name' => trim((string) $request->nama_lengkap),
                'client_phone' => trim($request->phone),
                'consent_agreed' => true,
                'consent_agreed_at' => now(),
                'service_preference' => $counselingType,
                'booking_status' => 'belum_dibooking',
                'answers' => $answers,
                'ip_address' => $request->ip(),
            ]);

            if ($request->filled('existing_client_id')) {
                return redirect()->route('clients.show', ['client' => $client->id, 'tab' => 'konseling'])
                    ->with('success', 'Layanan baru ' . $client->name . ' berhasil didaftarkan melalui Formulir Riwayat Hidup Konseling - Dewasa (Tiket: ' . $ticketNumber . ').');
            }

            return redirect()->route('clients.index')
                ->with('success', 'Klien ' . $client->name . ' berhasil ditambahkan melalui Formulir Riwayat Hidup Konseling - Dewasa (Tiket: ' . $ticketNumber . ').');
        });
    }

    protected function storeAnakForm(Request $request)
    {
        $request->validate(array_merge([
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'alamat' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:255',
            'agama' => 'required|string|max:50',
            'pendidikan_terakhir' => 'required|string|max:100',
            'consent_agree' => 'required|in:Setuju',
            'urutan_kelahiran' => 'nullable|string|max:100',
            'suku_bangsa' => 'nullable|string|max:50',
            'status_pernikahan_ortu' => 'nullable|string|max:100',
            'alasan_konseling' => 'nullable|string',
            'kondisi_anak_saat_ini' => 'nullable|string',
            'hal_ingin_ditingkatkan' => 'nullable|string',
            'karakter_anak' => 'nullable|string',
            'prestasi_anak' => 'nullable|string',
            'ketakutan_phobia' => 'nullable|string',
            'riwayat_trauma' => 'nullable|string',
            'riwayat_kesehatan' => 'nullable|string',
            'relasi_ayah' => 'nullable|string',
            'relasi_ibu' => 'nullable|string',
            'relasi_saudara' => 'nullable|string',
            'relasi_teman' => 'nullable|string',
            'nama_ayah' => 'nullable|string|max:255',
            'jenis_kelamin_ayah' => 'nullable|string|max:50',
            'usia_ayah' => 'nullable|string|max:50',
            'pendidikan_ayah' => 'nullable|string|max:100',
            'pekerjaan_ayah' => 'nullable|string|max:100',
            'agama_ayah' => 'nullable|string|max:50',
            'urutan_kelahiran_ayah' => 'nullable|string|max:100',
            'alamat_ayah' => 'nullable|string',
            'phone_ayah' => 'nullable|string|max:50|regex:/^\+?[0-9]+$/',
            'pernikahan_ayah_ke' => 'nullable|string|max:50',
            'jumlah_anak_ayah' => 'nullable|string|max:50',
            'status_nikah_ayah' => 'nullable|string|max:50',
            'nama_ibu' => 'nullable|string|max:255',
            'jenis_kelamin_ibu' => 'nullable|string|max:50',
            'usia_ibu' => 'nullable|string|max:50',
            'pendidikan_ibu' => 'nullable|string|max:100',
            'pekerjaan_ibu' => 'nullable|string|max:100',
            'agama_ibu' => 'nullable|string|max:50',
            'urutan_kelahiran_ibu' => 'nullable|string|max:100',
            'alamat_ibu' => 'nullable|string',
            'phone_ibu' => 'nullable|string|max:50|regex:/^\+?[0-9]+$/',
            'pernikahan_ibu_ke' => 'nullable|string|max:50',
            'jumlah_anak_ibu' => 'nullable|string|max:50',
            'status_nikah_ibu' => 'nullable|string|max:50',
            'pernah_konseling' => 'nullable|string|max:50',
            'nama_konselor_lama' => 'nullable|string|max:255',
            'kontak_darurat' => 'nullable|string|max:500',
            'preferensi_konseling' => 'required|string|max:100',
        ], $this->sumberInfoOptionalRules()), [
            'preferensi_konseling.required' => 'Preferensi proses konseling wajib dipilih.',
            'nama_lengkap.required' => 'Nama lengkap anak wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin anak.',
            'tempat_lahir.required' => 'Tempat lahir anak wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir anak wajib diisi.',
            'alamat.required' => 'Alamat tinggal anak wajib diisi.',
            'phone.required' => 'Nomor Telp/HP anak atau kontak utama wajib diisi.',
            'phone.regex' => 'Nomor Telp/HP hanya boleh berisi angka.',
            'phone_ayah.regex' => 'Nomor HP ayah hanya boleh berisi angka.',
            'phone_ibu.regex' => 'Nomor HP ibu hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif wajib diisi.',
            'agama.required' => 'Agama/kepercayaan anak wajib diisi.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir anak wajib diisi.',
            'consent_agree.required' => 'Lembar persetujuan orang tua / wali wajib disetujui.',
            'consent_agree.in' => 'Untuk melanjutkan pendaftaran, Anda harus memilih Setuju pada lembar persetujuan.',
            'sumber_info_lainnya.required' => 'Mohon tuliskan keterangan pada kolom "Yang lain".',
        ]);

        return DB::transaction(function () use ($request) {
            $primaryPhone = !empty($request->phone) ? $request->phone : (!empty($request->phone_ibu) ? $request->phone_ibu : $request->phone_ayah);
            $gender = (strtolower($request->jenis_kelamin) === 'laki-laki' || strtolower($request->jenis_kelamin) === 'l') ? 'l' : 'p';
            $counselingType = $request->filled('preferensi_konseling') ? (str_contains(strtolower($request->preferensi_konseling), 'online') ? 'online' : 'offline') : null;
            $sumberInfoNormalized = $this->formatSumberInfo($request);

            $client = Client::resolveForFormSubmission(
                (string) $primaryPhone,
                (string) $request->nama_lengkap,
                'individu',
                $request->filled('existing_client_id') ? (int) $request->input('existing_client_id') : null,
                null,
                $request->email,
                $request->tanggal_lahir
            );
            $client->applyFormBiodata([
                'name' => trim((string) $request->nama_lengkap),
                'jenis' => 'individu',
                'gender' => $gender,
                'birth_place' => $request->tempat_lahir,
                'dob' => $request->tanggal_lahir,
                'address' => $request->alamat,
                'religion' => $request->agama,
                'education' => $request->pendidikan_terakhir,
                'email' => $request->email,
                'service_type' => 'Konseling Anak',
                'counseling_type' => $counselingType,
                'source' => $this->resolveSourceEnum($sumberInfoNormalized),
            ]);
            $client->ensureInitialStatus();
            $client->created_by = $client->created_by ?: auth()->id();
            $client->save();

            $ticketNumber = ClientForm::generateTicketNumber('anak');
            $answers = $request->except(['_token', 'from_client_modal', 'form_type', 'consent_agree', 'sumber_info_lainnya']);
            $answers['sumber_info'] = $sumberInfoNormalized;

            $clientForm = ClientForm::create([
                'ticket_number' => $ticketNumber,
                'form_type' => 'anak',
                'client_id' => $client->id,
                'booking_id' => null,
                'client_name' => trim((string) $request->nama_lengkap),
                'client_phone' => $primaryPhone,
                'consent_agreed' => true,
                'consent_agreed_at' => now(),
                'service_preference' => $counselingType,
                'booking_status' => 'belum_dibooking',
                'answers' => $answers,
                'ip_address' => $request->ip(),
            ]);

            if ($request->filled('existing_client_id')) {
                return redirect()->route('clients.show', ['client' => $client->id, 'tab' => 'konseling'])
                    ->with('success', 'Layanan baru ' . $client->name . ' berhasil didaftarkan melalui Formulir Riwayat Hidup Konseling - Anak (Tiket: ' . $ticketNumber . ').');
            }

            return redirect()->route('clients.index')
                ->with('success', 'Klien ' . $client->name . ' berhasil ditambahkan melalui Formulir Riwayat Hidup Konseling - Anak (Tiket: ' . $ticketNumber . ').');
        });
    }

    protected function storePraNikahForm(Request $request)
    {
        $request->validate(array_merge([
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'alamat' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'agama' => 'required|string|max:50',
            'pendidikan_terakhir' => 'required|string|max:100',
            'consent_agree' => 'required|in:Setuju',
            'urutan_kelahiran' => 'nullable|string|max:100',
            'suku_bangsa' => 'nullable|string|max:50',
            'pekerjaan' => 'nullable|string|max:150',
            'pernikahan_ke' => 'nullable|string|max:50',
            'jumlah_anak' => 'nullable|string|max:50',
            'alasan_konseling' => 'nullable|string',
            'nama_pasangan' => 'nullable|string|max:255',
            'jenis_kelamin_pasangan' => 'nullable|string|max:50',
            'tempat_lahir_pasangan' => 'nullable|string|max:100',
            'tanggal_lahir_pasangan' => 'nullable|date',
            'urutan_kelahiran_pasangan' => 'nullable|string|max:100',
            'alamat_pasangan' => 'nullable|string',
            'phone_pasangan' => 'nullable|string|max:50|regex:/^\+?[0-9]+$/',
            'email_pasangan' => 'nullable|email|max:150',
            'agama_pasangan' => 'nullable|string|max:50',
            'suku_bangsa_pasangan' => 'nullable|string|max:50',
            'pendidikan_terakhir_pasangan' => 'nullable|string|max:100',
            'pekerjaan_pasangan' => 'nullable|string|max:150',
            'pernikahan_pasangan_ke' => 'nullable|string|max:50',
            'jumlah_anak_pasangan' => 'nullable|string|max:50',
            'tanggal_rencana_pernikahan' => 'nullable|string|max:100',
            'lama_berkenalan' => 'nullable|string|max:100',
            'lama_berpacaran' => 'nullable|string|max:100',
            'harapan_pernikahan' => 'nullable|string',
            'hal_ingin_ditingkatkan' => 'nullable|string',
            'kelebihan_peran' => 'nullable|string',
            'kekurangan_peran' => 'nullable|string',
            'keluhan_hubungan' => 'nullable|string',
            'riwayat_trauma' => 'nullable|string',
            'riwayat_kesehatan' => 'nullable|string',
            'pernah_konseling' => 'nullable|string|max:50',
            'nama_konselor' => 'nullable|string|max:150',
            'kontak_darurat' => 'nullable|string|max:500',
            'preferensi_konseling' => 'required|string|max:100',
        ], $this->sumberInfoOptionalRules()), [
            'preferensi_konseling.required' => 'Preferensi proses konseling wajib dipilih.',
            'nama_lengkap.required' => 'Nama lengkap Anda wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin Anda.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'alamat.required' => 'Alamat tinggal wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / HP Anda wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp / HP Anda hanya boleh berisi angka.',
            'phone_pasangan.regex' => 'Nomor WhatsApp / HP pasangan hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif Anda wajib diisi.',
            'agama.required' => 'Agama wajib diisi.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir wajib diisi.',
            'consent_agree.required' => 'Lembar persetujuan (informed consent) wajib disetujui.',
            'consent_agree.in' => 'Untuk melanjutkan pendaftaran, Anda harus memilih Setuju pada lembar persetujuan.',
            'sumber_info_lainnya.required' => 'Mohon tuliskan keterangan pada kolom "Yang lain".',
        ]);

        return DB::transaction(function () use ($request) {
            $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';
            $counselingType = $request->filled('preferensi_konseling') ? (str_contains(strtolower($request->preferensi_konseling), 'online') ? 'online' : 'offline') : null;
            $sumberInfoNormalized = $this->formatSumberInfo($request);

            $client = Client::resolveForFormSubmission(
                (string) $request->phone,
                (string) $request->nama_lengkap,
                'individu',
                $request->filled('existing_client_id') ? (int) $request->input('existing_client_id') : null,
                null,
                $request->email,
                $request->tanggal_lahir
            );
            $client->applyFormBiodata([
                'name' => trim((string) $request->nama_lengkap),
                'jenis' => 'individu',
                'gender' => $gender,
                'birth_place' => $request->tempat_lahir,
                'dob' => $request->tanggal_lahir,
                'address' => $request->alamat,
                'religion' => $request->agama,
                'education' => $request->pendidikan_terakhir,
                'occupation' => $request->pekerjaan,
                'email' => $request->email,
                'service_type' => 'Konseling Pra-Nikah',
                'counseling_type' => $counselingType,
                'source' => $this->resolveSourceEnum($sumberInfoNormalized),
            ]);
            $client->ensureInitialStatus();
            $client->created_by = $client->created_by ?: auth()->id();
            $client->save();

            $ticketNumber = ClientForm::generateTicketNumber('pra_nikah');

            $partnerName = trim((string) $request->nama_pasangan);
            $formClientName = $partnerName !== ''
                ? trim($request->nama_lengkap) . ' & ' . $partnerName
                : trim($request->nama_lengkap);

            $answers = $request->except(['_token', 'from_client_modal', 'form_type', 'consent_agree', 'sumber_info_lainnya']);
            $answers['sumber_info'] = $sumberInfoNormalized;

            $clientForm = ClientForm::create([
                'ticket_number' => $ticketNumber,
                'form_type' => 'pra_nikah',
                'client_id' => $client->id,
                'booking_id' => null,
                'client_name' => $formClientName,
                'client_phone' => trim($request->phone),
                'consent_agreed' => true,
                'consent_agreed_at' => now(),
                'service_preference' => $counselingType,
                'booking_status' => 'belum_dibooking',
                'answers' => $answers,
                'ip_address' => $request->ip(),
            ]);

            if ($request->filled('existing_client_id')) {
                return redirect()->route('clients.show', ['client' => $client->id, 'tab' => 'konseling'])
                    ->with('success', 'Layanan baru ' . $client->name . ' berhasil didaftarkan melalui Formulir Riwayat Hidup Konseling - Pra Nikah (Tiket: ' . $ticketNumber . ').');
            }

            return redirect()->route('clients.index')
                ->with('success', 'Klien ' . $client->name . ' berhasil ditambahkan melalui Formulir Riwayat Hidup Konseling - Pra Nikah (Tiket: ' . $ticketNumber . ').');
        });
    }

    protected function storePernikahanForm(Request $request)
    {
        $request->validate(array_merge([
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'alamat' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'agama' => 'required|string|max:50',
            'pendidikan_terakhir' => 'required|string|max:100',
            'consent_agree' => 'required|in:Setuju',
            'urutan_kelahiran' => 'nullable|string|max:100',
            'suku_bangsa' => 'nullable|string|max:50',
            'pekerjaan' => 'nullable|string|max:150',
            'pernikahan_ke' => 'nullable|string|max:50',
            'jumlah_anak' => 'nullable|string|max:50',
            'alasan_konseling' => 'nullable|string',
            'nama_pasangan' => 'nullable|string|max:255',
            'jenis_kelamin_pasangan' => 'nullable|string|max:50',
            'tempat_lahir_pasangan' => 'nullable|string|max:100',
            'tanggal_lahir_pasangan' => 'nullable|date',
            'urutan_kelahiran_pasangan' => 'nullable|string|max:100',
            'alamat_pasangan' => 'nullable|string',
            'phone_pasangan' => 'nullable|string|max:50|regex:/^\+?[0-9]+$/',
            'email_pasangan' => 'nullable|email|max:150',
            'agama_pasangan' => 'nullable|string|max:50',
            'suku_bangsa_pasangan' => 'nullable|string|max:50',
            'pendidikan_terakhir_pasangan' => 'nullable|string|max:100',
            'pekerjaan_pasangan' => 'nullable|string|max:150',
            'pernikahan_pasangan_ke' => 'nullable|string|max:50',
            'jumlah_anak_pasangan' => 'nullable|string|max:50',
            'tempat_tanggal_pernikahan' => 'nullable|string|max:150',
            'lama_pernikahan' => 'nullable|string|max:100',
            'lama_berkenalan' => 'nullable|string|max:100',
            'lama_berpacaran' => 'nullable|string|max:100',
            'keluhan_utama' => 'nullable|string',
            'kemungkinan_perbaikan' => 'nullable|string',
            'hal_ingin_ditingkatkan' => 'nullable|string',
            'kelebihan_peran' => 'nullable|string',
            'kekurangan_peran' => 'nullable|string',
            'riwayat_trauma' => 'nullable|string',
            'riwayat_kesehatan' => 'nullable|string',
            'pernah_konseling' => 'nullable|string|max:50',
            'nama_konselor' => 'nullable|string|max:150',
            'kontak_darurat' => 'nullable|string|max:500',
            'preferensi_konseling' => 'required|string|max:100',
        ], $this->sumberInfoOptionalRules()), [
            'preferensi_konseling.required' => 'Preferensi proses konseling wajib dipilih.',
            'nama_lengkap.required' => 'Nama lengkap Anda wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin Anda.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'alamat.required' => 'Alamat tinggal wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / HP Anda wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp / HP Anda hanya boleh berisi angka.',
            'phone_pasangan.regex' => 'Nomor WhatsApp / HP pasangan hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif Anda wajib diisi.',
            'agama.required' => 'Agama wajib diisi.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir wajib diisi.',
            'consent_agree.required' => 'Lembar persetujuan (informed consent) wajib disetujui.',
            'consent_agree.in' => 'Untuk melanjutkan pendaftaran, Anda harus memilih Setuju pada lembar persetujuan.',
            'sumber_info_lainnya.required' => 'Mohon tuliskan keterangan pada kolom "Yang lain".',
        ]);

        return DB::transaction(function () use ($request) {
            $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';
            $counselingType = $request->filled('preferensi_konseling') ? (str_contains(strtolower($request->preferensi_konseling), 'online') ? 'online' : 'offline') : null;
            $sumberInfoNormalized = $this->formatSumberInfo($request);

            $client = Client::resolveForFormSubmission(
                (string) $request->phone,
                (string) $request->nama_lengkap,
                'individu',
                $request->filled('existing_client_id') ? (int) $request->input('existing_client_id') : null,
                null,
                $request->email,
                $request->tanggal_lahir
            );
            $client->applyFormBiodata([
                'name' => trim((string) $request->nama_lengkap),
                'jenis' => 'individu',
                'gender' => $gender,
                'birth_place' => $request->tempat_lahir,
                'dob' => $request->tanggal_lahir,
                'address' => $request->alamat,
                'religion' => $request->agama,
                'education' => $request->pendidikan_terakhir,
                'occupation' => $request->pekerjaan,
                'email' => $request->email,
                'service_type' => 'Konseling Pernikahan',
                'counseling_type' => $counselingType,
                'source' => $this->resolveSourceEnum($sumberInfoNormalized),
            ]);
            $client->ensureInitialStatus();
            $client->created_by = $client->created_by ?: auth()->id();
            $client->save();

            $ticketNumber = ClientForm::generateTicketNumber('pernikahan');

            $partnerName = trim((string) $request->nama_pasangan);
            $formClientName = $partnerName !== ''
                ? trim($request->nama_lengkap) . ' & ' . $partnerName
                : trim($request->nama_lengkap);

            $answers = $request->except(['_token', 'from_client_modal', 'form_type', 'consent_agree', 'sumber_info_lainnya']);
            $answers['sumber_info'] = $sumberInfoNormalized;

            $clientForm = ClientForm::create([
                'ticket_number' => $ticketNumber,
                'form_type' => 'pernikahan',
                'client_id' => $client->id,
                'booking_id' => null,
                'client_name' => $formClientName,
                'client_phone' => trim($request->phone),
                'consent_agreed' => true,
                'consent_agreed_at' => now(),
                'service_preference' => $counselingType,
                'booking_status' => 'belum_dibooking',
                'answers' => $answers,
                'ip_address' => $request->ip(),
            ]);

            if ($request->filled('existing_client_id')) {
                return redirect()->route('clients.show', ['client' => $client->id, 'tab' => 'konseling'])
                    ->with('success', 'Layanan baru ' . $client->name . ' berhasil didaftarkan melalui Formulir Riwayat Hidup Konseling - Pernikahan (Tiket: ' . $ticketNumber . ').');
            }

            return redirect()->route('clients.index')
                ->with('success', 'Klien ' . $client->name . ' berhasil ditambahkan melalui Formulir Riwayat Hidup Konseling - Pernikahan (Tiket: ' . $ticketNumber . ').');
        });
    }

    protected function storeBiographyEnForm(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'gender' => 'required|string|in:Male,Female',
            'birth_place' => 'required_without:birth_place_date|nullable|string|max:150',
            'birth_date' => 'required_without:birth_place_date|nullable|date',
            'birth_place_date' => 'nullable|string|max:150',
            'current_address' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'religion' => 'required|string|max:50',
            'last_education' => 'required|string|max:100',
            'consent_agree' => 'required|in:Agree',
            'birth_order' => 'nullable|string|max:100',
            'city_of_origin' => 'nullable|string|max:100',
            'ethnicity' => 'nullable|string|max:50',
            'occupation' => 'nullable|string|max:150',
            'father_name' => 'nullable|string|max:255',
            'father_gender' => 'nullable|string|max:50',
            'father_age' => 'nullable|string|max:50',
            'father_education' => 'nullable|string|max:100',
            'father_occupation' => 'nullable|string|max:150',
            'mother_name' => 'nullable|string|max:255',
            'mother_gender' => 'nullable|string|max:50',
            'mother_age' => 'nullable|string|max:50',
            'mother_education' => 'nullable|string|max:100',
            'mother_occupation' => 'nullable|string|max:150',
            'failed_grade_reason' => 'nullable|string',
            'achievements' => 'nullable|string',
            'traumatic_experience' => 'nullable|string',
            'serious_illness' => 'nullable|string',
            'psychological_consultation' => 'nullable|string',
            'strength_1' => 'nullable|string',
            'strength_2' => 'nullable|string',
            'strength_3' => 'nullable|string',
            'weakness_1' => 'nullable|string',
            'weakness_2' => 'nullable|string',
            'weakness_3' => 'nullable|string',
            'highest_score_subject' => 'nullable|string|max:255',
            'lowest_score_subject' => 'nullable|string|max:255',
            'favorite_subject' => 'nullable|string|max:255',
            'disliked_subject' => 'nullable|string|max:255',
            'learning_style' => 'nullable|string',
            'liked_activities' => 'nullable|string',
            'disliked_activities' => 'nullable|string',
            'dream_job' => 'nullable|string|max:255',
            'dream_job_done' => 'nullable|string',
            'dream_job_future' => 'nullable|string',
            'liked_field' => 'nullable|string',
            'disliked_field' => 'nullable|string',
            'liked_unskilled_activity' => 'nullable|string',
            'disliked_skilled_activity' => 'nullable|string',
            'self_description_essay' => 'nullable|string',
            'service_interest' => 'nullable|string|in:Counseling,Psychotest',
        ], [
            'full_name.required' => 'Full name is required.',
            'gender.required' => 'Please select your gender.',
            'birth_place.required_without' => 'Place of birth is required.',
            'birth_date.required_without' => 'Date of birth is required.',
            'current_address.required' => 'Current address is required.',
            'phone.required' => 'Active Mobile/WhatsApp number is required.',
            'phone.regex' => 'Mobile/WhatsApp number must contain numbers only.',
            'email.required' => 'Active email address is required.',
            'religion.required' => 'Religion is required.',
            'last_education.required' => 'Last education is required.',
            'consent_agree.required' => 'Declaration of authenticity is required.',
            'consent_agree.in' => 'You must select Agree on the declaration of authenticity.',
        ]);

        return DB::transaction(function () use ($request) {
            $gender = ($request->gender === 'Male') ? 'l' : 'p';
            $pref = strtolower((string) $request->input('preferred_counseling', 'offline'));
            $counselingType = str_contains($pref, 'online') ? 'online' : 'offline';

            $client = Client::resolveForFormSubmission(
                (string) $request->phone,
                (string) $request->full_name,
                'individu',
                $request->filled('existing_client_id') ? (int) $request->input('existing_client_id') : null,
                null,
                $request->email,
                $request->birth_date
            );
            $serviceInterest = trim((string) $request->input('service_interest', ''));
            $resolvedServiceType = match ($serviceInterest) {
                'Counseling' => 'Konseling (Biography EN)',
                'Psychotest' => 'Psikotes (Biography EN)',
                default => 'Biography Form (English)',
            };

            $client->applyFormBiodata([
                'name' => trim((string) $request->full_name),
                'jenis' => 'individu',
                'gender' => $gender,
                'birth_place' => $request->birth_place ?? $request->birth_place_date,
                'dob' => $request->filled('birth_date') ? $request->birth_date : null,
                'address' => $request->current_address,
                'religion' => $request->religion,
                'education' => $request->last_education,
                'occupation' => $request->filled('occupation') ? trim((string) $request->occupation) : null,
                'email' => $request->email,
                'service_type' => $resolvedServiceType,
                'counseling_type' => $counselingType,
                'source' => 'other',
            ]);
            $client->ensureInitialStatus();
            $client->created_by = $client->created_by ?: auth()->id();
            $client->save();

            $ticketNumber = ClientForm::generateTicketNumber('biography_en');

            $clientForm = ClientForm::create([
                'ticket_number' => $ticketNumber,
                'form_type' => 'biography_en',
                'client_id' => $client->id,
                'booking_id' => null,
                'client_name' => trim((string) $request->full_name),
                'client_phone' => trim($request->phone),
                'consent_agreed' => true,
                'consent_agreed_at' => now(),
                'service_preference' => $counselingType,
                'booking_status' => 'belum_dibooking',
                'answers' => $request->except(['_token', 'from_client_modal', 'form_type', 'consent_agree']),
                'ip_address' => $request->ip(),
            ]);

            if ($request->filled('existing_client_id')) {
                $targetTab = $serviceInterest === 'Counseling' ? 'konseling' : 'psikotes';
                return redirect()->route('clients.show', ['client' => $client->id, 'tab' => $targetTab])
                    ->with('success', 'Layanan baru ' . $client->name . ' berhasil didaftarkan melalui Biography Form (Tiket: ' . $ticketNumber . ').');
            }

            return redirect()->route('clients.index')
                ->with('success', 'Client ' . $client->name . ' has been successfully added via Biography Form (Ticket: ' . $ticketNumber . ').');
        });
    }

    protected function storeNonIndustriForm(Request $request)
    {
        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required_without:tempat_tanggal_lahir|nullable|string|max:150',
            'tanggal_lahir' => 'required_without:tempat_tanggal_lahir|nullable|date',
            'tempat_tanggal_lahir' => 'nullable|string|max:150',
            'alamat_sekarang' => 'required|string',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'agama' => 'required|string|max:50',
            'pendidikan_terakhir' => 'required|string|max:100',
            'consent_agree' => 'required|in:Setuju',
            'urutan_kelahiran' => 'nullable|string|max:100',
            'asal_kota' => 'nullable|string|max:100',
            'suku_bangsa' => 'nullable|string|max:50',
            'nama_sekolah_1' => 'nullable|string|max:255',
            'kota_sekolah_1' => 'nullable|string|max:100',
            'tahun_masuk_sekolah_1' => 'nullable|string|max:50',
            'tahun_keluar_sekolah_1' => 'nullable|string|max:50',
            'tidak_naik_kelas' => 'nullable|string',
            'tidak_naik_kelas_alasan' => 'nullable|string',
            'kelebihan_1' => 'nullable|string',
            'kelebihan_2' => 'nullable|string',
            'kelebihan_3' => 'nullable|string',
            'kelemahan_1' => 'nullable|string',
            'kelemahan_2' => 'nullable|string',
            'kelemahan_3' => 'nullable|string',
            'mapel_nilai_tertinggi' => 'nullable|string|max:255',
            'mapel_nilai_terendah' => 'nullable|string|max:255',
            'mata_pelajaran_disukai' => 'nullable|string|max:255',
            'mata_pelajaran_tidak_disukai' => 'nullable|string|max:255',
            'gaya_belajar' => 'nullable|string',
            'kegiatan_disenangi' => 'nullable|string',
            'kegiatan_tidak_disenangi' => 'nullable|string',
            'cita_cita' => 'nullable|string|max:255',
            'usaha_cita_cita' => 'nullable|string',
            'rencana_cita_cita' => 'nullable|string',
            'bidang_pekerjaan_disukai' => 'nullable|string',
            'bidang_pekerjaan_tidak_disukai' => 'nullable|string',
            'aktivitas_disukai_kurang_mahir' => 'nullable|string',
            'aktivitas_tidak_disukai_cukup_mahir' => 'nullable|string',
            'deskripsi_diri_bebas' => 'nullable|string',
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin.',
            'tempat_lahir.required_without' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required_without' => 'Tanggal lahir wajib diisi.',
            'alamat_sekarang.required' => 'Alamat tempat tinggal sekarang wajib diisi.',
            'phone.required' => 'Nomor Telp/HP/WhatsApp aktif wajib diisi.',
            'phone.regex' => 'Nomor Telp/HP/WhatsApp hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif wajib diisi.',
            'agama.required' => 'Agama/kepercayaan wajib diisi.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir yang berijazah wajib diisi.',
            'consent_agree.required' => 'Pernyataan kejujuran wajib disetujui.',
            'consent_agree.in' => 'Untuk melanjutkan pendaftaran, Anda harus memilih Setuju pada pernyataan kejujuran.',
        ]);

        return DB::transaction(function () use ($request) {
            $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';

            $client = Client::resolveForFormSubmission(
                (string) $request->phone,
                (string) $request->nama_lengkap,
                'individu',
                $request->filled('existing_client_id') ? (int) $request->input('existing_client_id') : null,
                null,
                $request->email,
                $request->tanggal_lahir
            );
            $client->applyFormBiodata([
                'name' => trim((string) $request->nama_lengkap),
                'jenis' => 'individu',
                'gender' => $gender,
                'birth_place' => $request->tempat_lahir ?? $request->tempat_tanggal_lahir,
                'dob' => $request->filled('tanggal_lahir') ? $request->tanggal_lahir : null,
                'address' => $request->alamat_sekarang,
                'religion' => $request->agama,
                'education' => $request->pendidikan_terakhir,
                'occupation' => 'Peserta Non-Industri',
                'email' => $request->email,
                'service_type' => 'Layanan Non-Industri',
                'counseling_type' => 'offline',
                'source' => 'other',
            ]);
            $client->ensureInitialStatus();
            $client->created_by = $client->created_by ?: auth()->id();
            $client->save();

            $ticketNumber = ClientForm::generateTicketNumber('non_industri');

            ClientForm::create([
                'ticket_number' => $ticketNumber,
                'form_type' => 'non_industri',
                'client_id' => $client->id,
                'booking_id' => null,
                'client_name' => trim((string) $request->nama_lengkap),
                'client_phone' => trim($request->phone),
                'consent_agreed' => true,
                'consent_agreed_at' => now(),
                'service_preference' => 'offline',
                'booking_status' => 'belum_dibooking',
                'answers' => $request->except(['_token', 'from_client_modal', 'form_type', 'consent_agree']),
                'ip_address' => $request->ip(),
            ]);

            if ($request->filled('existing_client_id')) {
                return redirect()->route('clients.show', ['client' => $client->id, 'tab' => 'psikotes'])
                    ->with('success', 'Layanan baru ' . $client->name . ' berhasil didaftarkan melalui Formulir Riwayat Hidup - Non-Industri (Tiket: ' . $ticketNumber . ').');
            }

            return redirect()->route('clients.index')
                ->with('success', 'Klien ' . $client->name . ' berhasil ditambahkan melalui Formulir Riwayat Hidup - Non-Industri (Tiket: ' . $ticketNumber . ').');
        });
    }

    protected function storeIndustriForm(Request $request)
    {
        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'nama_perusahaan' => 'required|string|max:255',
            'pic_name' => 'nullable|string|max:255',
            'nama_pic' => 'nullable|string|max:255',
            'pekerjaan_saat_ini' => 'required|string|max:150',
            'jenis_kelamin' => 'required|string|in:Laki-Laki,Perempuan',
            'tempat_lahir' => 'required_without:tempat_tanggal_lahir|nullable|string|max:150',
            'tanggal_lahir' => 'required_without:tempat_tanggal_lahir|nullable|date',
            'tempat_tanggal_lahir' => 'nullable|string|max:150',
            'alamat_sekarang' => 'nullable|string',
            'agama' => 'nullable|string|max:50',
            'pendidikan_terakhir' => 'required|string|max:100',
            'phone' => 'required|string|max:50|regex:/^\+?[0-9]+$/',
            'email' => 'required|email|max:150',
            'consent_agree' => 'required|in:Setuju',
            'urutan_kelahiran' => 'nullable|string|max:100',
            'asal_kota' => 'nullable|string|max:100',
            'suku_bangsa' => 'nullable|string|max:50',
            'status_perkawinan' => 'nullable|string|max:50',
            'posisi_dituju' => 'nullable|string|max:150',
            'pss_1' => 'nullable',
            'pss_2' => 'nullable',
            'pss_3' => 'nullable',
            'pss_4' => 'nullable',
            'pss_5' => 'nullable',
            'pss_6' => 'nullable',
            'pss_7' => 'nullable',
            'pss_8' => 'nullable',
            'pss_9' => 'nullable',
            'pss_10' => 'nullable',
            'nama_sekolah_1' => 'nullable|string|max:255',
            'kota_sekolah_1' => 'nullable|string|max:100',
            'tahun_masuk_sekolah_1' => 'nullable|string|max:50',
            'tahun_keluar_sekolah_1' => 'nullable|string|max:50',
            'keterangan_sekolah_1' => 'nullable|string|max:255',
            'ekspektasi_gaji_tunjangan' => 'nullable|string',
            'kelebihan_1' => 'nullable|string|max:255',
            'kelebihan_2' => 'nullable|string|max:255',
            'kelebihan_3' => 'nullable|string|max:255',
            'kelemahan_1' => 'nullable|string|max:255',
            'kelemahan_2' => 'nullable|string|max:255',
            'kelemahan_3' => 'nullable|string|max:255',
            'hobi' => 'nullable|string|max:255',
            'deskripsi_diri_bebas' => 'nullable|string',
        ], [
            'nama_lengkap.required' => 'Nama lengkap beserta gelar (jika ada) wajib diisi.',
            'nama_perusahaan.required' => 'Nama perusahaan wajib diisi.',
            'pekerjaan_saat_ini.required' => 'Pekerjaan saat ini wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin.',
            'tempat_lahir.required_without' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required_without' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'tempat_tanggal_lahir.required' => 'Tempat & tanggal lahir wajib diisi.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir wajib dipilih.',
            'phone.required' => 'Nomor Telp/HP/WhatsApp aktif wajib diisi.',
            'phone.regex' => 'Nomor Telp/HP/WhatsApp hanya boleh berisi angka.',
            'email.required' => 'Alamat email aktif wajib diisi.',
            'consent_agree.required' => 'Pernyataan kejujuran wajib disetujui.',
        ]);

        return DB::transaction(function () use ($request) {
            $gender = ($request->jenis_kelamin === 'Laki-Laki') ? 'l' : 'p';

            $client = Client::resolveForFormSubmission(
                (string) $request->phone,
                (string) $request->nama_lengkap,
                'industri',
                $request->filled('existing_client_id') ? (int) $request->input('existing_client_id') : null,
                (string) $request->nama_perusahaan,
                $request->email,
                $request->tanggal_lahir
            );
            $client->applyFormBiodata([
                'name' => trim((string) $request->nama_lengkap),
                'jenis' => 'industri',
                'company_name' => trim((string) $request->nama_perusahaan),
                'pic_name' => $request->filled('pic_name')
                    ? trim((string) $request->pic_name)
                    : ($request->filled('nama_pic') ? trim((string) $request->nama_pic) : null),
                'gender' => $gender,
                'birth_place' => $request->tempat_lahir ?? $request->tempat_tanggal_lahir,
                'dob' => $request->filled('tanggal_lahir') ? $request->tanggal_lahir : null,
                'address' => $request->alamat_sekarang,
                'religion' => $request->agama,
                'education' => $request->pendidikan_terakhir,
                'occupation' => $request->filled('pekerjaan_saat_ini') ? trim((string) $request->pekerjaan_saat_ini) : null,
                'email' => $request->email,
                'service_type' => 'Layanan Industri',
                'counseling_type' => 'offline',
                'source' => 'other',
            ]);
            $client->ensureInitialStatus();
            $client->created_by = $client->created_by ?: auth()->id();
            $client->save();

            $ticketNumber = ClientForm::generateTicketNumber('industri');

            ClientForm::create([
                'ticket_number' => $ticketNumber,
                'form_type' => 'industri',
                'client_id' => $client->id,
                'booking_id' => null,
                'client_name' => trim((string) $request->nama_lengkap),
                'client_phone' => trim($request->phone),
                'company_name' => trim($request->nama_perusahaan),
                'consent_agreed' => true,
                'consent_agreed_at' => now(),
                'service_preference' => 'offline',
                'booking_status' => 'belum_dibooking',
                'answers' => $request->except(['_token', 'from_client_modal', 'form_type', 'consent_agree']),
                'ip_address' => $request->ip(),
            ]);

            if ($request->filled('existing_client_id')) {
                return redirect()->route('clients.show', ['client' => $client->id, 'tab' => 'psikotes'])
                    ->with('success', 'Layanan baru ' . $client->name . ' berhasil didaftarkan melalui Formulir Riwayat Hidup - Industri (Tiket: ' . $ticketNumber . ').');
            }

            return redirect()->route('clients.index')
                ->with('success', 'Klien ' . $client->name . ' berhasil ditambahkan melalui Formulir Riwayat Hidup - Industri (Tiket: ' . $ticketNumber . ').');
        });
    }

    public function show(Client $client)
    {
        $this->authorize('view', $client);

        ActivityLogger::recordOnceWithinMinutes(
            'privasi',
            'client.viewed',
            'Membuka Profil Klien',
            'Membuka halaman detail profil & berkas klien ' . $client->name . '.',
            $client->name,
            [
                'subject_type' => 'Client',
                'subject_id' => $client->id,
            ]
        );

        $client->load([
            'clientForms' => fn($q) => $q->latest(),
            'clientForms.booking',
            'creator',
            'pairings.counselor',
            'pairings.assigner',
            'bookings.followUps',
            'bookings.clientForm',
            'bookings.clientForms',
            'bookings.participants',
            'bookings.paymentTransaction',
            'bookings.counselor',
            'bookings.staffPenguji',
            'bookings.staffKoreksi',
            'bookings.staffPelapor',
            'bookings.assignees.user',
            'bookings.assignees.counselor',
            'bookings.candidates.assignedPsikolog',
            'bookings.candidates.assignedEditor',
            'bookingCandidates.booking.followUps',
            'bookingCandidates.booking.clientForm',
            'bookingCandidates.booking.clientForms',
            'bookingCandidates.booking.company',
            'bookingCandidates.booking.counselor',
            'bookingCandidates.booking.staffPenguji',
            'bookingCandidates.booking.assignees.user',
            'bookingCandidates.booking.assignees.counselor',
            'bookingCandidates.booking.candidates.assignedPsikolog',
            'bookingCandidates.booking.candidates.assignedEditor',
            'clientParticipants',
        ]);

        $counselors = Counselor::where('status', 'active')->orderBy('name')->get();
        $staffMembers = User::where('role', 'staff')->orderBy('name')->get();
        if ($staffMembers->isEmpty()) {
            $staffMembers = User::orderBy('name')->get();
        }

        return view('clients.client-profile-detail', compact('client', 'counselors', 'staffMembers'));
    }

    public function edit(Client $client)
    {
        $this->authorize('update', $client);

        $counselors = Counselor::where('status', 'active')->orderBy('name')->get();
        $upcomingRecord = null;
        $activePairing = $client->pairings()->where('status', 'active')->latest()->first();

        return view('clients.client-edit-form', compact('client', 'counselors', 'upcomingRecord', 'activePairing'));
    }

    public function update(Request $request, Client $client)
    {
        $this->authorize('update', $client);

        if ($request->has('gender')) {
            $rawGender = strtolower(trim((string)$request->input('gender')));
            if (in_array($rawGender, ['l', 'male', 'laki-laki', 'laki - laki', 'pria'])) {
                $request->merge(['gender' => 'l']);
            } elseif (in_array($rawGender, ['p', 'female', 'perempuan', 'wanita'])) {
                $request->merge(['gender' => 'p']);
            }
        }

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'regex:/^[^0-9]+$/u',
            ],
            'company_name' => 'nullable|string|max:255',
            'pic_name' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[^0-9]+$/u',
            ],
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[0-9]+$/',
                function ($attribute, $value, $fail) {
                    $len = strlen((string) $value);
                    if ($len < 10 || $len > 13) {
                        $fail('Jumlah nomor telepon harus berjumlah antara 10 hingga 13 digit angka.');
                    }
                },
            ],
            'email' => 'required|email|max:255',
            'gender' => 'nullable|in:l,p,male,female,laki-laki,perempuan,non_binary,transgender,prefer_not_to_say,other',
            'birth_place' => 'nullable|string|max:255',
            'dob' => 'nullable|date',
            'religion' => 'nullable|string|max:100',
            'occupation' => 'nullable|string|max:255',
            'education' => 'nullable|string|max:100',
            'marital_status' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:1000',
            'source' => 'nullable|string|max:255',
            'status' => 'sometimes|required|in:unassigned,assigned,ongoing,unpaid,paid,needs_followup,completed',
            'notes' => 'nullable|string',
            // Schedule fields
            'counselor_id' => 'nullable|exists:counselors,id',
            'scheduled_at' => 'nullable|date',
            'end_time' => 'nullable|date|after:scheduled_at',
            'session_type' => 'nullable|in:tatap_muka,online,whatsapp',
            'location' => 'nullable|string|max:255',
            'participants' => 'nullable|array|min:2',
            'participants.*' => 'required|string|max:255',
            // Biodata Pasangan (khusus klien dengan formulir pra_nikah / pernikahan)
            'partner_form_id' => 'nullable|integer|exists:client_forms,id',
            'partner_name' => 'nullable|string|max:255',
            'partner_gender' => 'nullable|string|max:50',
            'partner_birth_place' => 'nullable|string|max:150',
            'partner_dob' => 'nullable|date',
            'partner_religion' => 'nullable|string|max:100',
            'partner_ethnicity' => 'nullable|string|max:100',
            'partner_phone' => 'nullable|string|max:30|regex:/^\+?[0-9]+$/',
            'partner_email' => 'nullable|email|max:255',
            'partner_education' => 'nullable|string|max:100',
            'partner_occupation' => 'nullable|string|max:255',
            'partner_address' => 'nullable|string|max:1000',
        ], [
            'name.regex' => 'Nama tidak boleh mengandung angka. Hanya teks dan simbol yang diperbolehkan.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'partner_phone.regex' => 'Nomor telepon pasangan hanya boleh berisi angka.',
            'partner_email.email' => 'Format alamat email pasangan tidak valid.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'participants.min' => 'Daftar peserta harus memiliki minimal 2 orang.',
            'participants.*.required' => 'Nama peserta tidak boleh kosong.',
        ]);

        if (!empty($validated['counselor_id']) || !empty($validated['scheduled_at'])) {
            if (($validated['status'] ?? $client->status) === 'unassigned') {
                $validated['status'] = 'assigned';
            }
        }

        $participants = $validated['participants'] ?? null;
        $partnerFields = [
            'partner_form_id', 'partner_name', 'partner_gender', 'partner_birth_place',
            'partner_dob', 'partner_religion', 'partner_ethnicity', 'partner_phone',
            'partner_email', 'partner_education', 'partner_occupation', 'partner_address',
        ];
        $partnerData = [];
        foreach ($partnerFields as $pf) {
            if (array_key_exists($pf, $validated)) {
                $partnerData[$pf] = $validated[$pf];
                unset($validated[$pf]);
            }
        }
        unset($validated['participants']);

        if (isset($validated['gender'])) {
            $rawGender = strtolower(trim((string)$validated['gender']));
            if (in_array($rawGender, ['l', 'male', 'laki-laki', 'laki - laki', 'pria'])) {
                $validated['gender'] = 'l';
            } elseif (in_array($rawGender, ['p', 'female', 'perempuan', 'wanita'])) {
                $validated['gender'] = 'p';
            }
        }

        // Simpan perubahan Biodata Pasangan pada data master website (clients.partner_biodata),
        // tanpa mengubah arsip formulir asli (client_forms) yang bersifat permanen (immutable snapshot).
        $partnerFieldMap = [
            'partner_name' => 'nama_pasangan',
            'partner_gender' => 'jenis_kelamin_pasangan',
            'partner_birth_place' => 'tempat_lahir_pasangan',
            'partner_dob' => 'tanggal_lahir_pasangan',
            'partner_religion' => 'agama_pasangan',
            'partner_ethnicity' => 'suku_bangsa_pasangan',
            'partner_phone' => 'phone_pasangan',
            'partner_email' => 'email_pasangan',
            'partner_education' => 'pendidikan_terakhir_pasangan',
            'partner_occupation' => 'pekerjaan_pasangan',
            'partner_address' => 'alamat_pasangan',
        ];
        $partnerUpdates = [];
        foreach ($partnerFieldMap as $reqKey => $storageKey) {
            if (array_key_exists($reqKey, $partnerData)) {
                $partnerUpdates[$storageKey] = $partnerData[$reqKey];
            }
        }
        if (!empty($partnerUpdates)) {
            $existingPartnerBiodata = is_array($client->partner_biodata) ? $client->partner_biodata : [];
            $validated['partner_biodata'] = array_merge($existingPartnerBiodata, $partnerUpdates);
        }

        $client->update($validated);

        if ($request->has('participants') && is_array($participants)) {
            $cleanParticipants = array_filter(
                array_map('trim', $participants),
                fn($item) => !empty($item)
            );
            if (!empty($cleanParticipants)) {
                $client->clientParticipants()->delete();
                foreach ($cleanParticipants as $name) {
                    \App\Models\ClientParticipant::create([
                        'client_id' => $client->id,
                        'nama_peserta' => $name,
                    ]);
                }
            }
        }

        if (!empty($validated['counselor_id'])) {
            Pairing::firstOrCreate([
                'client_id' => $client->id,
                'counselor_id' => $validated['counselor_id'],
            ], [
                'status' => 'active',
                'assigned_by' => auth()->id(),
            ]);
        }


        return redirect()->back()->with('success', 'Data klien berhasil diperbarui.');
    }

    public function destroy(Request $request, Client $client)
    {
        $this->authorize('delete', $client);

        $request->validate([
            'audit_reason' => 'required|string|min:5|max:500',
        ], [
            'audit_reason.required' => 'Alasan penghapusan data klien wajib diisi minimal 5 karakter untuk pencatatan audit.',
            'audit_reason.min' => 'Alasan penghapusan data klien minimal 5 karakter.',
        ]);

        $gcalService = app(\App\Services\GoogleCalendarService::class);
        $slaService = app(\App\Services\PsychotestSlaService::class);

        $affectedSlots = [];
        $client->load(['bookings.candidates']);
        foreach ($client->bookings as $booking) {
            $gcalService->deleteBookingEvents($booking);
            if ($booking->kategori === 'psikotes' && $booking->tanggal_dijadwalkan) {
                $date = \Carbon\Carbon::parse($booking->tanggal_dijadwalkan);
                foreach ($booking->candidates->pluck('assigned_psikolog_id')->filter()->unique() as $cId) {
                    $affectedSlots[] = [(int) $cId, $date];
                }
            }
        }

        // Soft-delete klien (berkas formulir tetap tersimpan di DB untuk pemulihan audit; otomatis tersembunyi dari daftar aktif)
        $client->delete();

        foreach ($affectedSlots as [$counselorId, $date]) {
            $slaService->recalculatePsychologistDay($counselorId, $date);
        }

        return redirect()->route('clients.index')->with('success', 'Klien berhasil dihapus.');
    }

    /**
     * Tambahkan catatan baru untuk klien dengan tanggal tertentu.
     */
    public function storeNote(Request $request, Client $client)
    {
        $this->authorize('update', $client);

        $request->validate([
            'note' => 'required|string',
            'date' => 'nullable|date',
        ], [
            'note.required' => 'Isi catatan tidak boleh kosong.',
        ]);

        $notes = $client->notes_list;
        // Gunakan waktu saat catatan dibuat secara presisi hingga detik
        $date = now();

        $notes[] = [
            'id' => 'note_' . time() . '_' . substr(bin2hex(random_bytes(2)), 0, 4),
            'date' => $date->format('Y-m-d H:i:s'),
            'note' => trim($request->note),
        ];

        usort($notes, fn($a, $b) => strcmp($b['date'], $a['date']));

        $client->update([
            'notes' => json_encode($notes, JSON_UNESCAPED_UNICODE),
        ]);

        return redirect()->to(route('clients.show', $client) . '?tab=catatan')
            ->with('success', 'Catatan baru berhasil ditambahkan.');
    }

    /**
     * Perbarui catatan yang sudah ada berdasarkan ID catatan.
     */
    public function updateNote(Request $request, Client $client, string $noteId)
    {
        $this->authorize('update', $client);

        $request->validate([
            'note' => 'nullable|string',
            'date' => 'nullable|date',
        ]);

        $noteText = trim($request->note ?? '');

        // Jika teks catatan dikosongkan saat edit, otomatis hapus catatan tersebut
        if ($noteText === '') {
            return $this->destroyNote($client, $noteId);
        }

        $notes = $client->notes_list;
        $found = false;

        foreach ($notes as &$item) {
            if ($item['id'] === $noteId) {
                // Tanggal dan waktu diperbarui mengikuti waktu saat menyimpan perubahan yang baru
                $item['date'] = now()->format('Y-m-d H:i:s');
                $item['note'] = $noteText;
                $found = true;
                break;
            }
        }
        unset($item);

        if (!$found) {
            return redirect()->to(route('clients.show', $client) . '?tab=catatan')
                ->with('error', 'Catatan tidak ditemukan.');
        }

        usort($notes, fn($a, $b) => strcmp($b['date'], $a['date']));

        $client->update([
            'notes' => json_encode($notes, JSON_UNESCAPED_UNICODE),
        ]);

        return redirect()->to(route('clients.show', $client) . '?tab=catatan')
            ->with('success', 'Catatan berhasil diperbarui.');
    }

    /**
     * Hapus satu catatan berdasarkan ID catatan.
     */
    public function destroyNote(Client $client, string $noteId)
    {
        $this->authorize('update', $client);

        $notes = array_values(array_filter(
            $client->notes_list,
            fn($item) => $item['id'] !== $noteId
        ));

        $client->update([
            'notes' => empty($notes) ? null : json_encode($notes, JSON_UNESCAPED_UNICODE),
        ]);

        return redirect()->to(route('clients.show', $client) . '?tab=catatan')
            ->with('success', 'Catatan berhasil dihapus.');
    }

}

