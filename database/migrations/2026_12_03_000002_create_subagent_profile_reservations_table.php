<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A profile that runs one at a time is held by the one delegated job that runs it, until that job's child is cleaned
 * up; the unique profile key keeps a second job from holding it too.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subagent_profile_reservations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('profile_key', 128)->unique();
            $table->char('job_id', 26)->unique();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subagent_profile_reservations');
    }
};
