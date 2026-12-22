<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A plugin switched on for one project: the checkout it works in, the release chosen, its state, the revision of its
 * grant and its settings. One per plugin and project.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_plugins', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('plugin_id')->constrained('plugins')->cascadeOnDelete();
            $table->foreignUlid('release_id')->constrained('plugin_releases');
            $table->string('project_id', 26);
            $table->string('checkout_id', 26);
            $table->string('state', 16);
            $table->unsignedInteger('grant_revision')->default(0);
            $table->json('settings');
            $table->timestampsTz();

            $table->unique(['plugin_id', 'project_id']);
        });
    }
};
