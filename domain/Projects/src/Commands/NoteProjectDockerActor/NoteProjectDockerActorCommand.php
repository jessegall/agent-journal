<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\NoteProjectDockerActor;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Projects\Data\NoteProjectDockerActorData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;

/**
 * Notes that an actor's agent uses a project folder's own Docker, and gives whether it is the only one that ever did.
 *
 * @extends Command<bool>
 */
final readonly class NoteProjectDockerActorCommand extends Command
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectStorage::class)]
        public string $storageId,
        public NoteProjectDockerActorData $data,
    ) {}
}
