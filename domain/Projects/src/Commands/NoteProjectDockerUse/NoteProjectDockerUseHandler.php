<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\NoteProjectDockerUse;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;

#[Handles(NoteProjectDockerUseCommand::class)]
final readonly class NoteProjectDockerUseHandler extends CommandHandler
{
    /**
     * Notes the use of each Docker store the actor's agent holds; one that was let go has no actor any more.
     */
    public function handle(NoteProjectDockerUseCommand $command): void
    {
        foreach (FolderDocker::queryUnder(Project::query())->forActorId($command->actorId)->get() as $store) {
            $store->noteUse();
        }
    }
}
