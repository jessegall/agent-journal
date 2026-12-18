<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The publications of projects to new GitHub repositories.
 */
return new class extends Migration
{
    /**
     * Creates the table.
     */
    public function up(): void
    {
        Schema::create('repository_publications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->index();
            $table->foreignUlid('account_id')->constrained('integration_accounts')->cascadeOnDelete();
            $table->ulid('project_id')->index();

            $table->string('name', 100);
            $table->string('visibility', 16);
            $table->string('status', 16);
            $table->string('repository', 200)->nullable();

            $table->text('note')->nullable();

            $table->unsignedInteger('attempt');
            $table->string('token_digest', 64)->nullable()->index();
            $table->timestampsTz();
        });
    }
};
