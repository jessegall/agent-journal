<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Gives the actors of the agents that exist already their agents' names.
     */
    public function up(): void
    {
        DB::statement('update actors set name = agents.name from agents where agents.actor_id = actors.id');
    }
};
