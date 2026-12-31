<?php

declare(strict_types=1);

namespace Domain\Metrics\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use Domain\Metrics\Commands\MoveMetricsOfProject\MoveMetricsOfProjectCommand;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Events\ProjectFolderLinked;

/**
 * Moves the metrics of a project that was joined to another to the one that holds its folder.
 */
final readonly class JoinMetricsOfLinkedProject
{
    public function __construct(private ProjectsApi $projects, private CommandBus $commands) {}

    /**
     * Moves them; nothing for a project that keeps its own folder.
     */
    public function handle(ProjectFolderLinked $linked): void
    {
        $destinationId = $this->projects->findById($linked->projectId)
            ->flatMap(static fn (ProjectContract $project): Option => $project->joinedProjectId);

        if ($destinationId->isDefined()) {
            $this->commands->dispatch(new MoveMetricsOfProjectCommand($linked->projectId, $destinationId));
        }
    }
}
