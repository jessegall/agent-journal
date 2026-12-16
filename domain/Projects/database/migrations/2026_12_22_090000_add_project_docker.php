<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets every project run its own Docker, and creates the table of each project folder's Docker store and the
     * container that holds it now.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->boolean('docker_allowed')->default(true);
        });

        Schema::create('project_docker_stores', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUlid('storage_id')->constrained('project_storage')->cascadeOnDelete();

            $table->ulid('generation');

            $table->string('state', 24);
            $table->string('writer_id', 64)->nullable();

            $table->ulid('actor_id')->nullable();
            $table->timestampTz('used_at');
            $table->unsignedInteger('grant_version')->default(0);

            $table->timestampsTz();

            $table->unique(['storage_id', 'generation']);
            $table->index(['writer_id']);
        });
    }
};
