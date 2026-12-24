<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\Concerns;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Generator;

/**
 * Reserves the volume one try of an import fills.
 */
trait ReservesImportVolumes
{
    /**
     * Reserves the try's own volume, queues the work that makes it, and gives back the work of filling it.
     *
     * @param  Project  $project
     * @return Generator<int, BusMessage, mixed, StorageOperation>
     */
    private function reserveImportVolume(Project $project): Generator
    {
        $fill = $project->reserveImportDestination($this->volumes->room());
        $preparing = $project->getStorage($fill->storage_id)->firstVolumePreparations()->get();

        yield from $preparing->type->jobFor($project->id, $preparing->id);

        return $fill;
    }
}
