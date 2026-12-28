<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Shell\Events\ProcessFinished;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\OngoingWorkReader;

/**
 * Gives back the folders an actor wrote in once its turn and its commands in the background have really ended.
 */
final readonly class DeleteStorageLockOfIdleActor
{
    public function __construct(
        private OngoingWorkReader $work,
        private CommandBus $commands,
    ) {}

    /**
     * Deletes the actor's locks when it holds some and has no open turn and no command running in the background.
     */
    public function handle(DriverRunEnded|ProcessFinished $ended): void
    {
        // A command the turn waited for leaves its actor at work.
        if ($ended instanceof ProcessFinished && ! $ended->isInBackground) {
            return;
        }

        if ($this->isDoneWriting($ended->actorId)) {
            $this->commands->dispatch(new DeleteStorageLocksCommand($ended->actorId));
        }
    }

    /**
     * Whether the actor holds locks and is no longer working.
     */
    private function isDoneWriting(string $actorId): bool
    {
        return $this->holdsLocks($actorId) && ! $this->work->isWorking($actorId);
    }

    /**
     * Whether the actor holds a lock on any folder.
     */
    private function holdsLocks(string $actorId): bool
    {
        return Project::query()->lockedByActor($actorId)->exists();
    }
}
