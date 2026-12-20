<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The builds of the toolkits, their attempts and their checks.
 */
return new class extends Migration
{
    /**
     * Creates the build, attempt and check tables; a journal whose older release made them keeps its own.
     */
    public function up(): void
    {
        if (Schema::hasTable('toolkit_builds')) {
            return;
        }

        Schema::create('toolkit_builds', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('profile_id', 64);
            $table->unsignedInteger('choice_version');

            $table->string('target_digest', 64);
            $table->string('profile_name', 120);
            $table->string('selection_digest', 64);

            $table->jsonb('target');
            $table->string('status', 16);

            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('active_attempt')->nullable();
            $table->unsignedInteger('published_attempt')->nullable();
            $table->unsignedSmallInteger('recoveries')->default(0);

            $table->timestampTz('queued_at')->nullable();
            $table->string('availability', 16)->default('absent');

            $table->timestampsTz();
            $table->unique(['profile_id', 'choice_version', 'target_digest']);
            $table->index(['status', 'queued_at', 'id']);
        });

        Schema::create('toolkit_attempts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('toolkit_build_id')->constrained('toolkit_builds')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('lease_hash', 64)->nullable();
            $table->timestampTz('lease_until')->nullable();
            $table->string('release', 64);

            $table->jsonb('observed_target')->nullable();

            $table->jsonb('steps')->default('[]');
            $table->jsonb('artifact_refs')->default('[]');

            $table->string('image_digest', 80)->nullable();
            $table->string('proof_digest', 64)->nullable()->unique();
            $table->string('status', 16);

            $table->text('tail')->nullable();

            $table->unsignedInteger('dropped_bytes')->default(0);
            $table->unsignedInteger('dropped_lines')->default(0);

            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();

            $table->timestampsTz();
            $table->unique(['toolkit_build_id', 'number']);
            $table->index(['lease_until', 'id']);
        });

        Schema::create('toolkit_checks', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('toolkit_build_id')->constrained('toolkit_builds')->cascadeOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->string('check_key', 160);
            $table->boolean('essential');

            $table->string('tool', 100);
            $table->string('alias', 64);
            $table->string('expected_path', 255);
            $table->string('resolved_path', 255)->nullable();
            $table->string('status', 16);

            $table->integer('exit_code')->nullable();
            $table->unsignedInteger('elapsed_ms')->default(0);
            $table->text('tail')->nullable();

            $table->unsignedInteger('dropped_bytes')->default(0);
            $table->unsignedInteger('dropped_lines')->default(0);

            $table->timestampsTz();
            $table->unique(['toolkit_build_id', 'attempt_number', 'check_key']);
        });

        DB::statement('create index toolkit_builds_history on toolkit_builds (profile_id, created_at desc, id desc)');
    }
};
