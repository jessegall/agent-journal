<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the states of each actor at work say about its next tool: one card per actor, for the run it has open.
 */
return new class extends Migration
{
    /**
     * Creates the tool_cards table.
     */
    public function up(): void
    {
        Schema::create('tool_cards', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->unique();
            $table->jsonb('card');
            $table->boolean('is_stale')->default(false);
            $table->timestampsTz();
        });
    }
};
