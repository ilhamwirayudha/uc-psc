<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Counselor;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CounselorDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_update_profile_logs_and_delete_counselor_with_active_booking(): void
    {
        Storage::fake('public');
        config(['filesystems.media_disk' => 'public']);

        $admin = User::factory()->create(['role' => 'admin']);
        $counselor = Counselor::create([
            'name' => 'Dr. Sinta Pratama, M.Psi., Psikolog',
            'phone' => '081234567890',
            'email' => 'sinta@ucpsc.test',
            'specialization' => 'Psikolog Klinis Dewasa',
            'status' => 'active',
        ]);

        $psikologUser = User::factory()->create([
            'name' => $counselor->name,
            'email' => 'sinta@ucpsc.test',
            'role' => 'psikolog',
            'counselor_id' => $counselor->id,
        ]);

        UserActivityLog::create([
            'user_id' => $psikologUser->id,
            'actor_name' => $psikologUser->name,
            'actor_role' => 'psikolog',
            'category' => 'layanan',
            'action' => 'booking.updated',
            'title' => 'Menyelesaikan Draft HPP',
            'description' => 'Draft HPP kandidat telah diunggah oleh psikolog.',
        ]);

        // 1. Halaman daftar & detail psikolog bisa dibuka + tampilkan tab Log Aktivitas
        $this->actingAs($admin)
            ->get(route('counselors.index'))
            ->assertOk()
            ->assertSee(route('counselors.show', $counselor))
            ->assertSee('Dr. Sinta Pratama, M.Psi., Psikolog');

        $this->actingAs($admin)
            ->get(route('counselors.show', $counselor))
            ->assertOk()
            ->assertSee('Detail Psikolog')
            ->assertSee('#PSI-' . str_pad($counselor->id, 4, '0', STR_PAD_LEFT))
            ->assertDontSee('ID Psikolog')
            ->assertSee('Profil Psikolog')
            ->assertSee('Identitas')
            ->assertSee('Jenis Kelamin')
            ->assertSee('Data Kepegawaian &amp; Praktik', false)
            ->assertSee('Log Aktivitas')
            ->assertSee('Menyelesaikan Draft HPP')
            ->assertSee('Hapus Psikolog');

        // 2. Update profil lengkap (Jenis Kelamin, TTL, NIP, Status, SIPP, STR, foto)
        $photo = UploadedFile::fake()->image('psikolog.png', 400, 400);
        $this->actingAs($admin)
            ->put(route('counselors.update', $counselor), [
                'name' => 'Dr. Sinta Pratama, M.Psi., Psikolog',
                'gender' => 'p',
                'birth_place' => 'Surabaya',
                'birth_date' => '1990-05-14',
                'phone' => '081299998888',
                'email' => 'sinta.baru@ucpsc.test',
                'address' => 'Jl. CitraLand CBD Boulevard, Surabaya',
                'status' => 'inactive',
                'nip' => 'UC-PSI-102',
                'specialization' => 'Psikolog Pendidikan',
                'sipp_number' => 'SIPP-9901',
                'str_number' => 'STR-9901',
                'photo' => $photo,
                'remove_photo' => '0',
            ])
            ->assertRedirect(route('counselors.show', ['counselor' => $counselor, 'tab' => 'profil']))
            ->assertSessionHasNoErrors();

        $counselor->refresh();
        $psikologUser->refresh();
        $this->assertSame('p', $counselor->gender);
        $this->assertSame('Perempuan', $counselor->gender_label);
        $this->assertSame('p', $psikologUser->gender);
        $this->assertSame('Surabaya', $counselor->birth_place);
        $this->assertSame('1990-05-14', $counselor->birth_date?->format('Y-m-d'));
        $this->assertSame('UC-PSI-102', $counselor->nip);
        $this->assertSame('UC-PSI-102', $psikologUser->employee_id);
        $this->assertSame('inactive', $counselor->status);
        $this->assertNotNull($counselor->photo);
        Storage::disk('public')->assertExists($counselor->photo);
        $uploadedPath = $counselor->photo;

        // 3. Hapus psikolog tetap berhasil meskipun punya tugas konseling aktif
        $client = Client::create(['name' => 'Klien Uji Hapus', 'jenis' => 'individu']);
        $booking = Booking::create([
            'client_id' => $client->id,
            'counselor_id' => $counselor->id,
            'kategori' => 'konseling',
            'tanggal_booking_dibuat' => now()->toDateString(),
            'status' => 'terjadwal_gocal',
        ]);

        $this->actingAs($admin)
            ->delete(route('counselors.destroy', $counselor))
            ->assertRedirect(route('counselors.index'))
            ->assertSessionHas('success');

        $this->assertNull(Counselor::find($counselor->id));
        $this->assertNull($booking->fresh()->counselor_id);
        Storage::disk('public')->assertMissing($uploadedPath);
    }
}
