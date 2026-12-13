<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the project_leftovers table: what is left of a deleted project, kept apart from its records.
     */
    public function up(): void
    {
        Schema::create('project_leftovers', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->ulid('project_id');

            $table->text('project_name');
            $table->integer('project_number');
            $table->ulid('actor_id');

            $table->jsonb('backups');
            $table->jsonb('volumes');
            $table->jsonb('folder_grants');

            $table->boolean('is_cleaned')->default(false);

            $table->timestampsTz();
        });
    }
};
