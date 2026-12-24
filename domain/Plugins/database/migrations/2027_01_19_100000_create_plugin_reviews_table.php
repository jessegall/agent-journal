<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What an agent wrote about a check of a plugin, apart from the findings of the check, and the choice of an owner that
 * lets it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_plugins', static function (Blueprint $table): void {
            $table->jsonb('review_consent')->nullable();
        });

        Schema::create('plugin_reviews', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('plugin_id')->constrained('plugins')->cascadeOnDelete();
            $table->foreignUlid('run_id')->constrained('plugin_check_runs')->cascadeOnDelete();
            $table->ulid('actor_id');
            $table->ulid('agent_actor_id')->index();
            $table->ulid('inbox_id');
            $table->string('model');
            $table->unsignedSmallInteger('minutes');
            $table->string('state')->index();
            $table->jsonb('remarks');
            $table->text('summary')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['plugin_id', 'run_id', 'id']);
        });
    }
};
