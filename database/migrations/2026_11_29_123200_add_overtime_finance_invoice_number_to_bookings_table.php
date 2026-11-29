<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'overtime_finance_invoice_number')) {
                $table->string('overtime_finance_invoice_number', 100)
                    ->nullable()
                    ->after('overtime_payment_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'overtime_finance_invoice_number')) {
                $table->dropColumn('overtime_finance_invoice_number');
            }
        });
    }
};
