<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The still screens of each version: what each is made of, and the finished file or why there is none.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artifact_screens', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('version_id')->constrained('artifact_versions')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('title', 200);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedSmallInteger('position');
            $table->char('source_digest', 64);
            $table->char('rules', 64)->nullable();
            $table->string('state', 16);
            $table->char('file_digest', 64)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->json('left_out')->nullable();
            $table->string('reason', 32)->nullable();
            $table->unsignedInteger('took_ms')->nullable();
            $table->ulid('claim_id')->nullable()->index();
            $table->timestampTz('claimed_at')->nullable();
            $table->timestampsTz();

            $table->unique(['version_id', 'name']);
            $table->index(['state', 'claimed_at']);
            $table->index('source_digest');
            $table->index('file_digest');
        });
    }
};
