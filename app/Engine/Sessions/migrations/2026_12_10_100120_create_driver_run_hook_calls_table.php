<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The hook calls of a driver run, each with its event, its payload and its place in the run's order.
 */
return new class extends Migration
{
    /**
     * Creates the driver_run_hook_calls table.
     */
    public function up(): void
    {
        Schema::create('driver_run_hook_calls', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('driver_run_id')->constrained('driver_runs')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('event', 64);
            $table->json('payload');
            $table->timestampsTz();

            $table->unique(['driver_run_id', 'number']);
        });
    }
};
