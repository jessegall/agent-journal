<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReserveImportDestination;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Commands\Concerns\ReservesImportVolumes;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(ReserveImportDestinationCommand::class)]
final readonly class ReserveImportDestinationHandler extends CommandHandler
{
    use ReservesImportVolumes;

    public function __construct(
        private VolumeRoomReader $volumes,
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
