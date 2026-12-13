<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the storage_operations table, and gives a storage the facts of its volume.
     */
    public function up(): void
    {
        Schema::create('storage_operations', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUlid('storage_id')->constrained('project_storage')->cascadeOnDelete();

            $table->string('type', 32);
            $table->ulid('generation');
            $table->unsignedInteger('progress')->default(0);
            $table->string('status', 16);
            $table->text('outcome')->default('');
            $table->unsignedBigInteger('reserved_bytes');

            $table->timestampsTz();
        });

        Schema::table('project_storage', function (Blueprint $table): void {
            $table->json('volume')->nullable();
        });
    }
};
