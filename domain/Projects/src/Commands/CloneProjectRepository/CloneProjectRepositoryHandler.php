<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CloneProjectRepository;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Data\CloneProjectRepositoryData;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(CloneProjectRepositoryCommand::class)]
final readonly class CloneProjectRepositoryHandler extends CommandHandler
{
    public function __construct(
        private VolumeRoomReader $volumes,
    ) {}

    /**
     * Writes the volume and its work down, queues the work and gives the project back.
     *
     * @param  CloneProjectRepositoryCommand  $command
     * @param  Project  $project
     * @param  CloneProjectRepositoryData  $data
     * @return Generator<int, BusMessage, mixed, Project>
     */
    public function handle(
        CloneProjectRepositoryCommand $command,
        Project $project,
        CloneProjectRepositoryData $data,
    ): Generator {
        $operation = $project->startClone($this->volumes->room(), $data);

        yield from $operation->type->jobFor($command->projectId, $operation->id);

        return $project;
    }
}
