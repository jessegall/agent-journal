<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Contracts\AgentStarter;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStartOptions;
use Domain\Terminals\Commands\StartLocalAgent\StartLocalAgentCommand;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Runs the child agents of an agent in a terminal on the same machine, in the folder of its project.
 */
final readonly class LocalAgentStarter implements AgentStarter
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startsFor(string $hostActorId): bool
    {
        return TerminalChat::query()->forAgent($hostActorId)->connected()->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(string $hostActorId, AgentStartOptions $options): StartedConversationData
    {
        return $this->commands->dispatch(new StartLocalAgentCommand($hostActorId, $options));
    }
}
