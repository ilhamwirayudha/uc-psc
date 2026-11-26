<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah status tindak lanjut inbox pada client_forms dan tabel form_notifications per-user (Admin & Staff).
     */
    public function up(): void
    {
        Schema::table('client_forms', function (Blueprint $table) {
            if (!Schema::hasColumn('client_forms', 'followup_status')) {
                $table->string('followup_status', 30)->default('baru')->after('booking_status')->index();
            }
            if (!Schema::hasColumn('client_forms', 'followed_up_by')) {
                $table->foreignId('followed_up_by')->nullable()->after('followup_status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('client_forms', 'followed_up_at')) {
                $table->timestamp('followed_up_at')->nullable()->after('followed_up_by');
            }
        });

        // Backfill data lama: form psikotes yang sudah dibooking atau form konseling yang sudah punya jadwal/status aktif -> sudah_dibooking
        if (Schema::hasTable('bookings')) {
            $bookedFormIds = DB::table('client_forms')
                ->leftJoin('bookings', 'client_forms.booking_id', '=', 'bookings.id')
                ->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereIn('client_forms.form_type', ['industri', 'non_industri'])
                            ->where('client_forms.booking_status', 'sudah_dibooking')
                            ->whereNotNull('client_forms.booking_id');
                    })->orWhere(function ($sub) {
                        $sub->whereNotNull('bookings.id')
                            ->where('bookings.status', '!=', 'batal')
                            ->where(function ($b) {
                                $b->whereNotNull('bookings.tanggal_dijadwalkan')
                                    ->orWhereNotIn('bookings.status', ['data_masuk', 'belum_assign']);
                            });
                    });
                })
                ->pluck('client_forms.id')
                ->all();

            if (!empty($bookedFormIds)) {
                DB::table('client_forms')
                    ->whereIn('id', $bookedFormIds)
                    ->update(['followup_status' => 'sudah_dibooking']);
            }
        }

        if (!Schema::hasTable('form_notifications')) {
            Schema::create('form_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('client_form_id')->constrained('client_forms')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('type', 50)->default('incoming_form');
                $table->string('title', 255);
                $table->text('message')->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamp('emailed_at')->nullable();
                $table->timestamps();

                $table->unique(['client_form_id', 'user_id', 'type'], 'form_notifications_unique_per_user');
                $table->index(['user_id', 'read_at', 'created_at'], 'form_notifications_user_unread_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('form_notifications');

        Schema::table('client_forms', function (Blueprint $table) {
            if (Schema::hasColumn('client_forms', 'followed_up_by')) {
                $table->dropConstrainedForeignId('followed_up_by');
            }
            if (Schema::hasColumn('client_forms', 'followed_up_at')) {
                $table->dropColumn('followed_up_at');
            }
            if (Schema::hasColumn('client_forms', 'followup_status')) {
                $table->dropColumn('followup_status');
            }
        });
    }
};
