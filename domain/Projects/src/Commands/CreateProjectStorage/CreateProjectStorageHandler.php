<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Data\ReserveVolumeData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Models\Project;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(CreateProjectStorageCommand::class)]
final readonly class CreateProjectStorageHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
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
        $data = ReserveVolumeData::from(['neededBytes' => $this->neededBytes]);

        $operation = $project->prepareVolume(Installation::of($this->installation), $this->disk->space(), $data);

        yield from $operation->type->jobFor($command->projectId, $operation->id);

        return $project;
    }
}
