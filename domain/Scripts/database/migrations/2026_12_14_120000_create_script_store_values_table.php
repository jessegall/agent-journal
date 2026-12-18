<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The values scripts keep between their runs: one for each script, actor and name, without a script or an actor where
 * the store has none.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('script_store_values', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('script_id', 64)->nullable();
            $table->string('actor_id', 64)->nullable();
            $table->string('name');

            $table->jsonb('value');
            $table->timestampsTz();
            $table->unique(['script_id', 'actor_id', 'name'])->nullsNotDistinct();
        });
    }
};
