<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Events;

use App\Deprecated\Bus\Contracts\Events\RepliedAtOnce;
use App\Deprecated\States\Data\StackTarget;
use DateTimeImmutable;
use App\Deprecated\Projects\Events\ConnectionEvent;

/**
 * The owner asks to remove a project: every session that holds it answers first, and one that works in it refuses, so
 * the removal waits until the project is no longer in use.
 *
 * @deprecated
 */
final class ProjectRemovalRequested implements ConnectionEvent, RepliedAtOnce
{
    public readonly DateTimeImmutable $occurredAt;

    /**
     * @var array<string, string>
     */
    private array $blockingAgents = [];

    /**
     * @var array<string, true>
     */
    private array $repliedSessions = [];

    /**
     * Asks every session working in the project whether the change may go through, at this moment.
     */
    public function __construct(public readonly string $projectId)
    {
        $this->occurredAt = new DateTimeImmutable();
    }

    /**
     * The session refused the question, so its agent blocks what was asked.
     */
    public function refuse(StackTarget $target): void
    {
        $this->blockingAgents[$target->agentId] = $target->agentId;
        $this->repliedSessions[$target->sessionId] = true;
    }

    /**
     * The session took the question and let it pass.
     */
    public function allow(StackTarget $target): void
    {
        $this->repliedSessions[$target->sessionId] = true;
    }

    /**
     * @return list<string>
     */
    public function blockingAgentIds(): array
    {
        return array_values($this->blockingAgents);
    }

    /**
     * @return list<string>
     */
    public function repliedSessionIds(): array
    {
        $ids = array_keys($this->repliedSessions);

        return array_map(strval(...), $ids);
    }
}
