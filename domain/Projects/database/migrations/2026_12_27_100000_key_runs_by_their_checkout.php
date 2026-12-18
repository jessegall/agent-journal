<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Moves the checkout each run mounted to the run's folder key, and gives each checkout the generation of its source.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE driver_runs
            SET folder_key = mounted.checkout_id || '@' || mounted.storage_generation
            FROM project_run_checkouts AS mounted
            WHERE mounted.driver_run_id = driver_runs.id
            SQL);

        Schema::drop('project_run_checkouts');

        Schema::table('project_checkouts', function (Blueprint $table): void {
            $table->string('source_generation')->nullable();
        });

        DB::statement(<<<'SQL'
            UPDATE project_checkouts
            SET source_generation = COALESCE(
                (SELECT generation FROM project_storage WHERE project_storage.id = project_checkouts.source_id),
                project_checkouts.generation
            )
            SQL);

        Schema::table('project_checkouts', function (Blueprint $table): void {
            $table->string('source_generation')->nullable(false)->change();
        });
    }
};
