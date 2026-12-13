<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The records docked above each chat's message box, at most six open at once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_dock_items', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();

            $table->string('record', 100);

            $table->boolean('is_pinned');
            $table->boolean('is_waiting');

            $table->timestampTz('shown_at');
            $table->timestampTz('closed_at')->nullable();

            $table->unsignedInteger('version');
            $table->timestampsTz();
            $table->unique(['inbox_id', 'record']);
        });
    }
};
