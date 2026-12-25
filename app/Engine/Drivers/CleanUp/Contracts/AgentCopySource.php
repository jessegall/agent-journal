<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Contracts;

use App\Engine\Options\Option;

/**
 * What a domain adds to the clean-up of agents: it knows the copies of projects in one kind of place.
 */
interface AgentCopySource
{
    /**
     * The copy the agent works in there; none for one that works in no copy, or in another place.
     *
     * @param  string  $actorId
     * @return Option<AgentCopy>
     */
    public function copyOf(string $actorId): Option;
}
