<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Exceptions;

use Domain\Core\Agents\Contracts\AgentPlace;
use LogicException;

/**
 * Thrown when more than one start driver accepts the place of an agent.
 */
final class AmbiguousAgentPlace extends LogicException
{
    /**
     * Several drivers accept the place.
     *
     * @param  AgentPlace  $place
     * @return self
     */
    public static function of(AgentPlace $place): self
    {
        return new self('Several start drivers accept the place '.$place::class.'.');
    }
}
