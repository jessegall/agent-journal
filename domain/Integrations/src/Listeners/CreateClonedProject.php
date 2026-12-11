<?php

declare(strict_types=1);

namespace Domain\Integrations\Listeners;

use App\Engine\Actors\KeyedActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\CreateClonedProject\CreateClonedProjectCommand;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\RepositoryImportUpdated;
use Domain\Projects\Data\CreateProjectData;

/**
 * Creates the project of a cloned repository and gives it to the import, after the import's update commits. An import
 * that holds its project already is left alone, so the same event twice makes one project.
 */
final readonly class CreateClonedProject
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Creates the project of an import that was cloned and has none yet.
     */
    public function handle(RepositoryImportUpdated $event): void
    {
        if ($this->hasNoProjectToCreate($event)) {
            return;
        }

        $actor = new KeyedActor($event->actorId);
        $name = basename($event->repository);
        $project = new CreateProjectData($name, $event->folder);

        $this->commands->dispatch(new CreateClonedProjectCommand($actor->getKey(), $event->importId, $project));
    }

    /**
     * Whether the import is not cloned or already has its project.
     */
    private function hasNoProjectToCreate(RepositoryImportUpdated $event): bool
    {
        return $event->status !== RepositoryImportStatus::Cloned || $event->projectId->isDefined();
    }
}
