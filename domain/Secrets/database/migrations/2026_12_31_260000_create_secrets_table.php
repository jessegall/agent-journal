<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The names of the secrets of each user, with the reference of the sealed value.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secrets', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('name', 80);
            $table->string('reference', 64);

            $table->timestampTz('replaced_at');
            $table->timestampsTz();

            $table->unique(['actor_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secrets');
    }
};
