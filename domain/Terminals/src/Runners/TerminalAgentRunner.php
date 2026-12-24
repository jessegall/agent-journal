<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Commands\StartLocalSubagentAgain\StartLocalSubagentAgainCommand;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Runs the agents of chats started in a linked folder in the terminal on the user's machine, never in a container: work
 * for them waits until the driver in the terminal takes it up.
 */
final readonly class TerminalAgentRunner implements AgentRunner
{
    public function __construct(private AgentsApi $agents, private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claims(string $actorId): bool
    {
        return TerminalChat::query()->forAgent($actorId)->exists();
    }

    /**
     * Holds the work for the agent, whose driver in the terminal is sent at its next hook. A subagent whose program ended
     * is started again while its parent's terminal is open.
     */
    #[Override]
    public function deliver(AgentNotice $notice): void
    {
        $this->agents->holdNotice($notice);

        $chats = TerminalChat::query()->forAgent($notice->actorId())->option();

        foreach ($chats->filter(static fn (TerminalChat $chat): bool => $chat->canStartAgain()) as $chat) {
            $this->commands->dispatch(new StartLocalSubagentAgainCommand($chat->id));
        }
    }
}
