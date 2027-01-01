<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which screens of an artifact an agent still works on, and whether a version was published so.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('artifacts', function (Blueprint $table): void {
            $table->ulid('in_progress_actor_id')->nullable();
            $table->jsonb('in_progress_screens')->default('[]');
            $table->timestamp('in_progress_until')->nullable();

            $table->index(['in_progress_actor_id'])->online();
        });

        Schema::table('artifact_versions', function (Blueprint $table): void {
            $table->boolean('is_in_progress')->default(false);
        });
    }
};
