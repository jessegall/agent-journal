<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * A place an agent runs other than the journal's containers, such as a terminal on the user's machine: it claims its
 * agents, and work for them is handed to it instead of starting a turn.
 */
interface AgentRunner
{
    /**
     * Whether the agent runs here.
     */
    public function claims(string $actorId): bool;

    /**
     * The agents of the list that run here.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function claimedAmong(array $actorIds): array;

    /**
     * Hands the agent work that waits for it, which it takes up in its own place.
     */
    public function deliver(AgentNotice $notice): void;
}
