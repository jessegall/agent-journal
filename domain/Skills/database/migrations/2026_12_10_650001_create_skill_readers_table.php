<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who has read a skill: one row per reader, gone with its skill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skill_readers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->string('actor_id', 64);
            $table->timestampTz('read_at');
            $table->unique(['skill_id', 'actor_id']);
            $table->index('actor_id');
        });
    }
};
