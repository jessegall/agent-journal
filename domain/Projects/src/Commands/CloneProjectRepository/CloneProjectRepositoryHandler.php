<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CloneProjectRepository;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use Domain\Projects\Data\CloneProjectRepositoryData;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\RemoteSettingsReader;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(CloneProjectRepositoryCommand::class)]
final readonly class CloneProjectRepositoryHandler extends CommandHandler
{
    public function __construct(
        private VolumeRoomReader $volumes,
        private RemoteSettingsReader $remotes,
    ) {}

    /**
     * Writes the volume and its work down, queues the work and gives the project back.
     *
     * @param  CloneProjectRepositoryCommand  $command
     * @param  Project  $project
     * @param  Actor  $actor
     * @param  CloneProjectRepositoryData  $data
     * @return Generator<int, BusMessage, mixed, Project>
     */
    public function handle(
        CloneProjectRepositoryCommand $command,
        Project $project,
        Actor $actor,
        CloneProjectRepositoryData $data,
    ): Generator {
        $connectedAddress = $project->remoteAddress()
            ->flatMap(fn (string $remote): Option => $this->remotes->connectedAddressOf($remote, $actor->actorId()));

        $operation = $project->startClone($this->volumes->room(), $data, $actor, $connectedAddress);

        yield from $operation->type->jobFor($command->projectId, $operation->id);

        return $project;
    }
}
