<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An actor's conversation with one provider program: the driver it runs on and the provider's own session id.
 */
return new class extends Migration
{
    /**
     * Creates the agent_sessions table.
     */
    public function up(): void
    {
        Schema::create('agent_sessions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->string('driver', 64);
            $table->string('provider_session_id', 128);
            $table->timestampsTz();
            $table->unique(['actor_id', 'driver']);
        });
    }
};
