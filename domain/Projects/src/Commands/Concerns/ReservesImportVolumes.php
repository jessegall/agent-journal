<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\Concerns;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Data\ReserveVolumeData;
use Domain\Projects\Dto\Installation;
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
        $installation = Installation::of($this->installation);
        $space = $this->disk->space();
        $data = ReserveVolumeData::from(['neededBytes' => $this->neededBytes]);

        $fill = $project->reserveImportDestination($installation, $space, $data);
        $preparing = $project->firstVolumePreparationOf($fill->storage_id)->get();

        yield from $preparing->type->jobFor($project->id, $preparing->id);

        return $fill;
    }
}
