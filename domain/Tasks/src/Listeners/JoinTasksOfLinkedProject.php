<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Tasks\Commands\JoinTasksOfProject\JoinTasksOfProjectCommand;

/**
 * Lets the tasks of a project follow it into the project that already held its folder.
 */
final readonly class JoinTasksOfLinkedProject
{
    public function __construct(private ProjectsApi $projects, private CommandBus $commands) {}

    /**
     * Moves them; nothing for a project that keeps its own folder.
     */
    public function handle(ProjectFolderLinked $linked): void
    {
        $joined = $this->projects->findById($linked->projectId)
            ->flatMap(static fn (ProjectContract $project): Option => $project->joinedProjectId);

        foreach ($joined as $holdingId) {
            $this->commands->dispatch(new JoinTasksOfProjectCommand($linked->projectId, $holdingId));
        }
    }
}
