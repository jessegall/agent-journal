<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(CreateProjectStorageCommand::class)]
final readonly class CreateProjectStorageHandler extends CommandHandler
{
    public function __construct(
        private VolumeRoomReader $volumes,
    ) {}

    /**
     * Writes the volume and its work down, queues the work and gives the project back.
     *
     * @param  CreateProjectStorageCommand  $command
     * @param  Project  $project
     * @return Generator<int, BusMessage, mixed, Project>
     */
    public function handle(CreateProjectStorageCommand $command, Project $project): Generator
    {
        $operation = $project->prepareVolume($this->volumes->room());

        yield from $operation->type->jobFor($command->projectId, $operation->id);

        return $project;
    }
}
