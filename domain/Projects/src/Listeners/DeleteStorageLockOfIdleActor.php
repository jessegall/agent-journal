<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Events\ProcessTypeUpdated;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Commands\EndStorageLockTurns\EndStorageLockTurnsCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\OngoingWorkReader;

/**
 * Gives back the folders an actor wrote in once its turn and each command that may write files have ended. While only
 * such a command goes on, others may have a turn there. A server that stays on holds no folder.
 */
final readonly class DeleteStorageLockOfIdleActor
{
    public function __construct(
        private OngoingWorkReader $work,
        private CommandBus $commands,
    ) {}

    /**
     * Deletes the actor's locks when it holds some and has no open turn and no command in the background that may
     * write. After a turn that leaves such a command, the locks let others have a turn.
     */
    public function handle(DriverRunEnded|ProcessFinished|ProcessTypeUpdated $change): void
    {
        // A command the turn waited for leaves its actor at work.
        if ($change instanceof ProcessFinished && ! $change->isInBackground) {
            return;
        }

        if (! $this->holdsLocks($change->actorId)) {
            return;
        }

        if (! $this->work->isWriting($change->actorId)) {
            $this->commands->dispatch(new DeleteStorageLocksCommand($change->actorId));

            return;
        }

        if ($change instanceof DriverRunEnded && ! $this->work->hasOpenRun($change->actorId)) {
            $this->commands->dispatch(new EndStorageLockTurnsCommand($change->actorId));
        }
    }

    /**
     * Whether the actor holds a lock on any folder.
     */
    private function holdsLocks(string $actorId): bool
    {
        return Project::query()->lockedByActor($actorId)->exists();
    }
}
