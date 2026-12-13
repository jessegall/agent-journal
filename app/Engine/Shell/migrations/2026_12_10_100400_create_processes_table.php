<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every shell command an agent ran: its command line and what it printed, nothing until it finished.
 */
return new class extends Migration
{
    /**
     * Creates the processes table.
     */
    public function up(): void
    {
        Schema::create('processes', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('run_id', 26);
            $table->string('tool_call_id', 120);

            $table->text('command');
            $table->longText('output')->nullable();
            $table->string('state', 20);
            $table->timestampsTz();
            $table->unique(['run_id', 'tool_call_id']);
        });
    }
};
