<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Hands work to a subagent a driver started itself, which runs inside that driver: the journal never starts it a second
 * time in a place of its own. What waits for it comes with its next tool.
 */
final readonly class NativeAgentRunner implements AgentRunner
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claims(string $actorId): bool
    {
        return Agent::query()->forActorId($actorId)->native()->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deliver(AgentNotice $notice): void
    {
        $this->agents->holdNotice($notice);
    }
}
