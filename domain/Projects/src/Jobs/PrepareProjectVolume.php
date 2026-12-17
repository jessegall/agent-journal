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
use Illuminate\Container\Container;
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
        return [
            $this->makeVolume(...),
            $this->verifyVolume(...),
        ];
    }

    /**
     * Requests the volume from Docker; a retry gets the one made before.
     */
    protected function makeVolume(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $storage = $project->getStorage($operation->storage_id);

        self::docker()->ensureVolume($storage->reservation(self::installation()));

        return StorageStepResultData::nothing();
    }

    /**
     * Reads the volume back and gives its facts, once its name and labels are the ones it was made with.
     */
    protected function verifyVolume(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $reservation = $project->getStorage($operation->storage_id)->reservation(self::installation());

        $volume = self::docker()
            ->inspectVolume($reservation->name())
            ->getOrThrow(VolumeRefused::gone($reservation->name()));

        $reservation->assertMade($volume);

        return StorageStepResultData::ofVolume(VolumeInspectionData::from($volume));
    }

    /**
     * The Docker that runs the agents.
     */
    protected static function docker(): DockerService
    {
        return Container::getInstance()->make(DockerService::class);
    }

    /**
     * This installation.
     */
    protected static function installation(): Installation
    {
        return Installation::of(Container::getInstance()->make(InstallationId::class));
    }
}
