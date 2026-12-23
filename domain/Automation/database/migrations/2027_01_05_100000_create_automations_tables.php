<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the journal does by itself, numbered journal-wide, and each time it did: at most one run for an occurrence of an
 * automation.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE automations_number_seq START WITH 1');

        Schema::create('automations', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();
            $table->string('title', 120);
            $table->string('place');
            $table->string('status', 16);
            $table->jsonb('trigger');
            $table->jsonb('action');
            $table->timestampTz('next_at')->nullable();
            $table->unsignedInteger('version');
            $table->timestampsTz();

            $table->index(['status', 'next_at']);
            $table->index(['place', 'number']);
        });

        DB::statement('ALTER SEQUENCE automations_number_seq OWNED BY automations.number');

        Schema::create('automation_runs', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('automation_id')->constrained('automations')->cascadeOnDelete();
            $table->string('occurrence', 191);
            $table->unsignedInteger('version');
            $table->string('status', 16);
            $table->timestampTz('scheduled_at');
            $table->string('receipt')->nullable();
            $table->string('reason')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();

            $table->unique(['automation_id', 'occurrence']);
        });
    }
};
