<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_forms', function (Blueprint $table) {
            $table->string('service_preference')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('client_forms', function (Blueprint $table) {
            $table->string('service_preference')->nullable(false)->default('offline')->change();
        });
    }
};
