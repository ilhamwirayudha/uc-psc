<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\Client;
use App\Models\Company;
use App\Models\Counselor;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleWorkspaceAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $psikologUser;
    private Counselor $counselor;
    private Client $client;
    private Booking $counselingBooking;
    private Booking $psychotestBooking;
    private BookingCandidate $candidate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Workspace']);
        $this->staff = User::factory()->create(['role' => 'staff', 'name' => 'Staff Workspace']);
        $this->counselor = Counselor::create([
            'name' => 'Psikolog Workspace, M.Psi.',
            'email' => 'psikolog.workspace@uc.ac.id',
            'phone' => '081200009999',
            'status' => 'active',
        ]);
        $this->psikologUser = User::factory()->create([
            'role' => 'psikolog',
            'name' => $this->counselor->name,
            'counselor_id' => $this->counselor->id,
        ]);

        $this->client = Client::create([
            'name' => 'Klien Uji Workspace',
            'jenis' => 'individu',
            'phone' => '081234500001',
            'status' => 'ongoing',
        ]);

        $this->counselingBooking = Booking::create([
            'client_id' => $this->client->id,
            'counselor_id' => $this->counselor->id,
            'kategori' => 'konseling',
            'service_package_name' => 'Konseling Reguler - Offline - WNI - Umum',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->addDays(2)->toDateString(),
            'session_start' => '10:00',
            'session_end' => '11:00',
            'session_type' => 'tatap_muka',
            'location' => 'Ruang 2133',
            'status' => 'terjadwal_gocal',
            'billing_scheme' => 'v',
            'payment_workflow_status' => 'menunggu_sesi_selesai',
            'price' => 275000,
        ]);

        $company = Company::create([
            'name' => 'PT Workspace Psikotes',
            'category' => 'umum',
        ]);

        $this->psychotestBooking = Booking::create([
            'company_id' => $company->id,
            'kategori' => 'psikotes',
            'service_tier' => 'industri',
            'service_package_key' => 'long_staf_umum',
            'service_package_name' => 'Long - Staf - Umum (Rp 700.000)',
            'session_type' => 'online',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->addDays(3)->toDateString(),
            'status' => 'baru',
            'billing_scheme' => 'v',
            'delivery_mode' => 'softcopy',
            'price' => 700000,
        ]);

        $this->candidate = BookingCandidate::create([
            'booking_id' => $this->psychotestBooking->id,
            'client_id' => $this->client->id,
            'candidate_name' => 'Kandidat Workspace A',
            'attendance_status' => 'pending',
            'assigned_psikolog_id' => $this->counselor->id,
            'assigned_editor_id' => $this->staff->id,
        ]);

        BookingAssignee::create([
            'booking_id' => $this->psychotestBooking->id,
            'role_type' => 'skorer_manual',
            'user_id' => $this->staff->id,
        ]);
    }

    public function test_staff_workspace_shows_my_tasks_and_hides_financial_sections(): void
    {
        // Log keuangan & nominal tarif tidak boleh bocor ke Log Aktivitas Staff di Dashboard
        UserActivityLog::create([
            'user_id' => $this->admin->id,
            'category' => 'keuangan',
            'action' => 'booking.finance_updated',
            'title' => 'Audit Rahasia Finance Admin',
            'description' => 'Pembayaran rahasia Rp 9.999.999',
        ]);
        UserActivityLog::create([
            'user_id' => $this->admin->id,
            'category' => 'layanan',
            'action' => 'booking.created',
            'title' => 'Membuat Jadwal Layanan Psikotes #99',
            'description' => 'Klien uji Non-Industri Short (Tarif dasar: Rp 625.000)',
        ]);

        // 1. Dashboard Staff: menampilkan KPI & Tab Tugas Psikotes Saya + grafik Analitik, tanpa Belum Bayar & tanpa nominal tarif/log keuangan
        $dashRes = $this->actingAs($this->staff)->get(route('dashboard'));
        $dashRes->assertStatus(200)
            ->assertSee('Tugas Psikotes Saya')
            ->assertSee('PT Workspace Psikotes')
            ->assertSee('Analitik &amp; Visualisasi', false)
            ->assertSee('Membuat Jadwal Layanan Psikotes #99')
            ->assertDontSee('Audit Rahasia Finance Admin')
            ->assertDontSee('Tarif dasar: Rp 625.000')
            ->assertDontSee('Belum Bayar');

        // 2. Layanan Psikotes Staff: ada tombol Hanya Tugas Saya, tidak ada filter/kolom Skema & Status Bayar
        $psyListRes = $this->actingAs($this->staff)->get(route('bookings.psychotest'));
        $psyListRes->assertStatus(200)
            ->assertSee('Hanya Tugas Saya')
            ->assertDontSee('Semua Skema')
            ->assertDontSee('Semua Pembayaran');

        // 3. Detail Psikotes Staff: tidak ada Card Tarif & Pembayaran
        $psyDetailRes = $this->actingAs($this->staff)->get(route('psychotest-bookings.show', $this->psychotestBooking));
        $psyDetailRes->assertStatus(200)
            ->assertDontSee('Tarif Resmi UC PSC')
            ->assertDontSee('Skema Penagihan (Invoice)')
            ->assertSee('Pelacakan Progres Per-Kandidat');

        // 4. Layanan Konseling Staff: tidak ada kolom/panel Pembayaran & Tarif Resmi
        $cListRes = $this->actingAs($this->staff)->get(route('bookings.counseling', ['open_detail' => $this->counselingBooking->id]));
        $cListRes->assertStatus(200)
            ->assertDontSee('Tarif Resmi Konseling')
            ->assertDontSee('Bayar Konseling');

        // 5. Detail Klien Staff: tidak ada kolom Biaya / Tarif pada Riwayat Layanan
        $clientDetailRes = $this->actingAs($this->staff)->get(route('clients.show', $this->client));
        $clientDetailRes->assertStatus(200)
            ->assertDontSee('Biaya / Tarif');
    }

    public function test_psikolog_workspace_is_compact_and_strictly_read_only(): void
    {
        // 1. Dashboard Psikolog: tampilan ringkas lihat-saja, tanpa Analitik, tanpa Log Aktivitas, sidebar 5 menu inti
        $dashRes = $this->actingAs($this->psikologUser)->get(route('dashboard'));
        $dashRes->assertStatus(200)
            ->assertSee('Jadwal &amp; Peserta Bagian Saya (Lihat-Saja)', false)
            ->assertSee('Klien Saya')
            ->assertDontSee('id="ucpsc-analytics-section"', false)
            ->assertDontSee('id="ucpsc-activity-log"', false)
            ->assertDontSee('Formulir Klien')
            ->assertDontSee('Kelola Penugasan');

        // 2. Detail Psikotes Psikolog: tidak ada Card Tarif & Pembayaran, tidak ada tombol Sync ke GCal
        $psyDetailRes = $this->actingAs($this->psikologUser)->get(route('psychotest-bookings.show', $this->psychotestBooking));
        $psyDetailRes->assertStatus(200)
            ->assertDontSee('Tarif Resmi UC PSC')
            ->assertDontSee('Sync ke GCal');

        // 3. Detail Klien Psikolog: tidak ada Tambah Catatan, tidak ada kolom Biaya / Tarif
        $clientDetailRes = $this->actingAs($this->psikologUser)->get(route('clients.show', $this->client));
        $clientDetailRes->assertStatus(200)
            ->assertDontSee('Tambah Catatan')
            ->assertDontSee('Biaya / Tarif');

        // 4. Backend lock: Psikolog ditolak 403 saat mencoba menambah catatan klien
        $this->actingAs($this->psikologUser)
            ->post(route('clients.notes.store', $this->client), [
                'note' => 'Percobaan tulis oleh psikolog',
            ])
            ->assertStatus(403);
    }

    public function test_admin_retains_full_financial_visibility_and_controls(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Belum Bayar')
            ->assertSee('Analitik &amp; Visualisasi', false);

        $this->actingAs($this->admin)->get(route('psychotest-bookings.show', $this->psychotestBooking))
            ->assertStatus(200)
            ->assertSee('Tarif Resmi UC PSC');

        $this->actingAs($this->admin)->get(route('bookings.counseling', ['open_detail' => $this->counselingBooking->id]))
            ->assertStatus(200)
            ->assertSee('Tarif Resmi Konseling')
            ->assertSee('Bayar Konseling');

        $this->actingAs($this->admin)->get(route('clients.show', $this->client))
            ->assertStatus(200)
            ->assertSee('Biaya / Tarif');
    }
}
