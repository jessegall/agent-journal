<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * Names the Git servers whose repositories an agent in a container reaches through the journal, which adds the sign-in.
 */
interface GitServerSource
{
    /**
     * Each server a turn may know of, as its address names it, with its port when that is not the usual one.
     *
     * @param  string  $actorId
     * @param  list<string>  $subjects  what the turn counts for
     * @return list<string>
     */
    public function serversFor(string $actorId, array $subjects): array;
}
