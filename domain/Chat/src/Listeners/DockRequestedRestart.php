<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Agents\Events\AgentRestartRequested;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use Domain\Chat\Commands\DockRestart\DockRestartCommand;

/**
 * A restart asked of an agent shows in its chat as a line that follows the restart to its end.
 *
 * @deprecated
 */
final readonly class DockRequestedRestart implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(AgentRestartRequested $event): void
    {
        $this->commands->run(new DockRestartCommand($event->agentId, $event->restartId));
    }
}
