<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'email_notification_preferences')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('email_notification_preferences')
                    ->nullable()
                    ->after('notify_incoming_form_email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'email_notification_preferences')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('email_notification_preferences');
            });
        }
    }
};
