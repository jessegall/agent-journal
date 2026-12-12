<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to an agent is refused.
 */
final class AgentRefused extends DomainRefusal
{
    /**
     * Refuses a name that is empty or too long.
     */
    public static function invalidName(string $name): self
    {
        return new self('agent.invalid_name', "An agent's name holds 1 to 120 characters, not \"{$name}\".", 'name');
    }

    /**
     * Refuses an actor that is an agent already.
     */
    public static function actorAlreadyUsed(string $actorId): self
    {
        return new self('agent.actor_already_used', "Actor {$actorId} is an agent already.");
    }

    /**
     * Refuses a turn about an inbox that names none.
     */
    public static function subjectWithoutInbox(): self
    {
        return new self('agent.subject_without_inbox', 'A turn about an inbox names the inbox.');
    }

    /**
     * Refuses a wait for a command the agent has not started or that has ended.
     */
    public static function commandNotRunning(string $command): self
    {
        return new self(
            'agent.command_not_running',
            "No command of yours that reads \"{$command}\" is running. Name one command of the line exactly as you wrote it.",
        );
    }
}
