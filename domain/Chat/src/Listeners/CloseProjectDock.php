<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CloseDockItems\CloseDockItemsCommand;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsDomain;

/**
 * Closes the cards of a deleted project in every chat.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class CloseProjectDock
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Closes every card of the project.
     */
    public function handle(ProjectDeleted $deleted): void
    {
        $record = RecordReference::to(Project::class, $deleted->projectId)->toText();

        $this->commands->dispatch(new CloseDockItemsCommand($record));
    }
}
