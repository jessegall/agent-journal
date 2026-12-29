<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * A domain that tracks an answer a child agent is waiting for; its events are also events of what an agent waits for.
 */
interface WorkWaitSource
{
    /**
     * The inboxes in which a user still owes each of the agents an answer, by their actors' ids; an agent that is owed
     * none is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, list<string>>
     */
    public function askedInboxIds(array $actorIds): array;

    /**
     * Which of the agents a user still owes an answer in any inbox, by their actors' ids.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function waitingActorIds(array $actorIds): array;
}
