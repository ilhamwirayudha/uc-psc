<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Counselor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingServiceSeparationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Client $counselingClient;
    private Client $psychotestClient;
    private Counselor $counselor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Booking Test',
            'email' => 'admin@booking.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->counselor = Counselor::create([
            'name' => 'Konselor Handal',
            'status' => 'active',
        ]);

        $this->counselingClient = Client::create([
            'name' => 'Klien Konseling Khusus',
            'service_type' => 'konseling',
            'jenis' => 'individu',
            'phone' => '081111111111',
            'email' => 'konseling@client.test',
            'source' => 'whatsapp',
            'status' => 'assigned',
            'created_by' => $this->admin->id,
        ]);

        $this->psychotestClient = Client::create([
            'name' => 'PT Klien Psikotes Maju',
            'service_type' => 'psikotes',
            'jenis' => 'industri',
            'phone' => '082222222222',
            'email' => 'psikotes@client.test',
            'source' => 'whatsapp',
            'status' => 'assigned',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_counseling_page_loads_and_scopes_properly(): void
    {
        $this->actingAs($this->admin);

        $bookingKonseling = Booking::create([
            'client_id' => $this->counselingClient->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'baru',
            'counselor_id' => $this->counselor->id,
        ]);

        $bookingPsikotes = Booking::create([
            'client_id' => $this->psychotestClient->id,
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'baru',
        ]);

        $response = $this->get(route('bookings.counseling'));
        $response->assertStatus(200);
        $response->assertSee('Layanan Konseling');
        $this->assertCount(1, $response->viewData('counselingBookings'));
        $this->assertEquals($bookingKonseling->id, $response->viewData('counselingBookings')->first()->id);
    }

    public function test_psychotest_page_loads_and_scopes_properly(): void
    {
        $this->actingAs($this->admin);

        $bookingKonseling = Booking::create([
            'client_id' => $this->counselingClient->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'baru',
            'counselor_id' => $this->counselor->id,
        ]);

        $bookingPsikotes = Booking::create([
            'client_id' => $this->psychotestClient->id,
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'baru',
        ]);

        $response = $this->get(route('bookings.psychotest'));
        $response->assertStatus(200);
        $response->assertSee('Layanan Psikotes');
        $this->assertCount(1, $response->viewData('psikotesBookings'));
        $this->assertEquals($bookingPsikotes->id, $response->viewData('psikotesBookings')->first()->id);
    }

    public function test_legacy_bookings_index_route_serves_counseling(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('bookings.index'));
        $response->assertStatus(200);
        $response->assertSee('Layanan Konseling');
    }

    public function test_store_booking_redirects_to_correct_service_page(): void
    {
        $this->actingAs($this->admin);

        // Store konseling
        $responseKonseling = $this->post(route('bookings.store'), [
            'client_id' => $this->counselingClient->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'baru',
            'counselor_id' => $this->counselor->id,
        ]);
        $responseKonseling->assertRedirect(route('bookings.counseling'));

        // Store psikotes
        $responsePsikotes = $this->post(route('bookings.store'), [
            'client_id' => $this->psychotestClient->id,
            'kategori' => 'psikotes',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'baru',
        ]);
        $responsePsikotes->assertRedirect(route('bookings.psychotest'));
    }

    public function test_counseling_modal_mutations_preserve_active_tab_and_filters(): void
    {
        $this->actingAs($this->admin);

        // 1. Store dari modal pada tab belum_dibooking (Formulir Masuk) dengan notes kosong
        $storeResp = $this->from(route('bookings.counseling', ['tab' => 'belum_dibooking']))
            ->post(route('bookings.store'), [
                'from_modal' => '1',
                'return_tab' => 'belum_dibooking',
                'client_id' => $this->counselingClient->id,
                'kategori' => 'konseling',
                'session_type' => 'online',
                'location' => 'Zoom Room A',
                'tanggal_booking_dibuat' => now()->toDateString(),
                'status' => 'data_masuk',
            ]);
        $storeResp->assertRedirect(route('bookings.counseling', ['tab' => 'belum_dibooking']));

        $booking = Booking::where('client_id', $this->counselingClient->id)->latest('id')->firstOrFail();
        $this->assertNull($booking->notes);

        // 2. Update dari modal pada tab menunggu_jadwal (disertai filter bulan aktif)
        $updateResp = $this->from(route('bookings.counseling', ['tab' => 'menunggu_jadwal', 'month' => '2026-11']))
            ->put(route('bookings.update', $booking), [
                'from_modal' => '1',
                'return_tab' => 'menunggu_jadwal',
                'counselor_id' => $this->counselor->id,
                'tanggal_dijadwalkan' => '2026-11-30',
                'session_start' => '10:00',
                'session_end' => '11:00',
                'status' => 'menunggu_konfirmasi',
            ]);
        $updateResp->assertRedirect(route('bookings.counseling', ['tab' => 'menunggu_jadwal', 'month' => '2026-11']));

        // 3. Quick Action dari modal pada tab terbooking
        $quickResp = $this->from(route('bookings.counseling', ['tab' => 'terbooking']))
            ->post(route('bookings.quick-action', $booking), [
                'from_modal' => '1',
                'return_tab' => 'terbooking',
                'action' => 'mark_base_paid',
            ]);
        $quickResp->assertRedirect(route('bookings.counseling', ['tab' => 'terbooking']));

        // 4. Delete dari modal pada tab menunggu_jadwal (tidak boleh jatuh ke tab default)
        $deleteResp = $this->from(route('bookings.counseling', ['tab' => 'menunggu_jadwal']))
            ->delete(route('bookings.destroy', $booking), [
                'from_modal' => '1',
                'return_tab' => 'menunggu_jadwal',
                'audit_reason' => 'Pengujian hapus booking menjaga tab aktif',
            ]);
        $deleteResp->assertRedirect(route('bookings.counseling', ['tab' => 'menunggu_jadwal']));
    }

    public function test_unpaid_counseling_package_switch_does_not_require_audit_reason_while_paid_still_does(): void
    {
        $this->actingAs($this->admin);

        $booking = Booking::create([
            'client_id' => $this->counselingClient->id,
            'kategori' => 'konseling',
            'counseling_type' => 'Konseling Reguler - Online - WNI - Umum',
            'service_package_name' => 'Konseling Reguler - Online - WNI - Umum',
            'price' => 250000,
            'billing_scheme' => 'v',
            'payment_workflow_status' => 'menunggu_bayar',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'data_masuk',
        ]);

        // Ganti paket Umum (250.000) -> Kerja Sama (187.500) saat Belum Bayar: langsung berhasil tanpa audit_reason
        $resp = $this->from(route('bookings.counseling', ['tab' => 'menunggu_jadwal']))
            ->put(route('bookings.update', $booking), [
                'from_modal' => '1',
                'return_tab' => 'menunggu_jadwal',
                'require_counseling_package' => '1',
                'client_id' => $this->counselingClient->id,
                'kategori' => 'konseling',
                'counseling_type' => 'Konseling Reguler - Online - WNI - Kerja Sama',
                'price' => 187500,
                'overtime_price' => 187500,
                'billing_scheme' => 'v',
                'payment_workflow_status' => 'menunggu_bayar',
                'status' => 'data_masuk',
            ]);
        $resp->assertRedirect(route('bookings.counseling', ['tab' => 'menunggu_jadwal']));
        $resp->assertSessionHasNoErrors();
        $booking->refresh();
        $this->assertEquals('Konseling Reguler - Online - WNI - Kerja Sama', $booking->service_package_name);
        $this->assertEquals(187500, (float) $booking->price);

        // Jika paket tidak berubah namun nominal final diturunkan manual, tetap wajib audit_reason
        $manualDiscountResp = $this->from(route('bookings.counseling', ['tab' => 'menunggu_jadwal']))
            ->put(route('bookings.update', $booking), [
                'from_modal' => '1',
                'return_tab' => 'menunggu_jadwal',
                'require_counseling_package' => '1',
                'client_id' => $this->counselingClient->id,
                'kategori' => 'konseling',
                'counseling_type' => 'Konseling Reguler - Online - WNI - Kerja Sama',
                'price' => 187500,
                'final_price' => 150000,
                'billing_scheme' => 'v',
                'payment_workflow_status' => 'menunggu_bayar',
                'status' => 'data_masuk',
            ]);
        $manualDiscountResp->assertSessionHasErrors('audit_reason');

        // Paket Layanan kosong saat require_counseling_package=1 wajib ditolak validasi (Opsi B)
        $emptyPkgResp = $this->from(route('bookings.counseling', ['tab' => 'menunggu_jadwal']))
            ->put(route('bookings.update', $booking), [
                'from_modal' => '1',
                'return_tab' => 'menunggu_jadwal',
                'require_counseling_package' => '1',
                'client_id' => $this->counselingClient->id,
                'kategori' => 'konseling',
                'counseling_type' => '',
                'price' => '',
                'overtime_price' => '',
                'billing_scheme' => 'v',
                'payment_workflow_status' => 'menunggu_bayar',
                'status' => 'data_masuk',
            ]);
        $emptyPkgResp->assertSessionHasErrors('counseling_type');
        $booking->refresh();
        $this->assertEquals('Konseling Reguler - Online - WNI - Kerja Sama', $booking->service_package_name);
        $this->assertEquals(187500, (float) $booking->price);

        // Jika booking sudah Lunas, ganti paket yang mengubah tarif tetap wajib audit_reason
        $booking->update(['payment_workflow_status' => 'lunas', 'paid_at' => now()]);
        $paidResp = $this->from(route('bookings.counseling', ['tab' => 'selesai']))
            ->put(route('bookings.update', $booking), [
                'from_modal' => '1',
                'return_tab' => 'selesai',
                'require_counseling_package' => '1',
                'client_id' => $this->counselingClient->id,
                'kategori' => 'konseling',
                'counseling_type' => 'Konseling Reguler - Online - WNI - Umum',
                'price' => 250000,
                'overtime_price' => 250000,
                'billing_scheme' => 'v',
                'payment_workflow_status' => 'lunas',
                'status' => 'data_masuk',
            ]);
        $paidResp->assertSessionHasErrors('audit_reason');
    }

    public function test_counseling_overtime_auto_activates_and_updates_overtime_payment_status(): void
    {
        $this->actingAs($this->admin);

        $booking = Booking::create([
            'client_id' => $this->counselingClient->id,
            'counselor_id' => $this->counselor->id,
            'kategori' => 'konseling',
            'service_package_name' => 'Konseling Reguler - Offline - WNI - Umum',
            'price' => 350000,
            'overtime_price' => 350000,
            'billing_scheme' => 'v',
            'payment_workflow_status' => 'lunas',
            'paid_at' => now(),
            'overtime_payment_status' => 'tidak_ada',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->addDay()->toDateString(),
            'session_start' => '11:55',
            'status' => 'terjadwal_gocal',
        ]);

        // 1. Durasi 120 menit (1 blok OT) walau masih terjadwal / sedang berjalan -> otomatis aktif OT & status menunggu_nota
        $this->put(route('bookings.update', $booking), [
            'from_modal' => '1',
            'return_tab' => 'sedang_berjalan',
            'client_id' => $this->counselingClient->id,
            'kategori' => 'konseling',
            'counselor_id' => $this->counselor->id,
            'tanggal_dijadwalkan' => now()->addDay()->toDateString(),
            'start_time' => '11:55',
            'end_time' => '13:55',
            'overtime_payment_status' => 'tidak_ada',
            'status' => 'terjadwal_gocal',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertTrue($booking->is_overtime);
        $this->assertEquals(1, $booking->overtime_units);
        $this->assertEquals(60, $booking->overtime_minutes);
        $this->assertEquals('menunggu_nota', $booking->overtime_payment_status);

        // 2. Durasi 180 menit (2 blok OT) -> overtime_units = 2
        $this->put(route('bookings.update', $booking), [
            'from_modal' => '1',
            'return_tab' => 'sedang_berjalan',
            'client_id' => $this->counselingClient->id,
            'kategori' => 'konseling',
            'counselor_id' => $this->counselor->id,
            'tanggal_dijadwalkan' => now()->addDay()->toDateString(),
            'start_time' => '11:55',
            'end_time' => '14:55',
            'overtime_payment_status' => 'menunggu_bayar',
            'overtime_finance_invoice_number' => 'INV-OT-2026-001',
            'overtime_va_number' => '988001239999',
            'status' => 'terjadwal_gocal',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertTrue($booking->is_overtime);
        $this->assertEquals(2, $booking->overtime_units);
        $this->assertEquals(120, $booking->overtime_minutes);
        $this->assertEquals('menunggu_bayar', $booking->overtime_payment_status);
        $this->assertEquals('INV-OT-2026-001', $booking->overtime_finance_invoice_number);
        $this->assertEquals('988001239999', $booking->overtime_va_number);

        // 3. Kembali ke 60 menit (tidak overtime) -> reset is_overtime = false & tidak_ada
        $this->put(route('bookings.update', $booking), [
            'from_modal' => '1',
            'return_tab' => 'sedang_berjalan',
            'client_id' => $this->counselingClient->id,
            'kategori' => 'konseling',
            'counselor_id' => $this->counselor->id,
            'tanggal_dijadwalkan' => now()->addDay()->toDateString(),
            'start_time' => '11:55',
            'end_time' => '12:55',
            'status' => 'terjadwal_gocal',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertFalse($booking->is_overtime);
        $this->assertEquals(0, $booking->overtime_units);
        $this->assertEquals('tidak_ada', $booking->overtime_payment_status);

        // 4. Mengosongkan Jam Selesai -> actual_duration_minutes wajib 0 (bukan null agar lolos NOT NULL PostgreSQL)
        $this->put(route('bookings.update', $booking), [
            'from_modal' => '1',
            'return_tab' => 'selesai',
            'client_id' => $this->counselingClient->id,
            'kategori' => 'konseling',
            'counselor_id' => $this->counselor->id,
            'tanggal_dijadwalkan' => now()->addDay()->toDateString(),
            'start_time' => '11:55',
            'end_time' => '',
            'status' => 'terjadwal_gocal',
        ])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(0, (int) $booking->actual_duration_minutes);
        $this->assertFalse($booking->is_overtime);
        $this->assertEquals('tidak_ada', $booking->overtime_payment_status);
    }
}
