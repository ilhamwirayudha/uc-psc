<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Menghapus CHECK constraint enum lama di PostgreSQL yang tidak ikut terhapus
     * otomatis saat kolom diubah menjadi varchar oleh migrasi sebelumnya:
     * - bookings_status_check   (menghalangi status konseling data_masuk, waiting_list, batal, dll.)
     * - bookings_kategori_check (menghalangi kategori 'pending' dari Biography Form EN)
     * - bookings_session_type_check (fleksibilitas mode sesi)
     * - users_role_check        (menghalangi pembuatan akun role 'psikolog')
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_status_check');
        DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_kategori_check');
        DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS bookings_session_type_check');
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
    }

    public function down(): void
    {
        // Tidak mengembalikan constraint sempit lama agar tidak merusak data status/role baru.
    }
};
