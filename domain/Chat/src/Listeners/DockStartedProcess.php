<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\ProcessRunWatched;
use Domain\Chat\Commands\PublishRunToChat\PublishRunToChatCommand;

/**
 * Once an agent's start_process run is watched, it is published to the chats the agent takes part in.
 */
final readonly class DockStartedProcess implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(ProcessRunWatched $event): void
    {
        $this->commands->run(new PublishRunToChatCommand($event->runId));
    }
}
