<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Client;
use App\Models\ClientForm;
use App\Models\PaymentTransaction;
use App\Policies\BookingPolicy;
use App\Policies\ClientPolicy;
use App\Services\ActivityLogger;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole() && class_exists(ServeCommand::class)) {
            ServeCommand::$passthroughVariables = array_values(array_unique(array_merge(
                ServeCommand::$passthroughVariables,
                ['TEMP', 'TMP', 'LOCALAPPDATA', 'USERPROFILE']
            )));
        }

        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);

        RateLimiter::for('public-forms', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        $this->registerActivityObservers();
    }

    /**
     * Catat setiap perubahan sekecil apa pun pada entitas utama saat pengguna sedang login.
     */
    protected function registerActivityObservers(): void
    {
        Client::created(function (Client $client) {
            ActivityLogger::recordForCurrentUser(
                'klien',
                'client.created',
                'Mendaftarkan Klien Baru',
                'Klien ' . $client->name . ' ditambahkan ke sistem.',
                $client->service_type ? 'Layanan ' . ucfirst(str_replace('_', ' ', $client->service_type)) : 'Data Klien'
            );
        });

        Client::updated(function (Client $client) {
            $changed = ActivityLogger::summarizeDirtyFields($client, [
                'name' => 'Nama Lengkap',
                'phone' => 'No. Telepon',
                'email' => 'Email',
                'gender' => 'Jenis Kelamin',
                'birth_place' => 'Tempat Lahir',
                'dob' => 'Tanggal Lahir',
                'address' => 'Alamat',
                'service_type' => 'Jenis Layanan',
                'counseling_type' => 'Jenis Konseling',
                'status' => 'Status',
                'notes' => 'Catatan',
            ]);

            if ($changed === '') {
                return;
            }

            ActivityLogger::recordForCurrentUser(
                'klien',
                'client.updated',
                'Memperbarui Data Klien',
                'Data klien ' . $client->name . ' diperbarui pada bagian: ' . $changed . '.',
                $changed
            );
        });

        Client::deleted(function (Client $client) {
            ActivityLogger::recordForCurrentUser(
                'klien',
                'client.deleted',
                'Menghapus Data Klien',
                'Data klien ' . $client->name . ' dihapus dari sistem.',
                'Hapus Klien'
            );
        });

        Booking::created(function (Booking $booking) {
            $clientName = $booking->client?->name ?? 'Klien';
            $kategori = $booking->kategori === 'psikotes' ? 'Psikotes' : 'Konseling';

            ActivityLogger::recordForCurrentUser(
                'layanan',
                'booking.created',
                'Membuat Jadwal Layanan ' . $kategori,
                'Jadwal layanan ' . strtolower($kategori) . ' dibuat untuk klien ' . $clientName . '.',
                $kategori
            );
        });

        Booking::updated(function (Booking $booking) {
            $changed = ActivityLogger::summarizeDirtyFields($booking, [
                'kategori' => 'Kategori Layanan',
                'status' => 'Status Layanan',
                'tanggal_dijadwalkan' => 'Jadwal Pelaksanaan',
                'counselor_id' => 'Konselor / Psikolog',
                'notes' => 'Catatan',
                'price' => 'Tarif Dasar',
                'final_price' => 'Nominal Final',
                'billing_scheme' => 'Skema Penagihan',
                'payment_workflow_status' => 'Status Pembayaran Finance',
                'is_overtime' => 'Status Overtime',
                'overtime_payment_status' => 'Status Pembayaran Overtime',
            ]);

            if ($changed === '') {
                return;
            }

            $clientName = $booking->client?->name ?? 'Klien';
            $kategori = $booking->kategori === 'psikotes' ? 'Psikotes' : 'Konseling';

            ActivityLogger::recordForCurrentUser(
                'layanan',
                'booking.updated',
                'Memperbarui Layanan ' . $kategori,
                'Layanan ' . strtolower($kategori) . ' klien ' . $clientName . ' diperbarui pada: ' . $changed . '.',
                $changed
            );
        });

        ClientForm::updated(function (ClientForm $form) {
            $changed = ActivityLogger::summarizeDirtyFields($form, [
                'answers' => 'Isian Formulir',
                'form_type' => 'Jenis Formulir',
            ]);

            if ($changed === '') {
                return;
            }

            $clientName = $form->client?->name ?? 'Klien';
            ActivityLogger::recordForCurrentUser(
                'klien',
                'client_form.updated',
                'Memperbarui Berkas Formulir Klien',
                'Berkas formulir (' . ($form->form_type_label ?? $form->form_type) . ') milik ' . $clientName . ' diperbarui.',
                $changed
            );
        });

        PaymentTransaction::created(function (PaymentTransaction $trx) {
            ActivityLogger::recordForCurrentUser(
                'layanan',
                'payment.created',
                'Mencatat Transaksi Pembayaran',
                'Transaksi pembayaran baru sebesar Rp ' . number_format((float) ($trx->amount ?? 0), 0, ',', '.') . ' dicatat.',
                'Pembayaran'
            );
        });
    }
}
