<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A link between two records of any domains, named by their types and ids.
 */
return new class extends Migration
{
    /**
     * Creates the record_links table.
     */
    public function up(): void
    {
        Schema::create('record_links', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('source_type', 32);
            $table->string('source_id', 26);
            $table->string('target_type', 32);
            $table->string('target_id', 26);

            $table->timestampsTz();
            $table->unique(['source_type', 'source_id', 'target_type', 'target_id']);
            $table->index(['target_type', 'target_id']);
        });
    }
};
