<?php

declare(strict_types=1);

namespace Domain\Demos\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Demos\Commands\DeleteDemo\DeleteDemoCommand;
use Domain\Demos\Models\Demo;
use Domain\Projects\Events\ProjectDeleted;

/**
 * Deletes the demos of a deleted project.
 */
final readonly class DeleteDemosOfDeletedProject
{
    public function __construct(private CommandBus $commands) {}

    public function handle(ProjectDeleted $event): void
    {
        foreach (Demo::keptIdsOfProject($event->projectId) as $demoId) {
            $this->commands->dispatch(new DeleteDemoCommand($demoId));
        }
    }
}
