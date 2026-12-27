<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RetryProjectImport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Commands\Concerns\ReservesImportVolumes;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\ImportSourceFinder;
use Domain\Projects\Support\VolumeRoomReader;
use Generator;

#[Handles(RetryProjectImportCommand::class)]
final readonly class RetryProjectImportHandler extends CommandHandler
{
    use ReservesImportVolumes;

    public function __construct(private VolumeRoomReader $volumes, private ImportSourceFinder $sources) {}

    /**
     * Reserves the volume of one more try, readies the source for it, and gives back the work of filling it.
     *
     * @param  Project  $project
     * @param  Actor  $actor
     * @return Generator<int, BusMessage, mixed, StorageOperation>
     */
    public function handle(Project $project, Actor $actor): Generator
    {
        $failed = $project->failedImport();
        $source = $this->sources->findOrFail($failed->id);
        $fill = yield from $this->reserveImportVolume($project);

        $source->renew($failed->id, $fill->id);

        return $fill;
    }
}
