<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names the table of the agents that wait for a terminal to start them.
     */
    public function up(): void
    {
        Schema::rename('waiting_subagents', 'waiting_agents');
    }
};
