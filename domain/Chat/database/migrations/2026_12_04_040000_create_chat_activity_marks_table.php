<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A small mark in an agent's chat for something it did beside talking: reading a skill, keeping or weighing a memory.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_activity_marks', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_type');
            $table->string('actor_id');
            $table->string('kind');
            $table->string('subject');
            $table->timestampsTz();

            $table->index(['actor_type', 'actor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_activity_marks');
    }
};
