<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A manual check of a plugin on one project's checkout: the grant revision it was started under, its state, the worker
 * that holds it and until when, the exact snapshot it read and its outcome as rule ids and places. No log or source
 * text is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_check_runs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('plugin_id')->constrained('plugins')->cascadeOnDelete();
            $table->foreignUlid('release_id')->constrained('plugin_releases');
            $table->string('project_id', 26);
            $table->string('checkout_id', 26);
            $table->string('actor_id', 26);
            $table->unsignedInteger('grant_revision');
            $table->string('state', 16);
            $table->string('claim', 26)->nullable();
            $table->timestampTz('claimed_until')->nullable();
            $table->string('snapshot_folder', 32)->nullable();
            $table->string('snapshot_digest', 80)->nullable();
            $table->string('head', 64)->nullable();
            $table->json('findings')->nullable();
            $table->json('coverage')->nullable();
            $table->string('reason', 32)->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->timestampsTz();

            $table->index(['plugin_id', 'project_id', 'created_at']);
            $table->index(['state', 'claimed_until']);
        });
    }
};
