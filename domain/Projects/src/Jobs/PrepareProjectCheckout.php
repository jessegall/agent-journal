<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Queue\Enums\WorkerLine;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\CheckoutSettings;
use Domain\Projects\Dto\CheckoutStart;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Support\MeasuredCopies;
use Domain\Projects\Support\NewestCommitReader;
use Illuminate\Support\Str;
use Override;

/**
 * Prepares an actor's checkout: a separate copy is cloned into its volume on a branch of its own, and the checkout is then
 * confirmed with the commit and branch it starts from.
 */
final class PrepareProjectCheckout extends StorageJob
{
    private const string BRANCH_PREFIX = 'journal';

    /**
     * Agents that start together have their copies made side by side, and none waits behind a backup.
     */
    public string $connection = WorkerLine::Copies->value;

    public string $queue = WorkerLine::Copies->value;

    /**
     * Whether the remote of the repository could not be read while the copy was made.
     */
    private bool $isRemoteUnread = false;

    /**
     * Where the project folder stands after it was moved to its newest commit, one at most; none for a copy.
     *
     * @var list<CheckoutStart>
     */
    private array $moved = [];

    /**
     * The job of an agent that only reads the project folder, which goes ahead of the copies of others and never waits
     * for a free place for a turn.
     */
    public static function forReader(string $projectId, string $operationId): self
    {
        $job = new self($projectId, $operationId);

        $job->queue = WorkerLine::AWAITED_QUEUE;

        return $job;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->makeCopy(...), $this->readCheckout(...)];
    }

    /**
     * Clones the source into the volume of a separate copy, or makes the volume of a worktree. The project folder the journal
     * keeps itself moves to its newest commit; a folder of the user stays as it is.
     */
    private function makeCopy(
        Project $project,
        StorageOperation $operation,
        DockerService $docker,
        InstallationId $installationId,
        FolderSourceResolver $folders,
        CheckoutGitRunner $git,
        ActorNameReader $names,
        NewestCommitReader $newest,
    ): StorageStepResultData {
        $checkout = self::checkoutOf($operation);

        self::waitForSource($project, $checkout);

        if ($checkout->mode->is(FolderMode::ProjectFolder) && ! $checkout->wasPrepared()) {
            $storage = $project->getStorage($checkout->storage_id);

            if ($storage->type->is(StorageType::Volume)) {
                $folder = $folders->gitFolderOf($storage->asResource());
                $remote = $project->keptRemote();

                $settings = Option::when(
                    $checkout->isReadOnly(),
                    fn (): CheckoutSettings => self::settingsOfReaders($checkout),
                );

                $start = $newest->moveToNewest(
                    $folder,
                    $storage->id,
                    $checkout->actor_id,
                    $remote,
                    $settings,
                );

                $this->moved = [$start];
                $this->isRemoteUnread = $start->isRemoteUnread;
            }
        }

        if ($checkout->mode->is(FolderMode::Worktree)) {
            $storage = $project->getStorage($checkout->storage_id);

            $docker->ensureVolume($storage->reservation(Installation::of($installationId)));
        }

        if ($checkout->mode->is(FolderMode::SeparateCopy)) {
            $reservation = $project->getStorage($checkout->storage_id)->reservation(Installation::of($installationId));
            $volume = $docker->ensureVolume($reservation);
            $source = $folders->gitFolderOf($project->getStorage($checkout->source_id)->asResource());

            $branch = self::branchOf($project, $checkout, $names);

            $git->forAgent($checkout->actor_id)->copy($source, $volume->name, $branch, $project->also_send);
        }

        return StorageStepResultData::nothing();
    }

    /**
     * The Git settings of its own the checkout gets, so nothing another agent sets starts a program at its agent.
     */
    private static function settingsOf(ProjectCheckout $checkout): CheckoutSettings
    {
        $isNew = $checkout->settingsId() === $checkout->id && $checkout->settings_generation->isEmpty();

        return new CheckoutSettings($checkout->settingsId(), $isNew, self::settingsInUse($checkout));
    }

    /**
     * The Git settings all readers of the folder have together under the name of its storage, as none of them can change
     * what is in it.
     */
    private static function settingsOfReaders(ProjectCheckout $checkout): CheckoutSettings
    {
        $checkoutIds = [...self::settingsInUse($checkout), $checkout->storage_id];

        return new CheckoutSettings($checkout->storage_id, false, $checkoutIds);
    }

    /**
     * The names of the Git settings the agents in the repository of the checkout use now.
     *
     * @param  ProjectCheckout  $checkout
     * @return list<string>
     */
    private static function settingsInUse(ProjectCheckout $checkout): array
    {
        $others = ProjectCheckout::query()->inRepositoryOf($checkout->repositoryStorage())->notEnded()->inPartsById();

        $names = $others->map(static fn (ProjectCheckout $other): string => $other->settingsId())
            ->unique()
            ->all();

        return array_values($names);
    }

    /**
     * Adds a worktree in its volume, reads where the checkout starts and gives it its Git settings; a copy in a volume also
     * gives the facts of that volume.
     */
    private function readCheckout(
        Project $project,
        StorageOperation $operation,
        FolderSourceResolver $folders,
        CheckoutGitRunner $git,
        DockerService $docker,
        NewestCommitReader $newest,
        InstallationId $installationId,
        MeasuredCopies $measured,
    ): StorageStepResultData {
        $checkout = self::checkoutOf($operation);
        $storage = $project->getStorage($checkout->storage_id);
        $folder = $folders->gitFolderOf($storage->asResource());
        $agentGit = $git->forAgent($checkout->actor_id);
        $settingsId = new None();

        if ($checkout->mode->is(FolderMode::Worktree)) {
            $base = self::startOf($checkout, $folders, $agentGit, $newest);
            $commit = $base->commit->getOrThrow(ProjectRefused::emptyRepository());

            $this->isRemoteUnread = $base->isRemoteUnread;

            $cleanCopies = Installation::of($installationId)->cleanCopiesOf($checkout->source_id);
            $cleanVolume = $docker->ensureVolume($cleanCopies)->name;

            $projectFolder = self::extraFilesFolderOf($project, $checkout, $folders);

            $start = $agentGit->addWorktree(
                $folder,
                $commit,
                $project->name,
                self::settingsOf($checkout),
                $cleanVolume,
                $project->also_send,
                $projectFolder,
            );

            foreach ($start->bytes as $bytes) {
                $measured->record($checkout->actor_id, $bytes);
            }

            $hasSettings = $start->hasSettings;
        } else {
            $start = array_first($this->moved) ?? $agentGit->read($folder);
            // Laid out with the move, and only for an agent that reads.
            $sharesSettings = array_any($this->moved, static fn (CheckoutStart $moved): bool => $moved->hasSettings);
            $hasSettings = $sharesSettings || $agentGit->layOutSettings($folder, self::settingsOf($checkout));
            $settingsId = Option::when($sharesSettings, $checkout->storage_id);
        }

        $prepared = PreparedCheckoutData::from([
            'commit' => $start->commit,
            'branch' => $start->branch,
            'isRemoteUnread' => $this->isRemoteUnread,
            'hasGitSettings' => $hasSettings,
            'settingsId' => $settingsId,
        ]);

        if ($checkout->mode->is(FolderMode::ProjectFolder)) {
            return StorageStepResultData::ofPreparedCheckout($prepared, None::create());
        }

        $volume = $docker
            ->inspectVolume($storage->location)
            ->getOrThrow(VolumeRefused::gone($storage->location));

        return StorageStepResultData::ofPreparedCheckout($prepared, new Some(VolumeInspectionData::from($volume)));
    }

    /**
     * Where the folder of the project is, which a worktree takes the extra files from; none for a project without any.
     *
     * @param  Project  $project
     * @param  ProjectCheckout  $checkout
     * @param  FolderSourceResolver  $folders
     * @return Option<MountSource>
     */
    private static function extraFilesFolderOf(
        Project $project,
        ProjectCheckout $checkout,
        FolderSourceResolver $folders,
    ): Option {
        if ($project->also_send === []) {
            return new None();
        }

        return new Some($folders->sourceOf($project->getStorage($checkout->source_id)->asResource()));
    }

    /**
     * Waits while the files the checkout is made from are on their way, and refuses with the reason when they could not
     * be made.
     */
    private static function waitForSource(Project $project, ProjectCheckout $checkout): void
    {
        $source = $project->getStorage($checkout->source_id);

        if ($source->status->is(ProjectStorageStatus::Ready)) {
            return;
        }

        foreach ($source->unfinishedMaking() as $making) {
            if ($making->hasFailed()) {
                throw ProjectRefused::sourceNotMade($making->outcome);
            }

            throw StorageWorkWaiting::forVolume();
        }
    }

    /**
     * The checkout the operation prepares.
     */
    private static function checkoutOf(StorageOperation $operation): ProjectCheckout
    {
        return $operation->allCheckouts()->sole();
    }

    /**
     * Where a worktree starts: at the commit it was made for, or else at the newest of its repository. Only the repository
     * the journal keeps itself is brought up to its remote, never a folder of the user.
     */
    private static function startOf(
        ProjectCheckout $checkout,
        FolderSourceResolver $folders,
        CheckoutGitRunner $git,
        NewestCommitReader $newest,
    ): CheckoutStart {
        foreach ($checkout->start_commit as $commit) {
            return CheckoutStart::atCommit($commit);
        }

        $storage = $checkout->sharedStorage();
        $repository = $folders->gitFolderOf($storage->asResource());

        if ($storage->type->is(StorageType::Volume)) {
            return $newest->newestOf($repository, $storage->id, $checkout->actor_id, $checkout->project->keptRemote());
        }

        return $git->read($repository);
    }

    /**
     * The branch of a separate copy: journal, the project's number and the actor's name in small letters.
     */
    private static function branchOf(Project $project, ProjectCheckout $checkout, ActorNameReader $names): string
    {
        $known = $names->namesOf([$checkout->actor_id]);
        $name = Str::slug($known[$checkout->actor_id] ?? $checkout->actor_id);

        return implode('/', [self::BRANCH_PREFIX, $project->number, $name]);
    }
}
