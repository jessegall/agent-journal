<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CopyProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Jobs\CopyFilesIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(CopyProjectStorageCommand::class)]
final readonly class CopyProjectStorageHandler extends CommandHandler
{
    public function __construct(
        private VolumeRoomReader $volumes,
    ) {}

    /**
     * The work that copies the project's current files, done by its job after the commit.
     *
     * @param  CopyProjectStorageCommand  $command
     * @param  Project  $project
     * @return Generator<int, CopyFilesIntoVolume, mixed, StorageOperation>
     */
    public function handle(CopyProjectStorageCommand $command, Project $project): Generator
    {
        $operation = $project->startCopyOfSource($this->volumes->room());

        yield new CopyFilesIntoVolume($command->projectId, $operation->id);

        return $operation;
    }
}
