<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\CheckoutStart;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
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
     * Whether the remote of the repository could not be read while the copy was made.
     */
    private bool $isRemoteUnread = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->makeCopy(...), $this->readCheckout(...)];
    }

    /**
     * Clones the source into the volume of a separate copy, or adds a worktree of it there. The project folder the journal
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
    ): StorageStepResultData {
        $checkout = self::checkoutOf($operation);

        if ($checkout->mode->is(FolderMode::ProjectFolder) && ! $checkout->wasPrepared()) {
            $storage = $project->getStorage($checkout->storage_id);

            if ($storage->type->is(StorageType::Volume)) {
                $folder = $folders->gitFolderOf($storage->asResource());
                $start = $git->forward($folder, $checkout->actor_id, $project->keptRemote());

                $this->isRemoteUnread = $start->isRemoteUnread;
            }
        }

        if ($checkout->mode->is(FolderMode::Worktree)) {
            $storage = $project->getStorage($checkout->storage_id);

            $docker->ensureVolume($storage->reservation(Installation::of($installationId)));

            $start = self::startOf($checkout, $folders, $git);
            $base = $start->commit->getOrThrow(ProjectRefused::emptyRepository());

            $this->isRemoteUnread = $start->isRemoteUnread;

            $git->addWorktree($folders->gitFolderOf($storage->asResource()), $base);
        }

        if ($checkout->mode->is(FolderMode::SeparateCopy)) {
            $reservation = $project->getStorage($checkout->storage_id)->reservation(Installation::of($installationId));
            $volume = $docker->ensureVolume($reservation);
            $source = $folders->gitFolderOf($project->getStorage($checkout->source_id)->asResource());

            $git->copy($source, $volume->name, self::branchOf($project, $checkout, $names));
        }

        return StorageStepResultData::nothing();
    }

    /**
     * Gives the checkout Git settings of its own, so nothing another agent sets starts a program at its agent.
     */
    private static function layOutSettings(ProjectCheckout $checkout, GitFolder $folder, CheckoutGitRunner $git): bool
    {
        $others = ProjectCheckout::query()->inRepositoryOf($checkout->repositoryStorage())->notEnded()->inPartsById();

        $settingsIds = $others->map(static fn (ProjectCheckout $other): string => $other->settingsId())
            ->unique()
            ->values()
            ->all();

        $isNew = $checkout->settingsId() === $checkout->id && $checkout->settings_generation->isEmpty();

        return $git->layOutSettings($folder, $checkout->settingsId(), $isNew, array_values($settingsIds));
    }

    /**
     * Reads where the checkout starts and gives it its Git settings; a separate copy also gives the facts of its volume.
     */
    private function readCheckout(
        Project $project,
        StorageOperation $operation,
        FolderSourceResolver $folders,
        CheckoutGitRunner $git,
        DockerService $docker,
    ): StorageStepResultData {
        $checkout = self::checkoutOf($operation);
        $storage = $project->getStorage($checkout->storage_id);
        $folder = $folders->gitFolderOf($storage->asResource());
        $start = $git->read($folder);

        $prepared = PreparedCheckoutData::from([
            'commit' => $start->commit,
            'branch' => $start->branch,
            'isRemoteUnread' => $this->isRemoteUnread,
            'hasGitSettings' => self::layOutSettings($checkout, $folder, $git),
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
    ): CheckoutStart {
        foreach ($checkout->start_commit as $commit) {
            return CheckoutStart::atCommit($commit);
        }

        $storage = $checkout->sharedStorage();
        $repository = $folders->gitFolderOf($storage->asResource());

        if ($storage->type->is(StorageType::Volume)) {
            return $git->newestOf($repository, $checkout->actor_id, $checkout->project->keptRemote());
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
