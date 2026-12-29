<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Support\RecordedContents;
use Illuminate\Contracts\Events\Dispatcher;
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
        return [$this->waitForWriters(...), $this->deleteAgreedVolume(...)];
    }

    /**
     * Compares the volume with the agreed contents and deletes it only when they are the same, a worktree's registration in
     * its project's repository first; a volume made again under its name is left alone.
     */
    private function deleteAgreedVolume(
        Project $project,
        StorageOperation $operation,
        FolderSourceResolver $folders,
        CheckoutGitRunner $git,
        DockerService $docker,
        Dispatcher $events,
        RecordedContents $recorded,
    ): StorageStepResultData {
        $storage = $project->getStorage($operation->storage_id);
        $agreed = $operation->agreed_files->getOrThrow(ProjectRefused::filesChangedSinceLooked());
        $folder = $folders->gitFolderOf($storage->asResource());

        try {
            if ($storage->purpose->is(StoragePurpose::Worktree)) {
                $git->removeWorktree($folder, $agreed->fingerprint);
            } else {
                $git->contentsOf($folder)->assertAgreed($agreed->fingerprint);
            }
        } catch (ProjectRefused $refused) {
            $recorded->inspectAgain($storage);

            throw $refused;
        }

        foreach ($storage->volume as $volume) {
            $docker->removeVolume(new VolumeRemoval($volume));
        }

        if ($storage->purpose->is(StoragePurpose::Worktree)) {
            foreach (ProjectCheckout::query()->forStorage($storage->id)->textsOf('actor_id') as $actorId) {
                $events->dispatch(new AgentCopyMeasured($actorId));
            }
        }

        return StorageStepResultData::nothing();
    }
}
