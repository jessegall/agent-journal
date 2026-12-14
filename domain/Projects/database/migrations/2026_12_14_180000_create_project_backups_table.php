<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One backup of a project's files: of which storage and generation, where it lies, its digest, the reference of the key
 * that opens it, whether a restore was tested and whether it lies on another disk.
 */
return new class extends Migration
{
    /**
     * Creates the project_backups table.
     */
    public function up(): void
    {
        Schema::create('project_backups', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUlid('storage_id')->constrained('project_storage')->cascadeOnDelete();

            $table->ulid('operation_id');
            $table->ulid('generation');

            $table->text('location')->nullable();
            $table->string('digest', 64)->nullable();
            $table->text('key_reference')->nullable();
            $table->string('disk', 16)->default('unknown');
            $table->boolean('is_restore_tested')->default(false);
            $table->text('restore_fault')->nullable();
            $table->ulid('restore_operation_id')->nullable();

            $table->timestampsTz();
        });
    }
};
