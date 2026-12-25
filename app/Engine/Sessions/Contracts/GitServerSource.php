<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

/**
 * Names the Git servers whose repositories an agent in a container reaches through the journal, which adds the sign-in.
 */
interface GitServerSource
{
    /**
     * Each server the last turn of the agent may know of, as its address names it, with its port when that is not the
     * usual one.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function serversFor(string $actorId): array;
}
