<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps who came for the machines. A line outlives its machine, so it names it by its id alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_log_lines', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('actor_id')->constrained('actors')->cascadeOnDelete();
            $table->ulid('machine_id')->nullable();
            $table->string('type', 20);
            $table->string('door', 8)->nullable();
            $table->string('caller', 45)->nullable();
            $table->unsignedInteger('times')->default(0);
            $table->char('fingerprint', 64)->unique();
            $table->timestampTz('last_at');
            $table->timestampsTz();

            $table->index(['last_at', 'id']);
            $table->index('actor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_log_lines');
    }
};
