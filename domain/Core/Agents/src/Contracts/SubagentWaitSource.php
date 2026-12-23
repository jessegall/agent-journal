<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * A domain that tracks an answer a subagent is waiting for; its events are also events of what an agent waits for.
 */
interface SubagentWaitSource
{
    /**
     * Whether an answer from a user is still owed to this agent in its assignment inbox.
     */
    public function waitsForUser(Actor $agent, string $inboxId): bool;

    /**
     * Which of the agents a user still owes an answer in any inbox, by their actors' ids.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function waitingActorIds(array $actorIds): array;
}
