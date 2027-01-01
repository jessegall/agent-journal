<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\UnchangedVolumeRemover;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Removes a volume the user deleted with the unused files, only while Docker still holds the one the inspection saw.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final readonly class RemoveUnusedVolume implements Job, ShouldQueue
{
    public function __construct(public VolumeInspectionData $volume) {}

    /**
     * Removes the volume when it is unchanged.
     */
    public function handle(UnchangedVolumeRemover $remover): void
    {
        $remover->remove(new VolumeRemoval($this->volume));
    }
}
