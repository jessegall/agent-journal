<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The runs of scripts and their steps: one run for each block that ran for an actor, and one step for each line that
 * did something, numbered within its run.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('script_runs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('script_id')->constrained('scripts')->cascadeOnDelete();
            $table->string('revision_id', 64);
            $table->unsignedInteger('block');

            $table->string('actor_id', 64);
            $table->string('actor_type');
            $table->string('trigger');
            $table->string('occurrence_key');

            $table->jsonb('values');
            $table->jsonb('reads');

            $table->string('ending');
            $table->unsignedInteger('line')->nullable();
            $table->text('reason')->nullable();
            $table->timestampsTz();
        });

        Schema::create('script_run_steps', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->constrained('script_runs')->cascadeOnDelete();

            $table->unsignedInteger('number');
            $table->unsignedInteger('line');

            $table->string('action');
            $table->timestampTz('done_at');
            $table->unique(['run_id', 'number']);
        });
    }
};
