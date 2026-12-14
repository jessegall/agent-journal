<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\MoveProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\VolumeDiskReader;
use Domain\Projects\Models\Project;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(MoveProjectStorageCommand::class)]
final readonly class MoveProjectStorageHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The project with the work that moves its folder, queued after the commit.
     */
    public function handle(MoveProjectStorageCommand $command, Project $project): Generator
    {
        $storage = $project->getStorage($command->storageId);
        $operation = $project->moveStorageIntoVolume($storage, $this->disk->space(), $this->neededBytes);

        yield from $operation->type->jobFor($command->projectId, $operation->id);

        return $project;
    }
}
