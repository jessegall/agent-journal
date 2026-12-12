<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The state that held an agent's tools until it read its messages is now the one that gives them to it while it works.
 */
return new class extends Migration
{
    /**
     * Renames the kept frames and empties their values.
     */
    public function up(): void
    {
        DB::table('actor_frames')->where('type', 'inboxes.root')->update(['type' => 'agents.messages', 'data' => '{}']);
    }
};
