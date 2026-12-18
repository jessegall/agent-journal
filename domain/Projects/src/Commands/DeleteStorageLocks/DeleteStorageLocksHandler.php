<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteStorageLocks;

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
     * @return list<StorageLock>
     */
    public function handle(DeleteStorageLocksCommand $command): array
    {
        $projects = Project::query()->lockedByActor($command->actorId)->get();

        return $projects
            ->flatMap(static fn (Project $project): array => $project->releaseLocksOf($command->actorId))
            ->values()
            ->all();
    }
}
