<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\EndStorageLockTurns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Support\OngoingWorkReader;

#[Handles(EndStorageLockTurnsCommand::class)]
final readonly class EndStorageLockTurnsHandler extends CommandHandler
{
    public function __construct(private OngoingWorkReader $work) {}

    /**
     * Keeps the actor's locks for its commands alone and gives them back; none when the actor has a turn again.
     *
     * @param  EndStorageLockTurnsCommand  $command
     * @param  Actor  $actor
     * @return list<StorageLock>
     */
    public function handle(EndStorageLockTurnsCommand $command, Actor $actor): array
    {
        $projects = Project::query()->lockedByActor($command->actorId)->get();

        if ($this->work->hasOpenRun($command->actorId)) {
            return [];
        }

        return $projects
            ->flatMap(static fn (Project $project): array => $project->endLockTurnsOf($actor))
            ->values()
            ->all();
    }
}
