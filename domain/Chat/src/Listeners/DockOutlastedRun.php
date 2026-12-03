<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\ProcessRunOutlasted;
use Domain\Chat\Commands\PublishRunToChat\PublishRunToChatCommand;

/**
 * An agent's command that runs on past a quick command's wait is published to the agent's own chat, docked with its
 * chat mark, so the owner sees it run.
 */
final readonly class DockOutlastedRun implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(ProcessRunOutlasted $event): void
    {
        $this->commands->run(new PublishRunToChatCommand($event->processRunId));
    }
}
