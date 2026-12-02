<?php

declare(strict_types=1);

namespace App\Connections\Events;

use App\Bus\Contracts\Events\AnsweredAtOnce;
use App\States\Data\StackTarget;
use DateTimeImmutable;

/**
 * A question to every agent that holds a project before the project changes under it: each holder answers, and one
 * that works in it refuses, so the change waits until the project is no longer in use.
 */
abstract class ProjectChangeRequested implements AnsweredAtOnce, ConnectionEvent
{
    public readonly DateTimeImmutable $occurredAt;

    /**
     * @var array<string, string>
     */
    private array $blockingAgents = [];

    /**
     * @var array<string, true>
     */
    private array $answeredSessions = [];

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
    final public function refuse(StackTarget $target): void
    {
        $this->blockingAgents[$target->agentId] = $target->agentId;
        $this->answeredSessions[$target->sessionId] = true;
    }

    /**
     * The session took the question and let it pass.
     */
    final public function allow(StackTarget $target): void
    {
        $this->answeredSessions[$target->sessionId] = true;
    }

    /**
     * @return list<string>
     */
    final public function blockingAgentIds(): array
    {
        return array_values($this->blockingAgents);
    }

    /**
     * @return list<string>
     */
    final public function answeredSessionIds(): array
    {
        return array_map(strval(...), array_keys($this->answeredSessions));
    }
}
