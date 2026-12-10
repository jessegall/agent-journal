<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The owner's requests to add a folder by its one-line script: only a digest of each one-time code is kept, never the
 * code, with the path the script reported until the owner confirms or the request ends.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_export_attempts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_type');
            $table->string('actor_id');
            $table->string('code_digest', 64)->nullable()->unique();
            $table->string('status');
            $table->string('folder_name')->nullable();
            $table->string('reported_path', 1000)->nullable();
            $table->string('export_id', 64)->nullable();
            $table->timestampTz('expires_at');
            $table->timestampsTz();
            $table->index(['actor_type', 'actor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_export_attempts');
    }
};
