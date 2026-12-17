<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\Enums\VolumePurpose;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Container\Container;
use Override;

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
     * Compares the volume with the agreed contents and deletes it only when they are the same, a worktree's registration in
     * its project's repository first; a volume made again under its name is left alone.
     */
    private function deleteAgreedVolume(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $storage = $project->getStorage($operation->storage_id);
        $agreed = $operation->agreed_files->getOrThrow(ProjectRefused::filesChangedSinceLooked());
        $folder = self::container(FolderSourceResolver::class)->gitFolderOf($storage);
        $contents = self::container(CheckoutGitRunner::class)->contentsOf($folder);

        $contents->assertAgreed($agreed->fingerprint);

        if ($storage->purpose->is(VolumePurpose::Worktree)) {
            self::container(CheckoutGitRunner::class)->removeWorktree($folder);
        }

        foreach ($storage->volume as $volume) {
            self::container(DockerService::class)->removeVolume(VolumeRemoval::from(['volume' => $volume]));
        }

        return StorageStepResultData::nothing();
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
