<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\RemoteRepositoryReader;
use Override;

/**
 * Makes the volume of a new project and clones its remote on its branch into it, or starts an empty Git repository
 * without a remote, before the volume is ready.
 */
final class PrepareProjectRepository extends PrepareProjectVolume
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->makeVolume(...), $this->initialiseRepository(...), $this->verifyVolume(...)];
    }

    /**
     * Clones the project's remote on its branch into the volume, or starts an empty Git repository without one; an
     * empty repository already there is kept as it is. The clone of a project whose own folder is on the user's machine
     * is not pushed from, as the user pushes from there.
     */
    private function initialiseRepository(
        Project $project,
        StorageOperation $operation,
        RemoteRepositoryReader $repositories,
        InstallationId $installationId,
    ): StorageStepResultData {
        $storage = $project->getStorage($operation->storage_id);
        $reservation = $storage->reservation(Installation::of($installationId));
        $volume = $reservation->name();

        $isCloned = $repositories->cloneInto(
            $volume,
            ! $project->isLinked(),
            $project->remote,
            branch: $project->branch,
            readerId: $operation->starter_actor_id,
        );

        if (! $isCloned) {
            throw ProjectRefused::repositoryNotStarted();
        }

        return StorageStepResultData::nothing();
    }
}
