<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('clients') || Schema::hasColumn('clients', 'partner_biodata')) {
            return;
        }

        Schema::table('clients', function (Blueprint $table) {
            $table->json('partner_biodata')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('clients') || !Schema::hasColumn('clients', 'partner_biodata')) {
            return;
        }

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('partner_biodata');
        });
    }
};
