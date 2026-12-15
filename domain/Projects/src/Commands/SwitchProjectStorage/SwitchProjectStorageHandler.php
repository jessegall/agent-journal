<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\SwitchProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;

#[Handles(SwitchProjectStorageCommand::class)]
final readonly class SwitchProjectStorageHandler extends CommandHandler
{
    /**
     * The storage the project works in now.
     */
    public function handle(SwitchProjectStorageCommand $command, Project $project): ProjectStorage
    {
        $heldLocks = $project->firstReadySource()->map(self::locksNear(...))->getOrElse([]);

        $storage = $project->getStorage($command->storageId);

        return $project->switchStorage($storage, $heldLocks);
    }

    /**
     * The locks held near the folder agents work in now.
     *
     * @param  ProjectStorage  $current
     * @return array<int, StorageLock>
     */
    private static function locksNear(ProjectStorage $current): array
    {
        return StorageLock::query()->heldNear($current->location, $current->identity)->get()->all();
    }
}
