<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Illuminate\Container\Container;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Makes the empty volume of a project's storage, and checks that the volume Docker holds under that name is the one it made.
 */
final class PrepareProjectVolume extends StorageJob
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
     * Asks Docker for the volume; a retry gets the one made before.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    private function makeVolume(Project $project, StorageOperation $operation): Option
    {
        $storage = $project->getStorage($operation->storage_id);

        self::docker()->ensureVolume($storage->reservation(self::installationId()));

        return None::create();
    }

    /**
     * Reads the volume back and gives its facts, once its name and labels are the ones it was made with.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    private function verifyVolume(Project $project, StorageOperation $operation): Option
    {
        $reservation = $project->getStorage($operation->storage_id)->reservation(self::installationId());
        $volume = self::docker()->inspectVolume($reservation->name())->getOrThrow(VolumeRefused::gone($reservation->name()));

        $reservation->assertMade($volume);

        return new Some(VolumeInspectionData::from($volume));
    }

    /**
     * @return DockerService
     */
    /**
     * The Docker that runs the agents.
     */
    private static function docker(): DockerService
    {
        return Container::getInstance()->make(DockerService::class);
    }

    /**
     * @return string
     */
    /**
     * The id of this installation.
     */
    private static function installationId(): string
    {
        return Container::getInstance()->make(InstallationId::class)->value();
    }
}
