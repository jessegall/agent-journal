<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The deliveries of an agent's waiting messages to its program: which messages a turn hands over, and whether it is
 * still waiting, being handed over or was taken.
 */
return new class extends Migration
{
    /**
     * Creates the turn_deliveries table.
     */
    public function up(): void
    {
        Schema::create('turn_deliveries', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('inbox_id', 64);
            $table->string('cause_key', 191)->unique();

            $table->jsonb('message_ids');
            $table->string('status', 16);
            $table->unsignedInteger('version')->default(1);
            $table->text('reason')->nullable();

            $table->timestampsTz();
            $table->index(['actor_id', 'inbox_id', 'status']);
        });
    }
};
