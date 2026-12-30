<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps each press for a line that waits until the journal has the program.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_line_requests', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('actor_id')->constrained('actors')->cascadeOnDelete();
            $table->foreignUlid('machine_id')->nullable()->constrained('machines')->cascadeOnDelete();
            $table->timestampsTz();

            $table->index(['actor_id', 'machine_id']);
            $table->index('machine_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_line_requests');
    }
};
