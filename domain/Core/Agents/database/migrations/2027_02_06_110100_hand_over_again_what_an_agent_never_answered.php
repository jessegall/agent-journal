<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * An agent whose account changed did not find its conversation, and its turns ended without a word while its messages counted
 * as read. It goes on by itself, with every message since its last own one.
 */
return new class extends Migration
{
    /**
     * The newest turn of each agent whose image was refused for its conversation, when its driver only ended in it.
     */
    private const string SILENT_TURNS = <<<'SQL'
        select turn.id, turn.actor_id, substring(turn.subject from 7) as inbox_id
        from (
            select distinct on (run.actor_id) run.id, run.actor_id, run.subject, run.is_ended
            from driver_runs run
            join agent_sessions session on session.actor_id = run.actor_id and session.driver = run.driver
            where run.type = 'turn' and session.driver_image ->> 'resumeBlock' = 'resume_failed'
            order by run.actor_id, run.created_at desc, run.id desc
        ) turn
        where turn.is_ended
            and turn.subject like 'inbox:%'
            and not exists (
                select 1
                from driver_run_hook_calls call
                where call.driver_run_id = turn.id and call.event <> 'SessionEnd'
            )
        SQL;

    /**
     * Marks those messages as not read, and the turn as one its agent goes on with.
     */
    public function up(): void
    {
        $turns = self::SILENT_TURNS;

        DB::statement(<<<SQL
            delete from message_readers reader
            using messages message, ({$turns}) silent
            where reader.message_id = message.id
                and reader.actor_id = silent.actor_id
                and message.inbox_id = silent.inbox_id
                and message.actor_id <> silent.actor_id
                and message.created_at > coalesce(
                    (
                        select max(own.created_at)
                        from messages own
                        where own.inbox_id = silent.inbox_id and own.actor_id = silent.actor_id
                    ),
                    '-infinity'
                )
            SQL);

        DB::statement("update driver_runs set is_to_go_on = true where id in (select id from ({$turns}) silent)");
    }

    /**
     * Leaves the turns as they are, as which messages were read before is not kept.
     */
    public function down(): void {}
};
