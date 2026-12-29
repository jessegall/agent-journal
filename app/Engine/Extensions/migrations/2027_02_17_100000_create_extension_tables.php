<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the tables of the extensions and of each version of one that was looked at.
     */
    public function up(): void
    {
        Schema::create('extensions', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('package', 255)->unique();
            $table->string('key', 200)->index();
            $table->string('title', 100)->nullable();
            $table->string('address', 500);
            $table->string('added_by_actor_id', 64);

            $table->jsonb('facts')->nullable();
            $table->timestampTz('data_kept_at')->nullable();

            $table->timestampsTz();
        });

        Schema::create('extension_versions', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('extension_id')->constrained('extensions')->cascadeOnDelete();

            $table->string('commit', 40);
            $table->string('version', 120);
            $table->string('made_for', 60)->nullable();
            $table->string('digest', 64);

            $table->longText('files');

            $table->jsonb('facts');
            $table->jsonb('refusals');

            $table->string('approved_by_actor_id', 64)->nullable();

            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('used_at')->nullable();

            $table->timestampsTz();

            $table->index(['extension_id', 'used_at']);
            $table->index(['used_at', 'created_at']);

            $table->unique(['extension_id', 'digest']);
        });
    }
};
