<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_activity_log_reads')) {
            return;
        }

        Schema::create('user_activity_log_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_activity_log_id')->constrained('user_activity_logs')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->unique(['user_id', 'user_activity_log_id'], 'ualr_user_log_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_activity_log_reads');
    }
};
