<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What each profile chose from the catalogue, every Save it made, and the builds, attempts and checks of its images.
 */
return new class extends Migration
{
    /**
     * Creates the selection, choice, build, attempt and check tables.
     */
    public function up(): void
    {
        Schema::create('toolkit_selections', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('profile_id', 64)->unique();

            $table->unsignedInteger('version')->default(0);
            $table->unsignedInteger('applied_version')->default(0);

            $table->jsonb('applied_keys')->default('[]');
            $table->jsonb('draft')->nullable();

            $table->string('draft_actor_id', 64)->nullable();
            $table->timestampTz('draft_at')->nullable();
            $table->string('last_provider', 32)->nullable();
            $table->timestampTz('retired_at')->nullable();

            $table->timestampsTz();
        });

        Schema::create('toolkit_choices', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('toolkit_selection_id')->constrained('toolkit_selections')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('profile_name', 120);
            $table->jsonb('manifest');

            $table->string('digest', 64);
            $table->string('actor_id', 64);

            $table->unsignedInteger('restored_from')->nullable();

            $table->timestampsTz();
            $table->unique(['toolkit_selection_id', 'number']);
        });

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
            $table->text('last_line')->default('');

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
            $table->string('stage', 32)->default('');

            $table->jsonb('steps')->default('[]');
            $table->jsonb('artifact_refs')->default('[]');

            $table->string('image_digest', 80)->nullable();
            $table->string('proof_digest', 64)->nullable()->unique();
            $table->string('status', 16);

            $table->text('tail')->default('');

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
            $table->text('tail')->default('');

            $table->unsignedInteger('dropped_bytes')->default(0);
            $table->unsignedInteger('dropped_lines')->default(0);

            $table->timestampsTz();
            $table->unique(['toolkit_build_id', 'attempt_number', 'check_key']);
        });

        DB::statement('create index toolkit_selections_applied_keys on toolkit_selections using gin (applied_keys)');
        DB::statement('create index toolkit_choices_history on toolkit_choices (toolkit_selection_id, created_at desc, id desc)');
        DB::statement('create index toolkit_builds_history on toolkit_builds (profile_id, created_at desc, id desc)');
    }
};
