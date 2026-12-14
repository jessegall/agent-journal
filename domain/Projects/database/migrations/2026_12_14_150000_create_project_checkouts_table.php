<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the project_checkouts table, with one checkout that has not ended per project and actor, and gives a storage
     * what its volume is for.
     */
    public function up(): void
    {
        Schema::create('project_checkouts', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->ulid('actor_id');

            $table->foreignUlid('storage_id')->constrained('project_storage')->cascadeOnDelete();
            $table->foreignUlid('source_id')->constrained('project_storage')->cascadeOnDelete();

            $table->string('mode', 16);
            $table->string('status', 16);

            $table->ulid('operation_id');
            $table->ulid('generation');

            $table->string('start_commit', 64)->default('');
            $table->string('branch')->default('');

            $table->timestampsTz();
        });

        DB::statement("create unique index project_checkouts_one_active on project_checkouts (project_id, actor_id) where status <> 'ended'");

        Schema::table('project_storage', function (Blueprint $table): void {
            $table->string('purpose', 32)->default('repository');
        });
    }
};
