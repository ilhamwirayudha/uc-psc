<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('companies')) {
            return;
        }

        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'email')) {
                $table->string('email')->nullable()->after('category');
            }
            if (!Schema::hasColumn('companies', 'phone')) {
                $table->string('phone', 50)->nullable()->after('email');
            }
            if (!Schema::hasColumn('companies', 'nib')) {
                $table->string('nib', 50)->nullable()->after('address');
            }
            if (!Schema::hasColumn('companies', 'npwp')) {
                $table->string('npwp', 50)->nullable()->after('nib');
            }
            if (!Schema::hasColumn('companies', 'pic_notes')) {
                $table->text('pic_notes')->nullable()->after('pic_email');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('companies')) {
            return;
        }

        Schema::table('companies', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['email', 'phone', 'nib', 'npwp', 'pic_notes'],
                fn ($c) => Schema::hasColumn('companies', $c)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
