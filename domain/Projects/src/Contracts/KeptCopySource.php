<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

/**
 * Says whose copies of a project stay because they hold work, given by a part of the journal that keeps such copies.
 */
interface KeptCopySource
{
    /**
     * The actor ids of the agents that are gone and whose copy stays, of those the user's machines hold.
     *
     * @param  string  $userActorId
     * @return list<string>
     */
    public function agentsWithKeptCopies(string $userActorId): array;
}
