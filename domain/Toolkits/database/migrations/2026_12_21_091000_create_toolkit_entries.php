<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The catalogue of kits and tools profiles choose from, each with every revision it had.
 */
return new class extends Migration
{
    /**
     * Creates the toolkit_entries and toolkit_revisions tables.
     */
    public function up(): void
    {
        Schema::create('toolkit_entries', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('key', 100)->unique();
            $table->string('type', 16);
            $table->string('origin', 16);
            $table->string('name', 120);

            $table->unsignedInteger('version')->default(1);
            $table->jsonb('definition');
            $table->text('words');
            $table->timestampTz('archived_at')->nullable();

            $table->timestampsTz();
            $table->index(['archived_at', 'name']);
        });

        Schema::create('toolkit_revisions', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('toolkit_entry_id')->constrained('toolkit_entries')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('name', 120);
            $table->jsonb('definition');
            $table->string('digest', 64);
            $table->jsonb('reachable_keys');

            $table->timestampsTz();
            $table->unique(['toolkit_entry_id', 'number']);
        });

        DB::statement('create index toolkit_revisions_reachable_keys on toolkit_revisions using gin (reachable_keys)');
    }
};
