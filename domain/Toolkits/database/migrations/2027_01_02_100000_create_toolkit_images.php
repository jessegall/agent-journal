<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The images: named sets of toolkits, each with the toolkits of its last Build and of its last good build.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toolkit_images', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('name', 120);
            $table->jsonb('toolkits')->default('[]');
            $table->string('status', 16)->default('not_built');
            $table->unsignedInteger('version')->default(0);

            $table->jsonb('build_pins')->default('[]');
            $table->string('build_digest', 64)->nullable();

            $table->jsonb('live_pins')->default('[]');
            $table->jsonb('live_keys')->default('[]');
            $table->string('live_digest', 64)->nullable();
            $table->timestampTz('built_at')->nullable();

            $table->timestampsTz();
            $table->index('name');
            $table->index('build_digest');
        });
    }
};
