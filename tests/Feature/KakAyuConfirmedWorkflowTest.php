<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\BookingServiceItem;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Company;
use App\Models\Counselor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
