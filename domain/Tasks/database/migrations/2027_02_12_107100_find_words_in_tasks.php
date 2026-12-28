<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the tasks and log lines that hold some words without reading the text of every one.
     */
    public function up(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->rawIndex('title gin_trgm_ops', 'tasks_title_words_index')->algorithm('gin');
            $table->rawIndex('brief gin_trgm_ops', 'tasks_brief_words_index')->algorithm('gin');
            $table->rawIndex('outcome gin_trgm_ops', 'tasks_outcome_words_index')->algorithm('gin');
        });

        Schema::table('task_logs', static function (Blueprint $table): void {
            $table->rawIndex('text gin_trgm_ops', 'task_logs_text_words_index')->algorithm('gin');
        });
    }
};
