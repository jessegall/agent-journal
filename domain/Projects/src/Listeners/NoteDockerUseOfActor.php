<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Shell\Events\ProcessFinished;
use Domain\Projects\Commands\NoteProjectDockerUse\NoteProjectDockerUseCommand;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;

/**
 * Counts the time a project's Docker is idle from the end of what used it, however long that took.
 */
final readonly class NoteDockerUseOfActor
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Notes the use when the actor holds a Docker store.
     */
    public function handle(DriverRunEnded|ProcessFinished $ended): void
    {
        // The end of the run it is a part of notes the use too.
        if ($ended instanceof ProcessFinished && ! $ended->isInBackground) {
            return;
        }

        if (FolderDocker::queryUnder(Project::query())->forActorId($ended->actorId)->exists()) {
            $this->commands->dispatch(new NoteProjectDockerUseCommand($ended->actorId));
        }
    }
}
