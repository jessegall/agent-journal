<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeRemoval;
use Domain\Plugins\Support\WholeProjectChecker;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Deletes what the checker remembers of a project that is gone.
 */
final class DeleteCheckMemory implements BusMessage, ShouldQueue
{
    public int $tries = 3;

    /**
     * The seconds before a next try, as a check that still runs holds the volume.
     */
    public int $backoff = 600;

    public function __construct(public readonly string $projectId) {}

    /**
     * Deletes the volume of the project; there is none for a project that was never checked whole.
     */
    public function handle(DockerService $docker): void
    {
        $memory = WholeProjectChecker::memoryOf($this->projectId);

        foreach ($docker->inspectVolume($memory->source) as $volume) {
            $docker->removeVolume(new VolumeRemoval(VolumeInspectionData::fromVolumeInspection($volume)));
        }
    }
}
