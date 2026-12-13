<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One start of an actor's program: the record it works for and the hash of the token its hooks call with.
 */
return new class extends Migration
{
    /**
     * Creates the driver_runs table.
     */
    public function up(): void
    {
        Schema::create('driver_runs', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('subject', 64);
            $table->string('token_hash', 64)->unique();

            $table->timestampsTz();
        });
    }
};
