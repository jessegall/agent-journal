<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the project_storage table and the table of unknown volumes.
     */
    public function up(): void
    {
        Schema::create('project_storage', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();

            $table->string('type', 16);
            $table->text('location');
            $table->ulid('generation')->unique();
            $table->string('status', 16);

            $table->unsignedBigInteger('free_bytes')->nullable();
            $table->unsignedBigInteger('total_bytes')->nullable();

            $table->timestampTz('checked_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('unknown_volumes', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('name', 255)->unique();
            $table->string('fault', 16);
            $table->string('made_at', 40);

            $table->timestampsTz();
        });
    }
};
