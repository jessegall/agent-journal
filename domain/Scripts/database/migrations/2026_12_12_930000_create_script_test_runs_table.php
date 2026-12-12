<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The numbered test runs of a script, each with the source it ran and what came of every case.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('script_test_runs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('script_id')->constrained('scripts')->cascadeOnDelete();
            $table->string('actor_id', 64);
            $table->unsignedInteger('number');
            $table->text('source');
            $table->jsonb('results');
            $table->timestampsTz();
            $table->unique(['script_id', 'number']);
        });
    }
};
