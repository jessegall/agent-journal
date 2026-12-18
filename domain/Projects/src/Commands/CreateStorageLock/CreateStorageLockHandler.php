<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateStorageLock;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;

#[Handles(CreateStorageLockCommand::class)]
final readonly class CreateStorageLockHandler extends CommandHandler
{
    /**
     * The actor's lock on the folder: the one it holds already, or a new one when nobody else writes near it.
     */
    public function handle(
        CreateStorageLockCommand $command,
        Project $project,
        Actor $actor,
        CreateStorageLockData $data,
    ): StorageLock {
        $storage = $project->getStorage($command->storageId);
        $held = StorageLock::query()->onStorage($command->storageId)->forActor($command->actorId)->option();

        if ($held->isDefined()) {
            return $held->get();
        }

        return StorageLock::create($project, $storage, $actor, $data);
    }
}
