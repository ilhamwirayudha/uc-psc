<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah preferensi notifikasi email per akun pada users serta status & log error pengiriman email pada form_notifications.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'notify_incoming_form_email')) {
                $table->boolean('notify_incoming_form_email')->default(true)->after('role');
            }
        });

        Schema::table('form_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('form_notifications', 'email_status')) {
                $table->string('email_status', 20)->default('pending')->after('emailed_at')->index();
            }
            if (!Schema::hasColumn('form_notifications', 'email_error')) {
                $table->text('email_error')->nullable()->after('email_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('form_notifications', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('form_notifications', 'email_status')) {
                $dropCols[] = 'email_status';
            }
            if (Schema::hasColumn('form_notifications', 'email_error')) {
                $dropCols[] = 'email_error';
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'notify_incoming_form_email')) {
                $table->dropColumn('notify_incoming_form_email');
            }
        });
    }
};
