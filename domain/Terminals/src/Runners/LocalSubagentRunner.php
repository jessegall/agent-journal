<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Contracts\SubagentRunner;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\SubagentStartOptions;
use Domain\Terminals\Commands\StartLocalSubagent\StartLocalSubagentCommand;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Runs the subagents of an agent in a terminal on the same machine, in the folder of its project.
 */
final readonly class LocalSubagentRunner implements SubagentRunner
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function claimsSubagentsOf(string $parentActorId): bool
    {
        return TerminalChat::query()->forAgent($parentActorId)->connected()->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startSubagent(string $parentActorId, SubagentStartOptions $options): StartedConversationData
    {
        return $this->commands->dispatch(new StartLocalSubagentCommand($parentActorId, $options));
    }
}
