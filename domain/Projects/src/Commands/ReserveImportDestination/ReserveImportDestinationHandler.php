<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReserveImportDestination;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Commands\Concerns\ReservesImportVolumes;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(ReserveImportDestinationCommand::class)]
final readonly class ReserveImportDestinationHandler extends CommandHandler
{
    use ReservesImportVolumes;

    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * Reserves the volume of one more try, and gives back the work of filling it.
     *
     * @param  Project  $project
     * @return Generator<int, BusMessage, mixed, StorageOperation>
     */
    public function handle(Project $project): Generator
    {
        return yield from $this->reserveImportVolume($project);
    }
}
