<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateStorageLock;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;

#[Handles(CreateStorageLockCommand::class)]
final readonly class CreateStorageLockHandler extends CommandHandler
{
    /**
     * The actor's lock on the folder: the one it holds already, or a new one when nobody else writes near it.
     */
    public function handle(
        Project $project,
        ProjectStorage $storage,
        Actor $actor,
        CreateStorageLockData $data,
    ): StorageLock {
        return $project->lockStorage($storage, $actor, $data);
    }
}
