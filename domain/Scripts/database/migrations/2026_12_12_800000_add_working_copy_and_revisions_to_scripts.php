<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A script's working copy, kept as it is typed, and the numbered revisions saved from it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table): void {
            $table->text('working_copy')->nullable();
        });

        Schema::create('script_revisions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('script_id')->constrained('scripts')->cascadeOnDelete();
            $table->string('actor_id', 64);
            $table->unsignedInteger('number');
            $table->text('source');
            $table->timestampsTz();
            $table->unique(['script_id', 'number']);
        });
    }
};
