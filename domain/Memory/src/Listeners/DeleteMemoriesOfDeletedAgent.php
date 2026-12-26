<?php

declare(strict_types=1);

namespace Domain\Memory\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Memory\Commands\DeleteAgentMemories\DeleteAgentMemoriesCommand;

/**
 * Deletes the memories of a deleted agent, as nobody else reads them.
 */
final readonly class DeleteMemoriesOfDeletedAgent
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Deletes them, the faded ones too.
     */
    public function handle(AgentDeleted $deleted): void
    {
        $this->commands->dispatch(new DeleteAgentMemoriesCommand($deleted->actorId));
    }
}
