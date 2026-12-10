<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A log line of a task, numbered within its task; it goes with its task.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_logs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->string('actor_id', 64);
            $table->unsignedInteger('number');
            $table->text('text');
            $table->boolean('is_important');
            $table->timestampsTz();
            $table->unique(['task_id', 'number']);
        });
    }
};
