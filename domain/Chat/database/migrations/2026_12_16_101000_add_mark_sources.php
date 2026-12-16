<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a chat mark came from: the domain and action that wrote it, the run and the one occurrence it stands for, the
 * process it shows, its safe muted words and the sealed content its dialog opens. A mark from before has none of them.
 */
return new class extends Migration
{
    /**
     * Adds the source of a mark to chat marks.
     */
    public function up(): void
    {
        Schema::table('chat_marks', function (Blueprint $table): void {
            $table->string('owner')->nullable();
            $table->string('mark_key')->nullable();

            $table->unsignedSmallInteger('version')->default(0);

            $table->string('run_id', 26)->nullable();
            $table->string('occurrence')->nullable()->unique();
            $table->string('process_id', 26)->nullable();
            $table->string('preview', 64)->default('');

            $table->longText('snapshot')->nullable();

            $table->index(['inbox_id', 'run_id']);
        });
    }
};
