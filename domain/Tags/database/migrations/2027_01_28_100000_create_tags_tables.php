<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A subject by its name, and the records it gathers. The key is the name without what does not count in it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('name', 40);
            $table->string('key', 40)->unique();

            $table->timestampsTz();
        });

        Schema::create('tagged_records', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tag_id')->constrained()->cascadeOnDelete();

            $table->string('actor_id', 64);
            $table->string('record_type', 40);

            $table->ulid('record_id');
            $table->timestampTz('created_at');

            $table->unique(['tag_id', 'record_type', 'record_id']);
            $table->index(['record_type', 'record_id']);
        });
    }
};
