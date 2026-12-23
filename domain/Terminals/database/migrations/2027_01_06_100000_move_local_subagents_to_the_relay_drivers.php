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
     * The same for the first subagents on the user's machine, which stood on the driver of a user's own terminal.
     */
    private const array RELAY_KEYS_OF_TERMINALS = [
        'claude.terminal' => 'claude.local-print',
        'codex.terminal' => 'codex.local-exec',
    ];

    /**
     * Puts each subagent that the terminal of its parent starts on the driver that says so. The runs of one that stood on
     * the driver of an agent in a container go along; those of one on a terminal's driver ran as that says, and stay.
     */
    public function up(): void
    {
        $subagents = DB::table('terminal_chats')->whereNotNull('parent_actor_id')->select('agent_actor_id');

        foreach ([...self::RELAY_KEYS, ...self::RELAY_KEYS_OF_TERMINALS] as $earlier => $relay) {
            DB::table('agents')
                ->where('driver', $earlier)
                ->whereIn('actor_id', $subagents)
                ->update(['driver' => $relay]);
        }

        foreach (self::RELAY_KEYS as $container => $relay) {
            DB::table('driver_runs')
                ->where('driver', $container)
                ->where('type', 'terminal')
                ->whereIn('actor_id', $subagents)
                ->update(['driver' => $relay]);
        }
    }
};
