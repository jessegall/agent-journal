<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\UnchangedVolumeRemover;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Shell\ProcessReader;
use Domain\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use Domain\Projects\Data\LeftoverVolumeData;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderAccessGateway;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Cleans up what is left of a deleted project, one step after another: it waits while an agent still works in one of its
 * volumes, deletes the volumes, and takes away the folders the server gave. A connected folder's files are never touched,
 * its backups stay, and a step that cannot be done yet is done at a later run of the scheduled resume.
 */
final class RemoveProjectLeftover implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $tries = 1;

    public function __construct(public readonly string $deletedId) {}

    /**
     * One run for the same deleted project at a time.
     */
    public function uniqueId(): string
    {
        return $this->deletedId;
    }

    /**
     * Does the steps that can be done now, and writes down that all is clean once nothing is left.
     */
    public function handle(CommandBus $commands): void
    {
        $deleted = ProjectLeftover::query()->whereKey($this->deletedId)->uncleaned()->option();

        foreach ($deleted as $leftover) {
            if (self::cleanUp($leftover)) {
                $commands->dispatch(new CleanProjectLeftoverCommand($this->deletedId));
            }
        }
    }

    /**
     * Whether the leftovers are gone after this run: none while an agent still works in a volume, else the volumes are
     * deleted and the folder access is requested to go. A volume that holds something else than its owner agreed to
     * lose is left, and shows in Unused files.
     */
    private static function cleanUp(ProjectLeftover $leftover): bool
    {
        if (self::isInUse($leftover)) {
            return false;
        }

        foreach ($leftover->volumes as $volume) {
            self::removeAgreedVolume($volume);
        }

        return self::isFolderAccessGone($leftover);
    }

    /**
     * Whether an open run or a running process still works in one of the volumes.
     */
    private static function isInUse(ProjectLeftover $leftover): bool
    {
        $names = array_map(self::nameOf(...), $leftover->volumes->all());
        $volumeNames = array_values($names);

        return self::container(DriverRunStore::class)->hasOpenRunIn($volumeNames)
            || self::container(ProcessReader::class)->hasRunningIn($volumeNames);
    }

    /**
     * The volume's name in Docker.
     */
    private static function nameOf(LeftoverVolumeData $left): string
    {
        return $left->volume->name;
    }

    /**
     * Deletes the volume when it is still the one the journal made and holds what its owner agreed to lose; another one is
     * left alone, and one a container still uses fails this run, so a later run deletes it.
     */
    private static function removeAgreedVolume(LeftoverVolumeData $left): void
    {
        $isThere = self::container(DockerService::class)->inspectVolume($left->volume->name)->isDefined();

        if (! $isThere) {
            return;
        }

        $contents = self::container(CheckoutGitRunner::class)->contentsOf(
            GitFolder::plain(MountSource::of($left->volume->name)),
        );

        if ($contents->isAgreed($left->agreedFingerprint)) {
            self::container(UnchangedVolumeRemover::class)->remove(new VolumeRemoval($left->volume));
        }
    }

    /**
     * Whether the server no longer gives any folder of the project; it is sent a request to take each away.
     */
    private static function isFolderAccessGone(ProjectLeftover $leftover): bool
    {
        $gateway = self::container(FolderAccessGateway::class);
        $isTaken = true;

        foreach ($leftover->folder_grants as $grantId) {
            $gateway->cancel($grantId);

            if ($gateway->isGiven($grantId)) {
                $gateway->remove($grantId);

                $isTaken = false;
            }
        }

        return $isTaken;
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
