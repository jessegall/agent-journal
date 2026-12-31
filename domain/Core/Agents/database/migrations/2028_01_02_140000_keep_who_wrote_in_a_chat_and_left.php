<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new #[RunsBesideOldVersion('Fills a new column the old version never reads.')] class extends Migration
{
    /**
     * Marks, for chats from before who left was kept, the users behind those who wrote there and are no member.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            update inboxes set left_user_ids = gone.user_ids
            from (
                select messages.inbox_id,
                    json_agg(distinct coalesce(agents.owner_actor_id, messages.actor_id)) as user_ids
                from messages
                left join agents on agents.actor_id = messages.actor_id
                where messages.actor_id <> '0000000000000000000000jrn1'
                    and not exists (
                        select 1 from inbox_members
                        where inbox_members.inbox_id = messages.inbox_id and inbox_members.actor_id = messages.actor_id
                    )
                group by messages.inbox_id
            ) as gone
            where inboxes.id = gone.inbox_id
            SQL);
    }
};
