<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the native child a tool call started, and the one that changed a file, and finds the calls of a child by its
     * key.
     */
    public function up(): void
    {
        Schema::table('driver_run_hook_calls', function (Blueprint $table): void {
            $table->string('dispatched_subagent_key', 64)->nullable();

            $table->index('native_subagent_key');
            $table->index('dispatched_subagent_key');
        });

        Schema::table('driver_run_file_changes', function (Blueprint $table): void {
            $table->string('native_subagent_key', 64)->nullable();

            $table->index('native_subagent_key');
        });
    }
};
