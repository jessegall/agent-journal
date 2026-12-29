<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The designs and reports agents make, their versions and the files of a version. A file without a version holds room
 * for one that is being published. Their numbers come from a sequence of their own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE artifacts_number_seq START WITH 1');

        Schema::create('artifacts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->index();
            $table->string('user_id', 64)->index();
            $table->unsignedBigInteger('number')->unique();
            $table->string('type', 16);
            $table->string('title', 200);
            $table->string('summary', 400)->nullable();
            $table->string('project_key', 100)->nullable();
            $table->unsignedInteger('version');
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE artifacts_number_seq OWNED BY artifacts.number');

        Schema::create('artifact_versions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('artifact_id')->constrained('artifacts')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('actor_id', 64);
            $table->string('change', 200);
            $table->timestampsTz();

            $table->unique(['artifact_id', 'number']);
        });

        Schema::create('artifact_files', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('artifact_id')->nullable()->constrained('artifacts')->nullOnDelete();
            $table->foreignUlid('version_id')->nullable()->constrained('artifact_versions')->nullOnDelete();
            $table->string('actor_id', 64);
            $table->string('name', 200)->nullable();
            $table->char('digest', 64);
            $table->unsignedBigInteger('size');
            $table->string('type', 16);
            $table->string('upload_id', 26)->nullable();
            $table->timestampsTz();

            $table->unique(['version_id', 'name']);
            $table->index(['digest', 'size']);
            $table->index('artifact_id');
        });

        DB::statement('CREATE INDEX artifact_files_without_a_version ON artifact_files (created_at) WHERE version_id IS NULL');
    }
};
