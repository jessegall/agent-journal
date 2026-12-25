<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A process counts for every subject that reached the turn it was started in, beside the one the turn began with. One
 * that runs or waits now gets those of its run.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->json('added_subjects')->default('[]');
            $table->string('turn_id')->nullable();
        });

        DB::statement(<<<'SQL'
            update processes set added_subjects = driver_runs.added_subjects
            from driver_runs
            where driver_runs.id = processes.run_id and processes.status in ('queued', 'running')
            SQL);
    }

    public function down(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->dropColumn(['added_subjects', 'turn_id']);
        });
    }
};
