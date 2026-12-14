<?php

namespace Tests\Feature;

use App\Mail\IncomingClientFormMail;
use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\BookingServiceItem;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Company;
use App\Models\Counselor;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class KakAyuConfirmedWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $psikologUser;
    private Counselor $counselor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin UC PSC']);
        $this->staff = User::factory()->create(['role' => 'staff', 'name' => 'Staff UC PSC']);
        $this->counselor = Counselor::create([
            'name' => 'Psikolog Uji, M.Psi., Psikolog',
            'email' => 'psikolog.uji@uc.ac.id',
            'phone' => '081200001111',
            'status' => 'active',
        ]);
        $this->psikologUser = User::factory()->create([
            'role' => 'psikolog',
            'name' => $this->counselor->name,
            'counselor_id' => $this->counselor->id,
        ]);
    }

    public function test_dashboard_completed_kpi_defaults_to_current_calendar_month(): void
    {
        $client = Client::create([
            'name' => 'Klien Selesai Bulanan',
            'jenis' => 'individu',
            'phone' => '081234561111',
            'status' => 'ongoing',
        ]);

        // 1 sesi selesai di bulan berjalan
        Booking::create([
            'client_id' => $client->id,
            'counselor_id' => $this->counselor->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => now('Asia/Jakarta')->toDateString(),
            'tanggal_dijadwalkan' => now('Asia/Jakarta')->toDateString(),
            'session_start' => '09:00',
            'session_end' => '10:00',
            'status' => 'selesai',
            'billing_scheme' => 'v',
            'payment_workflow_status' => 'lunas',
            'price' => 350000,
        ]);

        // 1 sesi selesai di bulan lalu (tidak boleh masuk hitungan default bulan ini)
        Booking::create([
            'client_id' => $client->id,
            'counselor_id' => $this->counselor->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => now('Asia/Jakarta')->subMonth()->startOfMonth()->toDateString(),
            'tanggal_dijadwalkan' => now('Asia/Jakarta')->subMonth()->startOfMonth()->toDateString(),
            'session_start' => '09:00',
            'session_end' => '10:00',
            'status' => 'selesai',
            'billing_scheme' => 'v',
            'payment_workflow_status' => 'lunas',
            'price' => 350000,
        ]);

        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $stats = $response->viewData('stats');

        $this->assertSame(1, $stats['completed_total']);
        $this->assertSame(1, $stats['completed_konseling']);
    }

    public function test_returning_client_matches_by_email_or_normalized_phone_and_protects_biodata(): void
    {
        $existing = Client::create([
            'name' => 'Muhammad Ilham Fadhilah',
            'jenis' => 'individu',
            'phone' => '081252592485',
            'email' => 'ilham.lama@example.com',
            'dob' => '1999-05-10',
            'address' => 'Jl. Alamat Lama No. 1, Surabaya',
            'occupation' => 'Software Engineer',
            'education' => null,
            'status' => 'assigned',
        ]);

        // 1. Daftar ulang dengan No. HP baru tapi Email sama + nama gelar belakang -> dikenali sebagai klien lama
        $matchedByEmail = Client::resolveForFormSubmission(
            '089988776655',
            'Muhammad Ilham Fadhilah, S.Kom.',
            'individu',
            null,
            null,
            'ILHAM.LAMA@example.com',
            '1999-05-10'
        );
        $this->assertSame($existing->id, $matchedByEmail->id);

        // 2. Daftar ulang dengan format +628... + singkatan inisial "M. Ilham Fadhilah" + DOB sama -> dikenali sebagai klien lama
        $matchedByInitial = Client::resolveForFormSubmission(
            '+62 812-5259-2485',
            'M. Ilham Fadhilah',
            'individu',
            null,
            null,
            'email.baru@example.com',
            '1999-05-10'
        );
        $this->assertSame($existing->id, $matchedByInitial->id);

        // 3. Kakak-beradik berbagi HP & Email orang tua sama tapi nama & DOB berbeda -> TETAP DIPISAH
        $sibling = Client::resolveForFormSubmission(
            '081252592485',
            'Aisyah Fadhilah',
            'individu',
            null,
            null,
            'ilham.lama@example.com',
            '2003-08-21'
        );
        $this->assertFalse($sibling->exists);

        // 4. Mode fill-empty-only: tidak menimpa address/occupation lama, tetapi mengisi education yang masih kosong
        $existing->applyFormBiodata([
            'address' => 'Jl. Typo Alamat Sementara',
            'occupation' => 'Mahasiswa Typo',
            'education' => 'S1 Teknik Informatika',
        ]);
        $existing->save();
        $existing->refresh();

        $this->assertSame('Jl. Alamat Lama No. 1, Surabaya', $existing->address);
        $this->assertSame('Software Engineer', $existing->occupation);
        $this->assertSame('S1 Teknik Informatika', $existing->education);
    }

    public function test_admin_can_create_followup_counseling_booking_without_consuming_unrelated_form(): void
    {
        $client = Client::create([
            'name' => 'Klien Sesi Lanjutan',
            'jenis' => 'individu',
            'phone' => '081234562222',
            'status' => 'ongoing',
        ]);

        $firstBooking = Booking::create([
            'client_id' => $client->id,
            'counselor_id' => $this->counselor->id,
            'kategori' => 'konseling',
            'service_package_name' => 'Konseling Reguler - Offline - WNI - Umum',
            'tanggal_booking_dibuat' => now()->subWeek()->toDateString(),
            'tanggal_dijadwalkan' => now()->subWeek()->toDateString(),
            'session_start' => '10:00',
            'session_end' => '11:00',
            'status' => 'selesai',
            'price' => 350000,
        ]);

        // Ada formulir lain yang belum dibooking milik klien ini — sesi lanjutan (is_follow_up=1) tidak boleh menautkannya diam-diam
        $unrelatedForm = ClientForm::create([
            'ticket_number' => 'DEW-TEST-7711',
            'form_type' => 'dewasa',
            'client_id' => $client->id,
            'client_name' => $client->name,
            'client_phone' => $client->phone,
            'booking_status' => 'belum_dibooking',
            'consent_agreed' => true,
            'consent_agreed_at' => now(),
            'answers' => ['nama_lengkap' => $client->name],
        ]);

        // Admin melihat tombol Buat Booking, Staff/Psikolog tidak
        $this->actingAs($this->admin)->get(route('bookings.counseling'))
            ->assertStatus(200)
            ->assertSee('@click="openFollowUpCreateDrawer()"', false);
        $this->actingAs($this->staff)->get(route('bookings.counseling'))
            ->assertStatus(200)
            ->assertDontSee('@click="openFollowUpCreateDrawer()"', false);
        $this->actingAs($this->psikologUser)->get(route('bookings.counseling'))
            ->assertStatus(200)
            ->assertDontSee('@click="openFollowUpCreateDrawer()"', false);

        // Admin buat booking sesi lanjutan
        $this->actingAs($this->admin)->post(route('bookings.store'), [
            'from_modal' => '1',
            'return_tab' => 'terbooking',
            'require_counseling_package' => '1',
            'is_follow_up' => '1',
            'follow_up_of_booking_id' => $firstBooking->id,
            'client_id' => $client->id,
            'kategori' => 'konseling',
            'counseling_type' => 'Konseling Reguler - Offline - WNI - Umum',
            'counselor_id' => $this->counselor->id,
            'tanggal_dijadwalkan' => now()->addDays(3)->toDateString(),
            'start_time' => '13:00',
            'session_type' => 'tatap_muka',
            'billing_scheme' => 'v',
            'price' => 350000,
        ])->assertSessionHasNoErrors();

        $followUp = Booking::where('follow_up_of_booking_id', $firstBooking->id)->firstOrFail();
        $this->assertSame($client->id, $followUp->client_id);
        $this->assertNull($followUp->client_form_id);
        $this->assertSame('belum_dibooking', $unrelatedForm->fresh()->booking_status);

        // Staff & Psikolog ditolak 403 saat mencoba POST bookings.store
        $this->actingAs($this->staff)->post(route('bookings.store'), [
            'client_id' => $client->id,
            'kategori' => 'konseling',
        ])->assertStatus(403);
        $this->actingAs($this->psikologUser)->post(route('bookings.store'), [
            'client_id' => $client->id,
            'kategori' => 'konseling',
        ])->assertStatus(403);
    }

    public function test_internal_uc_overtime_and_late_reschedule_included_in_monthly_recap_and_export(): void
    {
        $client = Client::create([
            'name' => 'Pegawai Internal UC',
            'jenis' => 'individu',
            'phone' => '081234563333',
            'status' => 'ongoing',
        ]);

        $booking = Booking::create([
            'client_id' => $client->id,
            'counselor_id' => $this->counselor->id,
            'kategori' => 'konseling',
            'service_package_name' => 'Konseling Reguler - Offline - WNI - Kerja Sama',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->toDateString(),
            'session_start' => now()->addHours(2)->format('H:i'),
            'status' => 'terjadwal_gocal',
            'billing_scheme' => 'I',
            'price' => 250000,
            'overtime_price' => 250000,
        ]);

        // 1. Reschedule < 24 jam oleh klien Internal UC (I) -> penalti masuk Rekap Bulanan (I)
        $newDate = now()->addDay()->toDateString();
        $this->actingAs($this->admin)->put(route('bookings.update', $booking), [
            'client_id' => $client->id,
            'kategori' => 'konseling',
            'counselor_id' => $this->counselor->id,
            'tanggal_dijadwalkan' => $newDate,
            'start_time' => '10:00',
            'end_time' => '12:00', // 120 menit -> 1 blok overtime
            'billing_scheme' => 'I',
            'rescheduled_by' => 'client',
            'status' => 'terjadwal_gocal',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertTrue($booking->is_payment_forfeited);
        $this->assertEquals(250000.0, (float) $booking->forfeited_amount);
        $this->assertTrue($booking->is_overtime);
        $this->assertSame(1, (int) $booking->overtime_units);
        $this->assertEquals(250000.0, $booking->overtime_recap_final_amount);
        $this->assertEquals(250000.0, $booking->reschedule_penalty_recap_amount);

        // 2. Halaman Rekap Bulanan (I) menampilkan total gabungan: 250rb dasar + 250rb OT + 250rb reschedule = Rp 750.000
        $month = \Carbon\Carbon::parse($newDate)->format('Y-m');
        $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.monthly-recap', ['month' => $month, 'scheme' => 'I']))
            ->assertStatus(200)
            ->assertSee('Bulan Ini')
            ->assertSee('Bulan Lalu')
            ->assertSee('Overtime (1 blok)')
            ->assertSee('Reschedule < 24 Jam')
            ->assertSee('Rp 750.000');

        // 3. Export XLSX berjalan normal & menghasilkan binary XLSX valid
        $exportRes = $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.monthly-recap.export', ['month' => $month, 'scheme' => 'I']));
        $exportRes->assertStatus(200);
        $this->assertStringStartsWith('PK', $exportRes->getContent());

        // 4. Rekap Bulanan default menampilkan semua skema (termasuk Reguler v), dan filter scheme=IR menyaring khusus I/R
        $regularClient = Client::create([
            'name' => 'Rafaello Uji Reguler',
            'jenis' => 'individu',
            'phone' => '081234564444',
            'status' => 'ongoing',
        ]);
        Booking::create([
            'client_id' => $regularClient->id,
            'counselor_id' => $this->counselor->id,
            'kategori' => 'konseling',
            'service_package_name' => 'Konseling Reguler - Offline - WNI - Umum',
            'tanggal_booking_dibuat' => $newDate,
            'tanggal_dijadwalkan' => $newDate,
            'session_start' => '08:00',
            'session_end' => '09:31',
            'is_overtime' => true,
            'overtime_units' => 1,
            'status' => 'selesai',
            'billing_scheme' => 'v',
            'payment_workflow_status' => 'lunas',
            'overtime_payment_status' => 'lunas',
            'price' => 350000,
            'overtime_price' => 350000,
        ]);

        // Semua skema: menampilkan baik Pegawai Internal UC (I) maupun Rafaello (v)
        $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.monthly-recap', ['month' => $month]))
            ->assertStatus(200)
            ->assertSee('Rekap Bulanan')
            ->assertSee('Pegawai Internal UC')
            ->assertSee('Rafaello Uji Reguler');

        // Filter Rekap Finance (I & R): hanya menampilkan I/R (Rafaello v tidak masuk)
        $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.monthly-recap', ['month' => $month, 'scheme' => 'IR']))
            ->assertStatus(200)
            ->assertSee('Pegawai Internal UC')
            ->assertDontSee('Rafaello Uji Reguler');

        // Filter layanan Psikotes: konseling tidak masuk
        $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.monthly-recap', ['month' => $month, 'service' => 'psikotes']))
            ->assertStatus(200)
            ->assertDontSee('Rafaello Uji Reguler')
            ->assertDontSee('Pegawai Internal UC');
    }

    public function test_monthly_assistant_fee_recap_breaks_down_candidates_by_long_and_short(): void
    {
        $company = Company::create([
            'name' => 'PT Rekap Fee Asisten',
            'category' => 'kerja_sama',
        ]);

        $testDate = now()->startOfMonth()->addDays(5)->toDateString();
        $monthKey = now()->format('Y-m');

        $booking = Booking::create([
            'company_id' => $company->id,
            'kategori' => 'psikotes',
            'service_tier' => 'industri',
            'service_package_key' => 'long_staf_kerja_sama',
            'service_package_name' => 'Industri - Long Staf (Kerja Sama)',
            'tanggal_booking_dibuat' => $testDate,
            'tanggal_dijadwalkan' => $testDate,
            'status' => 'baru',
            'billing_scheme' => 'R',
            'price' => 1200000,
        ]);

        $itemLong = BookingServiceItem::create([
            'booking_id' => $booking->id,
            'service_tier' => 'industri',
            'service_package_key' => 'long_staf_kerja_sama',
            'service_package_name' => 'Industri - Long Staf (Kerja Sama)',
            'quantity' => 2,
            'unit_price' => 450000,
            'subtotal_price' => 900000,
        ]);

        $itemShort = BookingServiceItem::create([
            'booking_id' => $booking->id,
            'service_tier' => 'industri',
            'service_package_key' => 'short_staf_kerja_sama',
            'service_package_name' => 'Industri - Short Staf (Kerja Sama)',
            'quantity' => 1,
            'unit_price' => 300000,
            'subtotal_price' => 300000,
        ]);

        // 2 kandidat Long hadir, 1 kandidat Short hadir, 1 kandidat Long absen (tidak masuk hitungan fee)
        BookingCandidate::create([
            'booking_id' => $booking->id,
            'booking_service_item_id' => $itemLong->id,
            'candidate_name' => 'Kandidat Long A',
            'attendance_status' => 'hadir',
            'assigned_psikolog_id' => $this->counselor->id,
            'assigned_editor_id' => $this->staff->id,
        ]);
        BookingCandidate::create([
            'booking_id' => $booking->id,
            'booking_service_item_id' => $itemLong->id,
            'candidate_name' => 'Kandidat Long B',
            'attendance_status' => 'hadir',
            'assigned_psikolog_id' => $this->counselor->id,
            'assigned_editor_id' => $this->staff->id,
        ]);
        BookingCandidate::create([
            'booking_id' => $booking->id,
            'booking_service_item_id' => $itemShort->id,
            'candidate_name' => 'Kandidat Short C',
            'attendance_status' => 'hadir',
            'assigned_psikolog_id' => $this->counselor->id,
            'assigned_editor_id' => $this->staff->id,
        ]);
        BookingCandidate::create([
            'booking_id' => $booking->id,
            'booking_service_item_id' => $itemLong->id,
            'candidate_name' => 'Kandidat Absen D',
            'attendance_status' => 'absen',
            'assigned_psikolog_id' => $this->counselor->id,
            'assigned_editor_id' => $this->staff->id,
        ]);

        // Staff juga bertugas sebagai Tester & Skorer Manual pada batch ini
        BookingAssignee::create([
            'booking_id' => $booking->id,
            'role_type' => 'tester',
            'user_id' => $this->staff->id,
        ]);
        BookingAssignee::create([
            'booking_id' => $booking->id,
            'role_type' => 'skorer_manual',
            'user_id' => $this->staff->id,
        ]);

        $res = $this->actingAs($this->admin)
            ->get(route('assignments.index', ['tab' => 'rekap_bulanan', 'month' => $monthKey]));

        $res->assertStatus(200)
            ->assertSee('Rekap Fee Asisten / Staff per Kandidat')
            ->assertSee($this->staff->name)
            ->assertSee('2 Long · 1 Short')
            ->assertSee('9 (6 Long · 3 Short)');
    }

    public function test_corporate_batch_booking_before_forms_and_link_candidate_form(): void
    {
        $company = Company::create([
            'name' => 'PT Batch Awal Indonesia',
            'category' => 'kerja_sama',
            'pic_name' => 'Ibu Sinta HRD',
        ]);

        // 1. Admin membuat booking batch Psikotes Perusahaan dengan kandidat manual (belum ada formulir)
        $booking = Booking::create([
            'company_id' => $company->id,
            'pic_name' => 'Ibu Sinta HRD',
            'kategori' => 'psikotes',
            'service_tier' => 'industri',
            'service_package_key' => 'long_staf_kerja_sama',
            'service_package_name' => 'Industri - Long Staf (Kerja Sama)',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->addDays(3)->toDateString(),
            'status' => 'baru',
            'billing_scheme' => 'R',
            'price' => 450000,
        ]);

        $candidate = BookingCandidate::create([
            'booking_id' => $booking->id,
            'candidate_name' => 'Nadia Susulan',
            'attendance_status' => 'pending',
            'assigned_psikolog_id' => $this->counselor->id,
        ]);

        $this->assertNull($candidate->client_form_id);

        // 2. Belakangan kandidat mengisi formulir Psikotes Industri
        $candClient = Client::create([
            'name' => 'Nadia Susulan',
            'jenis' => 'individu',
            'phone' => '+6281299990001',
            'email' => 'nadia.susulan@example.com',
            'service_type' => 'psikotes',
            'status' => 'waiting_list',
        ]);

        $form = ClientForm::create([
            'ticket_number' => 'IND-TEST-001',
            'client_id' => $candClient->id,
            'form_type' => 'industri',
            'client_name' => 'Nadia Susulan',
            'client_phone' => '+6281299990001',
            'booking_status' => 'belum_dibooking',
            'answers' => ['posisi_dilamar' => 'Marketing Supervisor'],
        ]);

        // 3. Halaman Detail Psikotes menampilkan tombol Tautkan Formulir Susulan
        $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.show', $booking))
            ->assertStatus(200)
            ->assertSee('Tautkan Formulir Susulan')
            ->assertSee('Nadia Susulan');

        // 4. Staff ditolak (403) mencoba menautkan formulir
        $this->actingAs($this->staff)
            ->post(route('psychotest-bookings.candidate.link-form', [$booking, $candidate]), [
                'client_form_id' => $form->id,
            ])
            ->assertStatus(403);

        // 5. Admin menautkan formulir -> kandidat, status form, dan nama perusahaan klien tersinkron otomatis
        $this->actingAs($this->admin)
            ->post(route('psychotest-bookings.candidate.link-form', [$booking, $candidate]), [
                'client_form_id' => $form->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $candidate->refresh();
        $form->refresh();
        $candClient->refresh();

        $this->assertSame($form->id, $candidate->client_form_id);
        $this->assertSame($candClient->id, $candidate->client_id);
        $this->assertSame('Marketing Supervisor', $candidate->target_position);
        $this->assertSame($booking->id, $form->booking_id);
        $this->assertSame('sudah_dibooking', $form->booking_status);
        $this->assertSame('PT Batch Awal Indonesia', $form->company_name);
        $this->assertSame('PT Batch Awal Indonesia', $candClient->company_name);
    }

    public function test_public_form_accepts_international_country_code_phone_and_matches_returning_client(): void
    {
        // 1. Klien WNA / luar negeri dengan kode negara +65 mendaftar via formulir publik Dewasa
        $payloadWna = [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Daniel Tan',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Singapore',
            'tanggal_lahir' => '1994-07-12',
            'urutan_kelahiran' => 'Anak ke-1 dari 2 bersaudara',
            'alamat' => 'Orchard Road 12',
            'phone' => '+6591234567',
            'email' => 'daniel.tan@example.com',
            'agama' => 'Kristen',
            'suku_bangsa' => 'Tionghoa',
            'pendidikan_terakhir' => 'S1',
            'pekerjaan' => 'Product Manager',
            'hobi' => 'Running',
            'alasan_konseling' => 'Stress management',
            'kondisi_saat_ini' => 'Cukup padat dengan pekerjaan',
            'pikiran_negatif' => 'Khawatir tidak mencapai target',
            'hal_ingin_ditingkatkan' => 'Work-life balance',
            'karakter_kepribadian' => 'Analitis dan terstruktur',
            'jam_tidur' => '7 jam',
            'relasi_ayah' => 'Baik dan suportif',
            'relasi_ibu' => 'Baik dan hangat',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => 'Grace Tan (+6598765432)',
            'preferensi_konseling' => 'Online',
            'sumber_info' => ['Instagram'],
        ];

        $this->post(route('public.client-form.dewasa.store'), $payloadWna)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $wnaClient = Client::where('email', 'daniel.tan@example.com')->first();
        $this->assertNotNull($wnaClient);
        $this->assertSame('+6591234567', $wnaClient->phone);

        // 2. Klien WNI lama (tercatat 0812...) mendaftar lagi dengan format +62812... -> tetap cocok ke profil sama
        $existingWni = Client::create([
            'name' => 'Rina Kartika',
            'jenis' => 'individu',
            'phone' => '081277778888',
            'email' => 'rina.kartika@example.com',
            'dob' => '1995-03-10',
            'service_type' => 'konseling',
            'status' => 'completed',
        ]);

        $payloadWni = array_merge($payloadWna, [
            'nama_lengkap' => 'Rina Kartika',
            'tanggal_lahir' => '1995-03-10',
            'phone' => '+6281277778888',
            'email' => 'rina.kartika@example.com',
        ]);

        $this->post(route('public.client-form.dewasa.store'), $payloadWni)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Client::where('email', 'rina.kartika@example.com')->count());
        $this->assertDatabaseHas('client_forms', [
            'client_id' => $existingWni->id,
            'client_phone' => '+6281277778888',
        ]);
    }

    public function test_daily_psikotes_tab_removed_from_psychotest_list(): void
    {
        $res = $this->actingAs($this->admin)->get(route('bookings.psychotest', ['tab' => 'daily_psikotes']));
        $res->assertStatus(200)
            ->assertDontSee('Daily Psikotes');
    }

    public function test_role_matrix_and_three_checklist_workflows_for_psychotest_packages(): void
    {
        $testDate = now()->addDays(2)->toDateString();

        // 1. Konseling Psikotes (SSCT - EPPS): skorer_only -> hanya Skorer Manual, 1 tahap (Skoring) langsung Selesai
        $konselingBooking = Booking::create([
            'kategori' => 'psikotes',
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'konseling_ssct_epps',
            'service_package_name' => 'Konseling Psikotes - SSCT - EPPS (Rp 75.000)',
            'session_type' => 'online',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => $testDate,
            'status' => 'baru',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'price' => 75000,
        ]);
        $kItem = BookingServiceItem::create([
            'booking_id' => $konselingBooking->id,
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'konseling_ssct_epps',
            'service_package_name' => 'Konseling Psikotes - SSCT - EPPS (Rp 75.000)',
            'quantity' => 1,
            'unit_price' => 75000,
            'subtotal_price' => 75000,
        ]);
        $kCand = BookingCandidate::create([
            'booking_id' => $konselingBooking->id,
            'booking_service_item_id' => $kItem->id,
            'candidate_name' => 'Peserta Konseling SSCT',
            'attendance_status' => 'pending',
        ]);
        $kSkorer = BookingAssignee::create([
            'booking_id' => $konselingBooking->id,
            'role_type' => 'skorer_manual',
            'user_id' => $this->staff->id,
        ]);

        $this->assertSame('skorer_only', $kCand->workflowProfile());
        $this->assertSame([
            'psikolog' => false,
            'tester' => false,
            'skorer_manual' => true,
            'skorer_software' => false,
            'editor' => false,
        ], $konselingBooking->activeRoleMatrix());

        // Staff (Skorer Manual) menandai tugas batch selesai -> otomatis centang Skoring & booking jadi selesai
        $this->actingAs($this->staff)
            ->post(route('psychotest-bookings.assignee.toggle', [$konselingBooking, $kSkorer]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $kCand->refresh();
        $konselingBooking->refresh();
        $this->assertNotNull($kCand->step_skoring_at);
        $this->assertTrue($kCand->isCompletedForDelivery());
        $this->assertSame('selesai', $konselingBooking->status);

        // 2. MNA (MMPI): skorer_editor -> 4 tahap (Skoring -> Editing -> Approval -> Kirim) tanpa Psikotes / Draft HPP
        $mnaBooking = Booking::create([
            'kategori' => 'psikotes',
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'ucs_med_mmpi',
            'service_package_name' => 'UCS-MED - MMPI (Online UCS MNA - Rp 50.000)',
            'session_type' => 'online',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => $testDate,
            'status' => 'baru',
            'billing_scheme' => 'I',
            'delivery_mode' => 'softcopy',
            'price' => 50000,
        ]);
        $mItem = BookingServiceItem::create([
            'booking_id' => $mnaBooking->id,
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'ucs_med_mmpi',
            'service_package_name' => 'UCS-MED - MMPI (Online UCS MNA - Rp 50.000)',
            'quantity' => 1,
            'unit_price' => 50000,
            'subtotal_price' => 50000,
        ]);
        $mCand = BookingCandidate::create([
            'booking_id' => $mnaBooking->id,
            'booking_service_item_id' => $mItem->id,
            'candidate_name' => 'Peserta MNA MMPI',
            'attendance_status' => 'pending',
            'assigned_editor_id' => $this->staff->id,
        ]);
        BookingAssignee::create([
            'booking_id' => $mnaBooking->id,
            'role_type' => 'skorer_manual',
            'user_id' => $this->staff->id,
            'batch_completed_at' => now(),
        ]);

        $this->assertSame('skorer_editor', $mCand->workflowProfile());
        $this->assertSame([
            'psikolog' => false,
            'tester' => false,
            'skorer_manual' => true,
            'skorer_software' => false,
            'editor' => true,
        ], $mnaBooking->activeRoleMatrix());

        // Jalankan 4 tahap tanpa Psikotes & tanpa Draft HPP
        $this->actingAs($this->staff)->post(route('psychotest-bookings.candidate.step', [$mnaBooking, $mCand]), ['step' => 'skoring'])->assertSessionHas('success');
        $this->actingAs($this->staff)->post(route('psychotest-bookings.candidate.step', [$mnaBooking, $mCand]), ['step' => 'editing'])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('psychotest-bookings.candidate.step', [$mnaBooking, $mCand]), ['step' => 'approval'])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('psychotest-bookings.candidate.step', [$mnaBooking, $mCand]), ['step' => 'kirim'])->assertSessionHas('success');

        $mCand->refresh();
        $mnaBooking->refresh();
        $this->assertNull($mCand->step_psikotes_at);
        $this->assertNull($mCand->step_draft_hpp_at);
        $this->assertNotNull($mCand->step_kirim_at);
        $this->assertSame('selesai', $mnaBooking->status);

        // 3. Non-Industri Short Online -> skorer_editor (tanpa Psikolog, Tester, Skorer Software)
        $niShortOnline = Booking::create([
            'kategori' => 'psikotes',
            'service_tier' => 'non_industri_bakat_minat',
            'service_package_key' => 'short_umum',
            'service_package_name' => 'Short - Umum (Rp 625.000)',
            'session_type' => 'online',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => $testDate,
            'status' => 'baru',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'price' => 625000,
        ]);
        $this->assertSame([
            'psikolog' => false,
            'tester' => false,
            'skorer_manual' => true,
            'skorer_software' => false,
            'editor' => true,
        ], $niShortOnline->activeRoleMatrix());

        // 4. Industri Online vs Offline: Skorer Software hanya aktif saat Offline (tatap_muka)
        $indOnline = Booking::create([
            'kategori' => 'psikotes',
            'service_tier' => 'industri',
            'service_package_key' => 'long_staf_umum',
            'service_package_name' => 'Long - Staf - Umum (Rp 700.000)',
            'session_type' => 'online',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => $testDate,
            'status' => 'baru',
            'billing_scheme' => 'v',
            'price' => 700000,
        ]);
        $this->assertFalse($indOnline->activeRoleMatrix()['skorer_software']);

        $indOnline->update(['session_type' => 'tatap_muka']);
        $this->assertTrue($indOnline->fresh()->activeRoleMatrix()['skorer_software']);
    }

    public function test_staff_can_toggle_draft_hpp_and_psikolog_is_strictly_read_only(): void
    {
        $booking = Booking::create([
            'kategori' => 'psikotes',
            'service_tier' => 'industri',
            'service_package_key' => 'long_staf_umum',
            'service_package_name' => 'Long - Staf - Umum (Rp 700.000)',
            'session_type' => 'online',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->addDay()->toDateString(),
            'status' => 'baru',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'price' => 700000,
        ]);
        $cand = BookingCandidate::create([
            'booking_id' => $booking->id,
            'candidate_name' => 'Kandidat Industri Full',
            'attendance_status' => 'hadir',
            'assigned_psikolog_id' => $this->counselor->id,
            'assigned_editor_id' => $this->staff->id,
            'step_psikotes_at' => now(),
            'step_skoring_at' => now(),
        ]);

        // Psikolog read-only: ditolak saat mencoba centang Draft HPP
        $this->actingAs($this->psikologUser)
            ->post(route('psychotest-bookings.candidate.step', [$booking, $cand]), ['step' => 'draft_hpp'])
            ->assertSessionHas('error');
        $this->assertNull($cand->fresh()->step_draft_hpp_at);

        // Staff diizinkan mencentang Draft HPP setelah menerima draf dari Psikolog
        $this->actingAs($this->staff)
            ->post(route('psychotest-bookings.candidate.step', [$booking, $cand]), ['step' => 'draft_hpp'])
            ->assertSessionHas('success');
        $this->assertNotNull($cand->fresh()->step_draft_hpp_at);
    }

    public function test_monthly_fee_recap_groups_mna_and_konseling_psikotes_under_short_with_clear_logbook_labels(): void
    {
        $testDate = now()->startOfMonth()->addDays(4)->toDateString();
        $monthKey = now()->format('Y-m');

        // Booking MNA (Online) -> Skorer Manual + Editor, tarif fee = Short, logbook jelas menyebut MNA
        $mnaBooking = Booking::create([
            'pic_name' => 'Ibu Nana',
            'kategori' => 'psikotes',
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'ucs_med_mmpi',
            'service_package_name' => 'UCS-MED - MMPI (Online UCS MNA - Rp 50.000)',
            'session_type' => 'online',
            'tanggal_booking_dibuat' => $testDate,
            'tanggal_dijadwalkan' => $testDate,
            'status' => 'baru',
            'billing_scheme' => 'I',
            'price' => 50000,
        ]);
        $mItem = BookingServiceItem::create([
            'booking_id' => $mnaBooking->id,
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'ucs_med_mmpi',
            'service_package_name' => 'UCS-MED - MMPI (Online UCS MNA - Rp 50.000)',
            'quantity' => 1,
            'unit_price' => 50000,
            'subtotal_price' => 50000,
        ]);
        BookingCandidate::create([
            'booking_id' => $mnaBooking->id,
            'booking_service_item_id' => $mItem->id,
            'candidate_name' => 'Mahasiswa MNA A',
            'attendance_status' => 'hadir',
            'assigned_editor_id' => $this->staff->id,
        ]);
        BookingAssignee::create(['booking_id' => $mnaBooking->id, 'role_type' => 'skorer_manual', 'user_id' => $this->staff->id]);

        // Booking Konseling Psikotes (SSCT - EPPS) -> Skorer Manual saja, tarif fee = Short, logbook jelas menyebut Konseling Psikotes
        $kpBooking = Booking::create([
            'kategori' => 'psikotes',
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'konseling_ssct_epps',
            'service_package_name' => 'Konseling Psikotes - SSCT - EPPS (Rp 75.000)',
            'session_type' => 'online',
            'tanggal_booking_dibuat' => $testDate,
            'tanggal_dijadwalkan' => $testDate,
            'status' => 'baru',
            'billing_scheme' => 'v',
            'price' => 75000,
        ]);
        $kpItem = BookingServiceItem::create([
            'booking_id' => $kpBooking->id,
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'konseling_ssct_epps',
            'service_package_name' => 'Konseling Psikotes - SSCT - EPPS (Rp 75.000)',
            'quantity' => 1,
            'unit_price' => 75000,
            'subtotal_price' => 75000,
        ]);
        BookingCandidate::create([
            'booking_id' => $kpBooking->id,
            'booking_service_item_id' => $kpItem->id,
            'candidate_name' => 'Klien Konseling B',
            'attendance_status' => 'hadir',
        ]);
        BookingAssignee::create(['booking_id' => $kpBooking->id, 'role_type' => 'skorer_manual', 'user_id' => $this->staff->id]);

        $res = $this->actingAs($this->admin)
            ->get(route('assignments.index', ['tab' => 'rekap_bulanan', 'month' => $monthKey]));

        $res->assertStatus(200)
            ->assertSee('3 (3 Short)') // 2 Skorer Manual (MNA + Konseling Psikotes) + 1 Editor (MNA)
            ->assertSee('MNA — UCS-MED - MMPI')
            ->assertSee('Konseling Psikotes (SSCT - EPPS)')
            ->assertDontSee('Psikotes Khusus');
    }

    public function test_wave7_rules_tanpa_invoice_hardcopy_optional_resi_and_kilat_approval_gate(): void
    {
        $client = Client::create([
            'name' => 'Ananda Tama Uji',
            'jenis' => 'individu',
            'phone' => '081234507777',
            'status' => 'ongoing',
        ]);

        $form = ClientForm::create([
            'client_id' => $client->id,
            'form_type' => 'non_industri',
            'ticket_number' => 'PSC-NIN-261209-W701',
            'client_name' => 'Ananda Tama Uji',
            'client_phone' => '081234507777',
            'booking_status' => 'belum_dibooking',
            'answers' => ['nama_lengkap' => 'Ananda Tama Uji'],
        ]);

        // 1. Skema '-' (Tanpa Invoice Finance): tetap tarif resmi Rp 625.000 & Belum Bayar (bukan Rp 0 / auto-Lunas)
        $this->actingAs($this->admin)
            ->post(route('psychotest-bookings.store'), [
                'mode' => 'non_industri',
                'tanggal_dijadwalkan' => now()->toDateString(),
                'session_type' => 'online',
                'billing_scheme' => '-',
                'delivery_mode' => 'softcopy',
                'items' => [
                    ['service_tier' => 'non_industri_bakat_minat', 'service_package_key' => 'short_umum', 'quantity' => 1],
                ],
                'candidates' => [
                    [
                        'client_id' => $client->id,
                        'client_form_id' => $form->id,
                        'candidate_name' => 'Ananda Tama Uji',
                        'service_item_index' => 0,
                        'assigned_editor_id' => $this->staff->id,
                    ],
                ],
                'skorer_manual_ids' => [$this->staff->id],
            ])
            ->assertRedirect();

        $noInvBooking = Booking::where('client_id', $client->id)->where('billing_scheme', '-')->latest('id')->firstOrFail();
        $this->assertEquals(625000.0, (float) $noInvBooking->price);
        $this->assertEquals('menunggu_sesi_selesai', $noInvBooking->payment_workflow_status);
        $this->assertNull($noInvBooking->paid_at);
        $this->assertEquals('Tanpa Invoice Finance (-)', $noInvBooking->billing_scheme_label);

        // Tampil di Detail Psikotes dengan tarif Rp 625.000, status Belum Bayar, & link PDF FRH untuk Admin/Staff
        $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.show', $noInvBooking))
            ->assertStatus(200)
            ->assertSee('Rp 625.000')
            ->assertSee('Tanpa Invoice Finance (-)')
            ->assertSee('Belum Bayar')
            ->assertSee('PDF FRH')
            ->assertDontSee('Gratis / Deal Khusus');

        // Rekap Bulanan tetap menghitung Rp 625.000 untuk skema '-'
        $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.monthly-recap', ['month' => now()->format('Y-m'), 'scheme' => '-']))
            ->assertStatus(200)
            ->assertSee('Ananda Tama Uji')
            ->assertSee('Rp 625.000')
            ->assertSee('Belum Bayar');

        // 2. Hardcopy Reguler (v) boleh dikirim sebelum Lunas + Nomor Resi opsional (diambil langsung)
        $hcBooking = Booking::create([
            'client_id' => $client->id,
            'kategori' => 'psikotes',
            'service_tier' => 'non_industri_bakat_minat',
            'service_package_key' => 'long_umum',
            'service_package_name' => 'Non-Industri Long (Umum) (1)',
            'session_type' => 'tatap_muka',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->toDateString(),
            'status' => 'baru',
            'billing_scheme' => 'v',
            'delivery_mode' => 'hardcopy',
            'payment_workflow_status' => 'menunggu_sesi_selesai',
            'price' => 750000,
        ]);

        $hcCand = BookingCandidate::create([
            'booking_id' => $hcBooking->id,
            'client_id' => $client->id,
            'candidate_name' => 'Ananda Timi Hardcopy',
            'attendance_status' => 'hadir',
            'is_kilat' => true,
            'assigned_psikolog_id' => $this->counselor->id,
            'assigned_editor_id' => $this->staff->id,
            'step_psikotes_at' => now(),
            'step_skoring_at' => now(),
            'step_draft_hpp_at' => now(),
            'step_editing_at' => now(),
        ]);

        // 3. KILAT wajib Approval Kepala Editor dulu sebelum Tandai Kilat Terkirim
        $this->actingAs($this->admin)
            ->post(route('psychotest-bookings.candidate.kilat-sent', [$hcBooking, $hcCand]))
            ->assertSessionHas('error');
        $this->assertNull($hcCand->fresh()->kilat_sent_at);

        // Setelah Approval selesai, Tandai Kilat Terkirim diizinkan
        $hcCand->update(['step_approval_at' => now(), 'step_cetak_at' => now()]);
        $this->actingAs($this->admin)
            ->post(route('psychotest-bookings.candidate.kilat-sent', [$hcBooking, $hcCand]))
            ->assertSessionHas('success');
        $this->assertNotNull($hcCand->fresh()->kilat_sent_at);

        // Hardcopy skema Reguler (v) yang belum Lunas tetap boleh Kirim tanpa Nomor Resi (cukup Tanggal Kirim/Ambil)
        $this->actingAs($this->admin)
            ->post(route('psychotest-bookings.candidate.step', [$hcBooking, $hcCand]), [
                'step' => 'kirim',
                'resi_date' => now()->toDateString(),
                'resi_number' => '',
            ])
            ->assertSessionHas('success');

        $hcCand->refresh();
        $this->assertNotNull($hcCand->step_kirim_at);
        $this->assertNotNull($hcCand->resi_date);
        $this->assertNull($hcCand->resi_number);
    }

    public function test_live_e2e_nine_findings_fixes_are_locked(): void
    {
        Mail::fake();

        // Poin #2 & #3: Submit formulir publik Non-Industri SAAT Staff sedang login di browser yang sama
        $submitResp = $this->actingAs($this->staff)
            ->post(route('public.client-form.non-industri.store'), [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Nadia Uji Live',
                'jenis_kelamin' => 'Perempuan',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '2006-05-14',
                'urutan_kelahiran' => 'Anak ke-1 dari 2 bersaudara',
                'alamat_sekarang' => 'Jl. Citraland Surabaya No. 12',
                'asal_kota' => 'Surabaya',
                'phone' => '081234509988',
                'email' => 'nadia.uji@example.com',
                'agama' => 'Islam',
                'suku_bangsa' => 'Jawa',
                'pendidikan_terakhir' => 'SMA',
                'riwayat_pendidikan_formal' => 'SMA Negeri 5 Surabaya',
                'kelebihan_diri' => 'Disiplin dan tekun',
                'kekurangan_diri' => 'Perfeksionis',
                'cita_cita' => 'Psikolog Industri',
            ]);

        $submitResp->assertRedirect();

        $form = ClientForm::where('client_name', 'Nadia Uji Live')->latest('id')->firstOrFail();
        $client = Client::findOrFail($form->client_id);

        // Poin #3: service_preference & counseling_type tidak boleh hardcoded 'offline'
        $this->assertNull($form->service_preference);
        $this->assertNull($client->counseling_type);

        // Poin #2: Log aktivitas pendaftaran klien dari formulir publik wajib tercatat sebagai 'Formulir Publik', bukan akun Staff
        $createdLog = UserActivityLog::where('action', 'client.created')
            ->where('subject_id', $client->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertNull($createdLog->user_id);
        $this->assertEquals('Formulir Publik', $createdLog->actor_name);
        $this->assertEquals('client', $createdLog->actor_role);

        // Poin #3: Halaman sukses publik tidak boleh menampilkan Preferensi Layanan: Offline
        $successUrl = $submitResp->headers->get('Location');
        $this->get($successUrl)
            ->assertStatus(200)
            ->assertSee('Nadia Uji Live')
            ->assertDontSee('Preferensi Layanan');

        // Poin #3 & #9: Email notifikasi menyembunyikan Preferensi Layanan & tombol CTA utama menuju Log Formulir Masuk
        $mail = new IncomingClientFormMail($form->fresh(), $this->admin);
        $renderedHtml = html_entity_decode($mail->render(), ENT_QUOTES, 'UTF-8');
        $this->assertStringNotContainsString('Preferensi Layanan', $renderedHtml);
        $this->assertStringContainsString('Buka Formulir di Portal UC PSC', $renderedHtml);
        $this->assertStringContainsString('href="' . $mail->incomingLogUrl . '"', $renderedHtml);
        $this->assertStringContainsString($mail->portalDetailUrl, $renderedHtml);

        // Poin #3: Log Formulir Masuk menampilkan '-' (bukan 'Offline') untuk form tanpa preferensi
        // & tombol + Jadwalkan Booking pada form Psikotes mengarah ke halaman pertama Layanan Psikotes (/layanan-psikotes)
        $this->actingAs($this->admin)
            ->get(route('incoming-forms.index', ['search' => $form->ticket_number]))
            ->assertStatus(200)
            ->assertSee($form->ticket_number)
            ->assertViewHas('modalPayloads', function (array $payloads) use ($form) {
                return ($payloads[$form->id]['booking_url'] ?? null) === route('bookings.psychotest');
            })
            ->assertDontSee('"service_preference":"Offline"');

        // Buat Booking Non-Industri Short Online (tanpa Psikolog) terjadwal BESOK (agar muncul di Terbooking & Agenda Terdekat)
        $tomorrowStr = now('Asia/Jakarta')->addDay()->toDateString();
        $this->actingAs($this->admin)
            ->post(route('psychotest-bookings.store'), [
                'mode' => 'non_industri',
                'tanggal_dijadwalkan' => $tomorrowStr,
                'session_type' => 'online',
                'billing_scheme' => '-',
                'delivery_mode' => 'softcopy',
                'items' => [
                    ['service_tier' => 'non_industri_bakat_minat', 'service_package_key' => 'short_umum', 'quantity' => 1],
                ],
                'candidates' => [
                    [
                        'client_id' => $client->id,
                        'client_form_id' => $form->id,
                        'candidate_name' => 'Nadia Uji Live',
                        'service_item_index' => 0,
                        'assigned_editor_id' => $this->staff->id,
                    ],
                ],
                'skorer_manual_ids' => [$this->staff->id],
            ])
            ->assertRedirect();

        $booking = Booking::where('client_id', $client->id)->latest('id')->firstOrFail();

        // Poin #1, #5, #7, #8: Cek Dashboard Admin
        $dashResp = $this->actingAs($this->admin)->get(route('dashboard'));
        $dashResp->assertStatus(200)
            // Poin #1: Booking Non-Industri Short Online lengkap (Skorer + Editor, tanpa Psikolog) TIDAK masuk Menunggu Jadwal
            ->assertViewHas('stats', function (array $stats) {
                return ($stats['waiting_schedule_psikotes'] ?? -1) === 0
                    && ($stats['booked_psikotes'] ?? 0) === 1;
            })
            // Poin #5: Chart.js non-animasi agar tidak meleset saat resize zoom
            ->assertSee('animation: false', false)
            // Poin #7: Agenda Terdekat untuk Psikotes tanpa jam spesifik berlabel 'Seharian'
            ->assertSee('Seharian')
            // Poin #8: Label KPI #7 ringkas 'Selesai (...)' agar tidak terpotong elipsis
            ->assertSee('block truncate">Selesai (' . now('Asia/Jakarta')->locale('id')->isoFormat('MMM Y') . ')</span>', false)
            ->assertDontSee('block truncate">Layanan Selesai (', false)
            // Poin #2: Dashboard Log Aktivitas juga menampilkan 'Formulir Publik'
            ->assertSee('Formulir Publik');

        // Poin #4: Visual Sequential Gate Lock di halaman Detail Psikotes sebelum tahap prasyarat selesai
        $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.show', $booking))
            ->assertStatus(200)
            ->assertSee('cursor-not-allowed')
            ->assertSee('Tahap Editing wajib diselesaikan terlebih dahulu sebelum Approval.')
            ->assertSee('Tahap Approval Admin wajib diselesaikan terlebih dahulu sebelum Kirim.');

        // Poin #6: Rekap Fee Bulanan tidak menduplikasi nama klien individu atau '(1) (1)'
        $monthKey = now('Asia/Jakarta')->addDay()->format('Y-m');
        $feeResp = $this->actingAs($this->admin)
            ->get(route('assignments.index', ['tab' => 'rekap_bulanan', 'month' => $monthKey]));
        $feeResp->assertStatus(200)
            ->assertSee('Nadia Uji Live')
            ->assertDontSee('Nadia Uji Live — Nadia Uji Live')
            ->assertDontSee('(1) (1)');

        // Poin #6: Rekap Bulanan menghilangkan angka '(1)' berulang sebelum '1/1 hadir'
        $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.monthly-recap', ['month' => $monthKey]))
            ->assertStatus(200)
            ->assertSee('· 1/1 hadir')
            ->assertDontSee('(1) (1/1 hadir)');
    }
}
