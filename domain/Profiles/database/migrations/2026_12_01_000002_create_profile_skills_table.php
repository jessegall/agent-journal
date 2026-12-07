<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_skills', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->string('skill_key', 64);
            $table->string('access', 16);
            $table->string('actor_type', 32);
            $table->string('actor_id', 64);
            $table->timestampsTz();

            $table->unique(['profile_id', 'skill_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_skills');
    }
};
