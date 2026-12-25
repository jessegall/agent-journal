<?php

declare(strict_types=1);

namespace Domain\Plugins\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plugins\Commands\ForgetProject\ForgetProjectCommand;
use Domain\Projects\Events\ProjectDeleted;

/**
 * Has the plugins forget a project once it is deleted.
 */
final readonly class ForgetChecksOfDeletedProject
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Leaves nothing of the project with the plugins.
     */
    public function handle(ProjectDeleted $event): void
    {
        $this->commands->dispatch(new ForgetProjectCommand($event->projectId));
    }
}
