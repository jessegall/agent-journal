<?php

declare(strict_types=1);

namespace Domain\Integrations\Listeners;

use App\Engine\Actors\KeyedActor;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\RepositoryImportUpdated;
use Domain\Integrations\IntegrationsStore;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsStore;

/**
 * Creates the project of a cloned repository and gives it to the import, after the import's update commits. An import
 * that holds its project already is left alone, so the same event twice makes one project.
 */
final readonly class CreateClonedProject
{
    public function __construct(private ProjectsStore $projects, private IntegrationsStore $integrations) {}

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
        $project = $this->projects->create($actor, new CreateProjectData($name, $event->folder));
        $changes = new UpdateRepositoryImportData(RepositoryImportStatus::Cloned, $project->id);

        $this->integrations->updateImport($actor, $event->importId, $changes);
    }

    /**
     * Whether the import is not cloned or already has its project.
     */
    private function hasNoProjectToCreate(RepositoryImportUpdated $event): bool
    {
        return $event->status !== RepositoryImportStatus::Cloned || $event->projectId->isDefined();
    }
}
