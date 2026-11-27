<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyAvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_replace_and_remove_company_avatar(): void
    {
        Storage::fake('public');
        config(['filesystems.media_disk' => 'public']);

        $admin = User::factory()->create(['role' => 'admin']);
        $company = Company::create([
            'name' => 'PT Uji Foto Profil',
            'category' => 'kerja_sama',
            'email' => 'info@ujifoto.test',
            'phone' => '0311234567',
            'address' => 'Jl. Raya Surabaya No. 1',
            'pic_name' => 'Budi Santoso',
            'pic_phone' => '08123456789',
            'pic_email' => 'budi@ujifoto.test',
        ]);

        $payload = [
            'name' => $company->name,
            'category' => $company->category,
            'email' => $company->email,
            'phone' => $company->phone,
            'address' => $company->address,
            'pic_name' => $company->pic_name,
            'pic_phone' => $company->pic_phone,
            'pic_email' => $company->pic_email,
        ];

        // 1. Unggah foto profil perusahaan baru
        $firstFile = UploadedFile::fake()->image('logo-1.png', 300, 300);
        $this->actingAs($admin)
            ->put(route('companies.update', $company), array_merge($payload, [
                'avatar' => $firstFile,
                'remove_avatar' => '0',
            ]))
            ->assertRedirect(route('companies.show', ['company' => $company, 'tab' => 'profil']))
            ->assertSessionHasNoErrors();

        $company->refresh();
        $firstPath = $company->avatar;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        // 2. Ganti foto profil perusahaan (file lama ikut dihapus)
        $secondFile = UploadedFile::fake()->image('logo-2.jpg', 500, 500);
        $this->actingAs($admin)
            ->put(route('companies.update', $company), array_merge($payload, [
                'avatar' => $secondFile,
                'remove_avatar' => '0',
            ]))
            ->assertRedirect(route('companies.show', ['company' => $company, 'tab' => 'profil']))
            ->assertSessionHasNoErrors();

        $company->refresh();
        $secondPath = $company->avatar;
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // 3. Hapus foto profil perusahaan (kembali ke inisial)
        $this->actingAs($admin)
            ->put(route('companies.update', $company), array_merge($payload, [
                'remove_avatar' => '1',
            ]))
            ->assertRedirect(route('companies.show', ['company' => $company, 'tab' => 'profil']))
            ->assertSessionHasNoErrors();

        $company->refresh();
        $this->assertNull($company->avatar);
        Storage::disk('public')->assertMissing($secondPath);
    }
}
