<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReserveImportDestination;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Data\ReserveVolumeData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(ReserveImportDestinationCommand::class)]
final readonly class ReserveImportDestinationHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * Reserves the try's own volume, queues the work that makes it, and gives back the work of filling it.
     *
     * @param  ReserveImportDestinationCommand  $command
     * @param  Project  $project
     * @return Generator<int, BusMessage, mixed, StorageOperation>
     */
    public function handle(ReserveImportDestinationCommand $command, Project $project): Generator
    {
        $installation = Installation::of($this->installation);
        $space = $this->disk->space();

        $data = ReserveVolumeData::from(['neededBytes' => $this->neededBytes]);

        $fill = $project->reserveImportDestination($installation, $space, $data);
        $preparing = $project->firstVolumePreparationOf($fill->storage_id)->get();

        yield from $preparing->type->jobFor($command->projectId, $preparing->id);

        return $fill;
    }
}
