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
        $current = $project->assertCheckoutSource();
        $heldLocks = StorageLock::query()->heldNear($current->location, $current->identity)->get()->all();

        $storage = $project->getStorage($command->storageId);

        return $project->switchStorage($storage, $heldLocks);
    }
}
