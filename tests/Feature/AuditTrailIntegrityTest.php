<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingAssignee;
use App\Models\BookingCandidate;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\Company;
use App\Models\Counselor;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditTrailIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function createActors(): array
    {
        $admin = User::create([
            'name' => 'Admin Audit',
            'email' => 'admin.audit@ucpsc.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $staff = User::create([
            'name' => 'Staff Audit',
            'email' => 'staff.audit@ucpsc.test',
            'password' => Hash::make('password123'),
            'role' => 'staff',
        ]);

        $counselor = Counselor::create([
            'name' => 'Psikolog Audit',
            'email' => 'psikolog.audit@ucpsc.test',
            'status' => 'active',
        ]);

        $psikolog = User::create([
            'name' => 'Psikolog Audit',
            'email' => 'psikolog.audit@ucpsc.test',
            'password' => Hash::make('password123'),
            'role' => 'psikolog',
            'counselor_id' => $counselor->id,
        ]);

        return compact('admin', 'staff', 'counselor', 'psikolog');
    }

    public function test_before_after_tariff_and_status_logging_with_mandatory_audit_reason(): void
    {
        $actors = $this->createActors();
        $this->actingAs($actors['admin']);

        $client = Client::create([
            'name' => 'Klien Audit Tarif',
            'jenis' => 'individu',
            'phone' => '081234560001',
            'email' => 'klien.tarif@ucpsc.test',
            'service_type' => 'konseling',
            'status' => 'assigned',
            'created_by' => $actors['admin']->id,
        ]);

        $booking = Booking::create([
            'client_id' => $client->id,
            'kategori' => 'konseling',
            'price' => 500000,
            'final_price' => 500000,
            'billing_scheme' => 'v',
            'payment_workflow_status' => 'menunggu_bayar',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'menunggu_konfirmasi',
        ]);

        // Menurunkan tarif tanpa audit_reason wajib ditolak validasi
        $this->put(route('bookings.update', $booking), [
            'client_id' => $client->id,
            'kategori' => 'konseling',
            'final_price' => 350000,
            'payment_workflow_status' => 'lunas',
            'billing_scheme' => 'v',
            'status' => 'menunggu_konfirmasi',
        ])->assertSessionHasErrors('audit_reason');

        // Menurunkan tarif dengan audit_reason berhasil dan mencatat Before -> After + alasan
        $this->put(route('bookings.update', $booking), [
            'client_id' => $client->id,
            'kategori' => 'konseling',
            'final_price' => 350000,
            'payment_workflow_status' => 'lunas',
            'billing_scheme' => 'v',
            'status' => 'menunggu_konfirmasi',
            'audit_reason' => 'Diskon khusus civitas UC disetujui Kepala PSC',
        ])->assertRedirect();

        $log = UserActivityLog::where('action', 'booking.finance_updated')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertEquals('keuangan', $log->category);
        $this->assertEquals('Booking', $log->subject_type);
        $this->assertEquals($booking->id, $log->subject_id);
        $this->assertEquals('Diskon khusus civitas UC disetujui Kepala PSC', $log->reason);
        $this->assertEquals('Rp 500.000', $log->old_values['Nominal Final'] ?? null);
        $this->assertEquals('Rp 350.000', $log->new_values['Nominal Final'] ?? null);
        $this->assertEquals('Menunggu Pembayaran (VA)', $log->old_values['Status Pembayaran Finance'] ?? null);
        $this->assertEquals('Lunas', $log->new_values['Status Pembayaran Finance'] ?? null);
        $this->assertStringContainsString('Rp 500.000 → Rp 350.000', $log->description);

        // Setelah Lunas: mengubah nominal kembali tanpa alasan wajib ditolak
        $booking->refresh();
        $this->assertTrue($booking->isPaid());
        $this->put(route('bookings.update', $booking), [
            'client_id' => $client->id,
            'kategori' => 'konseling',
            'final_price' => 400000,
            'payment_workflow_status' => 'lunas',
            'billing_scheme' => 'v',
            'status' => 'menunggu_konfirmasi',
        ])->assertSessionHasErrors('audit_reason');

        // Non-Admin (Staff) ditolak (403) saat mencoba mengubah atau menghapus transaksi Lunas
        $this->actingAs($actors['staff']);
        $this->put(route('bookings.update', $booking), [
            'client_id' => $client->id,
            'kategori' => 'konseling',
            'final_price' => 200000,
            'payment_workflow_status' => 'menunggu_bayar',
            'audit_reason' => 'Coba ubah oleh staff',
        ])->assertStatus(403);
        $this->delete(route('bookings.destroy', $booking), [
            'audit_reason' => 'Coba hapus oleh staff',
        ])->assertStatus(403);

        // Pembatalan booking wajib alasan
        $this->actingAs($actors['admin']);
        $this->put(route('bookings.update', $booking), [
            'client_id' => $client->id,
            'kategori' => 'konseling',
            'status' => 'batal',
        ])->assertSessionHasErrors('audit_reason');

        $this->put(route('bookings.update', $booking), [
            'client_id' => $client->id,
            'kategori' => 'konseling',
            'status' => 'batal',
            'audit_reason' => 'Klien membatalkan jadwal secara resmi via WA',
        ])->assertRedirect();

        $cancelLog = UserActivityLog::where('action', 'booking.cancelled')->latest('id')->first();
        $this->assertNotNull($cancelLog);
        $this->assertEquals('Klien membatalkan jadwal secara resmi via WA', $cancelLog->reason);
    }

    public function test_missing_observers_soft_deletes_and_log_survival_when_user_deleted(): void
    {
        $actors = $this->createActors();
        $this->actingAs($actors['admin']);

        // 1. Company create, update, soft-delete
        $company = Company::create([
            'name' => 'PT Integritas Awal',
            'category' => 'umum',
            'email' => 'hr@integritas.test',
            'phone' => '031123456',
            'address' => 'Surabaya',
            'pic_name' => 'Rina HR',
            'pic_email' => 'rina@integritas.test',
        ]);
        $company->update(['category' => 'kerja_sama']);

        $this->assertDatabaseHas('user_activity_logs', ['action' => 'company.created', 'category' => 'perusahaan']);
        $compUpdate = UserActivityLog::where('action', 'company.updated')->latest('id')->first();
        $this->assertNotNull($compUpdate);
        $this->assertEquals('Umum', $compUpdate->old_values['Kategori'] ?? null);
        $this->assertEquals('Kerja Sama', $compUpdate->new_values['Kategori'] ?? null);

        $this->delete(route('companies.destroy', $company))->assertSessionHasErrors('audit_reason');
        $this->delete(route('companies.destroy', $company), ['audit_reason' => 'Data duplikat uji coba'])
            ->assertRedirect(route('companies.index'));
        $this->assertSoftDeleted('companies', ['id' => $company->id]);
        $this->assertDatabaseHas('user_activity_logs', [
            'action' => 'company.deleted',
            'reason' => 'Data duplikat uji coba',
        ]);

        // 2. PaymentTransaction create, update, soft-delete
        $trx = PaymentTransaction::create([
            'jumlah' => 750000,
            'metode' => 'Transfer VA',
            'status' => 'pending',
            'tanggal' => now()->toDateString(),
        ]);
        $trx->update(['jumlah' => 600000, 'status' => 'paid']);
        $trx->delete();

        $this->assertSoftDeleted('payment_transactions', ['id' => $trx->id]);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'payment.created', 'category' => 'keuangan']);
        $payUpdate = UserActivityLog::where('action', 'payment.updated')->latest('id')->first();
        $this->assertNotNull($payUpdate);
        $this->assertEquals('Rp 750.000', $payUpdate->old_values['Nominal Pembayaran'] ?? null);
        $this->assertEquals('Rp 600.000', $payUpdate->new_values['Nominal Pembayaran'] ?? null);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'payment.deleted', 'category' => 'keuangan']);

        // 3. Checklist BookingAssignee & BookingCandidate (checked & unchecked)
        $client = Client::create([
            'name' => 'Klien Checklist Audit',
            'jenis' => 'individu',
            'phone' => '081234560002',
            'email' => 'klien.check@ucpsc.test',
            'service_type' => 'psikotes',
            'status' => 'assigned',
            'created_by' => $actors['admin']->id,
        ]);
        $psyBooking = Booking::create([
            'client_id' => $client->id,
            'kategori' => 'psikotes',
            'price' => 300000,
            'tanggal_booking_dibuat' => now()->toDateString(),
            'tanggal_dijadwalkan' => now()->addDay()->toDateString(),
            'status' => 'baru',
        ]);
        $assignee = BookingAssignee::create([
            'booking_id' => $psyBooking->id,
            'role_type' => 'tester',
            'user_id' => $actors['staff']->id,
        ]);
        $assignee->update(['batch_completed_at' => now(), 'completed_by_user_id' => $actors['admin']->id]);
        $assignee->update(['batch_completed_at' => null, 'completed_by_user_id' => null]);

        $this->assertDatabaseHas('user_activity_logs', ['action' => 'assignee.created', 'category' => 'penugasan']);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'checklist.batch_checked', 'category' => 'layanan']);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'checklist.batch_unchecked', 'category' => 'layanan']);

        $cand = BookingCandidate::create([
            'booking_id' => $psyBooking->id,
            'client_id' => $client->id,
            'candidate_name' => 'Kandidat Checklist Satu',
            'attendance_status' => 'pending',
            'assigned_psikolog_id' => $actors['counselor']->id,
        ]);
        $cand->update(['step_psikotes_at' => now(), 'step_psikotes_by' => $actors['admin']->id]);
        $cand->update(['step_psikotes_at' => null, 'step_psikotes_by' => null]);

        $this->assertDatabaseHas('user_activity_logs', ['action' => 'checklist.step_checked', 'category' => 'layanan']);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'checklist.step_unchecked', 'category' => 'layanan']);

        // 4. Soft-delete Booking & Client wajib audit_reason
        $this->delete(route('bookings.destroy', $psyBooking))->assertSessionHasErrors('audit_reason');
        $this->delete(route('bookings.destroy', $psyBooking), ['audit_reason' => 'Booking ganda dibuat tidak sengaja'])
            ->assertRedirect(route('bookings.psychotest'));
        $this->assertSoftDeleted('bookings', ['id' => $psyBooking->id]);
        $this->assertDatabaseHas('user_activity_logs', [
            'action' => 'booking.deleted',
            'reason' => 'Booking ganda dibuat tidak sengaja',
        ]);

        $this->delete(route('clients.destroy', $client))->assertSessionHasErrors('audit_reason');
        $this->delete(route('clients.destroy', $client), ['audit_reason' => 'Permintaan penghapusan data duplikat'])
            ->assertRedirect(route('clients.index'));
        $this->assertSoftDeleted('clients', ['id' => $client->id]);
        $this->assertDatabaseHas('user_activity_logs', [
            'action' => 'client.deleted',
            'reason' => 'Permintaan penghapusan data duplikat',
        ]);

        // 5. Log aktivitas TIDAK ikut terhapus walau akun user dihapus (soft-delete maupun force-delete / nullOnDelete)
        $this->actingAs($actors['staff']);
        $staffLog = UserActivityLog::record(
            $actors['staff']->id,
            'layanan',
            'test.staff_action',
            'Aksi Staff Sebelum Dihapus',
            'Staff menyelesaikan tugas administrasi.'
        );
        $this->assertEquals('Staff Audit', $staffLog->actor_name);
        $this->assertEquals('staff', $staffLog->actor_role);

        $this->actingAs($actors['admin']);
        $this->delete(route('staff-management.destroy', $actors['staff']), [
            'audit_reason' => 'Staff sudah selesai masa kontrak',
        ])->assertRedirect(route('staff-management.index'));
        $this->assertSoftDeleted('users', ['id' => $actors['staff']->id]);

        // Bahkan jika di-forceDelete di DB, nullOnDelete menjaga baris log dan snapshot nama/role tetap utuh
        $actors['staff']->forceDelete();
        $persistedLog = UserActivityLog::find($staffLog->id);
        $this->assertNotNull($persistedLog);
        $this->assertNull($persistedLog->user_id);
        $this->assertEquals('Staff Audit', $persistedLog->actor_name);
        $this->assertEquals('staff', $persistedLog->actor_role);
    }

    public function test_auth_events_sensitive_view_and_audit_export_csv_pdf(): void
    {
        $actors = $this->createActors();

        // 1. Login gagal (email ada + password salah, dan email tidak ada)
        $this->post('/login', [
            'email' => $actors['staff']->email,
            'password' => 'salah-banget',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => 'penyusup@example.com',
            'password' => 'salah123',
        ])->assertSessionHasErrors('email');

        $this->assertEquals(2, UserActivityLog::where('action', 'auth.login_failed')->count());

        // 2. Login berhasil & Logout
        $this->post('/login', [
            'email' => $actors['admin']->email,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $loginLog = UserActivityLog::where('action', 'auth.login')->latest('id')->first();
        $this->assertNotNull($loginLog);
        $this->assertEquals('keamanan', $loginLog->category);
        $this->assertNotEmpty($loginLog->ip_address);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertDatabaseHas('user_activity_logs', [
            'action' => 'auth.logout',
            'category' => 'keamanan',
            'user_id' => $actors['admin']->id,
        ]);

        // 3. Akses sensitif: buka profil klien, buka berkas formulir, cetak PDF formulir
        $this->actingAs($actors['admin']);
        $client = Client::create([
            'name' => 'Klien Sensitif Psikologi',
            'jenis' => 'individu',
            'phone' => '081234560099',
            'email' => 'sensitif@ucpsc.test',
            'service_type' => 'konseling',
            'status' => 'unassigned',
            'created_by' => $actors['admin']->id,
        ]);
        $form = ClientForm::create([
            'ticket_number' => 'PSC-DWS-261126-AUD1',
            'form_type' => 'dewasa',
            'client_id' => $client->id,
            'client_name' => $client->name,
            'client_phone' => $client->phone,
            'consent_agreed' => true,
            'answers' => ['nama_lengkap' => $client->name, 'alasan_konseling' => 'Rahasia'],
        ]);

        $this->get(route('clients.show', $client))->assertStatus(200);
        // Refresh berulang dalam 5 menit tidak menggandakan log
        $this->get(route('clients.show', $client))->assertStatus(200);
        $this->assertEquals(1, UserActivityLog::where('action', 'client.viewed')->where('subject_id', $client->id)->count());

        $this->getJson(route('client-forms.show', $form))->assertStatus(200);
        $this->assertEquals(1, UserActivityLog::where('action', 'client_form.viewed')->where('subject_id', $form->id)->count());

        $this->get(route('client-forms.pdf', $form))->assertStatus(200);
        $this->assertDatabaseHas('user_activity_logs', [
            'action' => 'client_form.exported_pdf',
            'category' => 'privasi',
            'subject_id' => $form->id,
        ]);

        // 4. Halaman Log Aktivitas (filter tanggal, kategori, user, role) + Export CSV & PDF
        $today = now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
        $this->get(route('activity-logs.index', [
            'category' => 'privasi',
            'date_from' => $today,
            'date_to' => $today,
        ]))
            ->assertStatus(200)
            ->assertSee('Export CSV')
            ->assertSee('Export PDF')
            ->assertSee('Privasi & Akses');

        $csvResp = $this->get(route('activity-logs.export-csv', ['category' => 'privasi', 'date_from' => $today, 'date_to' => $today]));
        $csvResp->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvResp->headers->get('content-type'));
        $csvContent = $csvResp->streamedContent();
        $this->assertStringContainsString('Alasan Audit', $csvContent);
        $this->assertStringContainsString('Klien Sensitif Psikologi', $csvContent);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'activity_log.exported_csv']);

        $this->get(route('activity-logs.export-pdf', ['category' => 'privasi', 'date_from' => $today, 'date_to' => $today]))
            ->assertStatus(200)
            ->assertSee('LAPORAN AUDIT LOG AKTIVITAS SISTEM')
            ->assertSee('Klien Sensitif Psikologi');
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'activity_log.exported_pdf']);

        // 5. Staff tidak boleh mengakses halaman log global maupun export
        $this->actingAs($actors['staff']);
        $this->get(route('activity-logs.index'))->assertStatus(403);
        $this->get(route('activity-logs.export-csv'))->assertStatus(403);
        $this->get(route('activity-logs.export-pdf'))->assertStatus(403);
    }
}
