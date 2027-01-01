<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\VolumeRemoval;

/**
 * Deletes a volume only while Docker still holds the one the journal saw, made at the same time with the same labels; a
 * volume that is gone or was made again under its name is left alone.
 */
final readonly class UnchangedVolumeRemover
{
    public function __construct(private DockerService $docker) {}

    /**
     * Deletes the volume of the removal when it is unchanged, and says whether it did.
     */
    public function remove(VolumeRemoval $removal): bool
    {
        $isUnchanged = $this->docker->inspectVolume($removal->volume->name)->filter($removal->isSame(...))->isDefined();

        if ($isUnchanged) {
            $this->docker->removeVolume($removal);
        }

        return $isUnchanged;
    }
}
