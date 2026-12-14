<?php

declare(strict_types=1);

namespace App\Engine\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dtos\VolumeRemoval;
use App\Engine\Projects\Contracts\FolderSnapshotReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Removes the volume of a deleted scratch folder, only while nothing uses it and it holds exactly what the user agreed to
 * lose; a volume it leaves shows with the unused files.
 */
final class RemoveScratchVolume implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    public function __construct(public readonly VolumeInspectionData $volume, public readonly string $agreedDigest) {}

    /**
     * Compares the files once more and removes the volume.
     */
    public function handle(DockerService $docker, FolderSnapshotReader $snapshots): void
    {
        $isKept = $docker->inspectVolume($this->volume->name)->isEmpty() || $docker->isVolumeInUse($this->volume->name);

        if ($isKept) {
            return;
        }

        $snapshots->snapshotOf($this->volume->name)->assertAgreed($this->agreedDigest);

        $docker->removeVolume(VolumeRemoval::from(['volume' => $this->volume]));
    }
}
