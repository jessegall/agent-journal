<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeRemoval;

/**
 * Removes a volume by its name, when there is one.
 */
final readonly class NamedVolumeRemover
{
    public function __construct(private DockerService $docker) {}

    /**
     * Removes the volume with the name.
     */
    public function remove(string $name): void
    {
        foreach ($this->docker->inspectVolume($name) as $found) {
            $this->docker->removeVolume(new VolumeRemoval(VolumeInspectionData::fromVolumeInspection($found)));
        }
    }
}
