<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The profile each agent works by, one at most.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_profiles', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->foreignUlid('actor_id')->unique()->constrained('actors')->cascadeOnDelete();

            $table->timestampsTz();
        });
    }
};
