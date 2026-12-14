<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dtos\VolumeRemoval;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Container\Container;
use Override;
use PhpOption\None;
use PhpOption\Option;

/**
 * Deletes a separate copy or volume once no agent writes in it and its contents are exactly what its owner agreed to lose.
 */
final class DeleteProjectVolume extends StorageJob
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->waitForWriters(...),
            $this->deleteAgreedVolume(...),
        ];
    }

    /**
     * Compares the volume with the agreed contents and deletes it only when they are the same; a volume made again under
     * its name is left alone.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    private function deleteAgreedVolume(Project $project, StorageOperation $operation): Option
    {
        $storage = $project->getStorage($operation->storage_id);
        $agreed = $operation->agreed_files->getOrThrow(ProjectRefused::filesChangedSinceLooked());
        $source = self::container(FolderSourceResolver::class)->sourceOf($storage);
        $contents = self::container(CheckoutGitRunner::class)->contentsOf($source);

        $contents->assertAgreed($agreed->fingerprint);

        foreach ($storage->volume as $volume) {
            self::container(DockerService::class)->removeVolume(VolumeRemoval::from(['volume' => $volume]));
        }

        return None::create();
    }

    /**
     * The class of the container.
     *
     * @template TClass of object
     *
     * @param  class-string<TClass>  $class
     * @return TClass
     */
    private static function container(string $class): object
    {
        return Container::getInstance()->make($class);
    }
}
