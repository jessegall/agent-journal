<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the agent_publications and publication_versions tables: the versions of the files each agent gets.
     */
    public function up(): void
    {
        Schema::create('agent_publications', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->ulid('actor_id')->unique();

            $table->timestampsTz();
        });

        Schema::create('publication_versions', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('publication_id')->constrained('agent_publications')->cascadeOnDelete();

            $table->integer('number');
            $table->text('digest');
            $table->jsonb('files');

            $table->timestampsTz();

            $table->unique(['publication_id', 'number']);
        });
    }
};
