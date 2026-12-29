<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the machines that may ask the journal for work.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machines', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('actor_id')->constrained('actors')->cascadeOnDelete();
            $table->string('name', 60)->nullable();
            $table->char('code_digest', 64)->nullable()->unique();
            $table->timestampTz('code_expires_at');
            $table->char('key_digest', 64)->nullable()->unique();
            $table->timestampTz('seen_until')->nullable();
            $table->timestampsTz();

            $table->unique(['actor_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
