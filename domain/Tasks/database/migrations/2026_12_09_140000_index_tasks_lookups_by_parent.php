<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A run's history and log, a dependency's history and a creator's tasks are found by indexes that lead with them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_history', function (Blueprint $table): void {
            $table->index('task_run_id');
        });

        Schema::table('task_log_entries', function (Blueprint $table): void {
            $table->index('task_run_id');
        });

        Schema::table('task_dependency_history', function (Blueprint $table): void {
            $table->index('task_dependency_id');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->index(['creator_type', 'creator_id']);
        });
    }
};
