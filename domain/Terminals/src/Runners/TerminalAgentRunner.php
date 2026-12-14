<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Drivers\Contracts\AgentNotice;
use App\Engine\Drivers\Contracts\AgentRunner;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Runs the agents of chats started in a linked folder in the terminal on the user's machine, never in a container: work
 * for them waits until the program in the terminal takes it up.
 */
final readonly class TerminalAgentRunner implements AgentRunner
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claims(string $actorId): bool
    {
        return TerminalChat::query()->ofAgent($actorId)->exists();
    }

    /**
     * Leaves the work waiting: a message stays unread in its inbox until the program in the terminal reads it.
     */
    #[Override]
    public function deliver(AgentNotice $notice): void {}
}
