<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates one row per proved start of a native child: the child and host actors, the run, the session digest, the
     * child's own identity, its order and its status.
     */
    public function up(): void
    {
        Schema::create('native_occurrences', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('child_actor_id');
            $table->ulid('host_actor_id');
            $table->ulid('driver_run_id');

            $table->string('session_digest', 64);
            $table->string('occurrence', 191);

            $table->unsignedInteger('sequence');
            $table->string('status', 20);
            $table->timestamps();

            $table->unique(['child_actor_id', 'occurrence']);
            $table->index(['driver_run_id', 'status']);
        });
    }
};
