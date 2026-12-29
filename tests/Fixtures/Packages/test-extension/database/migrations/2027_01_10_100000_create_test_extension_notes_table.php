<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A note of an actor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_extension_notes', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('title', 200);

            $table->timestampsTz();
        });
    }
};
