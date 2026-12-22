<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Override;

/**
 * Makes the empty volume of a project's storage, and checks that the volume Docker holds under that name is the one it made.
 */
class PrepareProjectVolume extends StorageJob
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->makeVolume(...), $this->verifyVolume(...)];
    }

    /**
     * Requests the volume from Docker; a retry gets the one made before.
     */
    protected function makeVolume(
        Project $project,
        StorageOperation $operation,
        DockerService $docker,
        InstallationId $installationId,
    ): StorageStepResultData {
        $storage = $project->getStorage($operation->storage_id);

        $docker->ensureVolume($storage->reservation(Installation::of($installationId)));

        return StorageStepResultData::nothing();
    }

    /**
     * Reads the volume back and gives its facts, once its name and labels are the ones it was made with.
     */
    protected function verifyVolume(
        Project $project,
        StorageOperation $operation,
        DockerService $docker,
        InstallationId $installationId,
    ): StorageStepResultData {
        $reservation = $project->getStorage($operation->storage_id)->reservation(Installation::of($installationId));

        $volume = $docker
            ->inspectVolume($reservation->name())
            ->getOrThrow(VolumeRefused::gone($reservation->name()));

        $reservation->assertMade($volume);

        return StorageStepResultData::ofVolume(VolumeInspectionData::from($volume));
    }
}
