<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives an agent that works for nobody, or for another agent, the user of the agent it belongs to.
 */
return new class extends Migration
{
    /**
     * Goes from each agent with a user down to the agents below it that have none, however deep they stand.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            with recursive placed as (
                select agents.id, agents.actor_id, agents.parent_id, agents.owner_actor_id,
                    owner.actor_id is null as has_user
                from agents
                left join agents as owner on owner.actor_id = agents.owner_actor_id
            ), settled as (
                select id, actor_id, owner_actor_id from placed
                where owner_actor_id is not null and has_user
                union
                select placed.id, placed.actor_id, settled.owner_actor_id from placed
                join settled on settled.actor_id = placed.owner_actor_id
                    or (placed.owner_actor_id is null and settled.id = placed.parent_id)
                where placed.owner_actor_id is null or not placed.has_user
            )
            update agents set owner_actor_id = settled.owner_actor_id from settled
            where settled.id = agents.id and agents.owner_actor_id is distinct from settled.owner_actor_id
            SQL);
    }
};
