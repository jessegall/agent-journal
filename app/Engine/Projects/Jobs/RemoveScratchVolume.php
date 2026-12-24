<?php

declare(strict_types=1);

namespace App\Engine\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Projects\Contracts\FolderSnapshotReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Removes the volume of a deleted scratch folder, only while nothing uses it and it holds exactly what the user agreed to
 * lose; a volume it leaves shows with the unused files.
 */
final class RemoveScratchVolume implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    /**
     * Reading what the volume holds takes longer than the worker of the short jobs allows.
     */
    public string $connection = 'long';

    public function __construct(public readonly VolumeInspectionData $volume, public readonly string $agreedDigest) {}

    /**
     * Compares the files once more and removes the volume.
     */
    public function handle(DockerService $docker, FolderSnapshotReader $snapshots): void
    {
        if ($this->isKept($docker)) {
            return;
        }

        $snapshots->snapshotOf($this->volume->name)->assertAgreed($this->agreedDigest);

        $docker->removeVolume(new VolumeRemoval($this->volume));
    }

    /**
     * Whether there is nothing to remove: the volume is gone, or a container uses it.
     */
    private function isKept(DockerService $docker): bool
    {
        return $docker->inspectVolume($this->volume->name)->isEmpty() || $docker->isVolumeInUse($this->volume->name);
    }
}
