<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CloneProjectRepository;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Data\CloneProjectRepositoryData;
use Domain\Projects\Data\ReserveVolumeData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Models\Project;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(CloneProjectRepositoryCommand::class)]
final readonly class CloneProjectRepositoryHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('projects.volume_bytes')]
        private int $neededBytes,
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
        $volume = ReserveVolumeData::from(['neededBytes' => $this->neededBytes]);
        $installation = Installation::of($this->installation);

        $operation = $project->startClone($installation, $this->disk->space(), $volume, $data);

        yield from $operation->type->jobFor($command->projectId, $operation->id);

        return $project;
    }
}
