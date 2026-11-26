<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_activity_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('user_activity_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();

            if (! Schema::hasColumn('user_activity_logs', 'actor_name')) {
                $table->string('actor_name', 150)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('user_activity_logs', 'actor_role')) {
                $table->string('actor_role', 32)->nullable()->after('actor_name');
            }
            if (! Schema::hasColumn('user_activity_logs', 'subject_type')) {
                $table->string('subject_type', 100)->nullable()->after('action');
            }
            if (! Schema::hasColumn('user_activity_logs', 'subject_id')) {
                $table->unsignedBigInteger('subject_id')->nullable()->after('subject_type');
            }
            if (! Schema::hasColumn('user_activity_logs', 'old_values')) {
                $table->json('old_values')->nullable()->after('meta');
            }
            if (! Schema::hasColumn('user_activity_logs', 'new_values')) {
                $table->json('new_values')->nullable()->after('old_values');
            }
            if (! Schema::hasColumn('user_activity_logs', 'reason')) {
                $table->text('reason')->nullable()->after('new_values');
            }
            if (! Schema::hasColumn('user_activity_logs', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('reason');
            }
            if (! Schema::hasColumn('user_activity_logs', 'user_agent')) {
                $table->string('user_agent', 255)->nullable()->after('ip_address');
            }

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->index(['category', 'created_at'], 'ual_category_created_idx');
            $table->index(['subject_type', 'subject_id'], 'ual_subject_idx');
        });

        // Backfill snapshot actor_name & actor_role untuk log historis yang sudah ada
        $users = DB::table('users')->select('id', 'name', 'role')->get()->keyBy('id');
        DB::table('user_activity_logs')
            ->whereNull('actor_name')
            ->whereNotNull('user_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($users) {
                foreach ($rows as $row) {
                    $u = $users->get($row->user_id);
                    if ($u) {
                        DB::table('user_activity_logs')
                            ->where('id', $row->id)
                            ->update([
                                'actor_name' => $u->name,
                                'actor_role' => $u->role,
                            ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('user_activity_logs', function (Blueprint $table) {
            $table->dropIndex('ual_category_created_idx');
            $table->dropIndex('ual_subject_idx');
            $table->dropForeign(['user_id']);
        });

        Schema::table('user_activity_logs', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                'actor_name',
                'actor_role',
                'subject_type',
                'subject_id',
                'old_values',
                'new_values',
                'reason',
                'ip_address',
                'user_agent',
            ], fn ($col) => Schema::hasColumn('user_activity_logs', $col)));

            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
