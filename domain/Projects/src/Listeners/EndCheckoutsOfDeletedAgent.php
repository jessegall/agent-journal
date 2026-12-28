<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Projects\Commands\EndDeletedAgentCheckouts\EndDeletedAgentCheckoutsCommand;

/**
 * Ends what a deleted agent held of the folders of others, so a project counts only the agents that are there.
 */
final readonly class EndCheckoutsOfDeletedAgent
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Dispatches the end of its checkouts.
     */
    public function handle(AgentDeleted $deleted): void
    {
        $this->commands->dispatch(new EndDeletedAgentCheckoutsCommand($deleted->actorId));
    }
}
