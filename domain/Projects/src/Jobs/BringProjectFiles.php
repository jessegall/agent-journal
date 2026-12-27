<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\ImportSourceFinder;
use Override;

/**
 * Fills the volume of an import with the files of its source, once the volume is made.
 */
class BringProjectFiles extends StorageJob
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->bringFiles(...)];
    }

    /**
     * Has the source bring its files into the volume.
     *
     * @throws StorageWorkWaiting while the volume is made
     * @throws ProjectRefused with why the files did not come
     */
    protected function bringFiles(
        Project $project,
        StorageOperation $operation,
        ImportSourceFinder $sources,
        InstallationId $installationId,
    ): StorageStepResultData {
        $storage = $project->getStorage($operation->storage_id);

        if ($storage->status->isNot(ProjectStorageStatus::WaitingForFiles)) {
            throw StorageWorkWaiting::forVolume();
        }

        $volume = $storage->volumeName(Installation::of($installationId));

        foreach ($sources->findOrFail($operation->id)->bring($operation->id, $volume) as $reason) {
            throw ProjectRefused::filesNotBrought($reason);
        }

        return StorageStepResultData::nothing();
    }
}
