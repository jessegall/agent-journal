<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Exceptions;

use RuntimeException;

/**
 * The agent a turn was started for was deleted before its driver had the prompt.
 */
final class AgentGone extends RuntimeException
{
    public function __construct(string $actorId)
    {
        parent::__construct("The agent of actor {$actorId} was deleted before its turn started.");
    }
}
