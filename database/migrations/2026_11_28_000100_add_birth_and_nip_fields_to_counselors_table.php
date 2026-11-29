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
            if (!Schema::hasColumn('counselors', 'birth_place')) {
                $table->string('birth_place', 120)->nullable()->after('name');
            }
            if (!Schema::hasColumn('counselors', 'birth_date')) {
                $table->date('birth_date')->nullable()->after('birth_place');
            }
            if (!Schema::hasColumn('counselors', 'nip')) {
                $table->string('nip', 60)->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('counselors')) {
            return;
        }

        Schema::table('counselors', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['birth_place', 'birth_date', 'nip'],
                fn ($c) => Schema::hasColumn('counselors', $c)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
