<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\ProcessReader;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Models\StorageLock;

/**
 * Gives back the folders an actor wrote in once its turn and its commands in the background have really ended.
 */
final readonly class DeleteStorageLockOfIdleActor
{
    public function __construct(
        private DriverRunStore $runs,
        private ProcessReader $processes,
        private CommandBus $commands,
    ) {}

    /**
     * Deletes the actor's locks when it holds some and has no open turn and no command running in the background.
     */
    public function handle(DriverRunEnded|ProcessFinished $ended): void
    {
        $holdsLocks = StorageLock::query()->ofActor($ended->actorId)->exists();
        $isDoneWriting = $holdsLocks && ! $this->isWorking($ended->actorId);

        if ($isDoneWriting) {
            $this->commands->dispatch(new DeleteStorageLocksCommand($ended->actorId));
        }
    }

    /**
     * Whether the actor has a turn that has not ended or a command still running in the background.
     */
    private function isWorking(string $actorId): bool
    {
        $hasOpenRun = $this->runs->openRunOfActor($actorId)->isDefined();

        return $hasOpenRun || $this->processes->runningInBackgroundOf($actorId) !== [];
    }
}
