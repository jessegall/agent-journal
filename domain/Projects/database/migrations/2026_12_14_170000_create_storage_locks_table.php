<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who writes in a project's folder now: one row per actor and folder, kept until its turns and commands really ended.
 */
return new class extends Migration
{
    /**
     * Creates the storage_locks table.
     */
    public function up(): void
    {
        Schema::create('storage_locks', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUlid('storage_id')->constrained('project_storage')->cascadeOnDelete();

            $table->ulid('actor_id');
            $table->string('holder_name');
            $table->text('location');
            $table->string('identity')->nullable();

            $table->timestampsTz();

            $table->unique(['storage_id', 'actor_id']);
        });
    }
};
