<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An automation keeps its limit and when it ran last, so the limit holds also for a run its history lost. Each run
 * keeps what set it off.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->string('limit', 16)->default('none');
            $table->timestampTz('last_run_at')->nullable();
            $table->unsignedInteger('edited_version')->default(1);
            $table->unsignedBigInteger('history_version')->default(0);
        });

        Schema::table('automation_runs', static function (Blueprint $table): void {
            $table->string('cause', 16)->default('time');
            $table->string('action_key')->nullable();
            $table->index(['automation_id', 'id']);
        });

        DB::statement(<<<'SQL'
            UPDATE automations
            SET last_run_at = past_runs.admitted_at
            FROM (
                SELECT automation_id, max(created_at) AS admitted_at
                FROM automation_runs
                WHERE status <> 'skipped'
                GROUP BY automation_id
            ) AS past_runs
            WHERE automations.id = past_runs.automation_id
            SQL);

        DB::statement(<<<'SQL'
            UPDATE automations
            SET edited_version = CASE
                WHEN status = 'needs_you' THEN greatest(1, version - 1)
                ELSE version
            END
            SQL);
    }
};
