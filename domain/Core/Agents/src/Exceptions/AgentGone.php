<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Exceptions;

use RuntimeException;

/**
 * The agent a turn was started for takes no prompt any more: it was deleted, or its start was ended.
 */
final class AgentGone extends RuntimeException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    /**
     * The agent was deleted.
     */
    public static function deleted(string $actorId): self
    {
        return new self(__('agents.gone', ['actor_id' => $actorId]));
    }

    /**
     * The start of the agent was ended before its driver had the prompt.
     */
    public static function startEnded(): self
    {
        return new self(__('agents.starts.failure.ended'));
    }
}
