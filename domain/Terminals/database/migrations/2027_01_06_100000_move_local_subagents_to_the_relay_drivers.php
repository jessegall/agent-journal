<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The driver of a subagent on the user's machine by the one it was stored on before.
     */
    private const array RELAY_KEYS = [
        'claude.stream-json' => 'claude.local-print',
        'codex.app-server' => 'codex.local-exec',
    ];

    /**
     * Puts each subagent that the terminal of its parent starts, and its runs there, on the driver that says so. They
     * stood on the driver of an agent in a container.
     */
    public function up(): void
    {
        $subagents = DB::table('terminal_chats')->whereNotNull('parent_actor_id')->select('agent_actor_id');

        foreach (self::RELAY_KEYS as $container => $relay) {
            DB::table('agents')
                ->where('driver', $container)
                ->whereIn('actor_id', $subagents)
                ->update(['driver' => $relay]);

            DB::table('driver_runs')
                ->where('driver', $container)
                ->where('type', 'terminal')
                ->whereIn('actor_id', $subagents)
                ->update(['driver' => $relay]);
        }
    }
};
