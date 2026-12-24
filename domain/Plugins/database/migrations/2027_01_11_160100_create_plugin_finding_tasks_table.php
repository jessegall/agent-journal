<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each task that was made of findings, with the files it is about, so a file shows who already works on it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_finding_tasks', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('plugin_id')->constrained('plugins')->cascadeOnDelete();
            $table->ulid('project_id');
            $table->ulid('task_id');
            $table->json('paths');
            $table->timestamps();

            $table->index(['plugin_id', 'project_id', 'id']);
        });
    }
};
