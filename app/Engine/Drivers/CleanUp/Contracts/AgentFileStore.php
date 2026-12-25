<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Contracts;

/**
 * The files agents in containers of the journal leave outside their copy of the project: the transcripts of their sessions
 * and the folder their container shared with the journal.
 */
interface AgentFileStore
{
    /**
     * The actors that have such files, those of agents that are gone too.
     *
     * @return list<string>
     */
    public function actorIds(): array;

    /**
     * Removes the files of the actor and forgets its sessions, so a next turn begins a new one. While it works nothing
     * happens.
     */
    public function removeUnused(string $actorId): void;
}
