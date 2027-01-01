<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\NoteProjectDockerActor;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;

#[Handles(NoteProjectDockerActorCommand::class)]
final readonly class NoteProjectDockerActorHandler extends CommandHandler
{
    /**
     * Notes the actor on the folder's store, made the first time, and gives whether no other one used it.
     */
    public function handle(NoteProjectDockerActorCommand $command, Project $project, ProjectStorage $storage): bool
    {
        return $project->noteDockerActor($storage, $command->data)->isOnlyUsedBy($command->data->actorId);
    }
}
