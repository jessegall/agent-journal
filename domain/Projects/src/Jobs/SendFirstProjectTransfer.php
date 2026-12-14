<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Data\VolumeInspectionData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Override;
use PhpOption\None;
use PhpOption\Option;

/**
 * Sends the first files of a project that has none on the journal yet: makes a volume, fills it from the link's remote at
 * the machine's commit, or starts an empty repository without one, writes the chosen files and checks they arrived. The
 * project uses the volume once it is done.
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
     * Fills the volume from the link's remote; cloned again over an empty volume after a stop halfway.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    private function cloneRemote(Project $project, StorageOperation $operation): Option
    {
        $transfer = self::transferOf($project, $operation);
        $remote = $project->findLink()->flatMap(static fn ($link): Option => $link->remote);
        $commit = $transfer->machineFiles()->head;

        if (! self::applier()->cloneInto(self::volumeOf($project, $operation), $remote, $commit)) {
            throw ProjectRefused::transferRemoteUnreachable();
        }

        return None::create();
    }
}
