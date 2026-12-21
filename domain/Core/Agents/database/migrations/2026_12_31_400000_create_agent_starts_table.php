<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The last start of each agent for each inbox: the steps it goes through and how far each is.
 */
return new class extends Migration
{
    /**
     * Creates the agent_starts table.
     */
    public function up(): void
    {
        Schema::create('agent_starts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('inbox_id', 64)->index();

            $table->string('cause', 16);
            $table->string('status', 16);
            $table->jsonb('steps');
            $table->jsonb('failure')->nullable();

            $table->timestampsTz();
            $table->unique(['actor_id', 'inbox_id']);
        });
    }
};
