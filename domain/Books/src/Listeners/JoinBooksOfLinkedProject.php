<?php

declare(strict_types=1);

namespace Domain\Books\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use Domain\Books\Commands\MoveBooksOfProject\MoveBooksOfProjectCommand;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Events\ProjectFolderLinked;

/**
 * Has the books about a project that was joined to another be about the one that holds its folder.
 */
final readonly class JoinBooksOfLinkedProject
{
    public function __construct(private ProjectsApi $projects, private CommandBus $commands) {}

    /**
     * Moves them; nothing for a project that keeps its own folder.
     */
    public function handle(ProjectFolderLinked $linked): void
    {
        $destinationId = $this->projects->findById($linked->projectId)
            ->flatMap(static fn (ProjectContract $project): Option => $project->joinedProjectId);

        foreach ($destinationId as $id) {
            $this->commands->dispatch(new MoveBooksOfProjectCommand($linked->projectId, $id));
        }
    }
}
