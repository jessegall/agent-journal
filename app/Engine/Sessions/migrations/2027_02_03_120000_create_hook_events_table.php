<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The hooks that got their response and still have to be handled, in the order they came. A row names its run without a
 * foreign key, as that would make a hook wait for the row of its run.
 */
return new class extends Migration
{
    /**
     * Creates the hook_events table.
     */
    public function up(): void
    {
        Schema::create('hook_events', static function (Blueprint $table): void {
            $table->id();

            $table->ulid('hook_id')->unique();

            $table->ulid('run_id');
            $table->string('actor_id', 64);
            $table->text('payload');
            $table->unsignedSmallInteger('attempts')->default(0);

            $table->timestampTz('created_at');

            $table->index(['actor_id', 'id']);
        });
    }
};
