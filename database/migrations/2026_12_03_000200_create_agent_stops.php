<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each time an agent stops, once: the stop's id (the turn it stopped after), the agent, its parent then and the
 * session, so the parent is told once however often the stop is reported.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_stops', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->char('agent_id', 26);
            $table->char('parent_agent_id', 26)->nullable();
            $table->char('session_id', 26);
            $table->timestamps();

            $table->foreign('agent_id')->references('id')->on('agents');
            $table->index(['parent_agent_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_stops');
    }
};
