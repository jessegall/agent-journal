<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An agent's refused start of a task that waits on others: kept until the task can start, is started or ends, or the
 * agent drops it. Each review counts up its version, so a late review never undoes a newer one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_start_waits', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('task_id')->constrained('tasks');
            $table->string('actor_type', 16);
            $table->string('actor_id', 64);
            $table->unsignedInteger('version')->default(0);
            $table->string('end_reason', 16)->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->timestampsTz();
            $table->index(['task_id', 'ended_at']);
            $table->index(['actor_type', 'actor_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_start_waits');
    }
};
