<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A revoked profile revision is kept as its exact retirement: each held revision becomes a retirement at the time it
 * was held, before the holds go.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_revision_retirements', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('profile_key', 128);
            $table->unsignedInteger('profile_revision');
            $table->timestampTz('retired_at');
            $table->timestampsTz();
            $table->unique(['profile_key', 'profile_revision']);
        });

        DB::statement(<<<'SQL'
            INSERT INTO profile_revision_retirements (id, profile_key, profile_revision, retired_at, created_at, updated_at)
            SELECT id, profile_key, profile_revision, created_at, created_at, updated_at FROM profile_revision_holds
            SQL);

        Schema::drop('profile_revision_holds');
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_revision_retirements');
    }
};
