<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table of the agents on the server that work in the linked folder of a project.
     */
    public function up(): void
    {
        Schema::create('project_folder_agents', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->ulid('actor_id')->unique();

            $table->timestampsTz();
        });
    }
};
