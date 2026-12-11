<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to an agent is refused; it has a refusal code.
 */
final class AgentRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * Refuses a name that is empty or too long.
     */
    public static function invalidName(string $name): self
    {
        return new self('agent.invalid_name', "An agent's name holds 1 to 120 characters, not \"{$name}\".");
    }

    /**
     * Refuses an actor that is an agent already.
     */
    public static function actorAlreadyUsed(string $actorId): self
    {
        return new self('agent.actor_already_used', "Actor {$actorId} is an agent already.");
    }
}
