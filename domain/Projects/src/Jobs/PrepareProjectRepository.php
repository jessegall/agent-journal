<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Options\None;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\TransferApplier;
use Override;

/**
 * Makes the volume of a new project and starts an empty Git repository in it before the volume is ready.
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
     * Starts an empty Git repository in the volume; a repository already there is kept as it is.
     */
    private function initialiseRepository(
        Project $project,
        StorageOperation $operation,
        TransferApplier $applier,
        InstallationId $installationId,
    ): StorageStepResultData {
        $storage = $project->getStorage($operation->storage_id);
        $reservation = $storage->reservation(Installation::of($installationId));
        $volume = $reservation->name();

        if (! $applier->cloneInto($volume, None::create(), None::create())) {
            throw ProjectRefused::repositoryNotStarted();
        }

        return StorageStepResultData::nothing();
    }
}
