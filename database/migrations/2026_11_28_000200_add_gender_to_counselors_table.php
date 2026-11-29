<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('counselors')) {
            return;
        }

        Schema::table('counselors', function (Blueprint $table) {
            if (!Schema::hasColumn('counselors', 'gender')) {
                $table->string('gender', 20)->nullable()->after('name');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('counselors') || !Schema::hasColumn('counselors', 'gender')) {
            return;
        }

        Schema::table('counselors', function (Blueprint $table) {
            $table->dropColumn('gender');
        });
    }
};
