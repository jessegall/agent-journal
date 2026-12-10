<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disabled_skills', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('skill_key', 64)->unique();
            $table->string('actor_type', 32);
            $table->string('actor_id', 64);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disabled_skills');
    }
};
