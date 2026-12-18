<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteStorageLocks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;

#[Handles(DeleteStorageLocksCommand::class)]
final readonly class DeleteStorageLocksHandler extends CommandHandler
{
    /**
     * Deletes the actor's locks and gives them back.
     *
     * @param  DeleteStorageLocksCommand  $command
     * @param  Actor  $actor
     * @return list<StorageLock>
     */
    public function handle(DeleteStorageLocksCommand $command, Actor $actor): array
    {
        return Project::query()->lockedByActor($command->actorId)->get()
            ->flatMap(static fn (Project $project): array => $project->releaseLocksOf($actor))
            ->values()
            ->all();
    }
}
