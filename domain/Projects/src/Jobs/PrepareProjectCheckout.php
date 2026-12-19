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
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Container\Container;
use Illuminate\Support\Str;
use Override;

/**
 * Prepares an actor's checkout: a separate copy is cloned into its volume on a branch of its own, and the checkout is then
 * confirmed with the commit and branch it starts from.
 */
final class PrepareProjectCheckout extends StorageJob
{
    /**
     * The branch prefix.
     */
    private const string BRANCH_PREFIX = 'journal';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->makeCopy(...), $this->readCheckout(...)];
    }

    /**
     * Clones the source into the volume of a separate copy, or adds a worktree of it there; a checkout of the project
     * folder needs nothing here.
     */
    private function makeCopy(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $checkout = self::checkoutOf($project, $operation);

        if ($checkout->mode->is(FolderMode::Worktree)) {
            $storage = $project->getStorage($checkout->storage_id);

            self::docker()->ensureVolume($storage->reservation(self::installation()));

            $base = self::baseOf($checkout);

            self::gitRunner()->addWorktree(self::folderSources()->gitFolderOf($storage->asResource()), $base);
        }

        if ($checkout->mode->is(FolderMode::SeparateCopy)) {
            $reservation = $project->getStorage($checkout->storage_id)->reservation(self::installation());
            $volume = self::docker()->ensureVolume($reservation);
            $source = self::folderSources()->gitFolderOf($project->getStorage($checkout->source_id)->asResource());

            self::gitRunner()->copy($source, $volume->name, self::branchOf($project, $checkout));
        }

        return StorageStepResultData::nothing();
    }

    /**
     * Reads where the checkout starts; a separate copy also gives the facts of its volume.
     */
    private function readCheckout(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $checkout = self::checkoutOf($project, $operation);
        $storage = $project->getStorage($checkout->storage_id);
        $start = self::gitRunner()->read(self::folderSources()->gitFolderOf($storage->asResource()));

        $prepared = PreparedCheckoutData::from([
            'commit' => $start->commit,
            'branch' => $start->branch,
        ]);

        if ($checkout->mode->is(FolderMode::ProjectFolder)) {
            return StorageStepResultData::ofPreparedCheckout($prepared, None::create());
        }

        $volume = self::docker()
            ->inspectVolume($storage->location)
            ->getOrThrow(VolumeRefused::gone($storage->location));

        return StorageStepResultData::ofPreparedCheckout($prepared, new Some(VolumeInspectionData::from($volume)));
    }

    /**
     * The checkout the operation prepares.
     */
    private static function checkoutOf(Project $project, StorageOperation $operation): ProjectCheckout
    {
        return $project->getCheckoutsOfOperation($operation->id)->sole();
    }

    /**
     * The commit a worktree starts from: the one it was made for, or else the one its repository stands on now;
     * refused while that repository has none.
     */
    private static function baseOf(ProjectCheckout $checkout): string
    {
        foreach ($checkout->start_commit as $commit) {
            return $commit;
        }

        $repository = self::folderSources()->gitFolderOf($checkout->sharedStorage()->asResource());

        return self::gitRunner()->read($repository)->commit->getOrThrow(ProjectRefused::emptyRepository());
    }

    /**
     * The branch of a separate copy: journal, the project's number and the actor's name in small letters.
     */
    private static function branchOf(Project $project, ProjectCheckout $checkout): string
    {
        $names = Container::getInstance()->make(ActorNameReader::class)->namesOf([$checkout->actor_id]);
        $name = Str::slug($names[$checkout->actor_id] ?? $checkout->actor_id);

        return implode('/', [self::BRANCH_PREFIX, $project->number, $name]);
    }

    /**
     * The Docker that runs the agents.
     */
    private static function docker(): DockerService
    {
        return Container::getInstance()->make(DockerService::class);
    }

    /**
     * The class that runs Git on a folder or volume of the agents' Docker.
     */
    private static function gitRunner(): CheckoutGitRunner
    {
        return Container::getInstance()->make(CheckoutGitRunner::class);
    }

    /**
     * The class that gives where the agents' Docker finds a storage.
     */
    private static function folderSources(): FolderSourceResolver
    {
        return Container::getInstance()->make(FolderSourceResolver::class);
    }

    /**
     * This installation.
     */
    private static function installation(): Installation
    {
        return Installation::of(Container::getInstance()->make(InstallationId::class));
    }
}
