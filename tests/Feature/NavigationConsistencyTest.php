<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingCandidate;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Counselor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $psikologUser;
    private Counselor $counselor;
    private Client $client;
    private Booking $counselingBooking;
    private Booking $psychotestBooking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Nav']);
        $this->staff = User::factory()->create(['role' => 'staff', 'name' => 'Staff Nav']);
        $this->counselor = Counselor::create([
            'name' => 'Psikolog Nav, M.Psi.',
            'email' => 'psikolog.nav@uc.ac.id',
            'phone' => '081200001111',
            'status' => 'active',
        ]);
        $this->psikologUser = User::factory()->create([
            'role' => 'psikolog',
            'name' => $this->counselor->name,
            'counselor_id' => $this->counselor->id,
        ]);

        $this->client = Client::create([
            'name' => 'Klien Navigasi',
            'jenis' => 'individu',
            'phone' => '081234500099',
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
            'status' => 'terjadwal_gocal',
        ]);

        $this->psychotestBooking = Booking::create([
            'client_id' => $this->client->id,
            'kategori' => 'psikotes',
            'service_package_name' => 'Non-Industri Short (Umum)',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->addDays(3)->toDateString(),
            'session_type' => 'online',
            'delivery_mode' => 'softcopy',
            'billing_scheme' => 'v',
            'status' => 'baru',
        ]);

        BookingCandidate::create([
            'booking_id' => $this->psychotestBooking->id,
            'client_id' => $this->client->id,
            'candidate_name' => $this->client->name,
            'attendance_status' => 'hadir',
        ]);

        ClientForm::create([
            'ticket_number' => 'PSC-NIN-999001',
            'client_id' => $this->client->id,
            'client_name' => $this->client->name,
            'client_phone' => '081234500099',
            'form_type' => 'non_industri',
            'answers' => ['nama_lengkap' => $this->client->name],
            'booking_status' => 'belum_dibooking',
        ]);
    }

    public function test_psychotest_subpages_keep_sidebar_link_active_and_clickable_breadcrumbs(): void
    {
        $detailRes = $this->actingAs($this->admin)
            ->get(route('psychotest-bookings.show', $this->psychotestBooking));

        $detailRes->assertStatus(200);
        $html = $detailRes->getContent();

        // Sidebar Layanan Psikotes link stays highlighted on detail route
        $this->assertMatchesRegularExpression(
            '/<a[^>]+href="' . preg_quote(route('bookings.psychotest'), '/') . '"[^>]+bg-white\/18/',
            $html
        );

        // Breadcrumb starts with clickable Dashboard -> Layanan Psikotes -> #PSI-xxxx · Client
        $this->assertMatchesRegularExpression(
            '/<nav aria-label="Breadcrumb"[\s\S]*href="' . preg_quote(route('dashboard'), '/') . '"[\s\S]*Dashboard[\s\S]*href="' . preg_quote(route('bookings.psychotest'), '/') . '"[\s\S]*Layanan Psikotes[\s\S]*#PSI-/',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<nav aria-label="Breadcrumb"[\s\S]*Layanan &amp; Jadwal[\s\S]*<\/nav>/',
            $html
        );

        // Create booking page also highlights Layanan Psikotes
        $createRes = $this->actingAs($this->admin)->get(route('psychotest-bookings.create'));
        $createRes->assertStatus(200);
        $this->assertMatchesRegularExpression(
            '/<a[^>]+href="' . preg_quote(route('bookings.psychotest'), '/') . '"[^>]+bg-white\/18/',
            $createRes->getContent()
        );
    }

    public function test_counseling_detail_keeps_sidebar_active_and_clickable_breadcrumbs(): void
    {
        $res = $this->actingAs($this->admin)
            ->followingRedirects()
            ->get(route('bookings.show', $this->counselingBooking));

        $res->assertStatus(200);
        $html = $res->getContent();

        $this->assertMatchesRegularExpression(
            '/<a[^>]+href="' . preg_quote(route('bookings.counseling'), '/') . '"[^>]+bg-white\/18/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<nav aria-label="Breadcrumb"[\s\S]*href="' . preg_quote(route('dashboard'), '/') . '"[\s\S]*Dashboard[\s\S]*Layanan Konseling/',
            $html
        );

        // Edit/Reschedule sub-page also highlights Layanan Konseling and shows clickable Dashboard -> Layanan Konseling
        $editRes = $this->actingAs($this->admin)
            ->get(route('bookings.edit', $this->counselingBooking));
        $editRes->assertStatus(200);
        $editHtml = $editRes->getContent();
        $this->assertMatchesRegularExpression(
            '/<a[^>]+href="' . preg_quote(route('bookings.counseling'), '/') . '"[^>]+bg-white\/18/',
            $editHtml
        );
        $this->assertMatchesRegularExpression(
            '/<nav aria-label="Breadcrumb"[\s\S]*href="' . preg_quote(route('dashboard'), '/') . '"[\s\S]*href="' . preg_quote(route('bookings.counseling'), '/') . '"[\s\S]*Edit Booking #/',
            $editHtml
        );
    }

    public function test_staff_management_breadcrumbs_sync_with_sidebar_label_and_badge_shows_for_admin(): void
    {
        $res = $this->actingAs($this->admin)->get(route('staff-management.index'));
        $res->assertStatus(200);
        $html = $res->getContent();

        $this->assertMatchesRegularExpression(
            '/<nav aria-label="Breadcrumb"[\s\S]*Dashboard[\s\S]*Kelola Akun Tim[\s\S]*<\/nav>/',
            $html
        );
        // Administrasi group auto-expands when active
        $this->assertStringContainsString('storageKey: \'ucpsc_sb_grp_admin\'', $html);
        // Log Formulir Masuk unbooked badge shows "1"
        $this->assertMatchesRegularExpression(
            '/Log Formulir Masuk[\s\S]{0,400}>\s*1\s*<\/span>/',
            $html
        );
    }

    public function test_psikolog_navigation_hides_admin_and_form_menus(): void
    {
        $res = $this->actingAs($this->psikologUser)->get(route('clients.show', $this->client));
        $res->assertStatus(200);
        $html = $res->getContent();

        $res->assertDontSee('Kelola Akun Tim');
        $res->assertDontSee('Log Formulir Masuk');
        $this->assertMatchesRegularExpression(
            '/<nav aria-label="Breadcrumb"[\s\S]*href="' . preg_quote(route('dashboard'), '/') . '"[\s\S]*Dashboard[\s\S]*href="' . preg_quote(route('clients.index'), '/') . '"[\s\S]*Daftar Klien/',
            $html
        );
    }
}
