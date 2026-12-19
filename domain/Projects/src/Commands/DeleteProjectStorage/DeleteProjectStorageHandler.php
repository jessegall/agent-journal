<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Jobs\DeleteProjectVolume;
use Domain\Projects\Jobs\RemoveProjectDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\StorageContentsReader;
use Generator;

#[Handles(DeleteProjectStorageCommand::class)]
final readonly class DeleteProjectStorageHandler extends CommandHandler
{
    public function __construct(private StorageContentsReader $storageContents) {}

    /**
     * The work that deletes the storage, done by its job after the commit, with the removal of the storage's Docker.
     */
    public function handle(
        DeleteProjectStorageCommand $command,
        Project $project,
        DeleteProjectStorageData $data,
    ): Generator {
        $found = $project->getStorage($command->storageId);
        $storage = $project->deletableStorage($found);
        $contents = $this->storageContents->contentsOf($storage->asResource());
        $operation = $project->startDeletionOf($storage, $contents, $data);

        yield new DeleteProjectVolume($command->projectId, $operation->id);
        yield new RemoveProjectDocker($project->dockerFoldersOf($storage));

        return $operation;
    }
}
