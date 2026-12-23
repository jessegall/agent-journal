<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\TransferApplier;
use Override;

/**
 * Sends the first files of a project that has none on the journal yet: makes a volume, fills it from the link's remote
 * on the project's branch at the machine's commit, or starts an empty repository without one, writes the chosen files
 * and checks they arrived. The project uses the volume once it is done.
 */
final class SendFirstProjectTransfer extends SendProjectTransfer
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->makeVolume(...),
            $this->cloneRemote(...),
            $this->fetchHistory(...),
            $this->writeFiles(...),
            $this->compareWithMachine(...),
        ];
    }

    /**
     * Fills the volume from the link's remote on the project's branch; cloned again over an empty volume after a stop
     * halfway.
     */
    private function cloneRemote(
        Project $project,
        StorageOperation $operation,
        TransferApplier $applier,
        InstallationId $installationId,
    ): StorageStepResultData {
        $transfer = self::transferOf($project, $operation);
        $remote = $project->findLink()->flatMap(static fn ($link): Option => $link->remote);
        $commit = $transfer->machineFiles()->head;
        $volume = self::volumeOf($project, $operation, $installationId);

        if (! $applier->cloneInto($volume, true, $remote, $commit, $project->branch)) {
            throw ProjectRefused::transferRemoteUnreachable();
        }

        return StorageStepResultData::nothing();
    }
}
