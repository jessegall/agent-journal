<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Runs the agents of chats started in a linked folder in the terminal on the user's machine, never in a container: work
 * for them waits until the program in the terminal takes it up.
 */
final readonly class TerminalAgentRunner implements AgentRunner
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claims(string $actorId): bool
    {
        return TerminalChat::query()->forAgent($actorId)->exists();
    }

    /**
     * Holds the work for the agent, whose program in the terminal is sent at its next hook.
     */
    #[Override]
    public function deliver(AgentNotice $notice): void
    {
        $this->agents->holdNotice($notice);
    }
}
