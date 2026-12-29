<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The link of an artifact, the frozen copies a link shows with their screens, and the one lease of the whole journal that
 * says until when links open and at which address. All times are in UTC.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artifact_releases', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('artifact_id')->constrained('artifacts')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('reviewer_actor_id', 64)->index();
            $table->string('origin', 255);
            $table->string('door', 16);
            $table->string('title', 200);
            $table->string('type', 16);
            $table->string('writer_rules', 64);
            $table->string('state', 16);
            $table->timestampTz('review_deadline')->index();
            $table->char('manifest_hash', 64)->nullable();
            $table->unsignedBigInteger('bytes')->default(0);
            $table->timestampsTz();

            $table->unique(['id', 'artifact_id']);
            $table->index(['artifact_id', 'version']);
            $table->index('origin');
            $table->foreign(['artifact_id', 'version'])->references(['artifact_id', 'number'])->on('artifact_versions');
        });

        Schema::create('artifact_release_screens', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('release_id')->constrained('artifact_releases')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('caption', 80);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedBigInteger('length');
            $table->char('digest', 64);
            $table->timestampsTz();

            $table->unique(['release_id', 'position']);
        });

        Schema::create('artifact_links', function (Blueprint $table): void {
            $table->foreignUlid('artifact_id')->primary()->constrained('artifacts')->cascadeOnDelete();
            $table->ulid('release_id')->nullable()->index();
            $table->char('secret_digest', 64)->nullable()->unique();
            $table->unsignedBigInteger('generation');
            $table->string('issuer_actor_id', 64)->index();
            $table->uuid('operation_id');
            $table->timestampTz('issued_at');
            $table->timestampTz('expires_at')->index();
            $table->timestampTz('ended_at')->nullable();
            $table->string('end_reason', 24)->nullable();
            $table->timestampsTz();

            $table->foreign(['release_id', 'artifact_id'])->references(['id', 'artifact_id'])->on('artifact_releases');
        });

        Schema::create('artifact_link_lease', function (Blueprint $table): void {
            $table->string('id', 16)->primary();
            $table->timestampTz('leased_until')->nullable();
            $table->string('origin', 255)->nullable();
            $table->string('door', 16)->nullable();
            $table->string('writer_rules', 64)->nullable();
            $table->string('viewer_build', 64)->nullable();
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestampsTz();
        });
    }
};
