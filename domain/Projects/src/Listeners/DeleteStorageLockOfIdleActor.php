<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Events\ProcessTypeUpdated;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\OngoingWorkReader;

/**
 * Gives back the folders an actor wrote in once its turn has really ended, and with it each command in the background that
 * may write files. A server that stays on holds no folder, also one that became a server while it ran.
 */
final readonly class DeleteStorageLockOfIdleActor
{
    public function __construct(
        private OngoingWorkReader $work,
        private CommandBus $commands,
    ) {}

    /**
     * Deletes the actor's locks when it holds some and has no open turn and no command in the background that may
     * write.
     */
    public function handle(DriverRunEnded|ProcessFinished|ProcessTypeUpdated $change): void
    {
        // A command the turn waited for leaves its actor at work.
        if ($change instanceof ProcessFinished && ! $change->isInBackground) {
            return;
        }

        if ($this->isDoneWriting($change->actorId)) {
            $this->commands->dispatch(new DeleteStorageLocksCommand($change->actorId));
        }
    }

    /**
     * Whether the actor holds locks and writes no longer.
     */
    private function isDoneWriting(string $actorId): bool
    {
        return $this->holdsLocks($actorId) && ! $this->work->isWriting($actorId);
    }

    /**
     * Whether the actor holds a lock on any folder.
     */
    private function holdsLocks(string $actorId): bool
    {
        return Project::query()->lockedByActor($actorId)->exists();
    }
}
