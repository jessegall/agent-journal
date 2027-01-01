<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What else reached the turn of a process, a row each, so adding one writes no row of the process.
 */
return new class extends Migration
{
    /**
     * Creates the process_subjects table.
     */
    public function up(): void
    {
        Schema::create('process_subjects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('process_id')->constrained('processes')->cascadeOnDelete();
            $table->string('subject');
            $table->timestampsTz();

            $table->unique(['process_id', 'subject']);
        });
    }

    /**
     * Drops the process_subjects table.
     */
    public function down(): void
    {
        Schema::dropIfExists('process_subjects');
    }
};
