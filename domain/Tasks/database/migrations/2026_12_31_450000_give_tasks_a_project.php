<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the project a task is for. Of the tasks there are, nobody said yet whether they have one, so the journal starts
 * none of them by itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->ulid('project_id')->nullable();
            $table->boolean('is_project_known')->default(true);

            $table->foreign('project_id')->references('id')->on('projects')->restrictOnDelete();
            $table->index(['project_id', 'status']);
        });

        DB::table('tasks')->update(['is_project_known' => false]);
    }

    public function down(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropForeign(['project_id']);
            $table->dropIndex(['project_id', 'status']);
            $table->dropColumn(['project_id', 'is_project_known']);
        });
    }
};
