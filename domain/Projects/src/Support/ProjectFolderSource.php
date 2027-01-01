<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderSource;
use App\Engine\Projects\Contracts\WritableFolderSource;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Projects\WorkingFolderReader;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\RestartProjectCheckout\RestartProjectCheckoutCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\FolderLocked;
use Domain\Projects\Exceptions\FolderPreparing;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageLock;
use Override;

/**
 * Gives an actor its folder in a project: the project folder or its separate copy, mounted at /projects/current, or a
 * writer's worktree with the repository it shares, mounted where the worktree's Git expects them.
 */
final readonly class ProjectFolderSource implements WorkingFolderSource, WritableFolderSource
{
    /**
     * Where an actor's project folder stands in its container.
     */
    public const string FOLDER = '/projects/current';

    public function __construct(
        private FolderSourceResolver $folderSources,
        private CommandBus $commands,
        private DockerService $docker,
        private FolderAgentReader $folderAgents,
        private WorkingProjectReader $projects,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function folderFor(Actor $actor): Option
    {
        if ($this->folderAgents->findOfActor($actor->actorId())->isDefined()) {
            return new Some(new WorkingFolder(WorkingFolderReader::SCRATCH_FOLDER, [], hasDriverTools: false));
        }

        $checkouts = ProjectCheckout::query()->activeOf($actor->actorId())->get();
        $others = $checkouts->skip(1)->filter(self::isReady(...))->values()->all();

        $withRepository = array_values(array_filter($others, self::hasRepositoryInFolder(...)));

        $this->assertGitSettings($withRepository);

        $folder = Option::fromValue($checkouts->first())->map($this->folderOf($actor, ?));

        return $folder->map($this->withProjectsBeside(?, $actor, $others));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepareAgain(Actor $actor): void
    {
        $checkout = ProjectCheckout::query()->activeOf($actor->actorId())->option();

        foreach ($checkout->filter(self::hasFailed(...)) as $failed) {
            $this->commands->dispatch(new RestartProjectCheckoutCommand($failed->project_id, $failed->id));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readableFolderFor(Actor $actor): Option
    {
        $checkout = ProjectCheckout::query()->activeOf($actor->actorId())->option()->filter(self::isReady(...));

        return $checkout->map($this->mountedFolderOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mountsWritableFolderFor(Actor $actor): bool
    {
        return ProjectCheckout::query()->activeOf($actor->actorId())->get()
            ->contains(static fn (ProjectCheckout $checkout): bool => ! $checkout->isReadOnly());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectKeyFor(Actor $actor): Option
    {
        return $this->projects->projectOf($actor->actorId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function worksOnRepository(Actor $actor, string $address): bool
    {
        $repository = ProjectSource::repositoryOf($address);

        return $this->projects->projectOf($actor->actorId())
            ->flatMap(Project::findById(?))
            ->flatMap(static fn (Project $project): Option => $project->remoteAddress())
            ->filter(static fn (string $remote): bool => ProjectSource::repositoryOf($remote) === $repository)
            ->isDefined();
    }

    /**
     * The checkout's folder, refused while it is not ready, went missing or changed, or another actor writes in the
     * project folder.
     */
    private function folderOf(Actor $actor, ProjectCheckout $checkout): WorkingFolder
    {
        $this->assertReady($checkout);

        $storage = $checkout->project->getStorage($checkout->storage_id);

        $this->assertStorageReady($storage);

        $loss = $this->volumeLossOf($storage);

        if ($loss->isDefined()) {
            $this->recordVolumeLoss($checkout, $storage, $loss->get());

            throw ProjectRefused::folderChanged();
        }

        $this->assertGitSettings([$checkout]);

        if ($checkout->isInProjectFolder() && ! $checkout->isReadOnly()) {
            $this->lockProjectFolder($actor, $checkout);
        }

        return $this->mountedFolderOf($checkout);
    }

    /**
     * The folder with the other project folders the actor holds mounted beside it.
     *
     * @param  WorkingFolder  $folder
     * @param  Actor  $actor
     * @param  list<ProjectCheckout>  $checkouts
     * @return WorkingFolder
     */
    private function withProjectsBeside(WorkingFolder $folder, Actor $actor, array $checkouts): WorkingFolder
    {
        $mounts = [];

        foreach ($checkouts as $checkout) {
            $path = $checkout->project->folderBeside();
            $isReadOnly = ! $this->isWritableBeside($actor, $checkout);

            array_push($mounts, ...$this->mountsAt($path, $checkout, $isReadOnly));
        }

        return $folder->withMounts($mounts);
    }

    /**
     * Whether the actor may write in the folder it holds beside its own: a project folder another actor has a turn
     * in now is only read, so that actor's work never stops this one.
     */
    private function isWritableBeside(Actor $actor, ProjectCheckout $checkout): bool
    {
        if ($checkout->isReadOnly() || ! $checkout->isInProjectFolder()) {
            return ! $checkout->isReadOnly();
        }

        $isWrittenInByOthers = StorageLock::queryUnder(Project::query())
            ->heldNear($checkout->storage)
            ->heldByOthersThan($actor->actorId())
            ->inTurn()
            ->exists();

        if ($isWrittenInByOthers) {
            return false;
        }

        $this->lockProjectFolder($actor, $checkout);

        return true;
    }

    /**
     * Has Git settings laid out for those that lack them, such as every checkout from before agents had their own, and
     * refuses the turn until they are there.
     *
     * @param  list<ProjectCheckout>  $checkouts
     */
    private function assertGitSettings(array $checkouts): void
    {
        $lacking = array_filter($checkouts, static fn (ProjectCheckout $one): bool => $one->needsGitSettings());

        foreach ($lacking as $checkout) {
            $this->commands->dispatch(new RestartProjectCheckoutCommand($checkout->project_id, $checkout->id));
        }

        if ($lacking !== []) {
            throw FolderPreparing::refusal();
        }
    }

    /**
     * The checkout's storage mounted at the path, with the journal's connection in it hidden and its own Git settings.
     *
     * @param  string  $path
     * @param  ProjectCheckout  $checkout
     * @param  bool  $isReadOnly
     * @return list<Mount>
     */
    private function mountsAt(string $path, ProjectCheckout $checkout, bool $isReadOnly): array
    {
        $source = $this->folderSources->sourceOf($checkout->storage->asResource());
        $mounts = [$source->mountAt($path, $isReadOnly), ...$this->connectionMasksOf($path, $checkout)];

        if (! $checkout->has_git_settings || ! self::hasRepositoryInFolder($checkout)) {
            return $mounts;
        }

        return [...$mounts, ...GitSettingsLayout::mountsInFolder($source, $path, $checkout->settingsId(), $isReadOnly)];
    }

    /**
     * The checkout's folder with its storage mounted there.
     */
    private function mountedFolderOf(ProjectCheckout $checkout): WorkingFolder
    {
        $storage = $checkout->project->getStorage($checkout->storage_id);

        if ($checkout->mode->is(FolderMode::Worktree)) {
            return $this->worktreeFolderOf($checkout, $storage);
        }

        $mounts = $this->mountsAt(self::FOLDER, $checkout, $checkout->isReadOnly());

        return self::folderAt(self::FOLDER, $mounts, $checkout);
    }

    /**
     * The writer's worktree, at the path its Git keeps, beside the repository it was made from.
     */
    private function worktreeFolderOf(ProjectCheckout $checkout, ProjectStorage $storage): WorkingFolder
    {
        $source = $this->folderSources->sourceOf($checkout->sharedStorage()->asResource());
        $isReadOnly = $checkout->isReadOnly();
        $mounts = WorktreeLayout::mountsOf($source, $storage->location, $storage->id, $isReadOnly);

        if ($checkout->has_git_settings) {
            $settings = GitSettingsLayout::mountsInWorktree(
                $source,
                $storage->id,
                $checkout->settingsId(),
                $isReadOnly,
            );

            array_push($mounts, ...$settings);
        }

        return self::folderAt(WorktreeLayout::folderOf($storage->id), $mounts, $checkout);
    }

    /**
     * The folder at the path with its mounts, named by the checkout a run that starts in it mounted.
     *
     * @param  string  $path
     * @param  list<Mount>  $mounts
     * @param  ProjectCheckout  $checkout
     * @return WorkingFolder
     */
    private static function folderAt(string $path, array $mounts, ProjectCheckout $checkout): WorkingFolder
    {
        return new WorkingFolder(
            $path,
            $mounts,
            key: Option::fromValue($checkout->mountKey()),
            sharedFiles: $checkout->sharedFiles(),
        );
    }

    /**
     * Hides the folder with the addresses and keys of the journals the linked project folder is linked to, from the actor.
     *
     * @param  string  $path
     * @param  ProjectCheckout  $checkout
     * @return list<Mount>
     */
    private function connectionMasksOf(string $path, ProjectCheckout $checkout): array
    {
        $isLinkedFolder = $checkout->isInProjectFolder() && $checkout->project->isLinked();

        if (! $isLinkedFolder) {
            return [];
        }

        return [Mount::mask("{$path}/.journal")];
    }

    /**
     * Refuses a folder the last check found missing or changed; no driver starts in a folder that is empty or another one.
     */
    private function assertStorageReady(ProjectStorage $storage): void
    {
        if ($storage->status->isNot(ProjectStorageStatus::Ready)) {
            throw ProjectRefused::folderChanged();
        }
    }

    /**
     * What happened to the storage's volume when Docker no longer holds it as it was made: gone, or another volume under
     * its name; none for a folder or a volume that is kept.
     *
     * @param  ProjectStorage  $storage
     * @return Option<ProjectStorageStatus>
     */
    private function volumeLossOf(ProjectStorage $storage): Option
    {
        if ($storage->type->isNot(StorageType::Volume)) {
            return None::create();
        }

        $found = $this->docker->inspectVolume($storage->location);

        if ($found->filter($storage->isHeldBy(...))->isDefined()) {
            return None::create();
        }

        $status = $found->isDefined() ? ProjectStorageStatus::Changed : ProjectStorageStatus::Missing;

        return new Some($status);
    }

    /**
     * Records that the storage's volume is gone, or that another volume stands under its name, as the check of the
     * project then records.
     */
    private function recordVolumeLoss(
        ProjectCheckout $checkout,
        ProjectStorage $storage,
        ProjectStorageStatus $status,
    ): void {
        $inspection = StorageInspectionData::of($storage->asResource(), $status, None::create());
        $data = RecordStorageInspectionData::new([$inspection]);

        $this->commands->dispatch(new RecordStorageInspectionCommand($checkout->project_id, $data));
    }

    /**
     * Lets the actor write in the project folder until its turn and each command that may write have ended; refused while
     * another has a turn there.
     */
    private function lockProjectFolder(Actor $actor, ProjectCheckout $checkout): void
    {
        $data = CreateStorageLockData::new($actor->name());
        $command = new CreateStorageLockCommand($checkout->project_id, $checkout->storage_id, $actor->actorId(), $data);

        try {
            $this->commands->dispatch($command);
        } catch (ProjectRefused $refusal) {
            if ($refusal->isFolderLocked()) {
                throw FolderLocked::forTurn($refusal);
            }

            throw $refusal;
        }
    }

    /**
     * Whether the checkout's folder could not be prepared.
     */
    private static function hasFailed(ProjectCheckout $checkout): bool
    {
        return $checkout->status->is(ProjectCheckoutStatus::Failed);
    }

    /**
     * Whether the checkout's folder was prepared and its storage was last found ready.
     */
    private static function isReady(ProjectCheckout $checkout): bool
    {
        $storage = $checkout->project->getStorage($checkout->storage_id);

        return $checkout->status->is(ProjectCheckoutStatus::Ready) && $storage->status->is(ProjectStorageStatus::Ready);
    }

    /**
     * Whether the checkout's folder holds its repository, which a worktree shares with another folder.
     */
    private static function hasRepositoryInFolder(ProjectCheckout $checkout): bool
    {
        return $checkout->mode->isNot(FolderMode::Worktree);
    }

    /**
     * Refuses a checkout that is still being prepared or could not be prepared, so an agent never works in an empty folder.
     */
    private function assertReady(ProjectCheckout $checkout): void
    {
        match ($checkout->status) {
            ProjectCheckoutStatus::Ready, ProjectCheckoutStatus::Ended => null,
            ProjectCheckoutStatus::Preparing => throw FolderPreparing::refusal(),
            ProjectCheckoutStatus::Failed => throw ProjectRefused::checkoutFailed($checkout->failureReason()),
        };
    }
}
