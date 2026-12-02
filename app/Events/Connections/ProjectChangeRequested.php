<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Contracts\Events\RefusableRequest;
use App\Values\StackTarget;
use DateTimeImmutable;

/**
 * A question to every agent that holds a project before the project changes under it: each holder answers, and one
 * that works in it refuses, so the change waits until the project is no longer in use.
 */
abstract class ProjectChangeRequested implements ConnectionEvent, RefusableRequest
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

    public function __construct(public readonly string $projectId)
    {
        $this->occurredAt = new DateTimeImmutable();
    }

    final public function refuse(StackTarget $target): void
    {
        $this->blockingAgents[$target->agentId] = $target->agentId;
        $this->answeredSessions[$target->sessionId] = true;
    }

    final public function allow(StackTarget $target): void
    {
        $this->answeredSessions[$target->sessionId] = true;
    }

    final public function blockingAgentIds(): array
    {
        return array_values($this->blockingAgents);
    }

    final public function answeredSessionIds(): array
    {
        return array_map(strval(...), array_keys($this->answeredSessions));
    }
}
