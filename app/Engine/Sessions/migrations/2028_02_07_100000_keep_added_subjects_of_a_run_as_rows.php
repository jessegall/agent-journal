<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What else reached the turn of a run, a row each, so adding one writes no row of the run.
 */
return new class extends Migration
{
    /**
     * Creates the driver_run_subjects table.
     */
    public function up(): void
    {
        Schema::create('driver_run_subjects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('driver_run_id')->constrained('driver_runs')->cascadeOnDelete();
            $table->string('subject');
            $table->timestampsTz();

            $table->unique(['driver_run_id', 'subject']);
        });
    }

    /**
     * Drops the driver_run_subjects table.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_run_subjects');
    }
};
