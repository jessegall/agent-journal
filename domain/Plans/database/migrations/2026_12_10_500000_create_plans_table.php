<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A plan with its phases in order and the tasks of each phase in order. A task is the Tasks domain's, kept here by its
 * id only, so no key reaches across the domains.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE plans_number_seq START WITH 1');

        Schema::create('plans', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();
            $table->string('title', 200);
            $table->text('brief')->nullable();
            $table->string('status', 16);
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE plans_number_seq OWNED BY plans.number');

        Schema::create('plan_phases', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('title', 200);
            $table->text('goal');
            $table->timestampsTz();
            $table->unique(['plan_id', 'position']);
        });

        Schema::create('plan_phase_tasks', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->foreignUlid('phase_id')->constrained('plan_phases')->cascadeOnDelete();

            $table->string('task_id', 26);
            $table->unsignedInteger('position');
            $table->timestampsTz();
            $table->unique(['plan_id', 'task_id']);
            $table->index('task_id');
        });
    }
};
