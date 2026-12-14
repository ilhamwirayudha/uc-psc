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
use App\Models\GoogleCalendarEvent;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UcPscPrdWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createUsers(): array
    {
        $admin = User::create([
            'name' => 'Admin UC PSC',
            'email' => 'admin@ucpsc.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $counselor1 = Counselor::create([
            'name' => 'Psikolog Sasa',
            'email' => 'sasa@ucpsc.test',
            'status' => 'active',
        ]);
        $counselor2 = Counselor::create([
            'name' => 'Psikolog Tata',
            'email' => 'tata@ucpsc.test',
            'status' => 'active',
        ]);

        $psikologUser1 = User::create([
            'name' => 'Psikolog Sasa',
            'email' => 'sasa@ucpsc.test',
            'password' => bcrypt('password'),
            'role' => 'psikolog',
            'counselor_id' => $counselor1->id,
        ]);
        $psikologUser2 = User::create([
            'name' => 'Psikolog Tata',
            'email' => 'tata@ucpsc.test',
            'password' => bcrypt('password'),
            'role' => 'psikolog',
            'counselor_id' => $counselor2->id,
        ]);

        $tester = User::create([
            'name' => 'Staff Tester Ira',
            'email' => 'ira@ucpsc.test',
            'password' => bcrypt('password'),
            'role' => 'staff',
        ]);
        $skorerManual = User::create([
            'name' => 'Staff Skorer Manual Ester',
            'email' => 'ester@ucpsc.test',
            'password' => bcrypt('password'),
            'role' => 'staff',
        ]);
        $skorerSoftware = User::create([
            'name' => 'Staff Skorer Software Putri',
            'email' => 'putri@ucpsc.test',
            'password' => bcrypt('password'),
            'role' => 'staff',
        ]);
        $editor = User::create([
            'name' => 'Staff Editor Dayu',
            'email' => 'dayu@ucpsc.test',
            'password' => bcrypt('password'),
            'role' => 'staff',
        ]);

        return compact(
            'admin',
            'counselor1',
            'counselor2',
            'psikologUser1',
            'psikologUser2',
            'tester',
            'skorerManual',
            'skorerSoftware',
            'editor'
        );
    }

    public function test_public_psychotest_forms_queue_without_auto_booking(): void
    {
        $response = $this->post(route('public.client-form.non-industri.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Ananda Tama',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '2001-05-10',
            'urutan_kelahiran' => '1 dari 2',
            'alamat_sekarang' => 'Jl. CitraLand No. 1',
            'asal_kota' => 'Surabaya',
            'phone' => '081234567890',
            'email' => 'ananda.tama@ucpsc.test',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'S1',
            'riwayat_pendidikan_formal' => 'Universitas Ciputra',
            'kelebihan_diri' => 'Disiplin',
            'kekurangan_diri' => 'Perfeksionis',
            'cita_cita' => 'Pengusaha',
            'tujuan_asesmen' => 'Penelusuran Bakat Minat',
            'kontak_darurat' => 'Ibu - 081200001111',
        ]);

        $response->assertRedirect();
        $form = ClientForm::where('form_type', 'non_industri')->first();
        $this->assertNotNull($form);
        $this->assertNull($form->booking_id);
        $this->assertEquals('belum_dibooking', $form->booking_status);
        $this->assertEquals(0, Booking::count());

        // Konseling form tetap membuat booking otomatis
        $this->post(route('public.client-form.dewasa.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Bintang Ramadan',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1998-03-10',
            'urutan_kelahiran' => '1 dari 1',
            'alamat' => 'Jl. Raya Darmo',
            'phone' => '081299998888',
            'email' => 'bintang.ramadan@ucpsc.test',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'S1',
            'pekerjaan' => 'Karyawan',
            'hobi' => 'Membaca',
            'alasan_konseling' => 'Manajemen stres kerja',
            'kondisi_saat_ini' => 'Cukup berat',
            'pikiran_negatif' => 'Khawatir berlebih',
            'hal_ingin_ditingkatkan' => 'Regulasi emosi',
            'karakter_kepribadian' => 'Introvert',
            'ketakutan_phobia' => '-',
            'jam_tidur' => '6 jam',
            'riwayat_trauma' => '-',
            'riwayat_kesehatan' => 'Sehat',
            'relasi_ayah' => 'Baik',
            'relasi_ibu' => 'Baik',
            'relasi_saudara' => 'Baik',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => '0811111111',
            'sumber_info' => 'Instagram',
            'preferensi_konseling' => 'Offline',
        ])->assertRedirect();

        $dewasaForm = ClientForm::where('form_type', 'dewasa')->first();
        $this->assertNotNull($dewasaForm->booking_id);
        $this->assertEquals('sudah_dibooking', $dewasaForm->booking_status);
    }

    public function test_opsi2_visibility_for_staff_and_psikolog(): void
    {
        $u = $this->createUsers();

        $handledClient = Client::create([
            'name' => 'Klien Ditangani Sasa',
            'jenis' => 'individu',
            'phone' => '081111111111',
            'status' => 'assigned',
            'created_by' => $u['admin']->id,
        ]);
        $otherClient = Client::create([
            'name' => 'Klien Lain',
            'jenis' => 'individu',
            'phone' => '082222222222',
            'status' => 'unassigned',
            'created_by' => $u['admin']->id,
        ]);

        Booking::create([
            'client_id' => $handledClient->id,
            'kategori' => 'konseling',
            'counselor_id' => $u['counselor1']->id,
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'baru',
        ]);

        // Staff (Opsi 2): dapat melihat seluruh daftar klien, namun terblokir pada rute admin
        $this->actingAs($u['tester']);
        $this->get(route('clients.index'))->assertStatus(200)->assertSee('Klien Lain');
        $this->get(route('clients.show', $otherClient))->assertStatus(200);
        $this->get(route('assignments.index'))->assertStatus(403);

        // Psikolog Sasa: hanya dapat melihat klien yang ia tangani
        $this->actingAs($u['psikologUser1']);
        $this->get(route('clients.index'))
            ->assertStatus(200)
            ->assertSee('Klien Ditangani Sasa')
            ->assertDontSee('Klien Lain');
        $this->get(route('clients.show', $handledClient))->assertStatus(200);
        $this->get(route('clients.show', $otherClient))->assertStatus(403);
    }

    public function test_psychotest_creation_sla_kilat_limit_and_sequential_workflow(): void
    {
        $u = $this->createUsers();
        $this->actingAs($u['admin']);

        $company = Company::create([
            'name' => 'PT WWW Maju',
            'category' => 'kerja_sama',
            'pic_name' => 'Ibu Caca',
        ]);

        // Hari libur nasional pada Jumat 18 Sep 2026
        Holiday::create([
            'date' => '2026-09-18',
            'name' => 'Libur Khusus Uji SLA',
        ]);

        $c1 = Client::create(['name' => 'Kandidat Kilat', 'jenis' => 'industri', 'company_name' => 'PT WWW Maju', 'phone' => '081111111001']);
        $c2 = Client::create(['name' => 'Kandidat Reguler', 'jenis' => 'industri', 'company_name' => 'PT WWW Maju', 'phone' => '081111111002']);

        $f1 = ClientForm::create([
            'ticket_number' => 'PSC-IND-260915-AA01',
            'form_type' => 'industri',
            'client_id' => $c1->id,
            'client_name' => 'Kandidat Kilat',
            'client_phone' => '081111111001',
            'company_name' => 'PT WWW Maju',
            'booking_status' => 'belum_dibooking',
        ]);
        $f2 = ClientForm::create([
            'ticket_number' => 'PSC-IND-260915-AA02',
            'form_type' => 'industri',
            'client_id' => $c2->id,
            'client_name' => 'Kandidat Reguler',
            'client_phone' => '081111111002',
            'company_name' => 'PT WWW Maju',
            'booking_status' => 'belum_dibooking',
        ]);

        // 1. Buat booking valid (1 KILAT + 1 NON-KILAT dipegang Sasa pada Selasa 15 Sep 2026)
        $okResp = $this->post(route('psychotest-bookings.store'), [
            'mode' => 'industri',
            'company_id' => $company->id,
            'pic_name' => 'Ibu Caca',
            'tanggal_dijadwalkan' => '2026-09-15',
            'session_start' => '09:00',
            'session_end' => '12:00',
            'session_type' => 'online',
            'billing_scheme' => 'v',
            'requires_outgoing_letter' => 0,
            'delivery_mode' => 'softcopy',
            'items' => [
                ['service_tier' => 'industri', 'service_package_key' => 'long_staf_kerja_sama', 'quantity' => 1],
                ['service_tier' => 'industri', 'service_package_key' => 'long_supervisor_kerja_sama', 'quantity' => 1],
            ],
            'tester_ids' => [$u['tester']->id],
            'skorer_manual_ids' => [$u['skorerManual']->id],
            'skorer_software_ids' => [$u['skorerSoftware']->id],
            'candidates' => [
                ['client_form_id' => $f1->id, 'candidate_name' => 'Kandidat Kilat', 'target_position' => 'Staf', 'service_item_index' => 0, 'is_kilat' => 1, 'assigned_psikolog_id' => $u['counselor1']->id, 'assigned_editor_id' => $u['editor']->id],
                ['client_form_id' => $f2->id, 'candidate_name' => 'Kandidat Reguler', 'target_position' => 'Supervisor', 'service_item_index' => 1, 'is_kilat' => 0, 'assigned_psikolog_id' => $u['counselor1']->id, 'assigned_editor_id' => $u['editor']->id],
            ],
        ]);

        $booking = Booking::where('kategori', 'psikotes')->firstOrFail();
        $okResp->assertRedirect(route('psychotest-bookings.show', $booking));

        // Total harga dasar = 600.000 + 675.000 = 1.275.000
        $this->assertEquals(1275000.0, (float) $booking->price);
        $this->assertEquals('sudah_dibooking', $f1->fresh()->booking_status);
        $this->assertEquals('sudah_dibooking', $f2->fresh()->booking_status);

        $candKilat = $booking->candidates()->where('is_kilat', true)->firstOrFail();
        $candReg = $booking->candidates()->where('is_kilat', false)->firstOrFail();

        // Cek SLA Psikolog (15 Sep +1 hari = 16 Sep untuk KILAT, +2 hari = 17 Sep untuk ke-2)
        $this->assertEquals('2026-09-16', $candKilat->psychologist_deadline_date->format('Y-m-d'));
        $this->assertEquals('2026-09-17', $candReg->psychologist_deadline_date->format('Y-m-d'));

        // Cek SLA Klien (mengecualikan 18 Sep Libur & 19-20 Sep Weekend)
        // 15 Sep + 1 kerja = 16 Sep; +5 kerja = 16(1), 17(2), [18 libur, 19-20 weekend], 21(3), 22(4), 23(5)
        $this->assertEquals('2026-09-16', $candKilat->client_deadline_date->format('Y-m-d'));
        $this->assertEquals('2026-09-23', $candReg->client_deadline_date->format('Y-m-d'));

        // 3. Jalur cepat KILAT Opsi A (Q5: khusus Admin saja yang menandai KILAT terkirim)
        $this->actingAs($u['admin']);
        $this->post(route('psychotest-bookings.candidate.kilat-sent', [$booking, $candKilat]))
            ->assertSessionHas('success');
        $this->assertNotNull($candKilat->fresh()->kilat_sent_at);
        $this->assertEquals('baru', $booking->fresh()->status); // Masih berjalan sampai Non-Kilat beres

        // 4. Sequential Gate & Collective Scoring untuk Kandidat Reguler
        $this->actingAs($u['tester']);
        $this->post(route('psychotest-bookings.candidate.step', [$booking, $candReg]), ['step' => 'psikotes'])
            ->assertSessionHas('success');

        // Skorer Manual selesai, tapi Skorer Software belum => Skoring belum selesai!
        $manualAssignee = $booking->assignees()->where('role_type', 'skorer_manual')->firstOrFail();
        $softwareAssignee = $booking->assignees()->where('role_type', 'skorer_software')->firstOrFail();

        $this->actingAs($u['skorerManual']);
        $this->post(route('psychotest-bookings.assignee.toggle', [$booking, $manualAssignee]))->assertSessionHas('success');
        $this->assertNull($candReg->fresh()->step_skoring_at);

        // Skorer Software selesai => Skoring otomatis tuntas!
        $this->actingAs($u['skorerSoftware']);
        $this->post(route('psychotest-bookings.assignee.toggle', [$booking, $softwareAssignee]))->assertSessionHas('success');
        $this->assertNotNull($candReg->fresh()->step_skoring_at);

        // Editor coba lompat ke Editing sebelum Draft HPP => ditolak!
        $this->actingAs($u['editor']);
        $this->post(route('psychotest-bookings.candidate.step', [$booking, $candReg]), ['step' => 'editing'])
            ->assertSessionHas('error');
        $this->assertNull($candReg->fresh()->step_editing_at);

        // Psikolog centang Draft HPP => Editor centang Editing => Psikolog coba Approval (403 / error!)
        $this->actingAs($u['psikologUser1']);
        $this->post(route('psychotest-bookings.candidate.step', [$booking, $candReg]), ['step' => 'draft_hpp'])
            ->assertSessionHas('success');

        $this->actingAs($u['editor']);
        $this->post(route('psychotest-bookings.candidate.step', [$booking, $candReg]), ['step' => 'editing'])
            ->assertSessionHas('success');
        $this->post(route('psychotest-bookings.candidate.step', [$booking, $candReg]), ['step' => 'approval'])
            ->assertSessionHas('error');

        // Admin centang Approval (karena softcopy, Cetak dilewati otomatis)
        $this->actingAs($u['admin']);
        $this->post(route('psychotest-bookings.candidate.step', [$booking, $candReg]), ['step' => 'approval'])
            ->assertSessionHas('success');

        // Skema Reguler (v) dengan Softcopy: boleh Kirim sebelum lunas (konfirmasi Kak Ayu 27 Nov 2026)
        $this->post(route('psychotest-bookings.candidate.step', [$booking, $candReg]), ['step' => 'kirim'])
            ->assertSessionHas('success');
        $this->assertNotNull($candReg->fresh()->step_kirim_at);
        $this->assertEquals('selesai', $booking->fresh()->status);

        // Skema Reguler (v) dengan Hardcopy: tetap terkunci sampai Bayar lunas
        $booking->refresh()->update(['delivery_mode' => 'hardcopy', 'status' => 'baru']);
        $candReg->refresh()->update(['step_kirim_at' => null, 'step_cetak_at' => now()]);
        $this->post(route('psychotest-bookings.candidate.step', [$booking, $candReg]), [
            'step' => 'kirim',
            'resi_date' => '2026-09-16',
            'resi_number' => 'RESI-REG-001',
        ])->assertSessionHas('error');
        $this->assertNull($candReg->fresh()->step_kirim_at);

        // Admin input nominal final Finance & tandai Lunas -> Kirim Hardcopy sukses & Booking selesai!
        $this->put(route('psychotest-bookings.update-meta', $booking), [
            'section' => 'finance',
            'billing_scheme' => 'v',
            'payment_workflow_status' => 'lunas',
            'final_price' => 1415250,
            'finance_invoice_number' => 'INV-UC-2026-001',
            'va_number' => '9880011223344',
        ]);
        $this->post(route('psychotest-bookings.candidate.step', [$booking, $candReg]), [
            'step' => 'kirim',
            'resi_date' => '2026-09-16',
            'resi_number' => 'RESI-REG-001',
        ])->assertSessionHas('success');

        $this->assertNotNull($candReg->fresh()->step_kirim_at);
        $this->assertEquals('selesai', $booking->fresh()->status);

        // 5. Kelola Hari Libur & Cuti Bersama UC di Halaman Kalender (Admin Only, auto-recalculate SLA)
        $this->actingAs($u['admin'])
            ->post(route('calendar.holidays.store'), [
                'date' => '2026-09-21',
                'name' => 'Cuti Bersama UC Uji',
                'notes' => 'Uji mundur deadline psikotes',
            ])
            ->assertRedirect(route('calendar.index', ['holidays' => 1]))
            ->assertSessionHas('success');

        // Karena 21 Sep menjadi cuti bersama, deadline Non-Kilat (15 Sep + 5 hari kerja) mundur dari 23 Sep ke 24 Sep!
        $this->assertEquals('2026-09-24', $candReg->fresh()->client_deadline_date->format('Y-m-d'));

        $addedHoliday = Holiday::whereDate('date', '2026-09-21')->firstOrFail();
        $this->actingAs($u['tester'])
            ->delete(route('calendar.holidays.destroy', $addedHoliday))
            ->assertStatus(403);

        $this->actingAs($u['admin'])
            ->delete(route('calendar.holidays.destroy', $addedHoliday))
            ->assertRedirect(route('calendar.index', ['holidays' => 1]))
            ->assertSessionHas('success');

        // Setelah cuti bersama dihapus, deadline kembali ke 23 Sep
        $this->assertEquals('2026-09-23', $candReg->fresh()->client_deadline_date->format('Y-m-d'));
    }

    public function test_absent_candidate_drops_psychologist_sla_quota_and_counseling_reschedule_forfeits_payment(): void
    {
        $u = $this->createUsers();
        $this->actingAs($u['admin']);

        // Absen menggugurkan deadline psikolog
        $client = Client::create(['name' => 'PT Absen', 'jenis' => 'industri', 'phone' => '081300001111']);
        $booking = Booking::create([
            'client_id' => $client->id,
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => '2026-09-14',
            'tanggal_dijadwalkan' => '2026-09-15',
            'price' => 1200000,
            'billing_scheme' => 'R', // Rekap perusahaan boleh kirim sebelum bayar
            'delivery_mode' => 'softcopy',
            'status' => 'baru',
        ]);
        $candA = BookingCandidate::create([
            'booking_id' => $booking->id,
            'candidate_name' => 'Absen Satu',
            'assigned_psikolog_id' => $u['counselor1']->id,
            'attendance_status' => 'hadir',
        ]);
        $candB = BookingCandidate::create([
            'booking_id' => $booking->id,
            'candidate_name' => 'Hadir Dua',
            'assigned_psikolog_id' => $u['counselor1']->id,
            'attendance_status' => 'hadir',
        ]);

        $this->post(route('psychotest-bookings.candidate.attendance', [$booking, $candA]), [
            'attendance_status' => 'absen',
        ]);

        $this->assertNull($candA->fresh()->psychologist_deadline_date);
        $this->assertEquals('2026-09-16', $candB->fresh()->psychologist_deadline_date->format('Y-m-d'));
        // Q4: Peserta absen tidak ditagih -> hanya 1 dari 2 peserta hadir yang dihitung (600.000)
        $this->assertEquals(600000.0, (float) $booking->fresh()->price);

        // Rekap bulanan R menampilkan booking ini
        $this->get(route('psychotest-bookings.monthly-recap', ['month' => '2026-09', 'scheme' => 'R']))
            ->assertStatus(200)
            ->assertSee('PT Absen');

        // Konseling reschedule < 24 jam => pembayaran lunas hangus & tagihan baru
        $cClient = Client::create(['name' => 'Klien Konseling Hangus', 'jenis' => 'individu', 'phone' => '081400001111']);
        $cBooking = Booking::create([
            'client_id' => $cClient->id,
            'kategori' => 'konseling',
            'counselor_id' => $u['counselor1']->id,
            'tanggal_booking_dibuat' => now()->subDays(2)->toDateString(),
            'tanggal_dijadwalkan' => now()->addHours(6)->toDateString(),
            'session_start' => now()->addHours(6)->format('H:i'),
            'session_end' => now()->addHours(7)->format('H:i'),
            'price' => 525000,
            'final_price' => 525000,
            'payment_workflow_status' => 'lunas',
            'va_number' => '9880099999',
            'paid_at' => now()->subDay(),
            'status' => 'terjadwal_gocal',
        ]);

        $this->put(route('bookings.update', $cBooking), [
            'client_id' => $cClient->id,
            'kategori' => 'konseling',
            'tanggal_dijadwalkan' => now()->addDays(3)->toDateString(),
            'start_time' => '14:00',
            'end_time' => '15:00',
            'status' => 'terjadwal_gocal',
        ]);

        $cBooking->refresh();
        $this->assertTrue($cBooking->is_payment_forfeited);
        $this->assertEquals('draft_ke_finance', $cBooking->payment_workflow_status);
        $this->assertNull($cBooking->paid_at);
        $this->assertEquals('pending_auth', $cBooking->gcal_sync_status);

        // Kelola Penugasan & Dashboard tampil tanpa error
        $this->get(route('assignments.index'))->assertStatus(200)->assertSee('Psikolog Sasa');
        $this->get(route('dashboard'))->assertStatus(200)->assertSee('Klien Kilat &amp; SLA', false);
    }

    public function test_hardcopy_requires_cetak_and_resi_plus_non_industri_khusus_and_reassign_tracker(): void
    {
        $u = $this->createUsers();
        $this->actingAs($u['admin']);

        // 1. Non-Industri Khusus (Tanpa Psikolog & Tester, Hardcopy membutuhkan Cetak + Resi)
        $resp = $this->post(route('psychotest-bookings.store'), [
            'mode' => 'non_industri',
            'tanggal_dijadwalkan' => '2026-09-16',
            'session_type' => 'online',
            'billing_scheme' => '-', // Gratis / Deal khusus
            'requires_outgoing_letter' => 1,
            'delivery_mode' => 'hardcopy',
            'items' => [
                ['service_tier' => 'non_industri_khusus', 'service_package_key' => 'ucs_med_mmpi', 'quantity' => 1],
            ],
            'skorer_manual_ids' => [$u['skorerManual']->id],
            'candidates' => [
                ['candidate_name' => 'Peserta MMPI Khusus', 'service_item_index' => 0, 'assigned_editor_id' => $u['editor']->id],
            ],
        ]);
        $khususBooking = Booking::where('service_tier', 'non_industri_khusus')->firstOrFail();
        $resp->assertRedirect(route('psychotest-bookings.show', $khususBooking));

        $cand = $khususBooking->candidates()->firstOrFail();
        $this->assertNull($cand->assigned_psikolog_id);

        // Urutan wajib: Psikotes -> Skoring -> Surat Keluar -> Draft HPP (Admin) -> Editing -> Cetak -> Approval -> Kirim (+ Resi)
        $this->post(route('psychotest-bookings.candidate.step', [$khususBooking, $cand]), ['step' => 'psikotes'])->assertSessionHas('success');
        $manualA = $khususBooking->assignees()->where('role_type', 'skorer_manual')->firstOrFail();
        $this->actingAs($u['skorerManual']);
        $this->post(route('psychotest-bookings.assignee.toggle', [$khususBooking, $manualA]))->assertSessionHas('success');
        $this->actingAs($u['admin']);
        $this->post(route('psychotest-bookings.candidate.step', [$khususBooking, $cand]), ['step' => 'surat_keluar'])->assertSessionHas('success');
        $this->post(route('psychotest-bookings.candidate.step', [$khususBooking, $cand]), ['step' => 'draft_hpp'])->assertSessionHas('success');
        $this->actingAs($u['editor']);
        $this->post(route('psychotest-bookings.candidate.step', [$khususBooking, $cand]), ['step' => 'editing'])->assertSessionHas('success');
        $this->actingAs($u['admin']);
        // Q1: Cetak sebelum Approval ditolak untuk Hardcopy -> wajib Approval dulu baru Cetak
        $this->post(route('psychotest-bookings.candidate.step', [$khususBooking, $cand]), ['step' => 'cetak'])->assertSessionHas('error');
        $this->post(route('psychotest-bookings.candidate.step', [$khususBooking, $cand]), ['step' => 'approval'])->assertSessionHas('success');
        $this->post(route('psychotest-bookings.candidate.step', [$khususBooking, $cand]), ['step' => 'cetak'])->assertSessionHas('success');

        // Kirim tanpa No. Resi ditolak untuk Hardcopy
        $this->post(route('psychotest-bookings.candidate.step', [$khususBooking, $cand]), ['step' => 'kirim'])->assertSessionHas('error');
        $this->post(route('psychotest-bookings.candidate.step', [$khususBooking, $cand]), [
            'step' => 'kirim',
            'resi_date' => '2026-09-20',
            'resi_number' => 'JD01999888',
        ])->assertSessionHas('success');
        $this->assertEquals('selesai', $khususBooking->fresh()->status);

        // 3. Reassign dari Kelola Penugasan
        $b2 = Booking::create([
            'client_id' => $khususBooking->client_id,
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => '2026-09-14',
            'tanggal_dijadwalkan' => '2026-09-18',
            'status' => 'baru',
        ]);
        $cSwap = BookingCandidate::create([
            'booking_id' => $b2->id,
            'candidate_name' => 'Kandidat Reassign',
            'assigned_psikolog_id' => $u['counselor1']->id,
        ]);
        BookingAssignee::create([
            'booking_id' => $b2->id,
            'role_type' => 'psikolog',
            'counselor_id' => $u['counselor1']->id,
        ]);

        $this->post(route('assignments.reassign-task'), [
            'task_type' => 'candidate_psikolog',
            'target_id' => $cSwap->id,
            'new_assignee_id' => $u['counselor2']->id,
        ])->assertSessionHas('success');

        $this->assertEquals($u['counselor2']->id, $cSwap->fresh()->assigned_psikolog_id);
        $this->assertEquals('2026-09-19', $cSwap->fresh()->psychologist_deadline_date->format('Y-m-d'));
    }

    public function test_industri_form_calendar_profile_gcal_and_psikolog_account_creation(): void
    {
        $u = $this->createUsers();

        // 1. Public Industri form saves to queue without auto-creating Booking
        $this->post(route('public.client-form.industri.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Karyawan Industri Satu',
            'nama_perusahaan' => 'PT Maju Industri',
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1997-08-17',
            'urutan_kelahiran' => '2 dari 3',
            'alamat_sekarang' => 'Jl. Raya Industri',
            'asal_kota' => 'Surabaya',
            'phone' => '081233445566',
            'email' => 'karyawan.industri@ucpsc.test',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'status_perkawinan' => 'Belum Menikah',
            'pendidikan_terakhir' => 'S1',
            'pekerjaan_saat_ini' => 'Staff QA',
            'posisi_dituju' => 'QA Supervisor',
            'nama_sekolah_1' => 'SMA 1',
            'kota_sekolah_1' => 'Surabaya',
            'tahun_masuk_sekolah_1' => '2012',
            'tahun_keluar_sekolah_1' => '2015',
            'keterangan_sekolah_1' => 'IPA',
            'ekspektasi_gaji_tunjangan' => 'Rp 7.000.000',
            'kelebihan_1' => 'Teliti',
            'kelebihan_2' => 'Jujur',
            'kelebihan_3' => 'Komunikatif',
            'kelemahan_1' => 'Tergesa-gesa',
            'kelemahan_2' => 'Kurang sabar',
            'kelemahan_3' => 'Grogi presentasi',
            'hobi' => 'Membaca',
            'deskripsi_diri_bebas' => 'Saya pekerja keras.',
            'pss_1' => '1', 'pss_2' => '1', 'pss_3' => '1', 'pss_4' => '2', 'pss_5' => '2',
            'pss_6' => '1', 'pss_7' => '2', 'pss_8' => '2', 'pss_9' => '1', 'pss_10' => '1',
        ])->assertRedirect();

        $indForm = ClientForm::where('form_type', 'industri')->firstOrFail();
        $this->assertNull($indForm->booking_id);
        $this->assertEquals('belum_dibooking', $indForm->booking_status);
        $this->assertEquals('PT Maju Industri', $indForm->company_name);

        // 2. Admin routes: Create Psikolog account + Create Psychotest page + Calendar + Profile GCal UI
        $this->actingAs($u['admin']);
        $this->get(route('psychotest-bookings.create'))->assertStatus(200)->assertSee('Karyawan Industri Satu');
        $this->get(route('calendar.index'))->assertStatus(200);
        $this->get(route('profile.edit', ['tab' => 'pengaturan']))->assertStatus(200)->assertSee('Hubungkan Google Calendar');

        $this->post(route('staff-management.store'), [
            'name' => 'Psikolog Baru',
            'email' => 'psikolog.baru@ucpsc.test',
            'role' => 'psikolog',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('staff-management.index'));

        $newPsychUser = User::where('email', 'psikolog.baru@ucpsc.test')->firstOrFail();
        $this->assertEquals('psikolog', $newPsychUser->role);
        $this->assertNotNull($newPsychUser->counselor_id);
    }

    public function test_alignment_fixes_schedule_from_form_overtime_uncheck_auth_and_sync(): void
    {
        $u = $this->createUsers();

        // 1. scheduleFromForm pada ClientForm belum_dibooking tidak crash dan membuat Booking + Candidate
        $this->actingAs($u['admin']);
        $clientInd = Client::create([
            'name' => 'Peserta Non Industri',
            'jenis' => 'individu',
            'phone' => '081900001234',
            'address' => 'Jl. Lama No. 1',
            'education' => 'S1',
        ]);
        $unbookedForm = ClientForm::create([
            'ticket_number' => 'PSC-NIN-261118-AA01',
            'form_type' => 'non_industri',
            'client_id' => $clientInd->id,
            'booking_id' => null,
            'client_name' => 'Peserta Non Industri',
            'client_phone' => '081900001234',
            'booking_status' => 'belum_dibooking',
            'answers' => ['alamat_sekarang' => 'Jl. Lama No. 1', 'pendidikan_terakhir' => 'S1'],
        ]);

        $this->post(route('bookings.schedule-form', $unbookedForm), [
            'kategori' => 'psikotes',
            'service_tier' => 'non_industri_bakat_minat',
            'service_package_key' => 'short_umum',
            'tanggal_dijadwalkan' => '2026-11-20',
            'session_start' => '09:00',
            'session_end' => '11:00',
            'session_type' => 'offline',
            'counselor_id' => $u['counselor1']->id,
            'staff_penguji_id' => $u['tester']->id,
        ])->assertRedirect();

        $unbookedForm->refresh();
        $this->assertNotNull($unbookedForm->booking_id);
        $this->assertEquals('sudah_dibooking', $unbookedForm->booking_status);
        $this->assertEquals(1, BookingCandidate::where('client_form_id', $unbookedForm->id)->count());

        // 2. Arsip formulir masuk bersifat permanen (immutable): update Biodata Klien di website TIDAK mengubah client_forms
        $originalFormAddress = $unbookedForm->fresh()->answers['alamat_sekarang'] ?? null;
        $clientInd->update(['name' => 'Nama Baru Di Website', 'address' => 'Jl. Baru Terupdate No. 99']);
        $this->assertEquals($originalFormAddress, $unbookedForm->fresh()->answers['alamat_sekarang'] ?? null);
        $this->assertNotEquals('Nama Baru Di Website', $unbookedForm->fresh()->client_name);
        $this->putJson(route('client-forms.update', $unbookedForm), ['answers' => ['alamat_sekarang' => 'Diubah Paksa']])
            ->assertForbidden();

        // 3. Booking::createInitialForForm menggunakan status data_masuk dan toleransi overtime 90 menit
        $counselingBooking = Booking::createInitialForForm($clientInd, 'dewasa', 'offline');
        $this->assertEquals('data_masuk', $counselingBooking->status);

        \App\Models\BookingParticipant::create([
            'booking_id' => $counselingBooking->id,
            'nama_peserta' => 'Peserta Tetap Ada',
        ]);

        // Update parsial tanpa participants tidak menghapus participants; 75 menit tidak overtime
        $this->put(route('bookings.update', $counselingBooking), [
            'client_id' => $clientInd->id,
            'kategori' => 'konseling',
            'tanggal_dijadwalkan' => '2026-11-22',
            'start_time' => '10:00',
            'end_time' => '11:15',
            'status' => 'terjadwal_gocal',
        ])->assertRedirect();

        $counselingBooking->refresh();
        $this->assertFalse($counselingBooking->is_overtime);
        $this->assertEquals(0, $counselingBooking->overtime_minutes);
        $this->assertEquals(1, $counselingBooking->participants()->count());

        // 4. Sequential gate uncheck ditolak bila tahap selanjutnya sudah selesai + KILAT sent tidak overdue
        $pBooking = Booking::create([
            'client_id' => $clientInd->id,
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => '2026-11-10',
            'tanggal_dijadwalkan' => '2026-11-11',
            'billing_scheme' => '-',
            'delivery_mode' => 'softcopy',
            'status' => 'baru',
        ]);
        $cand = BookingCandidate::create([
            'booking_id' => $pBooking->id,
            'candidate_name' => 'Kandidat Gate',
            'is_kilat' => true,
            'assigned_psikolog_id' => $u['counselor1']->id,
            'psychologist_deadline_date' => '2026-11-12',
            'step_psikotes_at' => now(),
            'step_skoring_at' => now(),
        ]);

        // Coba uncheck psikotes saat skoring sudah selesai -> gagal!
        $this->post(route('psychotest-bookings.candidate.step', [$pBooking, $cand]), ['step' => 'psikotes'])
            ->assertSessionHas('error');
        $this->assertNotNull($cand->fresh()->step_psikotes_at);

        // Tandai KILAT terkirim -> tidak lagi terhitung overdue
        $this->assertTrue($cand->isPsychologistReportOverdue());
        $this->post(route('psychotest-bookings.candidate.kilat-sent', [$pBooking, $cand]))
            ->assertSessionHas('success');
        $this->assertFalse($cand->fresh()->isPsychologistReportOverdue());

        // 5. Rekap bulanan mengecualikan status batal & sort konseling tidak error
        $batalRecap = Booking::create([
            'client_id' => $clientInd->id,
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => '2026-11-10',
            'tanggal_dijadwalkan' => '2026-11-15',
            'billing_scheme' => 'I',
            'price' => 9876543,
            'status' => 'batal',
        ]);
        $this->get(route('psychotest-bookings.monthly-recap', ['month' => '2026-11']))
            ->assertStatus(200)
            ->assertSee('0 Order')
            ->assertDontSee('9.876.543');

        $this->get(route('bookings.counseling', ['c_sort' => 'psikolog', 'c_dir' => 'asc']))->assertStatus(200);
        $this->get(route('bookings.counseling', ['c_sort' => 'kewarganegaraan', 'c_dir' => 'desc']))->assertStatus(200);

        // 6. Validasi mismatch quantity item paket vs jumlah kandidat pada store psikotes
        $this->post(route('psychotest-bookings.store'), [
            'mode' => 'non_industri',
            'tanggal_dijadwalkan' => '2026-11-25',
            'session_type' => 'online',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'items' => [
                ['service_tier' => 'non_industri_bakat_minat', 'service_package_key' => 'short_umum', 'quantity' => 1],
            ],
            'candidates' => [
                ['candidate_name' => 'A', 'service_item_index' => 0],
                ['candidate_name' => 'B', 'service_item_index' => 0],
            ],
        ])->assertSessionHasErrors('items');

        // 7. Otorisasi non-admin & calendar scope: Staff melihat semua jadwal (Q3), Psikolog hanya jadwalnya sendiri
        $this->actingAs($u['tester']);
        $this->post(route('bookings.store'), ['client_id' => $clientInd->id, 'kategori' => 'konseling'])->assertStatus(403);
        $this->post(route('counselors.store'), ['name' => 'Hack', 'status' => 'active'])->assertStatus(403);
        $this->delete(route('clients.destroy', $clientInd))->assertStatus(403);
        $calResp = $this->get(route('calendar.index'))->assertStatus(200);
        $this->assertEquals(1, collect($calResp->viewData('calendarEvents'))->where('category', 'counseling')->count());

        $this->actingAs($u['psikologUser2']);
        $psychCalResp = $this->get(route('calendar.index'))->assertStatus(200);
        $this->assertEquals(0, collect($psychCalResp->viewData('calendarEvents'))->where('category', 'counseling')->count());

        $this->actingAs($u['psikologUser1']);
        $this->get(route('clients.create'))->assertStatus(403);
        $this->post(route('bookings.schedule-form', $unbookedForm), [])->assertStatus(403);
    }

    public function test_post_audit_all_13_alignment_fixes(): void
    {
        $u = $this->createUsers();
        $this->actingAs($u['admin']);

        // 1 & 2. Pembatalan batch psikotes membebaskan form, menghapus deadline SLA, memblokir langkah & toggle batch, serta destroy membersihkan relasi
        $company = Company::create(['name' => 'PT Sinar Alignment', 'status' => 'active']);
        $candClient = Client::create([
            'name' => 'Kandidat Industri Alpha',
            'jenis' => 'industri',
            'company_name' => 'PT Sinar Alignment',
            'phone' => '081200011122',
            'address' => 'Surabaya Barat',
            'education' => 'S1',
        ]);
        $indForm = ClientForm::create([
            'ticket_number' => 'PSC-IND-261118-X001',
            'form_type' => 'industri',
            'client_id' => $candClient->id,
            'company_name' => 'PT Sinar Alignment',
            'client_name' => 'Kandidat Industri Alpha',
            'client_phone' => '081200011122',
            'booking_status' => 'belum_dibooking',
            'answers' => ['nama_lengkap' => 'Kandidat Industri Alpha'],
        ]);

        // Booking batch perusahaan dengan 2 kandidat reguler di tanggal sama + 1 khusus
        $batchBooking = Booking::create([
            'client_id' => $candClient->id,
            'company_id' => $company->id,
            'pic_name' => 'HR Sinar',
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => '2026-12-01',
            'tanggal_dijadwalkan' => '2026-12-07',
            'billing_scheme' => 'I',
            'delivery_mode' => 'both',
            'requires_outgoing_letter' => true,
            'status' => 'baru',
        ]);
        $indItem = BookingServiceItem::create([
            'booking_id' => $batchBooking->id,
            'service_tier' => 'industri',
            'service_package_key' => 'staf_kecil',
            'service_package_name' => 'Staf Kecil',
            'quantity' => 1,
            'unit_price' => 300000,
            'subtotal_price' => 300000,
        ]);
        $specialItem = BookingServiceItem::create([
            'booking_id' => $batchBooking->id,
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'khusus',
            'service_package_name' => 'Paket Khusus',
            'quantity' => 1,
            'unit_price' => 500000,
            'subtotal_price' => 500000,
        ]);
        $batchCand = BookingCandidate::create([
            'booking_id' => $batchBooking->id,
            'booking_service_item_id' => $indItem->id,
            'client_id' => $candClient->id,
            'client_form_id' => $indForm->id,
            'candidate_name' => 'Kandidat Industri Alpha',
            'assigned_psikolog_id' => $u['counselor1']->id,
            'step_psikotes_at' => now(),
        ]);
        $specialCand = BookingCandidate::create([
            'booking_id' => $batchBooking->id,
            'booking_service_item_id' => $specialItem->id,
            'candidate_name' => 'Kandidat Paket Khusus',
            'assigned_psikolog_id' => $u['counselor1']->id,
        ]);
        $indForm->update(['booking_id' => $batchBooking->id, 'booking_status' => 'sudah_dibooking']);

        // Regular candidate di booking lain setelah batchBooking pada counselor1 tanggal 2026-12-07 (Senin)
        $otherClient = Client::create([
            'name' => 'Peserta Lain H1',
            'jenis' => 'individu',
            'phone' => '081200099988',
            'address' => 'Surabaya',
            'education' => 'S1',
        ]);
        $otherBooking = Booking::create([
            'client_id' => $otherClient->id,
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => '2026-12-01',
            'tanggal_dijadwalkan' => '2026-12-07',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'status' => 'baru',
        ]);
        $otherCand = BookingCandidate::create([
            'booking_id' => $otherBooking->id,
            'candidate_name' => 'Peserta Lain H1',
            'is_kilat' => false,
            'assigned_psikolog_id' => $u['counselor1']->id,
        ]);

        $testerAssignee = BookingAssignee::create([
            'booking_id' => $batchBooking->id,
            'role_type' => 'tester',
            'user_id' => $u['tester']->id,
            'assignee_name' => $u['tester']->name,
        ]);
        $skorerAssignee = BookingAssignee::create([
            'booking_id' => $batchBooking->id,
            'role_type' => 'skorer_manual',
            'user_id' => $u['skorerManual']->id,
            'assignee_name' => $u['skorerManual']->name,
        ]);

        // Kandidat perusahaan muncul di allRelatedBookings(), profil klien, dan pencarian /layanan-psikotes
        $this->assertTrue($candClient->allRelatedBookings()->contains('id', $batchBooking->id));
        $this->get(route('clients.show', $candClient))->assertStatus(200)->assertSee('PT Sinar Alignment');
        $this->get(route('bookings.psychotest', ['q' => 'Sinar Alignment']))->assertStatus(200)->assertSee('Sinar Alignment');

        // Reassign candidate_psikolog menghitung ulang SLA psikolog lama (counselor1) maupun baru (counselor2)
        app(\App\Services\PsychotestSlaService::class)->recalculateForBooking($batchBooking);
        $this->assertEquals('2026-12-10', $otherCand->fresh()->psychologist_deadline_date?->toDateString()); // Urutan ke-3 pada counselor1 (12-07) -> H+3

        $this->post(route('assignments.reassign-task'), [
            'task_type' => 'candidate_psikolog',
            'target_id' => $batchCand->id,
            'new_assignee_id' => $u['counselor2']->id,
        ])->assertSessionHas('success');
        $this->assertEquals($u['counselor2']->id, $batchCand->fresh()->assigned_psikolog_id);
        $this->assertEquals('2026-12-09', $otherCand->fresh()->psychologist_deadline_date?->toDateString()); // Urutan ke-2 pada counselor1 -> H+2

        // Paket khusus per-item: Staff ter-assign dapat centang Psikotes, sedangkan Psikolog ditolak untuk Psikotes maupun Draft HPP
        $this->actingAs($u['psikologUser1']);
        $this->post(route('psychotest-bookings.candidate.step', [$batchBooking, $specialCand]), ['step' => 'psikotes'])
            ->assertSessionHas('error');
        $this->actingAs($u['tester']);
        $this->post(route('psychotest-bookings.candidate.step', [$batchBooking, $specialCand]), ['step' => 'psikotes'])
            ->assertSessionHas('success');
        $this->assertNotNull($specialCand->fresh()->step_psikotes_at);

        // Toggle skorer kolektif & blokir uncheck jika kandidat sudah masuk draft_hpp
        $this->actingAs($u['skorerManual']);
        $this->post(route('psychotest-bookings.assignee.toggle', [$batchBooking, $skorerAssignee]))
            ->assertSessionHas('success');
        $this->assertNotNull($batchCand->fresh()->step_skoring_at);

        // Sebelum ada downstream step, uncheck Skorer diizinkan dan mengosongkan step_skoring_at
        $this->post(route('psychotest-bookings.assignee.toggle', [$batchBooking, $skorerAssignee]))
            ->assertSessionHas('success');
        $this->assertNull($batchCand->fresh()->step_skoring_at);

        // Centang kembali Skorer, lalu tandai surat_keluar / draft_hpp -> uncheck Skorer ditolak
        $this->post(route('psychotest-bookings.assignee.toggle', [$batchBooking, $skorerAssignee]))->assertSessionHas('success');
        $this->actingAs($u['admin']);
        $this->post(route('psychotest-bookings.candidate.step', [$batchBooking, $batchCand]), ['step' => 'surat_keluar'])->assertSessionHas('success');
        $this->post(route('psychotest-bookings.candidate.step', [$batchBooking, $batchCand]), ['step' => 'draft_hpp'])->assertSessionHas('success');

        $this->actingAs($u['skorerManual']);
        $this->post(route('psychotest-bookings.assignee.toggle', [$batchBooking, $skorerAssignee]))
            ->assertSessionHas('error');

        // Mid-flight: menonaktifkan requires_outgoing_letter membersihkan step_surat_keluar_at, lalu mengaktifkannya lagi saat draft_hpp sudah lewat ditolak
        $this->actingAs($u['admin']);
        $this->put(route('psychotest-bookings.update-meta', $batchBooking), [
            'section' => 'schedule',
            'tanggal_dijadwalkan' => '2026-12-07',
            'session_type' => 'tatap_muka',
            'billing_scheme' => 'I',
            'delivery_mode' => 'both',
            'requires_outgoing_letter' => 0,
            'status' => 'baru',
        ])->assertSessionHas('success');
        $this->assertNull($batchCand->fresh()->step_surat_keluar_at);

        $this->put(route('psychotest-bookings.update-meta', $batchBooking), [
            'section' => 'schedule',
            'tanggal_dijadwalkan' => '2026-12-07',
            'session_type' => 'tatap_muka',
            'billing_scheme' => 'I',
            'delivery_mode' => 'both',
            'requires_outgoing_letter' => 1,
            'status' => 'baru',
        ])->assertSessionHas('error');

        // Pembatalan batch psikotes membersihkan deadline, membebaskan form, dan memblokir toggle selanjutnya
        $this->put(route('psychotest-bookings.update-meta', $batchBooking), [
            'section' => 'schedule',
            'tanggal_dijadwalkan' => '2026-12-07',
            'session_type' => 'tatap_muka',
            'billing_scheme' => 'I',
            'delivery_mode' => 'both',
            'requires_outgoing_letter' => 0,
            'status' => 'batal',
            'audit_reason' => 'Perusahaan menunda jadwal batch psikotes',
        ])->assertSessionHas('success');

        $this->assertEquals('batal', $batchBooking->fresh()->status);
        $this->assertNull($batchCand->fresh()->psychologist_deadline_date);
        $this->assertNull($indForm->fresh()->booking_id);
        $this->assertEquals('belum_dibooking', $indForm->fresh()->booking_status);
        $this->assertEquals('2026-12-08', $otherCand->fresh()->psychologist_deadline_date?->toDateString()); // Hanya 1 peserta tersisa di counselor1 -> kembali H+1

        $this->post(route('psychotest-bookings.candidate.kilat-sent', [$batchBooking, $batchCand]))
            ->assertSessionHas('error');
        $this->post(route('psychotest-bookings.assignee.toggle', [$batchBooking, $skorerAssignee]))
            ->assertSessionHas('error');

        // 3 & 4. GoogleCalendarService menghapus event usang saat counselor berubah / status mundur + BookingController::destroy membersihkan event & form
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');
        Http::fake([
            'https://oauth2.googleapis.com/*' => Http::response(['access_token' => 'fake-access-token', 'expires_in' => 3600], 200),
            'https://www.googleapis.com/calendar/*' => Http::response(['id' => 'gcal-new-evt'], 200),
        ]);
        $u['psikologUser1']->update([
            'google_access_token' => 'tok1',
            'google_refresh_token' => 'ref1',
            'google_token_expires_at' => now()->addHour(),
            'google_calendar_id' => 'primary',
            'google_connected_at' => now(),
        ]);
        $u['psikologUser2']->update([
            'google_access_token' => 'tok2',
            'google_refresh_token' => 'ref2',
            'google_token_expires_at' => now()->addHour(),
            'google_calendar_id' => 'primary',
            'google_connected_at' => now(),
        ]);
        $u['admin']->update([
            'google_access_token' => 'tok-admin',
            'google_refresh_token' => 'ref-admin',
            'google_token_expires_at' => now()->addHour(),
            'google_calendar_id' => 'primary',
            'google_connected_at' => now(),
        ]);

        $counselingForm = ClientForm::create([
            'ticket_number' => 'PSC-DWS-261118-GC01',
            'form_type' => 'dewasa',
            'client_id' => $otherClient->id,
            'client_name' => 'Peserta Lain H1',
            'client_phone' => '081200099988',
            'booking_status' => 'sudah_dibooking',
            'answers' => [],
        ]);
        $gcBooking = Booking::create([
            'client_id' => $otherClient->id,
            'client_form_id' => $counselingForm->id,
            'counselor_id' => $u['counselor1']->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => '2026-12-01',
            'tanggal_dijadwalkan' => '2026-12-10',
            'session_start' => '09:00',
            'session_end' => '10:00',
            'session_type' => 'offline',
            'status' => 'terjadwal_gocal',
        ]);
        $counselingForm->update(['booking_id' => $gcBooking->id]);

        app(\App\Services\GoogleCalendarService::class)->syncBooking($gcBooking);
        $this->assertEquals(2, GoogleCalendarEvent::where('booking_id', $gcBooking->id)->count());

        // Ganti psikolog -> event Google Calendar milik psikolog lama (psikologUser1) harus terhapus
        $gcBooking->update(['counselor_id' => $u['counselor2']->id]);
        app(\App\Services\GoogleCalendarService::class)->syncBooking($gcBooking);
        $this->assertEquals(0, GoogleCalendarEvent::where('booking_id', $gcBooking->id)->where('user_id', $u['psikologUser1']->id)->count());
        $this->assertEquals(1, GoogleCalendarEvent::where('booking_id', $gcBooking->id)->where('user_id', $u['psikologUser2']->id)->count());

        // Mundurkan status konseling ke waiting_list -> seluruh event GCal harus terhapus
        $gcBooking->update(['status' => 'waiting_list']);
        app(\App\Services\GoogleCalendarService::class)->syncBooking($gcBooking);
        $this->assertEquals(0, GoogleCalendarEvent::where('booking_id', $gcBooking->id)->count());

        // Sinkronisasi ulang lalu test follow-up, realisasi & destroy()
        $gcBooking->update(['status' => 'terjadwal_gocal']);
        app(\App\Services\GoogleCalendarService::class)->syncBooking($gcBooking);
        $this->assertGreaterThan(0, GoogleCalendarEvent::where('booking_id', $gcBooking->id)->count());

        // Test follow-up & realisasi membuat status resmi PRD 5.1 (waiting_list / menunggu_konfirmasi, bukan 'lanjutan')
        $this->post(route('bookings.realisasi', $gcBooking), [
            'session_start' => '09:00',
            'session_end' => '10:00',
            'session_duration_standard' => 60,
            'needs_followup' => 1,
        ])->assertRedirect();
        $realisasiFollowUp = Booking::where('follow_up_of_booking_id', $gcBooking->id)->firstOrFail();
        $this->assertEquals('waiting_list', $realisasiFollowUp->status);

        $this->post(route('bookings.follow-up', $gcBooking), [
            'tanggal_dijadwalkan' => '2026-12-18',
        ])->assertRedirect();
        $scheduledFollowUp = Booking::where('follow_up_of_booking_id', $gcBooking->id)
            ->where('id', '!=', $realisasiFollowUp->id)
            ->firstOrFail();
        $this->assertEquals('menunggu_konfirmasi', $scheduledFollowUp->status);
        $this->assertEquals('perlu_sesi_lanjutan', $gcBooking->fresh()->status);

        // Update slot rencana (status 'terjadwal_gocal') berdurasi panjang tidak memicu false overtime
        $scheduledFollowUp->update(['status' => 'terjadwal_gocal']);
        $this->put(route('bookings.update', $scheduledFollowUp), [
            'client_id' => $otherClient->id,
            'kategori' => 'konseling',
            'tanggal_dijadwalkan' => '2026-12-18',
            'start_time' => '09:00',
            'end_time' => '11:30',
            'status' => 'terjadwal_gocal',
        ])->assertRedirect();
        $this->assertFalse($scheduledFollowUp->fresh()->is_overtime);

        // Hapus $gcBooking via destroy() -> redirect konseling, form kembali belum_dibooking, GoogleCalendarEvent terhapus
        $this->delete(route('bookings.destroy', $gcBooking), [
            'audit_reason' => 'Pembersihan booking duplikat saat penjadwalan',
        ])
            ->assertRedirect(route('bookings.counseling'));
        $this->assertEquals(0, GoogleCalendarEvent::where('booking_id', $gcBooking->id)->count());
        $this->assertNull($counselingForm->fresh()->booking_id);
        $this->assertEquals('belum_dibooking', $counselingForm->fresh()->booking_status);

        // 7 & 12. Phone collision & trailing '& ' fix & biography_en publik
        $this->post(route('clients.store'), [
            'form_type' => 'pra_nikah',
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Calon Mempelai Satu',
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1999-03-10',
            'phone' => '081377776666',
            'email' => 'calon@ucpsc.test',
            'agama' => 'Islam',
            'pendidikan_terakhir' => 'S1',
            'pekerjaan' => 'Desainer',
            'alamat' => 'Surabaya',
            'nama_pasangan' => '',
            'preferensi_konseling' => 'Offline',
        ])->assertRedirect();

        $this->post(route('public.client-form.biography-en.store'), [
            'consent_agree' => 'Agree',
            'full_name' => 'Second Person Same Phone',
            'gender' => 'Male',
            'birth_place_date' => 'Jakarta, 10 May 1998',
            'birth_order' => '1st of 2',
            'current_address' => 'Surabaya Timur',
            'phone' => '081377776666',
            'email' => 'second@ucpsc.test',
            'religion' => 'Islam',
            'ethnicity' => 'Javanese',
            'last_education' => "Bachelor's Degree",
            'school_history' => 'Universitas Ciputra',
            'strengths_weaknesses' => 'Organized and analytical',
            'dream_job' => 'Product Lead',
            'emergency_contact' => 'Parent 08120000000',
            'preferred_counseling' => 'Online via Zoom',
        ])->assertRedirect();

        $this->assertEquals(1, Client::where('phone', '081377776666')->where('name', 'Calon Mempelai Satu')->count());
        $this->assertEquals(1, Client::where('phone', '081377776666')->where('name', 'Second Person Same Phone')->count());
        $praNikahForm = ClientForm::where('form_type', 'pra_nikah')->where('client_phone', '081377776666')->firstOrFail();
        $this->assertEquals('Calon Mempelai Satu', $praNikahForm->client_name);

        // 9. RBAC Psikolog tidak dapat akses clients.edit/update + label profil akurat
        $this->actingAs($u['psikologUser1']);
        $this->get(route('clients.edit', $otherClient))->assertStatus(403);
        $this->put(route('clients.update', $otherClient), ['phone' => '081200099988', 'email' => 'x@ucpsc.test'])->assertStatus(403);
        $this->get(route('profile.edit'))->assertStatus(200)->assertSee('Psikolog');

        $this->actingAs($u['tester']);
        $this->get(route('profile.edit'))->assertStatus(200)->assertSee('Staff Layanan');

        // 10. BookingController::store() psikotes KILAT capacity & company/software fields
        $this->actingAs($u['admin']);
        $kilat1Booking = Booking::create([
            'client_id' => $otherClient->id,
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => '2026-12-01',
            'tanggal_dijadwalkan' => '2026-12-22',
            'status' => 'baru',
        ]);
        BookingCandidate::create([
            'booking_id' => $kilat1Booking->id,
            'candidate_name' => 'Kilat Existing',
            'is_kilat' => true,
            'assigned_psikolog_id' => $u['counselor1']->id,
        ]);

        // Q2: 1 psikolog diperbolehkan memegang lebih dari 1 kandidat KILAT pada tanggal yang sama
        $this->post(route('bookings.store'), [
            'client_id' => $otherClient->id,
            'kategori' => 'psikotes',
            'tanggal_dijadwalkan' => '2026-12-22',
            'session_type' => 'tatap_muka',
            'counselor_id' => $u['counselor1']->id,
            'is_kilat' => 1,
            'status' => 'baru',
        ])->assertRedirect();

        // 11. Validasi jumlah kandidat per-item paket campuran pada PsychotestBookingController::store()
        $this->post(route('psychotest-bookings.store'), [
            'mode' => 'non_industri',
            'tanggal_dijadwalkan' => '2026-12-23',
            'session_type' => 'tatap_muka',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'items' => [
                ['service_tier' => 'non_industri_bakat_minat', 'service_package_key' => 'short_umum', 'quantity' => 1],
                ['service_tier' => 'non_industri_khusus', 'service_package_key' => 'khusus', 'quantity' => 1],
            ],
            'candidates' => [
                ['candidate_name' => 'Mix A', 'service_item_index' => 0],
                ['candidate_name' => 'Mix B', 'service_item_index' => 0],
            ],
        ])->assertSessionHasErrors('items');

        // 13. Command app:update-client-status mengecek booking aktif PRD (bukan hanya 'baru'/'lanjutan')
        $pastClient = Client::create([
            'name' => 'Klien Telat Auto Ongoing',
            'jenis' => 'individu',
            'phone' => '081355554444',
            'address' => 'Surabaya',
            'education' => 'S1',
            'status' => 'assigned',
        ]);
        $pastBooking = Booking::create([
            'client_id' => $pastClient->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => '2026-10-01',
            'tanggal_dijadwalkan' => now()->subDays(3)->toDateString(),
            'status' => 'menunggu_konfirmasi',
        ]);
        $this->artisan('app:update-client-status')->assertExitCode(0);
        $this->assertEquals('ongoing', $pastClient->fresh()->status);
    }

    public function test_post_audit_round2_all_8_alignment_fixes(): void
    {
        $u = $this->createUsers();
        $this->actingAs($u['admin']);

        // Setup perusahaan + lead client perusahaan + kandidat B terpisah di batch
        $company = Company::create(['name' => 'PT Round Dua Corp', 'status' => 'active']);
        $leadClient = Client::create([
            'name' => 'PT Round Dua Corp',
            'jenis' => 'industri',
            'company_name' => 'PT Round Dua Corp',
            'phone' => '081111112222',
            'address' => 'Surabaya',
            'education' => 'S1',
        ]);
        $candBClient = Client::create([
            'name' => 'Kandidat Batch Beta',
            'jenis' => 'industri',
            'company_name' => 'PT Round Dua Corp',
            'phone' => '081111113333',
            'address' => 'Sidoarjo',
            'education' => 'S1',
        ]);
        $candBForm = ClientForm::create([
            'ticket_number' => 'PSC-IND-261118-R2B1',
            'form_type' => 'industri',
            'client_id' => $candBClient->id,
            'company_name' => 'PT Round Dua Corp',
            'client_name' => 'Kandidat Batch Beta',
            'client_phone' => '081111113333',
            'booking_status' => 'sudah_dibooking',
            'answers' => ['nama_lengkap' => 'Kandidat Batch Beta'],
        ]);

        $batch = Booking::create([
            'client_id' => $leadClient->id,
            'company_id' => $company->id,
            'pic_name' => 'Ibu Rina PIC Unik',
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => '2026-12-01',
            'tanggal_dijadwalkan' => '2026-12-28',
            'billing_scheme' => 'R',
            'payment_workflow_status' => 'menunggu_bayar',
            'service_package_name' => 'Mix Paket',
            'status' => 'baru',
        ]);
        $candBForm->update(['booking_id' => $batch->id]);

        $indItem = BookingServiceItem::create([
            'booking_id' => $batch->id,
            'service_tier' => 'industri',
            'service_package_key' => 'short_staf_umum',
            'service_package_name' => 'Industri Short Staf',
            'quantity' => 1,
            'unit_price' => 575000,
            'subtotal_price' => 575000,
        ]);
        $specialItem = BookingServiceItem::create([
            'booking_id' => $batch->id,
            'service_tier' => 'non_industri_khusus',
            'service_package_key' => 'ucs_med_mmpi',
            'service_package_name' => 'UCS-MED MMPI',
            'quantity' => 1,
            'unit_price' => 50000,
            'subtotal_price' => 50000,
        ]);

        $candB = BookingCandidate::create([
            'booking_id' => $batch->id,
            'booking_service_item_id' => $indItem->id,
            'client_id' => $candBClient->id,
            'client_form_id' => $candBForm->id,
            'candidate_name' => 'Kandidat Batch Beta',
            'assigned_psikolog_id' => $u['counselor1']->id,
        ]);
        $specialCand = BookingCandidate::create([
            'booking_id' => $batch->id,
            'booking_service_item_id' => $specialItem->id,
            'candidate_name' => 'Peserta Khusus Tanpa Psikolog',
        ]);

        BookingAssignee::create([
            'booking_id' => $batch->id,
            'role_type' => 'psikolog',
            'counselor_id' => $u['counselor1']->id,
        ]);
        BookingAssignee::create([
            'booking_id' => $batch->id,
            'role_type' => 'skorer_manual',
            'user_id' => $u['skorerManual']->id,
        ]);

        // Fix 3: Pencarian /layanan-psikotes & /layanan berdasarkan candidate_name maupun pic_name
        $this->get(route('bookings.psychotest', ['search' => 'Kandidat Batch Beta']))
            ->assertStatus(200)
            ->assertSee('PT Round Dua Corp');
        $this->get(route('bookings.psychotest', ['search' => 'Rina PIC Unik']))
            ->assertStatus(200)
            ->assertSee('PT Round Dua Corp');
        $this->get(route('bookings.index', ['search' => 'Kandidat Batch Beta']))
            ->assertStatus(200)
            ->assertSee('PT Round Dua Corp');

        // Fix 6: Rekap bulanan menampilkan progres 'Menunggu VA' + Fix 8: mixed package menampilkan 'Khusus (Admin)'
        $this->get(route('psychotest-bookings.monthly-recap', ['month' => '2026-12']))
            ->assertStatus(200)
            ->assertSee('Menunggu VA');
        $this->get(route('psychotest-bookings.show', $batch))
            ->assertStatus(200)
            ->assertSee('Khusus (Admin)');

        // Fix 1 & 7: Psikolog melihat Kandidat Batch Beta di /daftar-klien & /formulir-klien/hasil, dan dashboard tidak menampilkan kartu unbooked forms
        $this->actingAs($u['psikologUser1']);
        $this->get(route('clients.index'))->assertStatus(200)->assertSee('Kandidat Batch Beta');
        $this->get(route('client-forms.results', ['category' => 'industri']))
            ->assertStatus(200)
            ->assertSee('Kandidat Batch Beta');
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Formulir Belum Dibooking');

        // Fix 2: Psikolog tidak boleh mengubah kehadiran kandidat non_industri_khusus; Staff yang di-assign boleh
        $this->post(route('psychotest-bookings.candidate.attendance', [$batch, $specialCand]), [
            'attendance_status' => 'hadir',
        ])->assertStatus(403);

        $this->actingAs($u['skorerManual']);
        $this->post(route('psychotest-bookings.candidate.attendance', [$batch, $specialCand]), [
            'attendance_status' => 'hadir',
        ])->assertSessionHas('success');
        $this->assertEquals('hadir', $specialCand->fresh()->attendance_status);

        // Fix 4: scheduleFromForm() untuk psikotes menjaga counseling_type tetap kosong & menyetel service_type = 'psikotes'
        $this->actingAs($u['admin']);
        $unbookedClient = Client::create([
            'name' => 'Klien Jadwal Psikotes',
            'jenis' => 'individu',
            'phone' => '081111114444',
            'address' => 'Surabaya',
            'education' => 'S1',
            'status' => 'unassigned',
        ]);
        $unbookedNin = ClientForm::create([
            'ticket_number' => 'PSC-NIN-261118-R201',
            'form_type' => 'non_industri',
            'client_id' => $unbookedClient->id,
            'client_name' => 'Klien Jadwal Psikotes',
            'client_phone' => '081111114444',
            'booking_status' => 'belum_dibooking',
            'answers' => [],
        ]);

        $this->post(route('bookings.schedule-form', $unbookedNin), [
            'kategori' => 'psikotes',
            'service_tier' => 'non_industri_bakat_minat',
            'service_package_key' => 'short_umum',
            'tanggal_dijadwalkan' => '2026-12-29',
            'session_start' => '09:00',
            'session_end' => '11:30',
            'session_type' => 'offline',
            'staff_penguji_id' => $u['tester']->id,
        ])->assertRedirect();

        $unbookedClient->refresh();
        $this->assertEquals('psikotes', $unbookedClient->service_type);
        $this->assertNull($unbookedClient->counseling_type);
        $this->assertEquals('assigned', $unbookedClient->status);

        // Fix 5: Accessor is_overtime tetap false untuk jadwal perencanaan (>90 menit), tapi true untuk sesi konseling selesai (>90 menit)
        $plannedCounseling = Booking::create([
            'client_id' => $unbookedClient->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => '2026-12-01',
            'tanggal_dijadwalkan' => '2026-12-30',
            'session_start' => '09:00',
            'session_end' => '11:30',
            'status' => 'terjadwal_gocal',
        ]);
        $this->assertFalse($plannedCounseling->is_overtime);

        $realizedCounseling = Booking::create([
            'client_id' => $unbookedClient->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => '2026-12-01',
            'tanggal_dijadwalkan' => '2026-12-30',
            'session_start' => '13:00',
            'session_end' => '15:00',
            'status' => 'selesai',
        ]);
        $this->assertTrue($realizedCounseling->is_overtime);
        $this->get(route('bookings.show', $plannedCounseling))
            ->assertRedirect(route('bookings.counseling', ['open_detail' => $plannedCounseling->id]));
        $this->getJson(route('bookings.detail-json', $plannedCounseling))
            ->assertStatus(200)
            ->assertJsonPath('booking.is_overtime', false);
        $this->getJson(route('bookings.detail-json', $realizedCounseling))
            ->assertStatus(200)
            ->assertJsonPath('booking.is_overtime', true);
    }

    public function test_post_audit_round3_edge_case_and_housekeeping_fixes(): void
    {
        $u = $this->createUsers();
        $this->actingAs($u['admin']);

        // 1. Parameter ?month= tidak valid pada monthly-recap fallback aman ke bulan berjalan (tidak 500 error)
        $this->get(route('psychotest-bookings.monthly-recap', ['month' => 'invalid-99']))
            ->assertStatus(200);
        $this->get(route('psychotest-bookings.monthly-recap', ['month' => '2026-13']))
            ->assertStatus(200);

        // 2. Menghapus akun Psikolog saat masih punya tugas aktif ditolak; setelah selesai, Counselor otomatis menjadi inactive
        $client = Client::create([
            'name' => 'Klien Guard Psikolog',
            'jenis' => 'individu',
            'phone' => '081500001122',
            'address' => 'Surabaya',
            'education' => 'S1',
        ]);
        $activeBooking = Booking::create([
            'client_id' => $client->id,
            'counselor_id' => $u['counselor2']->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => '2026-12-01',
            'status' => 'terjadwal_gocal',
        ]);

        $this->delete(route('staff-management.destroy', $u['psikologUser2']))
            ->assertRedirect(route('staff-management.index'))
            ->assertSessionHas('error');
        $this->assertNotNull(User::find($u['psikologUser2']->id));
        $this->assertEquals('active', $u['counselor2']->fresh()->status);

        // Tandai sesi selesai -> penghapusan berhasil dan Counselor terkait menjadi inactive (riwayat tetap aman)
        $activeBooking->update(['status' => 'selesai']);
        $this->delete(route('staff-management.destroy', $u['psikologUser2']), [
            'audit_reason' => 'Psikolog mengundurkan diri dari operasional',
        ])
            ->assertRedirect(route('staff-management.index'))
            ->assertSessionHas('success');
        $this->assertNull(User::find($u['psikologUser2']->id));
        $this->assertEquals('inactive', $u['counselor2']->fresh()->status);
        $this->assertEquals($u['counselor2']->id, $activeBooking->fresh()->counselor_id);
    }

    public function test_comprehensive_code_review_and_business_alignment_fixes(): void
    {
        $u = $this->createUsers();

        // 1. Public form tidak menimpa status aktif klien lama atau menghapus email yang sudah tersimpan
        $existingClient = Client::create([
            'name' => 'Budi Santoso',
            'jenis' => 'individu',
            'phone' => '081900001122',
            'email' => 'budi.lama@ucpsc.test',
            'address' => 'Surabaya',
            'education' => 'S1',
            'status' => 'ongoing',
        ]);

        $this->post(route('public.client-form.non-industri.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Budi Santoso',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1995-05-10',
            'urutan_kelahiran' => '1 dari 2',
            'alamat_sekarang' => 'Jl. Dharmahusada No. 10',
            'asal_kota' => 'Surabaya',
            'phone' => '081900001122',
            'email' => 'budi.lama@ucpsc.test',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'S1',
            'riwayat_pendidikan_formal' => 'Universitas Airlangga',
            'kelebihan_diri' => 'Disiplin',
            'kekurangan_diri' => 'Perfeksionis',
            'cita_cita' => 'Psikolog',
            'tujuan_asesmen' => 'Evaluasi Karir',
            'kontak_darurat' => 'Ibu Budi 0812222333',
        ])->assertRedirect();

        $existingClient->refresh();
        $this->assertEquals('ongoing', $existingClient->status);
        $this->assertEquals('budi.lama@ucpsc.test', $existingClient->email);

        $queuedNonIndustriForm = ClientForm::where('client_id', $existingClient->id)
            ->where('form_type', 'non_industri')
            ->firstOrFail();

        // 2. Biography EN (pending) tampil di Dashboard dan bisa diklasifikasikan ke Psikotes via BookingController::update
        $this->post(route('public.client-form.biography-en.store'), [
            'consent_agree' => '1',
            'full_name' => 'John Expat',
            'gender' => 'Male',
            'birth_place_date' => 'London, 1992-03-14',
            'birth_order' => '1st of 2',
            'current_address' => 'CitraLand Surabaya',
            'phone' => '081900002233',
            'email' => 'john.expat@example.com',
            'religion' => 'Christian',
            'ethnicity' => 'British',
            'last_education' => 'S1',
            'school_history' => 'University of London',
            'strengths_weaknesses' => 'Analytical / Impatient',
            'dream_job' => 'Product Lead',
            'emergency_contact' => 'Jane 081900002244',
            'preferred_counseling' => 'Offline at UC PSC',
        ])->assertRedirect();

        $pendingBioBooking = Booking::where('kategori', 'pending')->firstOrFail();

        $this->actingAs($u['admin']);

        // Search Daftar Klien (tanpa kolom city yang di-drop), edit klien (tanpa country/province/city), & akses non-AJAX client-forms.show
        $this->get(route('clients.index', ['search' => 'Dharmahusada']))->assertStatus(200)->assertSee('Budi Santoso')->assertDontSee('John Expat');
        $this->get(route('clients.index', ['search' => 'Surabaya']))->assertStatus(200)->assertSee('John Expat');
        $this->put(route('clients.update', $existingClient), [
            'name' => 'Budi Santoso Updated',
            'phone' => '081900001122',
            'email' => 'budi.baru@ucpsc.test',
            'address' => 'Jl. Dharmahusada Indah 99, Surabaya 60115',
        ])->assertRedirect();
        $this->assertEquals('Jl. Dharmahusada Indah 99, Surabaya, 60115', $existingClient->fresh()->full_address);

        $this->get(route('client-forms.show', $queuedNonIndustriForm))
            ->assertStatus(200)
            ->assertSee($queuedNonIndustriForm->ticket_number);

        $this->actingAs($u['psikologUser1'])
            ->get(route('client-forms.show', $queuedNonIndustriForm))
            ->assertStatus(403);

        $this->actingAs($u['admin'])
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('John Expat')
            ->assertSee('Pending Klasifikasi');

        // Klasifikasi booking pending ke psikotes membuat kandidat otomatis dan mengarahkan ke halaman detail psikotes
        $classifyResp = $this->put(route('bookings.update', $pendingBioBooking), [
            'client_id' => $pendingBioBooking->client_id,
            'kategori' => 'psikotes',
            'status' => 'data_masuk',
            'submitted_card' => 'step-1',
        ]);
        $classifyResp->assertRedirect(route('psychotest-bookings.show', $pendingBioBooking));
        $pendingBioBooking->refresh();
        $this->assertEquals('psikotes', $pendingBioBooking->kategori);
        $this->assertEquals('baru', $pendingBioBooking->status);
        $this->assertEquals(1, $pendingBioBooking->candidates()->count());

        // 3. Batch campuran KILAT + Reguler tidak boleh jadi 'selesai' jika kandidat KILAT belum dikirim
        $company = Company::create(['name' => 'PT Kilat Campuran', 'category' => 'kerja_sama', 'pic_name' => 'HRD']);
        $this->post(route('psychotest-bookings.store'), [
            'mode' => 'industri',
            'company_id' => $company->id,
            'tanggal_dijadwalkan' => '2026-10-12',
            'session_type' => 'online',
            'billing_scheme' => '-',
            'delivery_mode' => 'softcopy',
            'skorer_manual_ids' => [$u['skorerManual']->id],
            'items' => [
                ['service_tier' => 'industri', 'service_package_key' => 'short_staf_kerja_sama', 'quantity' => 2],
            ],
            'candidates' => [
                [
                    'client_form_id' => $queuedNonIndustriForm->id,
                    'candidate_name' => 'Kandidat Kilat',
                    'service_item_index' => 0,
                    'is_kilat' => 1,
                    'assigned_psikolog_id' => $u['counselor1']->id,
                    'assigned_editor_id' => $u['editor']->id,
                ],
                [
                    'candidate_name' => 'Kandidat Reguler',
                    'service_item_index' => 0,
                    'is_kilat' => 0,
                    'assigned_psikolog_id' => $u['counselor2']->id,
                    'assigned_editor_id' => $u['editor']->id,
                ],
            ],
        ])->assertRedirect();

        $mixBooking = Booking::where('company_id', $company->id)->firstOrFail();

        // Double submit client_form_id yang sama harus ditolak validasi
        $this->post(route('psychotest-bookings.store'), [
            'mode' => 'industri',
            'company_id' => $company->id,
            'tanggal_dijadwalkan' => '2026-10-15',
            'session_type' => 'online',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'items' => [
                ['service_tier' => 'industri', 'service_package_key' => 'short_staf_kerja_sama', 'quantity' => 1],
            ],
            'candidates' => [
                ['client_form_id' => $queuedNonIndustriForm->id, 'candidate_name' => 'Duplikat', 'service_item_index' => 0],
            ],
        ])->assertSessionHasErrors('candidates');

        $kilatCand = $mixBooking->candidates()->where('is_kilat', true)->firstOrFail();
        $regCand = $mixBooking->candidates()->where('is_kilat', false)->firstOrFail();

        // Selesaikan kandidat reguler sampai kirim penuh; status booking harus tetap 'baru' karena kandidat KILAT belum dikirim
        $this->post(route('psychotest-bookings.candidate.step', [$mixBooking, $regCand]), ['step' => 'psikotes'])
            ->assertSessionHas('success');
        $mixScorer = $mixBooking->assignees()->where('role_type', 'skorer_manual')->firstOrFail();
        $this->actingAs($u['skorerManual'])
            ->post(route('psychotest-bookings.assignee.toggle', [$mixBooking, $mixScorer]))
            ->assertSessionHas('success');
        $this->actingAs($u['admin']);
        foreach (['draft_hpp', 'editing', 'approval', 'kirim'] as $step) {
            $this->post(route('psychotest-bookings.candidate.step', [$mixBooking, $regCand]), ['step' => $step])
                ->assertSessionHas('success');
        }
        $this->assertEquals('baru', $mixBooking->fresh()->status);

        // Setelah kandidat KILAT dikirim, status batch baru otomatis menjadi 'selesai'
        $this->post(route('psychotest-bookings.candidate.kilat-sent', [$mixBooking, $kilatCand]))
            ->assertSessionHas('success');
        $this->assertEquals('selesai', $mixBooking->fresh()->status);

        // 4. Penambahan skorer batch mereset step_skoring_at jika kandidat belum lanjut downstream, & pelepasan psikolog mengosongkan deadline SLA
        $scoringBooking = Booking::create([
            'client_id' => $existingClient->id,
            'kategori' => 'psikotes',
            'service_tier' => 'industri',
            'tanggal_booking_dibuat' => '2026-10-01',
            'tanggal_dijadwalkan' => '2026-10-14',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'status' => 'baru',
        ]);
        $skorerAssignee = BookingAssignee::create([
            'booking_id' => $scoringBooking->id,
            'role_type' => 'skorer_manual',
            'user_id' => $u['skorerManual']->id,
        ]);
        $scCand = BookingCandidate::create([
            'booking_id' => $scoringBooking->id,
            'candidate_name' => 'Peserta Resync',
            'assigned_psikolog_id' => $u['counselor1']->id,
            'attendance_status' => 'hadir',
            'step_psikotes_at' => now(),
            'psychologist_deadline_date' => '2026-10-15',
        ]);
        $this->actingAs($u['skorerManual'])
            ->post(route('psychotest-bookings.assignee.toggle', [$scoringBooking, $skorerAssignee]))
            ->assertSessionHas('success');
        $this->assertNotNull($scCand->fresh()->step_skoring_at);

        // Admin menambah Skorer Software baru + melepaskan psikolog kandidat -> step_skoring_at & psychologist_deadline_date otomatis null
        $this->actingAs($u['admin'])
            ->put(route('psychotest-bookings.update-meta', $scoringBooking), [
                'section' => 'assignees',
                'skorer_manual_ids' => [$u['skorerManual']->id],
                'skorer_software_ids' => [$u['skorerSoftware']->id],
                'candidate_psikolog' => [$scCand->id => ''],
                'candidate_editor' => [$scCand->id => ''],
            ])->assertSessionHas('success');

        $scCand->refresh();
        $this->assertNull($scCand->step_skoring_at);
        $this->assertNull($scCand->psychologist_deadline_date);

        // Guard hapus Staff aktif pada StaffManagementController::destroy
        $this->delete(route('staff-management.destroy', $u['skorerSoftware']))
            ->assertRedirect(route('staff-management.index'))
            ->assertSessionHas('error');
        $this->assertNotNull(User::find($u['skorerSoftware']->id));

        // Guard hapus Psikolog aktif pada CounselorController::destroy & sinkronisasi profil dua arah
        $activeCounseling = Booking::create([
            'client_id' => $existingClient->id,
            'counselor_id' => $u['counselor1']->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => '2026-10-01',
            'tanggal_dijadwalkan' => now()->subDays(2)->toDateString(),
            'session_start' => '10:00',
            'session_end' => '11:00',
            'price' => 275000,
            'final_price' => 275000,
            'payment_workflow_status' => 'lunas',
            'paid_at' => now()->subDays(3),
            'status' => 'selesai',
        ]);
        // Update sesi konseling yang SUDAH SELESAI tidak boleh menghanguskan pembayaran lunas
        $this->put(route('bookings.update', $activeCounseling), [
            'client_id' => $existingClient->id,
            'kategori' => 'konseling',
            'tanggal_dijadwalkan' => $activeCounseling->tanggal_dijadwalkan->format('Y-m-d'),
            'start_time' => '10:15',
            'end_time' => '11:15',
            'status' => 'selesai',
        ]);
        $this->assertFalse($activeCounseling->fresh()->is_payment_forfeited);

        // Quick Booking Psikotes skema '-' langsung lunas
        $this->post(route('bookings.store'), [
            'client_id' => $existingClient->id,
            'kategori' => 'psikotes',
            'billing_scheme' => '-',
            'delivery_mode' => 'softcopy',
        ])->assertRedirect();
        $quickFreeBooking = Booking::where('client_id', $existingClient->id)->where('billing_scheme', '-')->latest('id')->firstOrFail();
        $this->assertEquals('lunas', $quickFreeBooking->payment_workflow_status);
        $this->assertNotNull($quickFreeBooking->paid_at);

        // Sinkronisasi dua arah profil User Psikolog <-> Counselor & guard hapus Counselor
        $this->actingAs($u['psikologUser1'])
            ->put(route('profile.update'), [
                'name' => 'Psikolog Sasa Synced',
                'email' => 'sasa.synced@ucpsc.test',
                'phone' => '081333444555',
            ])->assertRedirect(route('profile.edit'));
        $this->assertEquals('Psikolog Sasa Synced', $u['counselor1']->fresh()->name);
        $this->assertEquals('081333444555', $u['counselor1']->fresh()->phone);

        // Admin dapat menghapus counselor langsung meskipun memiliki booking aktif (booking tetap utuh dengan counselor_id = null)
        $activeBooking = Booking::create([
            'client_id' => $existingClient->id,
            'counselor_id' => $u['counselor1']->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => '2026-10-01',
            'status' => 'terjadwal_gocal',
        ]);
        $this->actingAs($u['admin'])
            ->delete(route('counselors.destroy', $u['counselor1']))
            ->assertRedirect(route('counselors.index'))
            ->assertSessionHas('success');
        $this->assertNull(Counselor::find($u['counselor1']->id));
        $this->assertNull($activeBooking->fresh()->counselor_id);

        // Sinkron SLA saat Holiday ditambah/dihapus di database
        // $mixBooking tanggal 2026-10-12 (Senin); 5 hari kerja normal = 2026-10-19
        $regCand->refresh();
        $this->assertEquals('2026-10-19', $regCand->client_deadline_date->format('Y-m-d'));

        // Tambah Holiday 2026-10-14 -> client_deadline_date otomatis bergeser menjadi 2026-10-20
        Holiday::create([
            'date' => '2026-10-14',
            'name' => 'Hari Libur Uji SLA',
        ]);
        $this->assertEquals('2026-10-20', $regCand->fresh()->client_deadline_date->format('Y-m-d'));
    }

    public function test_stakeholder_refinements_staff_visibility_kilat_admin_both_delivery_reschedule_overtime_and_company_backfill(): void
    {
        $u = $this->createUsers();
        $this->actingAs($u['admin']);

        // Q3 & Poin B: Staff melihat semua jadwal konseling & psikotes (termasuk yang tidak di-assign kepadanya) + backfill company_name
        $company = Company::create(['name' => 'PT Surat Pengantar Jaya', 'category' => 'kerja_sama', 'pic_name' => 'Ibu Lina']);
        $counselingClient = Client::create(['name' => 'Klien Konseling Global', 'jenis' => 'individu', 'phone' => '081500001111']);
        $counselingOther = Booking::create([
            'client_id' => $counselingClient->id,
            'counselor_id' => $u['counselor2']->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->addDay()->toDateString(),
            'session_start' => '10:00',
            'session_end' => '11:00',
            'status' => 'terjadwal_gocal',
            'payment_workflow_status' => 'menunggu_bayar',
        ]);

        $indClient = Client::create(['name' => 'Peserta Backfill Company', 'jenis' => 'industri', 'phone' => '081500002222']);
        $indForm = ClientForm::create([
            'ticket_number' => 'PSC-IND-261118-SP01',
            'form_type' => 'industri',
            'client_id' => $indClient->id,
            'client_name' => 'Peserta Backfill Company',
            'client_phone' => '081500002222',
            'company_name' => null,
            'booking_status' => 'belum_dibooking',
            'answers' => [],
        ]);

        // Q9: delivery_mode = 'both' + Poin B company_name backfill
        $this->post(route('psychotest-bookings.store'), [
            'mode' => 'industri',
            'company_id' => $company->id,
            'tanggal_dijadwalkan' => '2026-11-20',
            'session_type' => 'tatap_muka',
            'billing_scheme' => 'R',
            'delivery_mode' => 'both',
            'items' => [
                ['service_tier' => 'industri', 'service_package_key' => 'long_staf_kerja_sama', 'quantity' => 1],
            ],
            'candidates' => [
                [
                    'client_form_id' => $indForm->id,
                    'candidate_name' => 'Peserta Backfill Company',
                    'service_item_index' => 0,
                    'is_kilat' => 1,
                    'assigned_psikolog_id' => $u['counselor2']->id,
                ],
            ],
        ])->assertRedirect();

        $this->assertEquals('PT Surat Pengantar Jaya', $indForm->fresh()->company_name);
        $this->assertEquals('PT Surat Pengantar Jaya', $indClient->fresh()->company_name);

        $bothBooking = Booking::where('company_id', $company->id)->firstOrFail();
        $bothCand = $bothBooking->candidates()->firstOrFail();

        // Q3: Staff ($u['tester'] yang tidak di-assign pada booking manapun) melihat semua jadwal & kalender & pengingat H-1
        $this->actingAs($u['tester']);
        $this->get(route('bookings.counseling'))->assertStatus(200)->assertSee('Klien Konseling Global');
        $this->get(route('bookings.psychotest'))->assertStatus(200)->assertSee('Peserta Backfill Company');
        $this->get(route('bookings.index'))->assertStatus(200)->assertSee('Klien Konseling Global');
        $this->get(route('bookings.show', $counselingOther))
            ->assertRedirect(route('bookings.counseling', ['open_detail' => $counselingOther->id]));
        $this->getJson(route('bookings.detail-json', $counselingOther))
            ->assertStatus(200)
            ->assertJsonPath('permissions.can_update', false)
            ->assertJsonPath('permissions.can_view_billing', false);
        $this->get(route('psychotest-bookings.show', $bothBooking))->assertStatus(200)->assertDontSee('Tandai Kilat Terkirim');
        $this->get(route('calendar.index'))->assertStatus(200)->assertSee('Klien Konseling Global')->assertSee('PT Surat Pengantar Jaya');
        $this->get(route('dashboard'))->assertStatus(200)->assertSee('Klien Konseling Global')->assertDontSee('Tandai Kilat Terkirim');

        // Psikolog 1 tetap terblokir pada jadwal Psikolog 2
        $this->actingAs($u['psikologUser1']);
        $this->get(route('bookings.show', $counselingOther))->assertStatus(403);
        $this->getJson(route('bookings.detail-json', $counselingOther))->assertStatus(403);

        // Q5: Non-Admin ditolak menandai KILAT terkirim & Softcopy terkirim
        $this->actingAs($u['tester'])
            ->post(route('psychotest-bookings.candidate.kilat-sent', [$bothBooking, $bothCand]))
            ->assertStatus(403);
        $this->actingAs($u['psikologUser2'])
            ->post(route('psychotest-bookings.candidate.kilat-sent', [$bothBooking, $bothCand]))
            ->assertStatus(403);
        $this->actingAs($u['tester'])
            ->post(route('psychotest-bookings.candidate.softcopy-sent', [$bothBooking, $bothCand]))
            ->assertStatus(403);
        $this->assertNull($bothCand->fresh()->kilat_sent_at);

        // Q1 & Q9: Order 'both' -> Softcopy & Cetak ditolak sebelum Approval; setelah Approval centang Softcopy (batch tetap 'baru'), lalu Cetak, lalu Kirim Batch 1 Resi
        $this->actingAs($u['admin']);
        foreach (['psikotes', 'skoring', 'draft_hpp', 'editing'] as $step) {
            $this->post(route('psychotest-bookings.candidate.step', [$bothBooking, $bothCand]), ['step' => $step])
                ->assertSessionHas('success');
        }
        $this->post(route('psychotest-bookings.candidate.softcopy-sent', [$bothBooking, $bothCand]))
            ->assertSessionHas('error');
        $this->post(route('psychotest-bookings.candidate.step', [$bothBooking, $bothCand]), ['step' => 'cetak'])
            ->assertSessionHas('error');
        $this->post(route('psychotest-bookings.candidate.step', [$bothBooking, $bothCand]), ['step' => 'approval'])
            ->assertSessionHas('success');
        $this->post(route('psychotest-bookings.candidate.softcopy-sent', [$bothBooking, $bothCand]))
            ->assertSessionHas('success');
        $bothCand->refresh();
        $this->assertNotNull($bothCand->softcopy_sent_at);
        $this->assertNull($bothCand->step_kirim_at);
        $this->assertEquals('baru', $bothBooking->fresh()->status);

        $this->post(route('psychotest-bookings.candidate.step', [$bothBooking, $bothCand]), ['step' => 'cetak'])
            ->assertSessionHas('success');

        // Q6: Kirim Batch + 1 Resi sekaligus untuk seluruh kandidat siap kirim
        $this->post(route('psychotest-bookings.deliver-batch', $bothBooking), [
            'resi_date' => '2026-11-23',
            'resi_number' => 'INV-RESI-001',
        ])->assertSessionHas('success');
        $bothCand->refresh();
        $this->assertNotNull($bothCand->step_kirim_at);
        $this->assertEquals('2026-11-23', $bothCand->resi_date->format('Y-m-d'));
        $this->assertEquals('INV-RESI-001', $bothCand->resi_number);
        $this->assertEquals('selesai', $bothBooking->fresh()->status);

        // Q2, Q4, Q5, Q8: Multi-KILAT di 1 psikolog, peserta absen mengurangi harga, konseling HCM (I) masuk Rekap Bulanan & Export .xlsx valid
        $multiKilatResp = $this->post(route('psychotest-bookings.store'), [
            'mode' => 'industri',
            'company_id' => $company->id,
            'tanggal_dijadwalkan' => '2026-11-25',
            'session_type' => 'online',
            'billing_scheme' => 'R',
            'delivery_mode' => 'softcopy',
            'items' => [
                ['service_tier' => 'industri', 'service_package_key' => 'long_staf_kerja_sama', 'quantity' => 2],
            ],
            'candidates' => [
                ['candidate_name' => 'Kilat Multi 1', 'target_position' => 'QC Staff / Production Staff', 'service_item_index' => 0, 'is_kilat' => 1, 'assigned_psikolog_id' => $u['counselor1']->id],
                ['candidate_name' => 'Kilat Multi 2', 'target_position' => 'Admin Staff', 'service_item_index' => 0, 'is_kilat' => 1, 'assigned_psikolog_id' => $u['counselor1']->id],
            ],
        ]);
        $multiKilatResp->assertRedirect();
        $multiKilatBooking = Booking::whereDate('tanggal_dijadwalkan', '2026-11-25')->firstOrFail();
        $this->assertEquals(1200000.0, (float) $multiKilatBooking->price);

        $mkCand2 = $multiKilatBooking->candidates()->where('candidate_name', 'Kilat Multi 2')->firstOrFail();
        $this->post(route('psychotest-bookings.candidate.attendance', [$multiKilatBooking, $mkCand2]), [
            'attendance_status' => 'absen',
        ])->assertSessionHas('success');
        $this->assertEquals(600000.0, (float) $multiKilatBooking->fresh()->price);

        $hcmClient = Client::create(['name' => 'Karyawan UC HCM', 'jenis' => 'individu', 'phone' => '081500009999']);
        $hcmCounseling = Booking::create([
            'client_id' => $hcmClient->id,
            'counselor_id' => $u['counselor1']->id,
            'kategori' => 'konseling',
            'service_package_name' => 'Konseling Pro - Offline - WNI - Kerja Sama',
            'price' => 450000,
            'billing_scheme' => 'I',
            'tanggal_booking_dibuat' => '2026-11-18',
            'tanggal_dijadwalkan' => '2026-11-26',
            'status' => 'terjadwal_gocal',
            'payment_workflow_status' => 'draft_ke_finance',
        ]);

        // Konseling berkode I & rincian nama per-kandidat perusahaan tampil di Rekap Bulanan & Export Excel (.xlsx) valid
        $this->get(route('psychotest-bookings.monthly-recap', ['month' => '2026-11']))
            ->assertStatus(200)
            ->assertSee('Karyawan UC HCM')
            ->assertSee('PT Surat Pengantar Jaya')
            ->assertSee('Kilat Multi 1')
            ->assertSee('Kilat Multi 2');

        $xlsxResp = $this->get(route('psychotest-bookings.monthly-recap.export', ['month' => '2026-11']));
        $xlsxResp->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $xlsxResp->headers->get('Content-Type'));
        $xlsxBinary = (string) $xlsxResp->getContent();
        $this->assertStringStartsWith('PK', $xlsxBinary);

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'test_ucpsc_xlsx_');
        file_put_contents($tmpXlsx, $xlsxBinary);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpXlsx) === true);
        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpXlsx);

        $this->assertStringContainsString('Kilat Multi 1', $sheetXml);
        $this->assertStringContainsString('Kilat Multi 2', $sheetXml);
        $this->assertStringContainsString('Karyawan UC HCM', $sheetXml);

        // Q11: Reschedule < 24 jam oleh pihak Psikolog tidak menghanguskan pembayaran
        $psychReschedBooking = Booking::create([
            'client_id' => $counselingClient->id,
            'counselor_id' => $u['counselor1']->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => now()->subDays(2)->toDateString(),
            'tanggal_dijadwalkan' => now()->addHours(4)->toDateString(),
            'session_start' => now()->addHours(4)->format('H:i'),
            'session_end' => now()->addHours(5)->format('H:i'),
            'price' => 450000,
            'final_price' => 450000,
            'payment_workflow_status' => 'lunas',
            'va_number' => '9880055555',
            'paid_at' => now()->subDay(),
            'status' => 'terjadwal_gocal',
        ]);

        $this->put(route('bookings.update', $psychReschedBooking), [
            'client_id' => $counselingClient->id,
            'kategori' => 'konseling',
            'tanggal_dijadwalkan' => now()->addDays(4)->toDateString(),
            'start_time' => '15:00',
            'end_time' => '16:00',
            'rescheduled_by' => 'psychologist',
            'status' => 'terjadwal_gocal',
        ])->assertRedirect();

        $psychReschedBooking->refresh();
        $this->assertFalse($psychReschedBooking->is_payment_forfeited);
        $this->assertEquals('lunas', $psychReschedBooking->payment_workflow_status);
        $this->assertNotNull($psychReschedBooking->paid_at);
        $this->assertEquals('psychologist', $psychReschedBooking->rescheduled_by);

        // Q12: Overtime kelipatan Opsi A (09:00-11:30 = 150 mnt => 2x tarif overtime)
        $this->assertEquals(0, Booking::calculateOvertimeUnits(90, 60));
        $this->assertEquals(1, Booking::calculateOvertimeUnits(91, 60));
        $this->assertEquals(1, Booking::calculateOvertimeUnits(120, 60));
        $this->assertEquals(2, Booking::calculateOvertimeUnits(121, 60));
        $this->assertEquals(2, Booking::calculateOvertimeUnits(150, 60));
        $this->assertEquals(2, Booking::calculateOvertimeUnits(180, 60));
        $this->assertEquals(3, Booking::calculateOvertimeUnits(181, 60));

        $otBooking = Booking::create([
            'client_id' => $counselingClient->id,
            'counselor_id' => $u['counselor1']->id,
            'kategori' => 'konseling',
            'service_package_name' => 'Konseling Pro - Offline - WNI - Umum',
            'price' => 525000,
            'overtime_price' => 525000,
            'tanggal_booking_dibuat' => '2026-11-18',
            'tanggal_dijadwalkan' => '2026-11-20',
            'status' => 'terjadwal_gocal',
        ]);

        $this->post(route('bookings.realisasi', $otBooking), [
            'session_start' => '09:00',
            'session_end' => '11:30',
            'session_duration_standard' => 60,
        ])->assertRedirect();

        $otBooking->refresh();
        $this->assertTrue($otBooking->is_overtime);
        $this->assertEquals(150, $otBooking->actual_duration_minutes);
        $this->assertEquals(90, $otBooking->overtime_minutes);
        $this->assertEquals(2, $otBooking->overtime_units);
        $this->assertEquals(1050000.0, $otBooking->overtime_total_amount);
    }

    public function test_public_forms_require_email_block_honeypot_enforce_rate_limit_and_prevent_ticket_leak(): void
    {
        $publicGetRoutes = [
            'public.client-form.anak',
            'public.client-form.dewasa',
            'public.client-form.pra-nikah',
            'public.client-form.pernikahan',
            'public.client-form.biography-en',
            'public.client-form.non-industri',
            'public.client-form.industri',
        ];

        foreach ($publicGetRoutes as $routeName) {
            $resp = $this->get(route($routeName));
            $resp->assertStatus(200)
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertSee('name="email"', false)
                ->assertSee('name="website_url"', false);
        }

        // 1. Seluruh 7 endpoint POST wajib email valid (gunakan IP berbeda agar tidak menyentuh rate limit di bagian ini)
        $postRoutes = [
            'public.client-form.anak.store',
            'public.client-form.dewasa.store',
            'public.client-form.pra-nikah.store',
            'public.client-form.pernikahan.store',
            'public.client-form.biography-en.store',
            'public.client-form.non-industri.store',
            'public.client-form.industri.store',
        ];

        foreach ($postRoutes as $idx => $storeRoute) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.' . ($idx + 1)])
                ->post(route($storeRoute), [
                    'consent_agree' => 'Setuju',
                    'email' => 'bukan-format-email',
                ])
                ->assertSessionHasErrors('email');
        }

        // 2. Honeypot terisi => langsung ditolak 422 tanpa menyimpan data
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->post(route('public.client-form.anak.store'), [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Bot Spam',
                'email' => 'bot@spam.test',
                'website_url' => 'https://spam.example.com',
            ])
            ->assertStatus(422);
        $this->assertEquals(0, ClientForm::count());

        // 3. Submit formulir Anak dengan email valid menyimpan email ternormalisasi ke Client & ClientForm.answers
        $anakResp = $this->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])
            ->post(route('public.client-form.anak.store'), [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Raka Pratama',
                'jenis_kelamin' => 'Laki-Laki',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '2016-05-12',
                'urutan_kelahiran' => '1 dari 2',
                'alamat' => 'Jl. CitraLand Utara 12',
                'phone' => '081277778888',
                'email' => '  Ortu.Raka@Example.COM ',
                'agama' => 'Islam',
                'suku_bangsa' => 'Jawa',
                'pendidikan_terakhir' => 'SD Kelas 4',
                'status_pernikahan_ortu' => 'Menikah',
                'alasan_konseling' => 'Fokus belajar',
                'kondisi_anak_saat_ini' => 'Aktif',
                'hal_ingin_ditingkatkan' => 'Konsentrasi',
                'karakter_anak' => 'Ceria',
                'relasi_ayah' => 'Dekat',
                'relasi_ibu' => 'Dekat',
                'nama_ayah' => 'Budi Pratama',
                'jenis_kelamin_ayah' => 'Laki-Laki',
                'usia_ayah' => '40',
                'pendidikan_ayah' => 'S1',
                'pekerjaan_ayah' => 'Wiraswasta',
                'agama_ayah' => 'Islam',
                'urutan_kelahiran_ayah' => '1 dari 2',
                'alamat_ayah' => 'Jl. CitraLand Utara 12',
                'phone_ayah' => '081277778801',
                'pernikahan_ayah_ke' => '1',
                'jumlah_anak_ayah' => '2',
                'status_nikah_ayah' => 'Menikah',
                'nama_ibu' => 'Siti Pratama',
                'jenis_kelamin_ibu' => 'Perempuan',
                'usia_ibu' => '38',
                'pendidikan_ibu' => 'S1',
                'pekerjaan_ibu' => 'Ibu Rumah Tangga',
                'agama_ibu' => 'Islam',
                'urutan_kelahiran_ibu' => '2 dari 3',
                'alamat_ibu' => 'Jl. CitraLand Utara 12',
                'phone_ibu' => '081277778802',
                'pernikahan_ibu_ke' => '1',
                'jumlah_anak_ibu' => '2',
                'status_nikah_ibu' => 'Menikah',
                'pernah_konseling' => 'Tidak',
                'kontak_darurat' => 'Budi 081277778801',
                'sumber_info' => 'Instagram',
                'preferensi_konseling' => 'Offline di UCPSC',
            ]);
        $anakResp->assertRedirect();

        $anakForm = ClientForm::where('form_type', 'anak')->firstOrFail();
        $this->assertEquals('ortu.raka@example.com', $anakForm->client->email);
        $this->assertArrayNotHasKey('website_url', $anakForm->answers);

        // 4. Proteksi /daftar/sukses: tidak membocorkan data pendaftar terakhir, 404 untuk tiket palsu,
        //    serta halaman sukses tetap bertahan saat refresh / reopen (termasuk jika file session tertimpa polling paralel)
        //    hingga klik Isi Baru (?baru=1) atau Tutup
        $anakResp->assertCookie('ucpsc_completed_forms');
        $completedCookieVal = json_encode(['anak' => $anakForm->ticket_number]);

        $this->get(route('public.client-form.success', ['ticket' => $anakForm->ticket_number]))
            ->assertStatus(200)
            ->assertSee('Raka Pratama')
            ->assertSee($anakForm->ticket_number)
            ->assertDontSee('Langkah Selanjutnya')
            ->assertDontSee('Admin UC PSC akan menghubungi');

        // Simulasi file session tertimpa request paralel (session kosong, cookie HttpOnly terenkripsi tetap ada):
        // Refresh nota sukses & buka ulang URL form harus tetap mempertahankan nota sukses!
        $this->flushSession();
        $this->withCookie('ucpsc_completed_forms', $completedCookieVal)
            ->get(route('public.client-form.success', ['ticket' => $anakForm->ticket_number]))
            ->assertStatus(200)
            ->assertSee('Raka Pratama')
            ->assertSee($anakForm->ticket_number);

        // Reopen / back ke halaman form Anak masih diarahkan kembali ke halaman sukses
        $this->get(route('public.client-form.anak'))
            ->assertStatus(302)
            ->assertRedirect(route('public.client-form.success', ['ticket' => $anakForm->ticket_number]));

        // Klik "Ya, Isi Baru" (?baru=1) melepas kunci sesi & meng-expire cookie lalu membuka form kosong
        $this->get(route('public.client-form.anak', ['baru' => 1]))
            ->assertStatus(200)
            ->assertCookieExpired('ucpsc_completed_forms')
            ->assertSee('name="email"', false);

        // Pengunjung lain tanpa sesi & tanpa cookie tidak boleh melihat tiket visitor sebelumnya
        $this->flushSession();
        $this->defaultCookies = [];
        $this->get(route('public.client-form.success', ['ticket' => $anakForm->ticket_number]))
            ->assertStatus(302)
            ->assertRedirect(route('public.client-form.anak'));

        // Set ulang sesi selesai, lalu klik "Tutup" (POST clear-completed) melepas kunci sesi
        // Setelah ditutup, membuka kembali URL tiket lama otomatis dialihkan ke formulir kosong baru (tidak bocor data visitor)
        $this->withSession(['public_form_completed' => ['anak' => ['ticket' => $anakForm->ticket_number, 'expires_at' => now()->addMinutes(60)->timestamp]]])
            ->postJson(route('public.client-form.clear-completed'), ['form_type' => 'anak'])
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->get(route('public.client-form.success', ['ticket' => $anakForm->ticket_number]))
            ->assertStatus(302)
            ->assertRedirect(route('public.client-form.anak'));
        $this->get(route('public.client-form.anak'))->assertStatus(200);

        // Kedaluwarsa otomatis 60 menit: nota aktif sebelum 60 menit, lalu otomatis hangus & kembali ke form kosong setelah lewat 60 menit
        $expiredAt = now()->subMinute()->timestamp;
        $this->withSession(['public_form_completed' => ['anak' => ['ticket' => $anakForm->ticket_number, 'expires_at' => $expiredAt]]])
            ->get(route('public.client-form.success', ['ticket' => $anakForm->ticket_number]))
            ->assertStatus(302)
            ->assertRedirect(route('public.client-form.anak'));
        $this->withSession(['public_form_completed' => ['anak' => ['ticket' => $anakForm->ticket_number, 'expires_at' => $expiredAt]]])
            ->get(route('public.client-form.anak'))
            ->assertStatus(200)
            ->assertCookieExpired('ucpsc_completed_forms');

        // 4b. Auto-refresh polling hanya dirender di Dashboard & Daftar Klien index (bukan sub-halaman klien atau layanan)
        //     dan memakai relative URL + baseline signature SSR agar lintas IP/port (misal 192.168.0.100:8000) tidak kena CORS/race condition
        $u = $this->createUsers();
        $this->actingAs($u['admin']);
        $sigBefore = $this->getJson(route('client-forms.latest-signature'))
            ->assertStatus(200)
            ->assertJson(['latest_id' => $anakForm->id])
            ->assertJsonStructure(['latest_id', 'total_forms', 'latest_client_id', 'signature'])
            ->json('signature');
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee("'\\/api\\/latest-form-signature'", false)
            ->assertSee($sigBefore, false);
        $this->get(route('clients.index'))
            ->assertStatus(200)
            ->assertSee("'\\/api\\/latest-form-signature'", false)
            ->assertSee($sigBefore, false);
        $this->get(route('clients.show', $anakForm->client_id))
            ->assertStatus(200)
            ->assertDontSee('latest-form-signature', false);
        $this->get(route('bookings.counseling'))
            ->assertStatus(200)
            ->assertDontSee('latest-form-signature', false);
        auth()->logout();

        $this->get(route('public.client-form.success'))
            ->assertStatus(200)
            ->assertDontSee('Raka Pratama')
            ->assertSee('PSC-ANK-260926-DEMO');

        $this->get(route('public.client-form.success', ['ticket' => 'PSC-FAKE-999999-XXXX']))
            ->assertStatus(404);

        // 5. Rate limiter: permintaan ke-11 dalam 1 menit dari IP sama diblokir dengan 429
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.9.9'])
                ->post(route('public.client-form.dewasa.store'), ['consent_agree' => 'Setuju'])
                ->assertStatus(302);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.9.9'])
            ->post(route('public.client-form.dewasa.store'), ['consent_agree' => 'Setuju'])
            ->assertStatus(429);
    }

    public function test_domain_boundary_separation_and_login_brute_force_protection(): void
    {
        $u = $this->createUsers();

        // 1. Uji isolasi subdomain APP_DOMAIN vs FORM_DOMAIN
        config([
            'app.domain' => 'admin.ucpsc.test',
            'app.form_domain' => 'form.ucpsc.test',
        ]);

        // Pada FORM_DOMAIN: formulir publik dapat diakses (200), seluruh rute operasional mengembalikan 404
        $this->get('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa')->assertStatus(200);
        $this->get('http://form.ucpsc.test/')->assertStatus(404);
        $this->get('http://form.ucpsc.test/login')->assertStatus(404);
        $this->get('http://form.ucpsc.test/dashboard')->assertStatus(404);

        // Pada APP_DOMAIN: login dapat diakses (200), GET formulir publik diarahkan ke FORM_DOMAIN, POST ditolak 404
        $this->get('http://admin.ucpsc.test/login')->assertStatus(200);
        $this->get('http://admin.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa')
            ->assertStatus(302)
            ->assertRedirect('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa');
        $this->post('http://admin.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa', ['consent_agree' => 'Setuju'])
            ->assertStatus(404);

        // Halaman Formulir Klien pada APP_DOMAIN menghasilkan tautan salin pada FORM_DOMAIN
        $this->actingAs($u['admin'])
            ->get('http://admin.ucpsc.test/formulir-klien')
            ->assertStatus(200)
            ->assertSee('form.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa');

        // 1b. Uji isolasi berbasis port untuk testing lokal lintas perangkat (port 8000 vs 8001 pada IP yang sama)
        auth()->logout();
        config([
            'app.domain' => '192.168.0.100:8000,localhost:8000',
            'app.form_domain' => '192.168.0.100:8001,localhost:8001',
        ]);

        $this->get('http://192.168.0.100:8000/login')->assertStatus(200);
        $this->get('http://192.168.0.100:8001/formulir-riwayat-hidup-konseling-dewasa')->assertStatus(200);
        $this->get('http://192.168.0.100:8001/login')->assertStatus(404);
        $this->get('http://192.168.0.100:8001/dashboard')->assertStatus(404);
        $this->get('http://192.168.0.100:8000/formulir-riwayat-hidup-konseling-dewasa')
            ->assertStatus(302)
            ->assertRedirect('http://192.168.0.100:8001/formulir-riwayat-hidup-konseling-dewasa');

        // 2. Uji proteksi login anti brute-force (maks 5 kali gagal per email+IP => percobaan ke-6 ditolak 429)
        auth()->logout();
        config(['app.domain' => null, 'app.form_domain' => null]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.8.8'])
                ->postJson('/login', [
                    'email' => $u['admin']->email,
                    'password' => 'salah-password-' . $attempt,
                ])
                ->assertStatus(422);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.8.8'])
            ->postJson('/login', [
                'email' => $u['admin']->email,
                'password' => 'salah-password-6',
            ])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan login gagal');

        // Login berhasil dari IP lain tetap diizinkan
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.8.9'])
            ->postJson('/login', [
                'email' => $u['admin']->email,
                'password' => 'password',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_all_seven_public_forms_have_standardized_dropdowns_and_split_dob(): void
    {
        // 1. Verifikasi seluruh 7 halaman publik merender <select> konsisten, checkbox sumber_info, & tipe input 1-to-1 GForm
        $idForms = [
            route('public.client-form.dewasa') => ['jenis_kelamin', 'agama', 'pendidikan_terakhir'],
            route('public.client-form.anak') => ['jenis_kelamin', 'agama', 'pendidikan_terakhir', 'status_pernikahan_ortu', 'jenis_kelamin_ayah', 'pendidikan_ayah', 'agama_ayah', 'status_nikah_ayah', 'jenis_kelamin_ibu', 'pendidikan_ibu', 'agama_ibu', 'status_nikah_ibu'],
            route('public.client-form.pra-nikah') => ['jenis_kelamin', 'agama', 'pendidikan_terakhir', 'jenis_kelamin_pasangan', 'agama_pasangan', 'pendidikan_terakhir_pasangan'],
            route('public.client-form.pernikahan') => ['jenis_kelamin', 'agama', 'pendidikan_terakhir', 'jenis_kelamin_pasangan', 'agama_pasangan', 'pendidikan_terakhir_pasangan'],
            route('public.client-form.non-industri') => ['jenis_kelamin', 'agama', 'pendidikan_terakhir', 'ayah_pendidikan', 'ibu_pendidikan'],
            route('public.client-form.industri') => ['jenis_kelamin', 'agama', 'status_perkawinan', 'pendidikan_terakhir', 'ayah_pendidikan', 'ibu_pendidikan', 'pasangan_pendidikan', 'saudara_1_pendidikan', 'anak_1_pendidikan'],
        ];

        foreach ($idForms as $url => $selectFields) {
            $resp = $this->get($url)->assertStatus(200);
            foreach ($selectFields as $field) {
                $resp->assertSee('<select name="' . $field . '"', false);
            }
        }

        // Keempat formulir konseling memakai checkbox sumber_info[] + "Yang lain:" dan 7 poin Informed Consent
        foreach ([
            route('public.client-form.dewasa'),
            route('public.client-form.anak'),
            route('public.client-form.pra-nikah'),
            route('public.client-form.pernikahan'),
        ] as $counselingUrl) {
            $this->get($counselingUrl)
                ->assertStatus(200)
                ->assertSee('type="checkbox"', false)
                ->assertSee('name="sumber_info[]"', false)
                ->assertSee('name="sumber_info_lainnya"', false)
                ->assertSee('Referensi dari Kerabat')
                ->assertSee('Media Sosial')
                ->assertSee('Website')
                ->assertSee('Yang lain:')
                ->assertSee('1. Tujuan Konseling')
                ->assertSee('7. Hubungan Profesional')
                ->assertDontSee('Website UC PSC / Universitas Ciputra')
                ->assertDontSee('resetDraft()');
        }

        // Biography EN: 1-to-1 GForm (9 pages, dropdown standar, TTL terpisah, Honesty Statement, 15 Other Info Qs)
        $bioResp = $this->get(route('public.client-form.biography-en'))->assertStatus(200);
        foreach (['gender', 'religion', 'last_education', 'father_education', 'mother_education', 'sibling_1_education'] as $field) {
            $bioResp->assertSee('<select name="' . $field . '"', false);
        }
        $bioResp->assertSee('name="birth_place"', false)
            ->assertSee('type="date" name="birth_date"', false)
            ->assertSee('name="city_of_origin"', false)
            ->assertSee('name="failed_grade_reason"', false)
            ->assertSee('name="self_description_essay"', false)
            ->assertSee('Associate Degree / Diploma')
            ->assertSee("Bachelor&#039;s Degree", false)
            ->assertSee("Master&#039;s Degree", false)
            ->assertSee('Doctorate / PhD')
            ->assertDontSee('(D3/D4)')
            ->assertDontSee('(S1)')
            ->assertDontSee('(S2)')
            ->assertDontSee('(S3)')
            ->assertSee('Biography Form')
            ->assertDontSee('resetDraft()');

        // Industri: 1-to-1 GForm (Kuisioner Singkat di Halaman 3, opsi Pendidikan SMA-S3)
        $this->get(route('public.client-form.industri'))
            ->assertStatus(200)
            ->assertSee('Kuisioner Singkat')
            ->assertDontSee('Kuesioner Stres')
            ->assertDontSee('Belum / Tidak Sekolah')
            ->assertDontSee('resetDraft()');

        // Non-Industri: 1-to-1 GForm (8 pages, TTL terpisah, Sekolah 1-5, Kursus 1-3, Org 1-3, 24 Deskripsi Diri Qs)
        $this->get(route('public.client-form.non-industri'))
            ->assertStatus(200)
            ->assertSee('name="tempat_lahir"', false)
            ->assertSee('type="date" name="tanggal_lahir"', false)
            ->assertSee('name="tidak_naik_kelas_alasan"', false)
            ->assertSee('name="mapel_nilai_tertinggi"', false)
            ->assertSee('name="deskripsi_diri_bebas"', false)
            ->assertDontSee('resetDraft()');

        // Pra-Nikah: typo deskripsi Kontak Darurat diperbaiki ke "Tuliskan pula relasinya dengan Anda"
        $this->get(route('public.client-form.pra-nikah'))
            ->assertStatus(200)
            ->assertSee('Tuliskan pula relasinya dengan Anda')
            ->assertDontSee('relasinya dengan Anak Anda');

        // Pernikahan: 1-to-1 GForm termasuk Data Anak 1-3 (opsional) & label Kemungkinan Perbaikan Pernikahan
        $this->get(route('public.client-form.pernikahan'))
            ->assertStatus(200)
            ->assertSee('Kemungkinan Perbaikan Pernikahan')
            ->assertSee('name="anak_1_jenis_kelamin"', false)
            ->assertSee('name="anak_3_pendidikan"', false)
            ->assertDontSee('resetDraft()');

        // Anak: telepon memakai type="tel", ketat 1-to-1 GForm (hanya Menikah/Bercerai, tanpa Pasangan Meninggal & keterangan_orang_tua)
        $this->get(route('public.client-form.anak'))
            ->assertStatus(200)
            ->assertSee('type="tel" name="phone"', false)
            ->assertSee('type="tel" name="phone_ayah"', false)
            ->assertSee('type="tel" name="phone_ibu"', false)
            ->assertSee('Menikah')
            ->assertSee('Bercerai')
            ->assertDontSee('Pasangan Meninggal')
            ->assertDontSee('keterangan_orang_tua');

        // 2. Submit Biography EN dengan birth_place + birth_date terpisah & info_source dropdown
        $this->post(route('public.client-form.biography-en.store'), [
            'consent_agree' => 'Agree',
            'full_name' => 'Alex Morgan Standardized',
            'gender' => 'Male',
            'birth_place' => 'Surabaya',
            'birth_date' => '2001-05-14',
            'birth_order' => '1st of 2',
            'current_address' => 'CitraLand Surabaya',
            'phone' => '081299990011',
            'email' => 'alex.std@example.com',
            'religion' => 'Christian',
            'ethnicity' => 'Indonesian',
            'last_education' => "Bachelor's Degree",
            'school_history' => 'UC Surabaya',
            'strengths_weaknesses' => 'Organized / Perfectionist',
            'dream_job' => 'Product Manager',
            'emergency_contact' => 'Jane Morgan - 081299990012',
            'info_source' => 'Instagram / Social Media',
            'preferred_counseling' => 'Online via Zoom',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $bioForm = ClientForm::where('form_type', 'biography_en')->latest('id')->firstOrFail();
        $this->assertEquals('Surabaya', $bioForm->client->birth_place);
        $this->assertEquals('2001-05-14', $bioForm->client->dob?->toDateString());
        $this->assertEquals('Surabaya, 2001-05-14', $bioForm->answers['birth_place_date'] ?? null);
        $this->assertEquals('Instagram / Social Media', $bioForm->answers['info_source'] ?? null);
        $this->assertNull($bioForm->client->occupation);
        $this->assertTrue($bioForm->client->isBiographyClient());
        $this->assertEquals('Male', $bioForm->client->gender_label);
        $this->assertEquals("Bachelor's Degree", $bioForm->client->education_label);
        $this->assertEquals('Protestant Christian', $bioForm->client->religion_label);

        $u = $this->createUsers();
        $this->actingAs($u['admin']);
        $bioProfileHtml = $this->get(route('clients.show', $bioForm->client_id))
            ->assertStatus(200)
            ->assertSee('Male')
            ->assertSee('Protestant Christian')
            ->assertSee("Bachelor&#039;s Degree", false)
            ->assertDontSee('General Client')
            ->getContent();
        $editStart = strpos($bioProfileHtml, 'id="client-edit-biodata-form"');
        $this->assertNotFalse($editStart);
        $editEnd = strpos($bioProfileHtml, '</form>', $editStart);
        $editFormSnippet = substr($bioProfileHtml, $editStart, $editEnd - $editStart);
        $this->assertStringContainsString("Bachelor&#039;s Degree", $editFormSnippet);
        $this->assertStringNotContainsString('Sarjana (S1)', $editFormSnippet);
        $this->put(route('clients.update', $bioForm->client_id), [
            'name' => 'Alex Morgan Standardized',
            'phone' => '081299990011',
            'email' => 'alex.std@example.com',
            'gender' => 'l',
            'birth_place' => 'Surabaya',
            'dob' => '2001-05-14',
            'religion' => 'Catholic',
            'education' => "Master's Degree",
            'address' => 'CitraLand Surabaya',
        ])->assertRedirect();
        $bioForm->refresh();
        $this->assertEquals('Catholic', $bioForm->answers['religion'] ?? null);
        $this->assertEquals("Master's Degree", $bioForm->answers['last_education'] ?? null);
        $this->assertEquals('Surabaya, 14 May 2001', $bioForm->answers['birth_place_date'] ?? null);
        auth()->logout();

        // 3. Submit Non-Industri dengan tempat_lahir + tanggal_lahir terpisah
        $this->post(route('public.client-form.non-industri.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Siti Non Industri',
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '2004-08-21',
            'urutan_kelahiran' => 'Anak ke-2 dari 2',
            'alamat_sekarang' => 'Jl. Raya Darmo',
            'asal_kota' => 'Malang',
            'phone' => '081299990022',
            'email' => 'siti.ni@example.com',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'SMA',
            'riwayat_pendidikan_formal' => 'SMA Negeri 1 Malang',
            'kelebihan_diri' => 'Tekun',
            'kekurangan_diri' => 'Pemalu',
            'cita_cita' => 'Psikolog',
            'tujuan_asesmen' => 'Penjurusan kuliah',
            'kontak_darurat' => 'Budi - Ayah - 081299990023',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $niForm = ClientForm::where('form_type', 'non_industri')->latest('id')->firstOrFail();
        $this->assertEquals('Malang', $niForm->client->birth_place);
        $this->assertEquals('2004-08-21', $niForm->client->dob?->toDateString());
        $this->assertEquals('Malang, 2004-08-21', $niForm->answers['tempat_tanggal_lahir'] ?? null);

        // 4. Submit Anak ketat 1-to-1 GForm (status_pernikahan_ortu = Bercerai, seluruh 24 field Ayah/Ibu lengkap, sumber_info checkbox + Yang lain)
        $this->post(route('public.client-form.anak.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Dina Anak Uji',
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '2016-03-10',
            'agama' => 'Katolik',
            'suku_bangsa' => 'Jawa',
            'urutan_kelahiran' => '1 dari 1',
            'pendidikan_terakhir' => 'SD',
            'alamat' => 'Jl. Raya UC',
            'phone' => '081299990033',
            'email' => 'ibu.dina@example.com',
            'status_pernikahan_ortu' => 'Bercerai',
            'alasan_konseling' => 'Adaptasi sekolah',
            'kondisi_anak_saat_ini' => 'Cukup aktif namun mudah cemas',
            'hal_ingin_ditingkatkan' => 'Kepercayaan diri',
            'karakter_anak' => 'Kreatif dan peka',
            'relasi_ayah' => 'Cukup dekat',
            'relasi_ibu' => 'Sangat dekat',
            'nama_ayah' => 'Anton',
            'jenis_kelamin_ayah' => 'Laki-Laki',
            'usia_ayah' => '42',
            'pendidikan_ayah' => 'S1',
            'pekerjaan_ayah' => 'Swasta',
            'agama_ayah' => 'Katolik',
            'urutan_kelahiran_ayah' => '1 dari 2',
            'alamat_ayah' => 'Jl. Raya UC',
            'phone_ayah' => '081299990034',
            'pernikahan_ayah_ke' => '1',
            'jumlah_anak_ayah' => '1',
            'status_nikah_ayah' => 'Bercerai',
            'nama_ibu' => 'Maria',
            'jenis_kelamin_ibu' => 'Perempuan',
            'usia_ibu' => '40',
            'pendidikan_ibu' => 'S1',
            'pekerjaan_ibu' => 'Karyawan',
            'agama_ibu' => 'Katolik',
            'urutan_kelahiran_ibu' => '2 dari 2',
            'alamat_ibu' => 'Jl. Raya UC',
            'phone_ibu' => '081299990035',
            'pernikahan_ibu_ke' => '1',
            'jumlah_anak_ibu' => '1',
            'status_nikah_ibu' => 'Bercerai',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => 'Maria - Ibu - 081299990035',
            'sumber_info' => ['Media Sosial', 'Yang lain'],
            'sumber_info_lainnya' => 'Rekomendasi Guru',
            'preferensi_konseling' => 'Offline di UCPSC',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $anakStdForm = ClientForm::where('form_type', 'anak')->latest('id')->firstOrFail();
        $this->assertEquals('Bercerai', $anakStdForm->answers['status_pernikahan_ortu'] ?? null);
        $this->assertEquals('Media Sosial, Yang lain: Rekomendasi Guru', $anakStdForm->answers['sumber_info'] ?? null);

        // 5. Validasi ketat 1-to-1 GForm Anak: "Pasangan Meninggal" dan data Ayah/Ibu tidak lengkap ditolak
        $this->post(route('public.client-form.anak.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Bima Anak Ditolak',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '2017-07-07',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'urutan_kelahiran' => '1 dari 1',
            'pendidikan_terakhir' => 'SD',
            'alamat' => 'Jl. CitraLand Selatan',
            'phone' => '081299990044',
            'email' => 'ibu.bima@example.com',
            'status_pernikahan_ortu' => 'Pasangan Meninggal',
            'alasan_konseling' => 'Pendampingan emosi',
            'kondisi_anak_saat_ini' => 'Sering pendiam di kelas',
            'hal_ingin_ditingkatkan' => 'Kemandirian',
            'karakter_anak' => 'Tenang',
            'relasi_ibu' => 'Sangat dekat dengan ibu',
            'nama_ibu' => 'Siti Aminah',
            'jenis_kelamin_ibu' => 'Perempuan',
            'phone_ibu' => '081299990044',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => 'Siti Aminah - Ibu - 081299990044',
            'sumber_info' => ['Media Sosial'],
            'preferensi_konseling' => 'Offline di UCPSC',
        ])->assertSessionHasErrors(['status_pernikahan_ortu', 'relasi_ayah', 'nama_ayah']);

        // 6. Penyesuaian Kak Ayu #2: Pra-Nikah & Pernikahan tercatat sebagai 1 pasang klien ("Pengisi & Pasangan") di clients.name
        $this->post(route('public.client-form.pernikahan.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Andi Pratama',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1994-02-11',
            'urutan_kelahiran' => '1 dari 2',
            'alamat' => 'Jl. Pakuwon Indah',
            'phone' => '081299990055',
            'email' => 'andi.pasangan@example.com',
            'agama' => 'Kristen Protestan',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'S1',
            'pekerjaan' => 'Karyawan Swasta',
            'pernikahan_ke' => '1',
            'alasan_konseling' => 'Memperbaiki komunikasi pasangan',
            'nama_pasangan' => 'Sinta Dewi',
            'jenis_kelamin_pasangan' => 'Perempuan',
            'tempat_lahir_pasangan' => 'Malang',
            'tanggal_lahir_pasangan' => '1995-09-20',
            'urutan_kelahiran_pasangan' => '2 dari 2',
            'alamat_pasangan' => 'Jl. Pakuwon Indah',
            'phone_pasangan' => '081299990056',
            'email_pasangan' => 'sinta.pasangan@example.com',
            'agama_pasangan' => 'Kristen Protestan',
            'suku_bangsa_pasangan' => 'Jawa',
            'pendidikan_terakhir_pasangan' => 'S1',
            'pekerjaan_pasangan' => 'Desainer',
            'pernikahan_pasangan_ke' => '1',
            'tempat_tanggal_pernikahan' => 'Surabaya, 12 Desember 2021',
            'lama_pernikahan' => '4 Tahun',
            'lama_berkenalan' => '6 Tahun',
            'lama_berpacaran' => '2 Tahun',
            'keluhan_utama' => 'Perbedaan gaya komunikasi saat konflik',
            'kemungkinan_perbaikan' => 'Sangat besar, keduanya berkomitmen',
            'hal_ingin_ditingkatkan' => 'Keterbukaan dan empati',
            'kelebihan_peran' => 'Bertanggung jawab',
            'kekurangan_peran' => 'Kurang sabar',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => 'Rina - Kakak - 081299990057',
            'sumber_info' => 'Website UC PSC / Universitas Ciputra',
            'preferensi_konseling' => 'Offline di UCPSC',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $coupleForm = ClientForm::where('form_type', 'pernikahan')->latest('id')->firstOrFail();
        $this->assertEquals('Andi Pratama & Sinta Dewi', $coupleForm->client_name);
        $this->assertEquals('Andi Pratama', $coupleForm->client->name);
        $this->assertEquals('Andi Pratama & Sinta Dewi', $coupleForm->booking->display_client_name);

        // Verifikasi Daftar Klien bisa dicari dengan nama pasangan, Layanan Konseling tampil "Andi & Sinta",
        // dan halaman Detail Biodata menampilkan + bisa mengedit Biodata Pasangan di bawah pengisi utama
        $this->actingAs($u['admin']);
        $this->get(route('clients.index', ['search' => 'Sinta Dewi']))
            ->assertStatus(200)
            ->assertSee('Andi Pratama');
        $this->get(route('bookings.counseling'))
            ->assertStatus(200)
            ->assertSee('Andi Pratama &amp; Sinta Dewi', false);
        $this->get(route('clients.show', $coupleForm->client_id))
            ->assertStatus(200)
            ->assertSee('Biodata Pasangan')
            ->assertSee('Sinta Dewi')
            ->assertSee('sinta.pasangan@example.com');

        // Edit biodata utama + pasangan HANYA memperbarui partner_form_id terbaru (tidak menimpa arsip pasangan lama)
        $olderCoupleForm = ClientForm::create([
            'ticket_number' => 'PSC-PRN-250101-OLD1',
            'form_type' => 'pra_nikah',
            'client_id' => $coupleForm->client_id,
            'client_name' => 'Andi Pratama & Mantan Lama',
            'client_phone' => '081299990055',
            'consent_agreed' => true,
            'consent_agreed_at' => now()->subYear(),
            'service_preference' => 'offline',
            'booking_status' => 'sudah_dibooking',
            'answers' => [
                'nama_lengkap' => 'Andi Pratama',
                'nama_pasangan' => 'Mantan Lama',
                'phone_pasangan' => '081111111111',
            ],
        ]);
        $olderCoupleForm->forceFill(['created_at' => now()->subYear(), 'updated_at' => now()->subYear()])->save();

        $this->put(route('clients.update', $coupleForm->client_id), [
            'name' => 'Andi Pratama',
            'phone' => '081299990055',
            'email' => 'andi.pasangan@example.com',
            'gender' => 'l',
            'address' => 'Jl. Pakuwon Indah',
            'partner_form_id' => $coupleForm->id,
            'partner_name' => 'Sinta Dewi Wijaya',
            'partner_gender' => 'Perempuan',
            'partner_phone' => '081299990099',
            'partner_email' => 'sinta.wijaya@example.com',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $coupleForm->refresh();
        $olderCoupleForm->refresh();
        $this->assertEquals('Andi Pratama & Sinta Dewi Wijaya', $coupleForm->client_name);
        $this->assertEquals('Sinta Dewi Wijaya', $coupleForm->answers['nama_pasangan'] ?? null);
        $this->assertEquals('081299990099', $coupleForm->answers['phone_pasangan'] ?? null);
        // Arsip pasangan sebelumnya tetap utuh 100%
        $this->assertEquals('Andi Pratama & Mantan Lama', $olderCoupleForm->client_name);
        $this->assertEquals('Mantan Lama', $olderCoupleForm->answers['nama_pasangan'] ?? null);
        $this->assertEquals('081111111111', $olderCoupleForm->answers['phone_pasangan'] ?? null);
        $this->get(route('clients.show', $coupleForm->client_id))
            ->assertStatus(200)
            ->assertSee('*Data per tanggal')
            ->assertSee('Konseling Pernikahan')
            ->assertSee('Riwayat 1 formulir pasangan sebelumnya');

        // Verifikasi error validasi server (misal jam_tidur > 255 karakter di Halaman 3 Konseling Dewasa)
        // merender auto-jump ke halaman field bermasalah (tidak melempar user ke Halaman 1)
        $errResp = $this->followingRedirects()
            ->from(route('public.client-form.dewasa'))
            ->post(route('public.client-form.dewasa.store'), [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Test Error Page Jump',
                'jenis_kelamin' => 'Laki-Laki',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1995-08-12',
                'urutan_kelahiran' => 'Anak ke-1',
                'alamat' => 'Jl. Airlangga No. 1',
                'phone' => '081234567891',
                'email' => 'jump.test@example.com',
                'agama' => 'Islam',
                'suku_bangsa' => 'Jawa',
                'pendidikan_terakhir' => 'Sarjana (S1)',
                'hobi' => 'Membaca',
                'alasan_konseling' => 'Burnout kerja',
                'kondisi_saat_ini' => 'Lelah',
                'pikiran_negatif' => 'Overthinking',
                'hal_ingin_ditingkatkan' => 'Ketenangan',
                'karakter_kepribadian' => 'Perfeksionis',
                'jam_tidur' => str_repeat('4-5 jam tidur tidak nyenyak ', 12),
                'pernah_konseling' => 'Tidak',
                'kontak_darurat' => 'Ibu 081234567892',
                'sumber_info' => ['Website'],
                'preferensi_konseling' => 'Offline di UCPSC',
            ]);
        $errResp->assertStatus(200)
            ->assertSee('id="ucpsc-server-errors"', false)
            ->assertSee('__ucpscFocusServerError', false)
            ->assertSee('Rata-rata jam tidur per malam maksimal 255 karakter.');
    }

    public function test_company_master_data_crud_quick_add_and_no_instansi_fallback(): void
    {
        $u = $this->createUsers();

        // 1. Psikolog dilarang mengakses Daftar Perusahaan (403)
        $this->actingAs($u['psikologUser1'])
            ->get(route('companies.index'))
            ->assertStatus(403);

        // 2. Validasi field wajib: email, phone, address perusahaan & pic_name, pic_email wajib; NIB/NPWP/pic_phone opsional
        $this->actingAs($u['admin'])
            ->post(route('companies.store'), [
                'name' => 'PT Validasi Gagal',
                'category' => 'umum',
            ])
            ->assertSessionHasErrors(['email', 'phone', 'address', 'pic_name', 'pic_email'])
            ->assertSessionDoesntHaveErrors(['nib', 'npwp', 'pic_phone']);

        // 3. Admin dapat membuat perusahaan baru via form standar (tanpa NIB/NPWP/No. WA PIC)
        $this->post(route('companies.store'), [
            'name' => 'PT Nusantara Sejahtera',
            'category' => 'umum',
            'email' => 'hrd@nusantara.co.id',
            'phone' => '031-7459900',
            'address' => 'Jl. Mayjen Sungkono No. 88, Surabaya',
            'pic_name' => 'Budi Santoso',
            'pic_email' => 'budi.santoso@nusantara.co.id',
        ])->assertRedirect();

        $company = Company::where('name', 'PT Nusantara Sejahtera')->firstOrFail();
        $this->assertTrue($company->is_active);
        $this->assertNull($company->nib);
        $this->assertNull($company->npwp);
        $this->assertNull($company->pic_phone);

        // 4. Staff dapat membuka Daftar Perusahaan, Detail Perusahaan, & membuat via JSON Quick-Add
        $this->actingAs($u['tester']);
        $this->get(route('companies.index'))
            ->assertStatus(200)
            ->assertSee('PT Nusantara Sejahtera')
            ->assertSee('Budi Santoso');

        $this->get(route('companies.show', $company))
            ->assertStatus(200)
            ->assertSee('PT Nusantara Sejahtera')
            ->assertSee('hrd@nusantara.co.id')
            ->assertSee('budi.santoso@nusantara.co.id')
            ->assertDontSee('Catatan Perusahaan')
            ->assertDontSee('Catatan PIC');

        $quickResp = $this->postJson(route('companies.store'), [
            'name' => 'PT Quick Add Prima',
            'category' => 'kerja_sama',
            'email' => 'info@quickadd.co.id',
            'phone' => '031-5551234',
            'address' => 'Jl. HR Muhammad No. 12, Surabaya',
            'nib' => '1234567890123',
            'npwp' => '01.234.567.8-601.000',
            'pic_name' => 'Siti Rahma',
            'pic_phone' => '081299998888',
            'pic_email' => 'siti.rahma@quickadd.co.id',
        ])->assertStatus(201);

        $quickCompanyId = $quickResp->json('company.id');
        $this->assertNotNull($quickCompanyId);

        // 5. Update profil perusahaan (termasuk rename) menyinkronkan data
        $this->put(route('companies.update', $company), [
            'name' => 'PT Nusantara Sejahtera Tbk',
            'category' => 'kerja_sama',
            'email' => 'corporate@nusantara.co.id',
            'phone' => '031-7459901',
            'address' => 'Jl. Mayjen Sungkono No. 89, Surabaya',
            'nib' => '9876543210987',
            'npwp' => '02.345.678.9-602.000',
            'pic_name' => 'Budi Santoso, S.Psi.',
            'pic_phone' => '081234567802',
            'pic_email' => 'budi.hr@nusantara.co.id',
        ])->assertRedirect(route('companies.show', ['company' => $company, 'tab' => 'profil']));

        $company->refresh();
        $this->assertEquals('PT Nusantara Sejahtera Tbk', $company->name);
        $this->assertEquals('kerja_sama', $company->category);
        $this->assertEquals('9876543210987', $company->nib);

        // 6. Staff tidak boleh menghapus perusahaan (403); Admin dapat pre-select ?company_id= di Buat Booking Psikotes dan menghapus jika belum ada booking
        $this->delete(route('companies.destroy', $company))->assertStatus(403);

        $this->actingAs($u['admin']);
        $this->get(route('psychotest-bookings.create', ['company_id' => $company->id]))
            ->assertStatus(200)
            ->assertSee('PT Nusantara Sejahtera Tbk')
            ->assertSee('Perusahaan Baru');

        $this->delete(route('companies.destroy', $company), [
            'audit_reason' => 'Perusahaan uji coba belum memiliki transaksi',
        ])
            ->assertRedirect(route('companies.index'));
        $this->assertSoftDeleted('companies', ['id' => $company->id]);

        // 8. Submit formulir publik Industri dengan instansi_1_nama (riwayat kerja lama) TIDAK boleh mengisi company_name klien
        $this->post(route('public.client-form.industri.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Kandidat Tanpa Perusahaan',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1997-04-10',
            'urutan_kelahiran' => 'Anak ke-1 dari 2 bersaudara',
            'asal_kota' => 'Surabaya',
            'alamat_sekarang' => 'Jl. Dharmahusada No. 10',
            'phone' => '081355660011',
            'email' => 'kandidat.nobackfill@ucpsc.test',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'status_perkawinan' => 'Belum Menikah',
            'pendidikan_terakhir' => 'S1',
            'pekerjaan_saat_ini' => 'PPIC Staff',
            'posisi_dituju' => 'PPIC Supervisor',
            'instansi_1_nama' => 'PT Riwayat Kerja Lama',
            'nama_sekolah_1' => 'Universitas Airlangga',
            'kota_sekolah_1' => 'Surabaya',
            'tahun_masuk_sekolah_1' => '2015',
            'tahun_keluar_sekolah_1' => '2019',
            'keterangan_sekolah_1' => 'Teknik Industri',
            'ekspektasi_gaji_tunjangan' => 'Rp 8.000.000',
            'kelebihan_1' => 'Analitis',
            'kelebihan_2' => 'Disiplin',
            'kelebihan_3' => 'Kolaboratif',
            'kelemahan_1' => 'Perfeksionis',
            'kelemahan_2' => 'Kurang sabar',
            'kelemahan_3' => 'Cepat bosan',
            'hobi' => 'Bersepeda',
            'deskripsi_diri_bebas' => 'Saya terbiasa bekerja dengan target produksi.',
            'pss_1' => '1', 'pss_2' => '1', 'pss_3' => '2', 'pss_4' => '2', 'pss_5' => '1',
            'pss_6' => '1', 'pss_7' => '2', 'pss_8' => '1', 'pss_9' => '1', 'pss_10' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $candidateClient = Client::where('name', 'Kandidat Tanpa Perusahaan')->firstOrFail();
        $this->assertNull($candidateClient->company_name);
        $this->actingAs($u['admin'])
            ->get(route('clients.index', ['search' => 'Kandidat Tanpa Perusahaan']))
            ->assertStatus(200)
            ->assertSee('Kandidat Tanpa Perusahaan')
            ->assertDontSee('PT Riwayat Kerja Lama');
    }

    public function test_public_forms_extra_negative_validation_xss_csrf_and_double_submit_protection(): void
    {
        $u = $this->createUsers();

        // 1. Format Nomor Telepon Salah (mengandung huruf, spasi, +, -) ditolak di seluruh 7 form
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.1'])
            ->post(route('public.client-form.anak.store'), [
                'consent_agree' => 'Setuju',
                'phone' => '+62 812-3456-7890',
                'phone_ayah' => '0812abc999',
                'phone_ibu' => '0812 888 777',
            ])
            ->assertSessionHasErrors(['phone', 'phone_ayah', 'phone_ibu']);

        foreach (['public.client-form.pra-nikah.store', 'public.client-form.pernikahan.store'] as $idx => $routeName) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.' . ($idx + 2)])
                ->post(route($routeName), [
                    'consent_agree' => 'Setuju',
                    'phone' => '0812-3456',
                    'phone_pasangan' => 'abc12345',
                ])
                ->assertSessionHasErrors(['phone', 'phone_pasangan']);
        }

        foreach ([
            'public.client-form.dewasa.store',
            'public.client-form.biography-en.store',
            'public.client-form.non-industri.store',
            'public.client-form.industri.store',
        ] as $idx => $routeName) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.' . ($idx + 10)])
                ->post(route($routeName), [
                    'consent_agree' => 'Setuju',
                    'phone' => '+628123456789',
                ])
                ->assertSessionHasErrors(['phone']);
        }

        // 2. Checkbox sumber_info = "Yang lain" tanpa keterangan sumber_info_lainnya (atau kosong total) ditolak
        foreach ([
            'public.client-form.anak.store',
            'public.client-form.dewasa.store',
            'public.client-form.pra-nikah.store',
            'public.client-form.pernikahan.store',
        ] as $idx => $routeName) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.1.1.' . ($idx + 1)])
                ->post(route($routeName), [
                    'consent_agree' => 'Setuju',
                    'sumber_info' => ['Yang lain'],
                    'sumber_info_lainnya' => '   ',
                ])
                ->assertSessionHasErrors(['sumber_info_lainnya']);

            $this->withServerVariables(['REMOTE_ADDR' => '10.1.1.' . ($idx + 20)])
                ->post(route($routeName), [
                    'consent_agree' => 'Setuju',
                    'sumber_info' => [],
                ])
                ->assertSessionHasErrors(['sumber_info']);
        }

        // 3. Manipulasi Enum & Informed Consent ditolak tanpa tersimpan di DB
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.1'])
            ->post(route('public.client-form.dewasa.store'), [
                'consent_agree' => 'Tidak',
                'jenis_kelamin' => 'Alien',
                'pernah_konseling' => 'Mungkin',
            ])
            ->assertSessionHasErrors(['consent_agree', 'jenis_kelamin', 'pernah_konseling']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.2'])
            ->post(route('public.client-form.biography-en.store'), [
                'gender' => 'Other',
            ])
            ->assertSessionHasErrors(['gender']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])
            ->post(route('public.client-form.industri.store'), [
                'consent_agree' => '',
                'jenis_kelamin' => 'Unknown',
                'status_perkawinan' => 'InvalidStatus',
                'pendidikan_terakhir' => 'SD',
            ])
            ->assertSessionHasErrors(['consent_agree', 'jenis_kelamin', 'status_perkawinan', 'pendidikan_terakhir']);

        // 4. Format Tanggal Lahir Tidak Valid ditolak
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.3.1'])
            ->post(route('public.client-form.dewasa.store'), [
                'consent_agree' => 'Setuju',
                'tanggal_lahir' => 'bukan-tanggal',
            ])
            ->assertSessionHasErrors(['tanggal_lahir']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.1.3.2'])
            ->post(route('public.client-form.pra-nikah.store'), [
                'consent_agree' => 'Setuju',
                'tanggal_lahir' => '2026-02-30',
                'tanggal_lahir_pasangan' => '99-99-9999',
            ])
            ->assertSessionHasErrors(['tanggal_lahir', 'tanggal_lahir_pasangan']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.1.3.3'])
            ->post(route('public.client-form.biography-en.store'), [
                'birth_date' => 'not-a-valid-date',
            ])
            ->assertSessionHasErrors(['birth_date']);

        // 5. Aturan Kondisional required_without pada biography_en, non_industri, & industri
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.4.1'])
            ->post(route('public.client-form.biography-en.store'), [
                'full_name' => 'John Test',
                'email' => 'john@example.com',
            ])
            ->assertSessionHasErrors(['birth_place', 'birth_date', 'city_of_origin', 'school_1_name']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.1.4.2'])
            ->post(route('public.client-form.non-industri.store'), [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Siti Test',
                'email' => 'siti@example.com',
            ])
            ->assertSessionHasErrors(['tempat_lahir', 'tanggal_lahir', 'asal_kota', 'nama_sekolah_1']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.1.4.3'])
            ->post(route('public.client-form.industri.store'), [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Rudi Test',
                'email' => 'rudi@example.com',
            ])
            ->assertSessionHasErrors(['tempat_lahir', 'tanggal_lahir']);

        // Pastikan seluruh pengujian negatif di atas tidak membuat record apa pun di database
        $this->assertEquals(0, ClientForm::count());

        // 6. XSS / Script Injection Escaping pada Halaman Sukses, Daftar Klien, Detail Klien, Hasil Formulir, & Dossier
        $xssName = '<script>alert("xss-name")</script>Budi Aman';
        $xssAddress = '<img src=x onerror=alert(1)>Jl. CitraLand No. 5';
        $xssReason = '<svg onload=alert(2)>Uji keamanan XSS';

        $xssResp = $this->withServerVariables(['REMOTE_ADDR' => '10.1.5.1'])
            ->post(route('public.client-form.dewasa.store'), [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => $xssName,
                'jenis_kelamin' => 'Laki-Laki',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1995-07-20',
                'urutan_kelahiran' => 'Anak ke-1 dari 2 bersaudara',
                'alamat' => $xssAddress,
                'phone' => '081299001122',
                'email' => 'xss.safe@example.com',
                'agama' => 'Islam',
                'suku_bangsa' => 'Jawa',
                'pendidikan_terakhir' => 'S1',
                'pekerjaan' => 'Karyawan',
                'hobi' => 'Membaca',
                'alasan_konseling' => $xssReason,
                'kondisi_saat_ini' => 'Baik',
                'pikiran_negatif' => 'Tidak ada',
                'hal_ingin_ditingkatkan' => 'Fokus kerja',
                'karakter_kepribadian' => 'Tenang',
                'jam_tidur' => '7 jam',
                'relasi_ayah' => 'Baik',
                'relasi_ibu' => 'Baik',
                'pernah_konseling' => 'Tidak',
                'kontak_darurat' => 'Ibu - 081200001111',
                'sumber_info' => ['Instagram'],
                'preferensi_konseling' => 'Online melalui Zoom',
            ]);
        $xssResp->assertRedirect()->assertSessionHasNoErrors();

        $xssForm = ClientForm::firstOrFail();

        // Halaman Sukses tidak boleh merender tag HTML/script mentah
        $this->get(route('public.client-form.success', ['ticket' => $xssForm->ticket_number]))
            ->assertStatus(200)
            ->assertSee('Budi Aman')
            ->assertDontSee('<script>alert("xss-name")</script>', false);

        // Portal Admin: Daftar Klien, Detail Klien, Hasil Formulir, & Dossier Print view harus meng-escape XSS
        $this->actingAs($u['admin']);
        $this->get(route('clients.index'))
            ->assertStatus(200)
            ->assertSee('Budi Aman')
            ->assertDontSee('<script>alert("xss-name")</script>', false);

        $this->get(route('clients.show', $xssForm->client_id))
            ->assertStatus(200)
            ->assertSee('Budi Aman')
            ->assertDontSee('<script>alert("xss-name")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('<svg onload=alert(2)>', false);

        $this->get(route('client-forms.results'))
            ->assertStatus(200)
            ->assertDontSee('<script>alert("xss-name")</script>', false);

        $this->get(route('client-forms.pdf', $xssForm))
            ->assertStatus(200)
            ->assertDontSee('<script>alert("xss-name")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('<svg onload=alert(2)>', false)
            ->assertSee('&lt;script&gt;', false);
        auth()->logout();

        // 7. Proteksi Double-Click Submit terpasang di seluruh 7 template formulir publik
        foreach ([
            'public.client-form.anak',
            'public.client-form.dewasa',
            'public.client-form.pra-nikah',
            'public.client-form.pernikahan',
            'public.client-form.biography-en',
            'public.client-form.non-industri',
            'public.client-form.industri',
        ] as $getRoute) {
            $this->get(route($getRoute, ['baru' => 1]))
                ->assertStatus(200)
                ->assertSee('if(formSubmitted || !validateCurrentPage())', false)
                ->assertSee(':disabled="formSubmitted"', false);
        }

        // 8. Proteksi CSRF (ValidateCsrfToken aktif di grup middleware web seluruh 7 rute POST & menolak token tidak valid -> 419)
        $router = app('router');
        foreach ([
            'public.client-form.anak.store',
            'public.client-form.dewasa.store',
            'public.client-form.pra-nikah.store',
            'public.client-form.pernikahan.store',
            'public.client-form.biography-en.store',
            'public.client-form.non-industri.store',
            'public.client-form.industri.store',
        ] as $storeRoute) {
            $routeObj = $router->getRoutes()->getByName($storeRoute);
            $this->assertNotNull($routeObj);
            $gathered = $routeObj->gatherMiddleware();
            $this->assertContains('web', $gathered, "Rute {$storeRoute} harus menggunakan middleware web (CSRF aktif)");
        }

        $csrfMiddleware = new class(app(), app('encrypter')) extends \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };

        $badRequest = \Illuminate\Http\Request::create(
            route('public.client-form.dewasa.store', [], false),
            'POST',
            ['consent_agree' => 'Setuju', '_token' => 'token-palsu-kedaluwarsa']
        );
        $session = app('session')->driver();
        $session->start();
        $badRequest->setLaravelSession($session);

        $csrfRejected = false;
        try {
            $csrfMiddleware->handle($badRequest, fn () => response('OK'));
        } catch (\Illuminate\Session\TokenMismatchException $e) {
            $csrfRejected = true;
        }
        $this->assertTrue($csrfRejected, 'POST tanpa token CSRF sah harus ditolak dengan TokenMismatchException (HTTP 419)');
    }

    public function test_sub_tahap_1b_seven_public_forms_connectivity_to_services_and_companies(): void
    {
        $u = $this->createUsers();
        $company = Company::create([
            'name' => 'PT Wings Surya',
            'category' => 'kerja_sama',
            'email' => 'hrd@wingscorp.test',
            'phone' => '0315326681',
            'address' => 'Jl. Embong Malang No. 61-65, Surabaya',
            'pic_name' => 'Dimas Adi Nugroho',
            'pic_phone' => '081234510017',
            'pic_email' => 'dimas.nugroho@wingscorp.test',
            'is_active' => true,
        ]);

        // 1. Submit 4 Form Konseling (Anak, Dewasa, Pra-Nikah, Pernikahan)
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.1'])->post(route('public.client-form.anak.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Rafaello Anak 1B',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '2016-05-12',
            'urutan_kelahiran' => '1 dari 2',
            'alamat' => 'Jl. CitraLand 1',
            'phone' => '081210000001',
            'email' => 'anak1b@example.com',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'SD',
            'status_pernikahan_ortu' => 'Menikah',
            'alasan_konseling' => 'Fokus belajar',
            'kondisi_anak_saat_ini' => 'Aktif',
            'hal_ingin_ditingkatkan' => 'Konsentrasi',
            'karakter_anak' => 'Ceria',
            'relasi_ayah' => 'Baik',
            'relasi_ibu' => 'Baik',
            'nama_ayah' => 'Ayah Rafa',
            'jenis_kelamin_ayah' => 'Laki-Laki',
            'usia_ayah' => '40',
            'pendidikan_ayah' => 'S1',
            'pekerjaan_ayah' => 'Wiraswasta',
            'agama_ayah' => 'Islam',
            'urutan_kelahiran_ayah' => '1 dari 2',
            'alamat_ayah' => 'Jl. CitraLand 1',
            'phone_ayah' => '081210000011',
            'pernikahan_ayah_ke' => '1',
            'jumlah_anak_ayah' => '2',
            'status_nikah_ayah' => 'Menikah',
            'nama_ibu' => 'Ibu Rafa',
            'jenis_kelamin_ibu' => 'Perempuan',
            'usia_ibu' => '38',
            'pendidikan_ibu' => 'S1',
            'pekerjaan_ibu' => 'IRT',
            'agama_ibu' => 'Islam',
            'urutan_kelahiran_ibu' => '1 dari 2',
            'alamat_ibu' => 'Jl. CitraLand 1',
            'phone_ibu' => '081210000012',
            'pernikahan_ibu_ke' => '1',
            'jumlah_anak_ibu' => '2',
            'status_nikah_ibu' => 'Menikah',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => 'Ayah 081210000011',
            'sumber_info' => ['Instagram'],
            'preferensi_konseling' => 'Offline di UCPSC',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.2'])->post(route('public.client-form.dewasa.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Nadia Dewasa 1B',
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1997-04-11',
            'urutan_kelahiran' => '1 dari 2',
            'alamat' => 'Jl. CitraLand 2',
            'phone' => '081210000002',
            'email' => 'dewasa1b@example.com',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'S1',
            'hobi' => 'Membaca',
            'alasan_konseling' => 'Stres kerja',
            'kondisi_saat_ini' => 'Lelah',
            'pikiran_negatif' => 'Khawatir',
            'hal_ingin_ditingkatkan' => 'Ketenangan',
            'karakter_kepribadian' => 'Teliti',
            'jam_tidur' => '6 jam',
            'relasi_ayah' => 'Baik',
            'relasi_ibu' => 'Baik',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => 'Kakak 081210000022',
            'sumber_info' => ['Instagram'],
            'preferensi_konseling' => 'Online melalui Zoom',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.3'])->post(route('public.client-form.pra-nikah.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Kevin PraNikah',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1996-01-10',
            'urutan_kelahiran' => '1 dari 2',
            'alamat' => 'Jl. CitraLand 3',
            'phone' => '081210000003',
            'email' => 'kevin1b@example.com',
            'agama' => 'Kristen',
            'suku_bangsa' => 'Tionghoa',
            'pendidikan_terakhir' => 'S1',
            'pekerjaan' => 'Analis',
            'pernikahan_ke' => '1',
            'alasan_konseling' => 'Persiapan nikah',
            'nama_pasangan' => 'Clarissa Pasangan',
            'jenis_kelamin_pasangan' => 'Perempuan',
            'tempat_lahir_pasangan' => 'Surabaya',
            'tanggal_lahir_pasangan' => '1997-02-20',
            'urutan_kelahiran_pasangan' => '2 dari 2',
            'alamat_pasangan' => 'Jl. CitraLand 3B',
            'phone_pasangan' => '081210000033',
            'email_pasangan' => 'clarissa1b@example.com',
            'agama_pasangan' => 'Kristen',
            'suku_bangsa_pasangan' => 'Tionghoa',
            'pendidikan_terakhir_pasangan' => 'S1',
            'pekerjaan_pasangan' => 'Desainer',
            'pernikahan_pasangan_ke' => '1',
            'tanggal_rencana_pernikahan' => 'Desember 2026',
            'lama_berkenalan' => '3 tahun',
            'lama_berpacaran' => '2 tahun',
            'harapan_pernikahan' => 'Harmonis dan saling mendukung',
            'hal_ingin_ditingkatkan' => 'Empati',
            'kelebihan_peran' => 'Sabar',
            'kekurangan_peran' => 'Cemas',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => 'Mama 081210000034',
            'sumber_info' => ['Instagram'],
            'preferensi_konseling' => 'Offline di UCPSC',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.4'])->post(route('public.client-form.pernikahan.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Arif Suami',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1990-03-10',
            'urutan_kelahiran' => '1 dari 2',
            'alamat' => 'Jl. CitraLand 4',
            'phone' => '081210000004',
            'email' => 'arif1b@example.com',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'S1',
            'pekerjaan' => 'Manajer',
            'pernikahan_ke' => '1',
            'alasan_konseling' => 'Konseling keluarga',
            'nama_pasangan' => 'Stephanie Istri',
            'jenis_kelamin_pasangan' => 'Perempuan',
            'tempat_lahir_pasangan' => 'Malang',
            'tanggal_lahir_pasangan' => '1992-06-15',
            'urutan_kelahiran_pasangan' => '1 dari 3',
            'alamat_pasangan' => 'Jl. CitraLand 4',
            'phone_pasangan' => '081210000044',
            'email_pasangan' => 'stephanie1b@example.com',
            'agama_pasangan' => 'Islam',
            'suku_bangsa_pasangan' => 'Jawa',
            'pendidikan_terakhir_pasangan' => 'S1',
            'pekerjaan_pasangan' => 'Akuntan',
            'pernikahan_pasangan_ke' => '1',
            'tempat_tanggal_pernikahan' => 'Surabaya, 10 Mei 2018',
            'lama_pernikahan' => '8 tahun',
            'lama_berkenalan' => '2 tahun',
            'lama_berpacaran' => '1 tahun',
            'keluhan_utama' => 'Pembagian waktu',
            'kemungkinan_perbaikan' => 'Sangat baik',
            'hal_ingin_ditingkatkan' => 'Quality time',
            'kelebihan_peran' => 'Bertanggung jawab',
            'kekurangan_peran' => 'Sibuk kerja',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => 'Adik 081210000045',
            'sumber_info' => ['Instagram'],
            'preferensi_konseling' => 'Offline di UCPSC',
        ])->assertRedirect()->assertSessionHasNoErrors();

        // 2. Submit 2 Biography EN (untuk uji klasifikasi ke Konseling & ke Psikotes)
        foreach ([['Liam Konseling EN', '081210000005', 'liam.k@example.com', '10.2.0.5'], ['Emma Psikotes EN', '081210000006', 'emma.p@example.com', '10.2.0.6']] as [$name, $phone, $email, $ip]) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->post(route('public.client-form.biography-en.store'), [
                'consent_agree' => 'Setuju',
                'full_name' => $name,
                'gender' => 'Male',
                'birth_place' => 'Singapore',
                'birth_date' => '1995-08-15',
                'birth_order' => '1 of 2',
                'current_address' => 'CitraLand Surabaya',
                'city_of_origin' => 'Singapore',
                'phone' => $phone,
                'email' => $email,
                'religion' => 'Christian',
                'ethnicity' => 'Mixed',
                'last_education' => 'Bachelor',
                'school_1_name' => 'UC Surabaya',
                'school_1_city' => 'Surabaya',
                'school_1_year_entry' => '2014',
                'school_1_year_graduation' => '2018',
                'failed_grade_reason' => 'Never',
                'strength_1' => 'Calm',
                'strength_2' => 'Analytical',
                'strength_3' => 'Empathetic',
                'weakness_1' => 'Perfectionist',
                'weakness_2' => 'Impatient',
                'weakness_3' => 'Overthinking',
                'highest_score_subject' => 'Math',
                'lowest_score_subject' => 'History',
                'favorite_subject' => 'Psychology',
                'disliked_subject' => 'Chemistry',
                'learning_style' => 'Visual',
                'liked_activities' => 'Reading',
                'disliked_activities' => 'Noise',
                'dream_job' => 'Consultant',
                'dream_job_done' => 'Internship',
                'dream_job_future' => 'Build practice',
                'liked_field' => 'Consulting',
                'disliked_field' => 'Mining',
                'liked_unskilled_activity' => 'Painting',
                'disliked_skilled_activity' => 'Accounting',
                'self_description_essay' => 'Short self description paragraph for testing.',
            ])->assertRedirect()->assertSessionHasNoErrors();
        }

        // 3. Submit 2 Form Psikotes (Non-Industri & Industri)
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.7'])->post(route('public.client-form.non-industri.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Alya NonIndustri 1B',
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '2009-04-12',
            'urutan_kelahiran' => '1 dari 2',
            'asal_kota' => 'Surabaya',
            'alamat_sekarang' => 'Jl. CitraLand 7',
            'phone' => '081210000007',
            'email' => 'alya1b@example.com',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'SMA',
            'nama_sekolah_1' => 'SMA Ciputra',
            'kota_sekolah_1' => 'Surabaya',
            'tahun_masuk_sekolah_1' => '2024',
            'tahun_keluar_sekolah_1' => '2027',
            'tidak_naik_kelas_alasan' => 'Tidak pernah',
            'kelebihan_1' => 'Kreatif',
            'kelebihan_2' => 'Rajin',
            'kelebihan_3' => 'Teliti',
            'kelemahan_1' => 'Pemalu',
            'kelemahan_2' => 'Cemas',
            'kelemahan_3' => 'Terburu-buru',
            'mapel_nilai_tertinggi' => 'Biologi',
            'mapel_nilai_terendah' => 'Fisika',
            'mata_pelajaran_disukai' => 'Biologi',
            'mata_pelajaran_tidak_disukai' => 'Fisika',
            'gaya_belajar' => 'Visual',
            'kegiatan_disenangi' => 'Menggambar',
            'kegiatan_tidak_disenangi' => 'Berdebat',
            'cita_cita' => 'Dokter',
            'usaha_cita_cita' => 'Les IPA',
            'rencana_cita_cita' => 'Kuliah kedokteran',
            'bidang_pekerjaan_disukai' => 'Kesehatan',
            'bidang_pekerjaan_tidak_disukai' => 'Tambang',
            'aktivitas_disukai_kurang_mahir' => 'Main biola',
            'aktivitas_tidak_disukai_cukup_mahir' => 'Hitung cepat',
            'deskripsi_diri_bebas' => 'Saya suka belajar hal baru.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.8'])->post(route('public.client-form.industri.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Dimas Industri 1B',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1996-09-20',
            'urutan_kelahiran' => '1 dari 2',
            'asal_kota' => 'Surabaya',
            'alamat_sekarang' => 'Jl. CitraLand 8',
            'phone' => '081210000008',
            'email' => 'dimas1b@example.com',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'status_perkawinan' => 'Belum Menikah',
            'pendidikan_terakhir' => 'S1',
            'pekerjaan_saat_ini' => 'Staff PPIC',
            'posisi_dituju' => 'Supervisor PPIC',
            'nama_sekolah_1' => 'ITS Surabaya',
            'kota_sekolah_1' => 'Surabaya',
            'tahun_masuk_sekolah_1' => '2014',
            'tahun_keluar_sekolah_1' => '2018',
            'keterangan_sekolah_1' => 'Teknik Industri',
            'ekspektasi_gaji_tunjangan' => 'Rp 10.000.000',
            'kelebihan_1' => 'Analitis',
            'kelebihan_2' => 'Disiplin',
            'kelebihan_3' => 'Komunikatif',
            'kelemahan_1' => 'Perfeksionis',
            'kelemahan_2' => 'Kurang sabar',
            'kelemahan_3' => 'Overthinking',
            'hobi' => 'Lari',
            'deskripsi_diri_bebas' => 'Berpengalaman di manufaktur 5 tahun.',
            'pss_1' => '1', 'pss_2' => '1', 'pss_3' => '2', 'pss_4' => '2', 'pss_5' => '1',
            'pss_6' => '1', 'pss_7' => '2', 'pss_8' => '1', 'pss_9' => '1', 'pss_10' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        // 4. Verifikasi sebagai Admin: Layanan Konseling (4 form + format pasangan A & B)
        $this->actingAs($u['admin']);
        $this->get(route('bookings.counseling'))
            ->assertStatus(200)
            ->assertSee('Rafaello Anak 1B')
            ->assertSee('Nadia Dewasa 1B')
            ->assertSee('Kevin PraNikah')
            ->assertSee('Clarissa Pasangan')
            ->assertSee('Arif Suami')
            ->assertSee('Stephanie Istri');

        $praNikahBooking = ClientForm::where('form_type', 'pra_nikah')->firstOrFail()->booking;
        $this->get(route('bookings.show', $praNikahBooking))
            ->assertRedirect(route('bookings.counseling', ['open_detail' => $praNikahBooking->id]));
        $this->getJson(route('bookings.detail-json', $praNikahBooking))
            ->assertStatus(200)
            ->assertJsonPath('client.name', 'Kevin PraNikah & Clarissa Pasangan');

        // 5. Verifikasi Dashboard: antrean Belum Dibooking (2 psikotes) & Pending Biography (2 biography_en)
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Alya NonIndustri 1B')
            ->assertSee('Dimas Industri 1B')
            ->assertSee('Liam Konseling EN')
            ->assertSee('Emma Psikotes EN')
            ->assertSee('Biography Form (Pending Klasifikasi)');

        // 6. Klasifikasi Biography EN #1 -> Konseling, Biography EN #2 -> Psikotes
        $bioKonselingBooking = ClientForm::where('client_name', 'Liam Konseling EN')->firstOrFail()->booking;
        $bioPsikotesBooking = ClientForm::where('client_name', 'Emma Psikotes EN')->firstOrFail()->booking;

        $this->get(route('bookings.show', $bioKonselingBooking))
            ->assertStatus(200)
            ->assertSee('Detail Booking (Pending Klasifikasi)')
            ->assertSee('Klasifikasi Layanan (Biography Form EN)');

        $this->put(route('bookings.update', $bioKonselingBooking), [
            'client_id' => $bioKonselingBooking->client_id,
            'kategori' => 'konseling',
            'status' => 'data_masuk',
            'submitted_card' => 'step-1',
        ])->assertRedirect();

        $this->assertEquals('konseling', $bioKonselingBooking->fresh()->kategori);
        $this->get(route('bookings.counseling'))
            ->assertStatus(200)
            ->assertSee('Liam Konseling EN');

        $this->put(route('bookings.update', $bioPsikotesBooking), [
            'client_id' => $bioPsikotesBooking->client_id,
            'kategori' => 'psikotes',
            'company_id' => $company->id,
            'service_tier' => 'industri',
            'service_package_key' => 'long_staf_kerja_sama',
            'status' => 'data_masuk',
            'submitted_card' => 'step-1',
        ])->assertRedirect(route('psychotest-bookings.show', $bioPsikotesBooking));

        $bioPsikotesBooking->refresh();
        $this->assertEquals('psikotes', $bioPsikotesBooking->kategori);
        $this->assertEquals('baru', $bioPsikotesBooking->status);
        $this->assertEquals($company->id, $bioPsikotesBooking->company_id);
        $this->assertEquals('industri', $bioPsikotesBooking->service_tier);
        $this->assertEquals('long_staf_kerja_sama', $bioPsikotesBooking->service_package_key);
        $this->assertEquals(600000, (int) $bioPsikotesBooking->price);
        $this->assertEquals(1, $bioPsikotesBooking->serviceItems()->count());
        $this->assertEquals(1, $bioPsikotesBooking->candidates()->count());
        $this->assertNotNull($bioPsikotesBooking->candidates()->first()->booking_service_item_id);
        $this->assertEquals('PT Wings Surya', $bioPsikotesBooking->client->fresh()->company_name);
        $this->get(route('psychotest-bookings.show', $bioPsikotesBooking))
            ->assertStatus(200)
            ->assertSee('Emma Psikotes EN')
            ->assertSee('PT Wings Surya')
            ->assertSee('600.000');

        // 6a. Jika booking Psikotes hasil klasifikasi Biography EN dibatalkan, form kembali muncul di antrean Belum Dibooking (Dashboard & Buat Booking Psikotes)
        $bioPsikotesForm = $bioPsikotesBooking->clientForm;
        $this->put(route('psychotest-bookings.update-meta', $bioPsikotesBooking), [
            'section' => 'schedule',
            'tanggal_dijadwalkan' => '2026-12-04',
            'session_type' => 'online',
            'delivery_mode' => 'softcopy',
            'status' => 'batal',
            'audit_reason' => 'Klien internasional meminta penjadwalan ulang',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $bioPsikotesForm->refresh();
        $this->assertEquals('belum_dibooking', $bioPsikotesForm->booking_status);
        $this->assertNull($bioPsikotesForm->booking_id);
        $this->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Emma Psikotes EN');
        $this->get(route('psychotest-bookings.create'))
            ->assertStatus(200)
            ->assertSee('Emma Psikotes EN');

        // 6b. Penjadwalan sesi Konseling pasca-submit (Pra-Nikah) -> sinkron ke Detail Klien & Kalender
        $this->put(route('bookings.update', $praNikahBooking), [
            'client_id' => $praNikahBooking->client_id,
            'kategori' => 'konseling',
            'counseling_type' => 'Konseling Pro - WNI (Umum)',
            'price' => 525000,
            'tanggal_dijadwalkan' => '2026-12-03',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'session_type' => 'tatap_muka',
            'location' => 'Ruang 2133',
            'counselor_id' => $u['counselor1']->id,
            'status' => 'terjadwal_gocal',
            'submitted_card' => 'step-2',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get(route('clients.show', $praNikahBooking->client_id))
            ->assertStatus(200)
            ->assertSee('Konseling Pro - WNI (Umum)')
            ->assertSee('Psikolog Sasa');
        $this->get(route('calendar.index', ['month' => 12, 'year' => 2026]))
            ->assertStatus(200)
            ->assertSee('Kevin PraNikah');

        // 7. Verifikasi 2 Form Psikotes di Antrean Buat Booking Psikotes + Tautan Perusahaan dari Daftar Perusahaan
        $indForm = ClientForm::where('form_type', 'industri')->firstOrFail();
        $nonIndForm = ClientForm::where('form_type', 'non_industri')->firstOrFail();
        $this->assertEquals('belum_dibooking', $indForm->booking_status);
        $this->assertEquals('belum_dibooking', $nonIndForm->booking_status);

        $this->get(route('psychotest-bookings.create'))
            ->assertStatus(200)
            ->assertSee('Dimas Industri 1B')
            ->assertSee('Alya NonIndustri 1B')
            ->assertSee('PT Wings Surya')
            ->assertSee('Reguler / Per-Order (v)')
            ->assertSee('Softcopy (Tanpa Cetak)');

        $storeResp = $this->post(route('psychotest-bookings.store'), [
            'mode' => 'industri',
            'company_id' => $company->id,
            'pic_name' => $company->pic_name,
            'tanggal_dijadwalkan' => '2026-12-01',
            'session_start' => '09:00',
            'session_end' => '12:00',
            'session_type' => 'tatap_muka',
            'location' => 'Ruang 2133',
            'billing_scheme' => 'R',
            'delivery_mode' => 'softcopy',
            'items' => [
                [
                    'service_tier' => 'industri',
                    'service_package_key' => 'long_supervisor_kerja_sama',
                    'quantity' => 1,
                ],
            ],
            'candidates' => [
                [
                    'client_form_id' => $indForm->id,
                    'candidate_name' => 'Dimas Industri 1B',
                    'target_position' => 'Supervisor PPIC',
                    'job_level' => 'Supervisor',
                    'service_item_index' => 0,
                    'assigned_psikolog_id' => $u['counselor1']->id,
                    'assigned_editor_id' => $u['editor']->id,
                ],
            ],
            'tester_ids' => [$u['tester']->id],
        ]);
        $storeResp->assertRedirect()->assertSessionHasNoErrors();

        $indForm->refresh();
        $this->assertEquals('sudah_dibooking', $indForm->booking_status);
        $this->assertNotNull($indForm->booking_id);
        $this->assertEquals('PT Wings Surya', $indForm->company_name);
        $this->assertEquals('PT Wings Surya', $indForm->client->fresh()->company_name);

        // Detail Perusahaan harus langsung menautkan kandidat (Daftar Karyawan) & riwayat Layanan Psikotes
        $this->get(route('companies.show', $company))
            ->assertStatus(200)
            ->assertSee('Dimas Industri 1B')
            ->assertSee('PT Wings Surya');

        // 7b. Booking Psikotes Mode Non-Industri (tanpa perusahaan) untuk Alya NonIndustri 1B
        $nonIndResp = $this->post(route('psychotest-bookings.store'), [
            'mode' => 'non_industri',
            'tanggal_dijadwalkan' => '2026-12-02',
            'session_start' => '09:00',
            'session_end' => '11:00',
            'session_type' => 'online',
            'location' => 'Zoom UC PSC',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'items' => [
                [
                    'service_tier' => 'non_industri_bakat_minat',
                    'service_package_key' => 'short_umum',
                    'quantity' => 1,
                ],
            ],
            'candidates' => [
                [
                    'client_form_id' => $nonIndForm->id,
                    'candidate_name' => 'Alya NonIndustri 1B',
                    'service_item_index' => 0,
                    'assigned_psikolog_id' => $u['counselor1']->id,
                    'assigned_editor_id' => $u['editor']->id,
                ],
            ],
            'tester_ids' => [$u['tester']->id],
        ]);
        $nonIndResp->assertRedirect()->assertSessionHasNoErrors();

        $nonIndForm->refresh();
        $this->assertEquals('sudah_dibooking', $nonIndForm->booking_status);
        $this->assertNotNull($nonIndForm->booking_id);
        $this->get(route('psychotest-bookings.show', $nonIndForm->booking_id))
            ->assertStatus(200)
            ->assertSee('Alya NonIndustri 1B');

        // 7c. Anti-Double-Booking: mencoba membooking ulang formulir kandidat yang sudah dibooking harus ditolak
        $this->post(route('psychotest-bookings.store'), [
            'mode' => 'industri',
            'company_id' => $company->id,
            'tanggal_dijadwalkan' => '2026-12-05',
            'session_type' => 'tatap_muka',
            'billing_scheme' => 'R',
            'delivery_mode' => 'softcopy',
            'items' => [[
                'service_tier' => 'industri',
                'service_package_key' => 'long_supervisor_kerja_sama',
                'quantity' => 1,
            ]],
            'candidates' => [[
                'client_form_id' => $indForm->id,
                'candidate_name' => 'Dimas Industri 1B',
                'service_item_index' => 0,
            ]],
        ])->assertSessionHasErrors('candidates');

        // 7d. Pembatalan Booking Psikotes otomatis mengembalikan status formulir ke belum_dibooking agar bisa dibooking ulang
        $indBookingId = $indForm->booking_id;
        $this->put(route('psychotest-bookings.update-meta', $indBookingId), [
            'section' => 'schedule',
            'tanggal_dijadwalkan' => '2026-12-01',
            'session_type' => 'tatap_muka',
            'delivery_mode' => 'softcopy',
            'status' => 'batal',
            'audit_reason' => 'Perusahaan membatalkan jadwal psikotes sementara',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $indForm->refresh();
        $this->assertEquals('belum_dibooking', $indForm->booking_status);
        $this->assertNull($indForm->booking_id);
        $this->get(route('psychotest-bookings.create'))
            ->assertStatus(200)
            ->assertSee('Dimas Industri 1B');
    }

    public function test_sub_tahap_1c_formulir_klien_management_and_localized_max_validation(): void
    {
        $u = $this->createUsers();

        // 1. Pesan validasi max:* & required pada 6 formulir Indonesia wajib berbahasa Indonesia (bukan default English Laravel)
        $longSuku = str_repeat('JawaTimur-', 12); // 120 karakter (> max:100)
        $dewasaErrResp = $this->withServerVariables(['REMOTE_ADDR' => '10.3.0.1'])
            ->post(route('public.client-form.dewasa.store'), [
                'consent_agree' => 'Setuju',
                'suku_bangsa' => $longSuku,
            ]);
        $dewasaErrResp->assertSessionHasErrors('suku_bangsa');
        $dewasaBag = session('errors')->get('suku_bangsa');
        $this->assertStringContainsString('Isian Suku Bangsa maksimal 100 karakter.', $dewasaBag[0] ?? '');
        $this->assertStringNotContainsString('must not be greater than', $dewasaBag[0] ?? '');

        $praNikahErrResp = $this->withServerVariables(['REMOTE_ADDR' => '10.3.0.2'])
            ->post(route('public.client-form.pra-nikah.store'), [
                'consent_agree' => 'Setuju',
            ]);
        $praNikahErrResp->assertSessionHasErrors('pernikahan_ke');
        $pernikahanKeErr = session('errors')->get('pernikahan_ke')[0] ?? '';
        $this->assertStringContainsString('Kolom Pernikahan Ke- wajib diisi.', $pernikahanKeErr);
        $this->assertStringNotContainsString('field is required', $pernikahanKeErr);

        // 2. Jawaban panjang realistis pada textarea (kelebihan_1, keterangan_sekolah_1, kontak_darurat, jam_tidur) diterima mulus
        $longEssay = str_repeat('Saya terbiasa menyusun prioritas kerja secara terstruktur dan komunikatif bersama tim. ', 4); // ~344 chars
        $this->withServerVariables(['REMOTE_ADDR' => '10.3.0.3'])
            ->post(route('public.client-form.dewasa.store'), [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Clara Panjang 1C',
                'jenis_kelamin' => 'Perempuan',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1996-05-10',
                'urutan_kelahiran' => 'Anak ke-2 dari 4 bersaudara (kakak sudah berkeluarga, dua adik masih kuliah)',
                'alamat' => 'Jl. CitraLand Utara No. 22',
                'phone' => '081399887766',
                'email' => 'clara1c@example.com',
                'agama' => 'Katolik',
                'suku_bangsa' => 'Campuran Jawa - Tionghoa - Manado (lahir dan besar di Surabaya)',
                'pendidikan_terakhir' => 'S1 Psikologi Universitas Ciputra Surabaya',
                'pekerjaan' => 'Senior Human Resources Business Partner di Perusahaan Manufaktur',
                'hobi' => 'Menulis dan berenang',
                'alasan_konseling' => 'Ingin mengelola beban kerja.',
                'kondisi_saat_ini' => 'Cukup stabil namun mudah lelah.',
                'pikiran_negatif' => 'Takut mengecewakan tim.',
                'hal_ingin_ditingkatkan' => 'Asertivitas komunikasi.',
                'karakter_kepribadian' => 'Empatik dan teliti.',
                'jam_tidur' => str_repeat('Tidur sekitar pukul 23.00 dan bangun pukul 05.30, kadang terbangun di tengah malam saat pekerjaan menumpuk. ', 3),
                'relasi_ayah' => 'Baik',
                'relasi_ibu' => 'Sangat dekat',
                'pernah_konseling' => 'Tidak',
                'kontak_darurat' => $longEssay,
                'sumber_info' => ['Yang lain'],
                'sumber_info_lainnya' => str_repeat('Direkomendasikan oleh rekan kerja alumni Universitas Ciputra yang pernah mengikuti konseling di UC PSC. ', 3),
                'preferensi_konseling' => 'Online melalui Zoom',
            ])->assertRedirect()->assertSessionHasNoErrors();

        $this->withServerVariables(['REMOTE_ADDR' => '10.3.0.4'])
            ->post(route('public.client-form.industri.store'), [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Bima Industri 1C',
                'jenis_kelamin' => 'Laki-Laki',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1995-08-17',
                'urutan_kelahiran' => 'Anak ke-1 dari 3 bersaudara',
                'asal_kota' => 'Surabaya',
                'alamat_sekarang' => 'Jl. Dharmahusada Indah 9',
                'phone' => '081399887755',
                'email' => 'bima1c@example.com',
                'agama' => 'Islam',
                'suku_bangsa' => 'Jawa',
                'status_perkawinan' => 'Menikah',
                'pendidikan_terakhir' => 'S1',
                'pekerjaan_saat_ini' => 'Senior Supply Chain & Logistics Coordinator',
                'posisi_dituju' => 'Operations & Supply Chain Manager Wilayah Indonesia Timur',
                'nama_sekolah_1' => 'Institut Teknologi Sepuluh Nopember',
                'kota_sekolah_1' => 'Surabaya',
                'tahun_masuk_sekolah_1' => '2013',
                'tahun_keluar_sekolah_1' => '2017',
                'keterangan_sekolah_1' => $longEssay,
                'ekspektasi_gaji_tunjangan' => 'Rp 15.000.000',
                'kelebihan_1' => $longEssay,
                'kelebihan_2' => $longEssay,
                'kelebihan_3' => $longEssay,
                'kelemahan_1' => $longEssay,
                'kelemahan_2' => $longEssay,
                'kelemahan_3' => $longEssay,
                'hobi' => 'Bersepeda',
                'deskripsi_diri_bebas' => 'Berpengalaman memimpin operasional logistik.',
                'pss_1' => '1', 'pss_2' => '1', 'pss_3' => '2', 'pss_4' => '2', 'pss_5' => '1',
                'pss_6' => '1', 'pss_7' => '2', 'pss_8' => '1', 'pss_9' => '1', 'pss_10' => '1',
            ])->assertRedirect()->assertSessionHasNoErrors();

        $dewasaForm = ClientForm::where('form_type', 'dewasa')->firstOrFail();

        // 3. Halaman /formulir-klien & /formulir-klien/hasil (FORM_DOMAIN link, category switcher, search, modal, PDF)
        config([
            'app.domain' => 'admin.ucpsc.test',
            'app.form_domain' => 'form.ucpsc.test',
        ]);

        $this->actingAs($u['admin']);
        $indexResp = $this->get('http://admin.ucpsc.test/formulir-klien');
        $indexResp->assertStatus(200)
            ->assertSee('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-anak')
            ->assertSee('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa')
            ->assertSee('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-pra-nikah')
            ->assertSee('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-pernikahan')
            ->assertSee('http://form.ucpsc.test/biography-form-english')
            ->assertSee('http://form.ucpsc.test/formulir-riwayat-hidup-non-industri')
            ->assertSee('http://form.ucpsc.test/formulir-riwayat-hidup-industri');

        foreach (['anak', 'dewasa', 'pra_nikah', 'pernikahan', 'biography_en', 'non_industri', 'industri'] as $cat) {
            $this->get("http://admin.ucpsc.test/formulir-klien/hasil?category={$cat}")
                ->assertStatus(200)
                ->assertSee('Daftar Formulir')
                ->assertSee('Download CSV');
        }

        $this->get('http://admin.ucpsc.test/formulir-klien/hasil?category=dewasa&search=Clara')
            ->assertStatus(200)
            ->assertSee('Clara Panjang 1C')
            ->assertSee('Hapus pencarian')
            ->assertDontSee('Bima Industri 1C');

        $industriForm = ClientForm::where('form_type', 'industri')->firstOrFail();
        $industriForm->update(['company_name' => 'PT Wings Surya']);
        $this->get('http://admin.ucpsc.test/formulir-klien/hasil?category=industri&search=Wings')
            ->assertStatus(200)
            ->assertSee('Bima Industri 1C')
            ->assertSee('Hapus pencarian');

        $this->get("http://admin.ucpsc.test/formulir-klien/{$dewasaForm->id}/pdf")
            ->assertStatus(200)
            ->assertSee('Clara Panjang 1C');
    }

    public function test_sub_tahap_2a_incoming_form_notifications_and_followup_status_foundation(): void
    {
        $u = $this->createUsers();
        $company = Company::create([
            'name' => 'PT Notifikasi Uji',
            'category' => 'kerja_sama',
            'email' => 'hr@notifuji.test',
            'phone' => '0315551234',
            'address' => 'Jl. CitraLand No. 1',
            'pic_name' => 'Rina HR',
            'pic_email' => 'rina@notifuji.test',
            'is_active' => true,
        ]);

        // 1. Submit 1 form Konseling (Dewasa) & 1 form Psikotes (Industri)
        $this->withServerVariables(['REMOTE_ADDR' => '10.4.0.1'])->post(route('public.client-form.dewasa.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Dina Notif 2A',
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1997-05-10',
            'urutan_kelahiran' => '1 dari 2',
            'alamat' => 'Jl. CitraLand 2A',
            'phone' => '081244000001',
            'email' => 'dina2a@example.com',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'pendidikan_terakhir' => 'S1',
            'hobi' => 'Membaca',
            'alasan_konseling' => 'Konseling 2A',
            'kondisi_saat_ini' => 'Baik',
            'pikiran_negatif' => 'Cemas',
            'hal_ingin_ditingkatkan' => 'Ketenangan',
            'karakter_kepribadian' => 'Teliti',
            'jam_tidur' => '7 jam',
            'relasi_ayah' => 'Baik',
            'relasi_ibu' => 'Baik',
            'pernah_konseling' => 'Tidak',
            'kontak_darurat' => 'Ibu 081244000099',
            'sumber_info' => ['Instagram'],
            'preferensi_konseling' => 'Online melalui Zoom',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->withServerVariables(['REMOTE_ADDR' => '10.4.0.2'])->post(route('public.client-form.industri.store'), [
            'consent_agree' => 'Setuju',
            'nama_lengkap' => 'Fajar Industri 2A',
            'jenis_kelamin' => 'Laki-Laki',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '1995-03-20',
            'urutan_kelahiran' => '1 dari 2',
            'asal_kota' => 'Surabaya',
            'alamat_sekarang' => 'Jl. CitraLand 2B',
            'phone' => '081244000002',
            'email' => 'fajar2a@example.com',
            'agama' => 'Islam',
            'suku_bangsa' => 'Jawa',
            'status_perkawinan' => 'Belum Menikah',
            'pendidikan_terakhir' => 'S1',
            'posisi_dituju' => 'Staff Finance',
            'nama_sekolah_1' => 'Universitas Ciputra',
            'kota_sekolah_1' => 'Surabaya',
            'tahun_masuk_sekolah_1' => '2013',
            'tahun_keluar_sekolah_1' => '2017',
            'keterangan_sekolah_1' => 'Akuntansi',
            'ekspektasi_gaji_tunjangan' => 'Rp 8.000.000',
            'kelebihan_1' => 'Teliti',
            'kelebihan_2' => 'Disiplin',
            'kelebihan_3' => 'Jujur',
            'kelemahan_1' => 'Perfeksionis',
            'kelemahan_2' => 'Kaku',
            'kelemahan_3' => 'Cemas',
            'hobi' => 'Lari',
            'deskripsi_diri_bebas' => 'Berpengalaman di akuntansi.',
            'pss_1' => '1', 'pss_2' => '1', 'pss_3' => '2', 'pss_4' => '2', 'pss_5' => '1',
            'pss_6' => '1', 'pss_7' => '2', 'pss_8' => '1', 'pss_9' => '1', 'pss_10' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $dewasaForm = ClientForm::where('form_type', 'dewasa')->firstOrFail();
        $indForm = ClientForm::where('form_type', 'industri')->firstOrFail();

        // Status tindak lanjut awal keduanya adalah 'baru'
        $this->assertEquals(ClientForm::FOLLOWUP_BARU, $dewasaForm->followup_status);
        $this->assertEquals('Baru', $dewasaForm->followup_status_label);
        $this->assertEquals(ClientForm::FOLLOWUP_BARU, $indForm->followup_status);

        // Notifikasi in-app dibuat untuk seluruh Admin & Staff (5 akun), TIDAK untuk Psikolog (0)
        $this->assertEquals(2, $u['admin']->unreadFormNotificationsCount());
        $this->assertEquals(2, $u['tester']->unreadFormNotificationsCount());
        $this->assertEquals(2, $u['editor']->unreadFormNotificationsCount());
        $this->assertEquals(0, $u['psikologUser1']->unreadFormNotificationsCount());
        $this->assertEquals(0, $u['psikologUser2']->unreadFormNotificationsCount());
        $this->assertEquals(0, \App\Models\FormNotification::where('user_id', $u['psikologUser1']->id)->count());

        // Idempoten: memanggil notifyNewSubmission ulang tidak membuat notifikasi ganda
        app(\App\Services\IncomingFormNotificationService::class)->notifyNewSubmission($dewasaForm);
        $this->assertEquals(2, $u['admin']->unreadFormNotificationsCount());

        // 2. Status baca bersifat per-user (Admin baca 1 tidak mempengaruhi Staff)
        app(\App\Services\IncomingFormNotificationService::class)->markReadForUser($u['admin'], $dewasaForm->id);
        $this->assertEquals(1, $u['admin']->unreadFormNotificationsCount());
        $this->assertEquals(2, $u['tester']->unreadFormNotificationsCount());

        app(\App\Services\IncomingFormNotificationService::class)->markReadForUser($u['tester']);
        $this->assertEquals(0, $u['tester']->unreadFormNotificationsCount());
        $this->assertEquals(2, $u['editor']->unreadFormNotificationsCount());

        // 3. Transisi manual status tindak lanjut mencatat pelaku & timestamp
        $dewasaForm->markFollowupStatus(ClientForm::FOLLOWUP_KONFIRMASI_JADWAL, $u['tester']->id);
        $dewasaForm->refresh();
        $this->assertEquals(ClientForm::FOLLOWUP_KONFIRMASI_JADWAL, $dewasaForm->followup_status);
        $this->assertEquals('Konfirmasi Jadwal', $dewasaForm->followup_status_label);
        $this->assertEquals($u['tester']->id, $dewasaForm->followed_up_by);
        $this->assertNotNull($dewasaForm->followed_up_at);

        // 4. Auto-sync ke sudah_dibooking saat Admin menjadwalkan Konseling
        $this->actingAs($u['admin']);
        $this->put(route('bookings.update', $dewasaForm->booking), [
            'client_id' => $dewasaForm->client_id,
            'kategori' => 'konseling',
            'tanggal_dijadwalkan' => '2026-12-10',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'counselor_id' => $u['counselor1']->id,
            'status' => 'terjadwal_gocal',
            'submitted_card' => 'step-2',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $dewasaForm->refresh();
        $this->assertEquals(ClientForm::FOLLOWUP_SUDAH_DIBOOKING, $dewasaForm->followup_status);
        $this->assertEquals($u['admin']->id, $dewasaForm->followed_up_by);

        // 5. Auto-sync ke sudah_dibooking saat Admin membuat Booking Psikotes & tandai notifikasi Admin terbaca
        $this->post(route('psychotest-bookings.store'), [
            'mode' => 'industri',
            'company_id' => $company->id,
            'tanggal_dijadwalkan' => '2026-12-12',
            'session_type' => 'tatap_muka',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'items' => [[
                'service_tier' => 'industri',
                'service_package_key' => 'long_staf_kerja_sama',
                'quantity' => 1,
            ]],
            'candidates' => [[
                'client_form_id' => $indForm->id,
                'candidate_name' => 'Fajar Industri 2A',
                'service_item_index' => 0,
                'assigned_psikolog_id' => $u['counselor1']->id,
            ]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $indForm->refresh();
        $this->assertEquals(ClientForm::FOLLOWUP_SUDAH_DIBOOKING, $indForm->followup_status);
        $this->assertEquals(0, $u['admin']->unreadFormNotificationsCount());

        // 6. Pembatalan Booking Psikotes mengembalikan followup_status ke konfirmasi_jadwal
        $this->put(route('psychotest-bookings.update-meta', $indForm->booking_id), [
            'section' => 'schedule',
            'tanggal_dijadwalkan' => '2026-12-12',
            'session_type' => 'tatap_muka',
            'delivery_mode' => 'softcopy',
            'status' => 'batal',
            'audit_reason' => 'Perubahan rencana jadwal dari PIC perusahaan',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $indForm->refresh();
        $this->assertEquals(ClientForm::FOLLOWUP_KONFIRMASI_JADWAL, $indForm->followup_status);
    }

    public function test_sub_tahap_2b_email_notifications_user_opt_out_resend_and_wa_helpers(): void
    {
        $u = $this->createUsers();

        // 1. Toggle preferensi email per-user di /profil-saya (Admin & Staff boleh, Psikolog 403)
        $this->actingAs($u['admin'])
            ->get(route('profile.edit', ['tab' => 'pengaturan']))
            ->assertStatus(200)
            ->assertSee('Notifikasi Email Formulir Masuk');

        $this->actingAs($u['psikologUser1'])
            ->get(route('profile.edit', ['tab' => 'pengaturan']))
            ->assertStatus(200)
            ->assertDontSee('Notifikasi Email Formulir Masuk');

        $this->actingAs($u['psikologUser1'])
            ->put(route('profile.notifications.update'), ['notify_incoming_form_email' => 0])
            ->assertStatus(403);

        // Staff Editor menonaktifkan email notifikasi pribadinya
        $this->actingAs($u['editor'])
            ->put(route('profile.notifications.update'), ['notify_incoming_form_email' => 0])
            ->assertRedirect(route('profile.edit', ['tab' => 'pengaturan']));
        $this->assertFalse($u['editor']->fresh()->wantsIncomingFormEmail());
        auth()->logout();

        // 2. Submit formulir publik pada FORM_DOMAIN: email hanya ke Admin & Staff yang aktif (4 user),
        //    skip editor (opted-out), 0 ke Psikolog, CTA link memakai APP_DOMAIN, Reply-To = email klien
        config([
            'app.domain' => 'admin.ucpsc.test',
            'app.form_domain' => 'form.ucpsc.test',
            'mail.incoming_form_email_enabled' => true,
        ]);
        \Illuminate\Support\Facades\Mail::fake();

        $this->withServerVariables(['REMOTE_ADDR' => '10.5.0.1'])
            ->post('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa', [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Raka Email 2B',
                'jenis_kelamin' => 'Laki-Laki',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1996-08-12',
                'urutan_kelahiran' => '1 dari 2',
                'alamat' => 'Jl. CitraLand Email 2B',
                'phone' => '081255667788',
                'email' => 'raka.2b@example.com',
                'agama' => 'Islam',
                'suku_bangsa' => 'Jawa',
                'pendidikan_terakhir' => 'S1',
                'hobi' => 'Membaca',
                'alasan_konseling' => 'Uji notifikasi email',
                'kondisi_saat_ini' => 'Baik',
                'pikiran_negatif' => 'Tidak ada',
                'hal_ingin_ditingkatkan' => 'Fokus',
                'karakter_kepribadian' => 'Tenang',
                'jam_tidur' => '7 jam',
                'relasi_ayah' => 'Baik',
                'relasi_ibu' => 'Baik',
                'pernah_konseling' => 'Tidak',
                'kontak_darurat' => 'Ibu 081200009999',
                'sumber_info' => ['Instagram'],
                'preferensi_konseling' => 'Online melalui Zoom',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $form = ClientForm::where('client_name', 'Raka Email 2B')->firstOrFail();

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\IncomingClientFormMail::class, 4);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\IncomingClientFormMail::class, function (\App\Mail\IncomingClientFormMail $mail) use ($u, $form) {
            if (!$mail->hasTo($u['admin']->email)) {
                return false;
            }
            $html = $mail->render();
            return $mail->hasReplyTo('raka.2b@example.com')
                && str_contains($mail->portalDetailUrl, 'http://admin.ucpsc.test/')
                && !str_contains($mail->portalDetailUrl, 'form.ucpsc.test')
                && str_contains($html, $form->ticket_number)
                && str_contains($html, 'https://wa.me/6281255667788');
        });
        \Illuminate\Support\Facades\Mail::assertNotSent(\App\Mail\IncomingClientFormMail::class, fn ($m) => $m->hasTo($u['editor']->email));
        \Illuminate\Support\Facades\Mail::assertNotSent(\App\Mail\IncomingClientFormMail::class, fn ($m) => $m->hasTo($u['psikologUser1']->email));

        // Cek pencatatan status email pada form_notifications (sent vs skipped)
        $adminNotif = \App\Models\FormNotification::where('client_form_id', $form->id)->where('user_id', $u['admin']->id)->firstOrFail();
        $editorNotif = \App\Models\FormNotification::where('client_form_id', $form->id)->where('user_id', $u['editor']->id)->firstOrFail();
        $this->assertEquals(\App\Models\FormNotification::EMAIL_SENT, $adminNotif->email_status);
        $this->assertNotNull($adminNotif->emailed_at);
        $this->assertEquals(\App\Models\FormNotification::EMAIL_SKIPPED, $editorNotif->email_status);
        $this->assertNull($editorNotif->emailed_at);

        // Idempoten: pemanggilan ulang tidak mengirim email ganda
        app(\App\Services\IncomingFormNotificationService::class)->notifyNewSubmission($form);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\IncomingClientFormMail::class, 4);

        // 3. Simulasi exception SMTP nyata saat pengiriman -> submit klien tetap sukses 302,
        //    notifikasi in-app tetap tercipta, email_status tercatat 'failed' + email_error, lalu pulih saat Kirim Ulang
        $originalMailManager = app('mail.manager');
        \Illuminate\Support\Facades\Mail::shouldReceive('to')
            ->andThrow(new \RuntimeException('SMTP connection refused'));

        $this->withServerVariables(['REMOTE_ADDR' => '10.5.0.9'])
            ->post('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa', [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Budi SmtpFail 2B',
                'jenis_kelamin' => 'Laki-Laki',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1994-11-05',
                'urutan_kelahiran' => '1 dari 2',
                'alamat' => 'Jl. CitraLand Fail',
                'phone' => '081299112233',
                'email' => 'budi.fail@example.com',
                'agama' => 'Islam',
                'suku_bangsa' => 'Jawa',
                'pendidikan_terakhir' => 'S1',
                'hobi' => 'Lari',
                'alasan_konseling' => 'Uji resilient SMTP error',
                'kondisi_saat_ini' => 'Baik',
                'pikiran_negatif' => 'Tidak ada',
                'hal_ingin_ditingkatkan' => 'Fokus',
                'karakter_kepribadian' => 'Tenang',
                'jam_tidur' => '7 jam',
                'relasi_ayah' => 'Baik',
                'relasi_ibu' => 'Baik',
                'pernah_konseling' => 'Tidak',
                'kontak_darurat' => 'Ibu 081200001234',
                'sumber_info' => ['Instagram'],
                'preferensi_konseling' => 'Online melalui Zoom',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $failedForm = ClientForm::where('client_name', 'Budi SmtpFail 2B')->firstOrFail();
        $failedAdminNotif = \App\Models\FormNotification::where('client_form_id', $failedForm->id)
            ->where('user_id', $u['admin']->id)
            ->firstOrFail();
        $this->assertEquals(\App\Models\FormNotification::EMAIL_FAILED, $failedAdminNotif->email_status);
        $this->assertStringContainsString('SMTP connection refused', (string) $failedAdminNotif->email_error);

        // Pulihkan Mail::fake() lalu jalankan Kirim Ulang -> 4 akun aktif berubah ke 'sent', editor tetap 'skipped'
        app()->instance('mail.manager', $originalMailManager);
        \Illuminate\Support\Facades\Mail::swap($originalMailManager);
        \Illuminate\Support\Facades\Mail::fake();
        $resendSummary = app(\App\Services\IncomingFormNotificationService::class)->resendEmailsForForm($failedForm, true);
        $this->assertEquals(4, $resendSummary['sent']);
        $this->assertEquals(1, $resendSummary['skipped']);
        $this->assertEquals(0, $resendSummary['failed']);
        $this->assertEquals(\App\Models\FormNotification::EMAIL_SENT, $failedAdminNotif->fresh()->email_status);
        $this->assertNull($failedAdminNotif->fresh()->email_error);

        // 4. Saklar global INCOMING_FORM_EMAIL_ENABLED=false menahan seluruh email namun tetap buat notifikasi in-app
        \Illuminate\Support\Facades\Mail::fake();
        config(['mail.incoming_form_email_enabled' => false]);
        $this->withServerVariables(['REMOTE_ADDR' => '10.5.0.2'])
            ->post('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa', [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Sinta GlobalOff 2B',
                'jenis_kelamin' => 'Perempuan',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1998-02-14',
                'urutan_kelahiran' => '1 dari 1',
                'alamat' => 'Jl. CitraLand Off',
                'phone' => '081377889900',
                'email' => 'sinta.off@example.com',
                'agama' => 'Islam',
                'suku_bangsa' => 'Jawa',
                'pendidikan_terakhir' => 'S1',
                'hobi' => 'Menulis',
                'alasan_konseling' => 'Uji global off',
                'kondisi_saat_ini' => 'Baik',
                'pikiran_negatif' => 'Tidak ada',
                'hal_ingin_ditingkatkan' => 'Fokus',
                'karakter_kepribadian' => 'Tenang',
                'jam_tidur' => '7 jam',
                'relasi_ayah' => 'Baik',
                'relasi_ibu' => 'Baik',
                'pernah_konseling' => 'Tidak',
                'kontak_darurat' => 'Ayah 081300001111',
                'sumber_info' => ['Instagram'],
                'preferensi_konseling' => 'Offline di UCPSC',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        \Illuminate\Support\Facades\Mail::assertNothingSent();
        $offForm = ClientForm::where('client_name', 'Sinta GlobalOff 2B')->firstOrFail();
        $this->assertEquals(
            \App\Models\FormNotification::EMAIL_SKIPPED,
            \App\Models\FormNotification::where('client_form_id', $offForm->id)->where('user_id', $u['admin']->id)->value('email_status')
        );

        // 5. Helper tombol cepat WhatsApp (normalisasi digit, bahasa ID/EN, & koordinasi tim)
        $this->assertEquals('6281234567890', ClientForm::normalizeWhatsappDigits('0812-3456-7890'));
        $this->assertEquals('6281399998888', ClientForm::normalizeWhatsappDigits('+62 813 9999 8888'));
        $this->assertNull(ClientForm::normalizeWhatsappDigits('12345'));
        $this->assertStringStartsWith('https://wa.me/6281255667788?text=', (string) $form->client_whatsapp_url);
        $this->assertStringStartsWith('https://wa.me/?text=', $form->team_coordination_whatsapp_url);
    }

    public function test_sub_tahap_2c_notification_bell_api_and_incoming_form_log_page(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        config([
            'app.domain' => 'admin.ucpsc.test',
            'app.form_domain' => 'form.ucpsc.test',
            'mail.incoming_form_email_enabled' => true,
        ]);

        $u = $this->createUsers();

        // 1. Submit 2 formulir publik berbeda (Dewasa & Non-Industri) agar terbentuk notifikasi untuk Admin & Staff
        $this->withServerVariables(['REMOTE_ADDR' => '10.6.0.1'])
            ->post('http://form.ucpsc.test/formulir-riwayat-hidup-konseling-dewasa', [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Alya Notif 2C',
                'jenis_kelamin' => 'Perempuan',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1997-04-12',
                'urutan_kelahiran' => '1 dari 2',
                'alamat' => 'Jl. CitraLand 2C',
                'phone' => '081244556677',
                'email' => 'alya.2c@example.com',
                'agama' => 'Islam',
                'suku_bangsa' => 'Jawa',
                'pendidikan_terakhir' => 'S1',
                'hobi' => 'Membaca',
                'alasan_konseling' => 'Konsultasi karier',
                'kondisi_saat_ini' => 'Cukup baik',
                'pikiran_negatif' => 'Tidak ada',
                'hal_ingin_ditingkatkan' => 'Kepercayaan diri',
                'karakter_kepribadian' => 'Analitis',
                'jam_tidur' => '7 jam',
                'relasi_ayah' => 'Baik',
                'relasi_ibu' => 'Baik',
                'pernah_konseling' => 'Tidak',
                'kontak_darurat' => 'Ibu 081200001122',
                'sumber_info' => ['Instagram'],
                'preferensi_konseling' => 'Online melalui Zoom',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->withServerVariables(['REMOTE_ADDR' => '10.6.0.2'])
            ->post('http://form.ucpsc.test/formulir-riwayat-hidup-non-industri', [
                'consent_agree' => 'Setuju',
                'nama_lengkap' => 'Bagas NonInd 2C',
                'jenis_kelamin' => 'Laki-Laki',
                'tempat_lahir' => 'Sidoarjo',
                'tanggal_lahir' => '2003-09-20',
                'urutan_kelahiran' => '2 dari 2',
                'alamat_sekarang' => 'Jl. Raya UC 2C',
                'asal_kota' => 'Sidoarjo',
                'phone' => '081344556688',
                'email' => 'bagas.2c@example.com',
                'agama' => 'Kristen',
                'suku_bangsa' => 'Jawa',
                'pendidikan_terakhir' => 'SMA',
                'riwayat_pendidikan_formal' => 'SMA Negeri 1 Sidoarjo',
                'kelebihan_diri' => 'Tekun',
                'kekurangan_diri' => 'Perfeksionis',
                'cita_cita' => 'Dokter',
                'tujuan_asesmen' => 'Minat bakat',
                'kontak_darurat' => 'Ayah 081300001133',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $formDewasa = ClientForm::where('client_name', 'Alya Notif 2C')->firstOrFail();
        $formNonInd = ClientForm::where('client_name', 'Bagas NonInd 2C')->firstOrFail();

        // 2. Admin dapat mengakses Log Formulir Masuk, melihat 5 kartu status, menu sidebar, lonceng topbar,
        //    auto-refresh signature, filter, dan sorting 3-mode
        $this->actingAs($u['admin'])
            ->get('http://admin.ucpsc.test/log-formulir-masuk')
            ->assertStatus(200)
            ->assertSee('Log Formulir Masuk')
            ->assertSee('Sudah Dibaca')
            ->assertSee('ucpsc-notification-bell-btn', false)
            ->assertSee("'\\/api\\/latest-form-signature'", false)
            ->assertSee('Alya Notif 2C')
            ->assertSee('Bagas NonInd 2C')
            ->assertSee($formDewasa->ticket_number)
            ->assertSee($formNonInd->ticket_number);

        // Filter form_type & search
        $this->actingAs($u['admin'])
            ->get('http://admin.ucpsc.test/log-formulir-masuk?form_type=non_industri&search=Bagas')
            ->assertStatus(200)
            ->assertSee('Bagas NonInd 2C')
            ->assertDontSee('Alya Notif 2C');

        // Sorting asc & desc berjalan tanpa error
        $this->actingAs($u['admin'])
            ->get('http://admin.ucpsc.test/log-formulir-masuk?sort=client_name&dir=asc')
            ->assertStatus(200)
            ->assertSeeInOrder(['Alya Notif 2C', 'Bagas NonInd 2C']);

        $this->actingAs($u['admin'])
            ->get('http://admin.ucpsc.test/log-formulir-masuk?sort=client_name&dir=desc')
            ->assertStatus(200)
            ->assertSeeInOrder(['Bagas NonInd 2C', 'Alya Notif 2C']);

        // 3. Staff juga dapat mengakses Log Formulir Masuk & melihat lonceng topbar
        $this->actingAs($u['tester'])
            ->get('http://admin.ucpsc.test/log-formulir-masuk')
            ->assertStatus(200)
            ->assertSee('ucpsc-notification-bell-btn', false)
            ->assertSee('Alya Notif 2C');

        // 4. Psikolog diblokir 403 di seluruh endpoint notifikasi & log, dan tidak melihat menu/lonceng di dashboard
        $adminNotifDewasa = \App\Models\FormNotification::where('user_id', $u['admin']->id)
            ->where('client_form_id', $formDewasa->id)
            ->firstOrFail();

        $this->actingAs($u['psikologUser1'])
            ->get('http://admin.ucpsc.test/dashboard')
            ->assertStatus(200)
            ->assertDontSee('ucpsc-notification-bell-btn', false)
            ->assertDontSee('Log Formulir Masuk');

        $this->actingAs($u['psikologUser1'])
            ->get('http://admin.ucpsc.test/log-formulir-masuk')
            ->assertStatus(403);
        $this->actingAs($u['psikologUser1'])
            ->getJson('http://admin.ucpsc.test/api/notifikasi-formulir')
            ->assertStatus(403);
        $this->actingAs($u['psikologUser1'])
            ->postJson('http://admin.ucpsc.test/api/notifikasi-formulir/baca-semua')
            ->assertStatus(403);
        $this->actingAs($u['psikologUser1'])
            ->postJson("http://admin.ucpsc.test/api/notifikasi-formulir/{$adminNotifDewasa->id}/baca")
            ->assertStatus(403);
        $this->actingAs($u['psikologUser1'])
            ->patch("http://admin.ucpsc.test/log-formulir-masuk/{$formDewasa->id}/status", ['followup_status' => 'konfirmasi_jadwal'])
            ->assertStatus(403);
        $this->actingAs($u['psikologUser1'])
            ->post("http://admin.ucpsc.test/log-formulir-masuk/{$formDewasa->id}/kirim-ulang-email")
            ->assertStatus(403);

        // 5. Polling Lonceng Notifikasi Admin -> 2 unread, URL relatif (aman untuk LAN/multi-host) + parameter ?open=
        $pollResp = $this->actingAs($u['admin'])
            ->getJson('http://admin.ucpsc.test/api/notifikasi-formulir')
            ->assertStatus(200)
            ->assertJson(['unread_count' => 2]);
        $pollItems = $pollResp->json('items');
        $this->assertCount(2, $pollItems);
        $this->assertStringStartsWith('/log-formulir-masuk?', (string) $pollItems[0]['target_url']);
        $this->assertStringContainsString('open=', (string) $pollItems[0]['target_url']);
        $this->assertStringStartsWith('/api/notifikasi-formulir/', (string) $pollItems[0]['mark_read_url']);

        // Staff tidak boleh menandai dibaca milik Admin (403)
        $this->actingAs($u['tester'])
            ->postJson("http://admin.ucpsc.test/api/notifikasi-formulir/{$adminNotifDewasa->id}/baca")
            ->assertStatus(403);

        // Admin menandai 1 notifikasi dibaca -> respon mengembalikan followup_status terbaru untuk sinkronisasi Modal/Tabel
        $this->actingAs($u['admin'])
            ->postJson("http://admin.ucpsc.test/api/notifikasi-formulir/{$adminNotifDewasa->id}/baca")
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'unread_count' => 1,
                'followup_status' => ClientForm::FOLLOWUP_SUDAH_DIBACA,
                'followup_status_label' => 'Sudah Dibaca',
                'followed_up_by_name' => $u['admin']->name,
            ]);

        $this->assertNotNull($adminNotifDewasa->fresh()->read_at);
        $this->assertEquals(ClientForm::FOLLOWUP_SUDAH_DIBACA, $formDewasa->fresh()->followup_status);

        // Tandai semua dibaca untuk Admin -> unread Admin = 0, unread Staff tetap 2 (independen per akun)
        $this->actingAs($u['admin'])
            ->postJson('http://admin.ucpsc.test/api/notifikasi-formulir/baca-semua')
            ->assertStatus(200)
            ->assertJson(['success' => true, 'unread_count' => 0]);

        $this->assertEquals(0, $u['admin']->unreadFormNotificationsCount());
        $this->assertEquals(2, $u['tester']->unreadFormNotificationsCount());

        // 6. Update status tindak lanjut & catatan internal dari Modal Log Formulir Masuk
        //    (harus mencatat tepat 1 log aktivitas incoming_form.followup_updated tanpa duplikasi client_form.updated)
        \App\Models\UserActivityLog::query()->delete();
        $this->actingAs($u['tester'])
            ->patch("http://admin.ucpsc.test/log-formulir-masuk/{$formNonInd->id}/status", [
                'followup_status' => ClientForm::FOLLOWUP_KONFIRMASI_JADWAL,
                'admin_notes' => 'Sudah hubungi klien via WA, menunggu konfirmasi hari Kamis.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals(1, \App\Models\UserActivityLog::where('action', 'incoming_form.followup_updated')->count());
        $this->assertEquals(0, \App\Models\UserActivityLog::where('action', 'client_form.updated')->count());

        $formNonInd->refresh();
        $this->assertEquals(ClientForm::FOLLOWUP_KONFIRMASI_JADWAL, $formNonInd->followup_status);
        $this->assertEquals($u['tester']->id, $formNonInd->followed_up_by);
        $this->assertEquals('Sudah hubungi klien via WA, menunggu konfirmasi hari Kamis.', $formNonInd->admin_notes);
        // Notifikasi Staff untuk form tersebut ikut tertandai dibaca otomatis -> sisa 1 unread untuk Staff
        $this->assertEquals(1, $u['tester']->unreadFormNotificationsCount());

        // 7. Tombol Kirim Ulang Email di Modal muncul untuk status failed/pending dan memulihkan pengiriman
        $adminNotifNonInd = \App\Models\FormNotification::where('user_id', $u['admin']->id)
            ->where('client_form_id', $formNonInd->id)
            ->firstOrFail();
        $adminNotifNonInd->update([
            'email_status' => \App\Models\FormNotification::EMAIL_PENDING,
            'email_error' => null,
            'emailed_at' => null,
        ]);

        // Status pending memicu has_failed_email=true di payload halaman Log Formulir Masuk
        $this->actingAs($u['admin'])
            ->get('http://admin.ucpsc.test/log-formulir-masuk?search=' . $formNonInd->ticket_number)
            ->assertStatus(200)
            ->assertViewHas('modalPayloads', fn ($payloads) => ($payloads[$formNonInd->id]['has_failed_email'] ?? false) === true);

        $adminNotifNonInd->update([
            'email_status' => \App\Models\FormNotification::EMAIL_FAILED,
            'email_error' => 'Temporary timeout',
            'emailed_at' => null,
        ]);

        \Illuminate\Support\Facades\Mail::fake();
        $this->actingAs($u['admin'])
            ->post("http://admin.ucpsc.test/log-formulir-masuk/{$formNonInd->id}/kirim-ulang-email")
            ->assertRedirect()
            ->assertSessionHas('success');

        $adminNotifNonInd->refresh();
        $this->assertEquals(\App\Models\FormNotification::EMAIL_SENT, $adminNotifNonInd->email_status);
        $this->assertNull($adminNotifNonInd->email_error);
        $this->assertNotNull($adminNotifNonInd->emailed_at);

        // 8. Sinkronisasi tautan email 2B ke Log Formulir Masuk (?search=...&open=...) & rute psikotes
        $mail = new \App\Mail\IncomingClientFormMail($formDewasa, $u['admin']);
        $this->assertStringContainsString('http://admin.ucpsc.test/log-formulir-masuk?', $mail->incomingLogUrl);
        $this->assertStringContainsString('open=' . $formDewasa->id, $mail->incomingLogUrl);
        $this->assertStringContainsString($mail->incomingLogUrl, html_entity_decode($mail->render(), ENT_QUOTES, 'UTF-8'));

        $psyBooking = Booking::create([
            'client_id' => $formNonInd->client_id,
            'kategori' => 'psikotes',
            'status' => 'baru',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->addDays(2)->toDateString(),
        ]);
        $formNonInd->update(['booking_id' => $psyBooking->id]);
        $psyMail = new \App\Mail\IncomingClientFormMail($formNonInd->fresh(), $u['admin']);
        $this->assertStringContainsString("http://admin.ucpsc.test/layanan-psikotes/{$psyBooking->id}", $psyMail->portalDetailUrl);

        // 9. Regresi QA 2D: background polling (latest-form-signature & notifikasi-formulir) tidak boleh
        //    menghanguskan flash toast session('success'), dan query ?open= tidak boleh bocor ke tautan sort/reset
        $this->actingAs($u['admin'])
            ->from('http://admin.ucpsc.test/log-formulir-masuk?search=' . $formDewasa->ticket_number)
            ->patch("http://admin.ucpsc.test/log-formulir-masuk/{$formDewasa->id}/status", [
                'followup_status' => ClientForm::FOLLOWUP_KONFIRMASI_JADWAL,
                'admin_notes' => 'Uji ketahanan flash toast terhadap polling',
            ])
            ->assertRedirect();

        // Simulasikan 2 request polling in-flight tepat sebelum browser memuat halaman hasil redirect
        $this->actingAs($u['admin'])->getJson('http://admin.ucpsc.test/api/latest-form-signature')->assertStatus(200);
        $this->actingAs($u['admin'])->getJson('http://admin.ucpsc.test/api/notifikasi-formulir')->assertStatus(200);

        $redirectedResp = $this->actingAs($u['admin'])
            ->get("http://admin.ucpsc.test/log-formulir-masuk?search={$formDewasa->ticket_number}&open={$formDewasa->id}")
            ->assertStatus(200)
            ->assertSee("Status tindak lanjut {$formDewasa->ticket_number} diperbarui menjadi Konfirmasi Jadwal.");
        $this->assertStringNotContainsString("open={$formDewasa->id}", $redirectedResp->getContent());
    }
}
