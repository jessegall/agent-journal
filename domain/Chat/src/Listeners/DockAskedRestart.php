<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Agents\Events\AgentRestartAsked;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use Domain\Chat\Commands\PublishRestartToChat\PublishRestartToChatCommand;

/**
 * A restart asked of an agent shows in its chat as a line that follows the restart to its end.
 */
final readonly class DockAskedRestart implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(AgentRestartAsked $event): void
    {
        $this->commands->run(new PublishRestartToChatCommand($event->restartId));
    }
}
