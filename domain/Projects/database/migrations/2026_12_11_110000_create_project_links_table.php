<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A project's link to a folder on the user's machine: waiting on a one-time code, then holding the folder it reported.
 */
return new class extends Migration
{
    /**
     * Makes the links table, one link at most per project.
     */
    public function up(): void
    {
        Schema::create('project_links', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->unique()->constrained('projects')->cascadeOnDelete();

            $table->string('status', 16);
            $table->string('code_digest', 64)->nullable()->unique();

            $table->timestampTz('code_expires_at');

            $table->text('folder')->nullable();
            $table->text('remote')->nullable();

            $table->timestampsTz();
        });
    }

    /**
     * Drops the links table.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_links');
    }
};
