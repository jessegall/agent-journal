<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\UnchangedVolumeRemover;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\ProcessReader;
use Domain\Projects\Data\LeftoverVolumeData;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Models\ProjectLeftover;

/**
 * Cleans up what is left of a deleted project as far as it can now: nothing while an agent still works in one of its
 * volumes, else the volumes its owner agreed to lose and the folders the server gave.
 */
final readonly class LeftoverCleaner
{
    public function __construct(
        private DriverRunStore $runs,
        private ProcessReader $processes,
        private DockerService $docker,
        private CheckoutGitRunner $git,
        private UnchangedVolumeRemover $remover,
        private FolderAccessGateway $gateway,
    ) {}

    /**
     * Whether the leftovers are gone after this run: none while an agent still works in a volume, else the volumes are
     * deleted and the folder access is requested to go. A volume that holds something else than its owner agreed to
     * lose is left, and shows in Unused files.
     */
    public function cleanUp(ProjectLeftover $leftover): bool
    {
        if ($this->isInUse($leftover)) {
            return false;
        }

        foreach ($leftover->volumes as $volume) {
            $this->removeAgreedVolume($volume);
        }

        return $this->isFolderAccessGone($leftover);
    }

    /**
     * Whether an open run or a running process still works in one of the volumes.
     */
    private function isInUse(ProjectLeftover $leftover): bool
    {
        $names = array_map(self::nameOf(...), $leftover->volumes->all());
        $volumeNames = array_values($names);

        return $this->runs->exists(
            DriverRunFilters::all()->open()->inFolders($volumeNames),
        ) || $this->processes->hasRunningIn($volumeNames);
    }

    /**
     * The volume's name in Docker.
     */
    private static function nameOf(LeftoverVolumeData $left): string
    {
        return $left->volume->name;
    }

    /**
     * Deletes the volume when it is still the one the journal made and holds what its owner agreed to lose; another
     * one is left alone, and one a container still uses fails this run, so a later run deletes it.
     */
    private function removeAgreedVolume(LeftoverVolumeData $left): void
    {
        if ($this->docker->inspectVolume($left->volume->name)->isEmpty()) {
            return;
        }

        $contents = $this->git->contentsOf(GitFolder::plain(MountSource::of($left->volume->name)));

        if ($contents->isAgreed($left->agreedFingerprint)) {
            $this->remover->remove(new VolumeRemoval($left->volume));
        }
    }

    /**
     * Whether the server no longer gives any folder of the project; it is sent a request to take each away.
     */
    private function isFolderAccessGone(ProjectLeftover $leftover): bool
    {
        $isTaken = true;

        foreach ($leftover->folder_grants as $grantId) {
            $this->gateway->cancel($grantId);

            if ($this->gateway->isGiven($grantId)) {
                $this->gateway->remove($grantId);

                $isTaken = false;
            }
        }

        return $isTaken;
    }
}
