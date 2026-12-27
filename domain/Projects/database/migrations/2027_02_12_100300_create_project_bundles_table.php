<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records a branch of a project sent between the journal and a machine.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_bundles', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->ulid('source_run_id');
            $table->ulid('reader_run_id');
            $table->string('branch', 255);
            $table->string('requested_commit', 64)->nullable();
            $table->string('commit', 64)->nullable();
            $table->string('source', 16);
            $table->string('status', 16);
            $table->jsonb('manifest')->nullable();
            $table->timestampsTz();

            $table->index(['project_id', 'status']);
            $table->index(['source_run_id', 'status']);
            $table->index(['reader_run_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_bundles');
    }
};
