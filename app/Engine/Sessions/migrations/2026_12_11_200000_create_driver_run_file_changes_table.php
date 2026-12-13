<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A file a driver run changed in its working folder, as its file watcher reported it.
 */
return new class extends Migration
{
    /**
     * Creates the driver_run_file_changes table.
     */
    public function up(): void
    {
        Schema::create('driver_run_file_changes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('driver_run_id')->constrained('driver_runs')->cascadeOnDelete();

            $table->string('path', 1024);
            $table->string('moved_from', 1024)->nullable();
            $table->string('type', 16);

            $table->unsignedInteger('added');
            $table->unsignedInteger('removed');

            $table->json('rows');
            $table->timestampsTz();

            $table->index(['driver_run_id', 'created_at']);
        });
    }
};
