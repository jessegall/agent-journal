<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteStorageLocks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Support\OngoingWorkReader;

#[Handles(DeleteStorageLocksCommand::class)]
final readonly class DeleteStorageLocksHandler extends CommandHandler
{
    public function __construct(private OngoingWorkReader $work) {}

    /**
     * Deletes the actor's locks and gives them back; none when the actor started work again meanwhile, which a run that
     * starts now sees once the projects are free again.
     *
     * @param  DeleteStorageLocksCommand  $command
     * @param  Actor  $actor
     * @return list<StorageLock>
     */
    public function handle(DeleteStorageLocksCommand $command, Actor $actor): array
    {
        $projects = Project::query()->lockedByActor($command->actorId)->lockForUpdate()->get();

        if ($this->work->isWorking($command->actorId)) {
            return [];
        }

        return $projects
            ->flatMap(static fn (Project $project): array => $project->releaseLocksOf($actor))
            ->values()
            ->all();
    }
}
