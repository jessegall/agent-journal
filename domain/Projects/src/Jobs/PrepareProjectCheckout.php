<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\CheckoutStart;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Container\Container;
use Illuminate\Support\Str;
use Override;
use PhpOption\None;
use PhpOption\Some;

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
        return [
            $this->makeCopy(...),
            $this->readCheckout(...),
        ];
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
            $volume = self::docker()->ensureVolume($storage->reservation(self::installationId()));
            $source = self::folderSources()->sourceOf($project->getStorage($checkout->source_id));
            $base = self::gitRunner()->read($source)->commit;

            self::gitRunner()->addWorktree(
                $source,
                $volume->name,
                $storage->id,
                self::worktreeBranchOf($project, $storage->id),
                $base,
            );
        }

        if ($checkout->mode->is(FolderMode::SeparateCopy)) {
            $reservation = $project->getStorage($checkout->storage_id)->reservation(self::installationId());
            $volume = self::docker()->ensureVolume($reservation);
            $source = self::folderSources()->sourceOf($project->getStorage($checkout->source_id));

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
        $start = self::startOf($project, $checkout);
        $prepared = PreparedCheckoutData::from(['commit' => $start->commit, 'branch' => $start->branch]);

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
     * The branch of a separate copy: journal, the project's number and the actor's name in small letters.
     */
    private static function branchOf(Project $project, ProjectCheckout $checkout): string
    {
        $names = Container::getInstance()->make(ActorNameReader::class)->namesOf([$checkout->actor_id]);
        $name = Str::slug($names[$checkout->actor_id] ?? $checkout->actor_id);

        return implode('/', [self::BRANCH_PREFIX, $project->number, $name]);
    }

    /**
     * Where the checkout's folder starts: a worktree read with its repository, which must still be the one it was made.
     */
    private static function startOf(Project $project, ProjectCheckout $checkout): CheckoutStart
    {
        $storage = $project->getStorage($checkout->storage_id);
        $folder = self::folderSources()->sourceOf($storage);

        if ($checkout->mode->isNot(FolderMode::Worktree)) {
            return self::gitRunner()->read($folder);
        }

        $source = self::folderSources()->sourceOf($project->getStorage($checkout->source_id));
        $branch = self::worktreeBranchOf($project, $storage->id);

        return self::gitRunner()->readWorktree($source, $folder, $storage->id, $branch);
    }

    /**
     * The branch of a writer's worktree, named by the project's number and the worktree's storage.
     */
    private static function worktreeBranchOf(Project $project, string $storageId): string
    {
        return implode('/', [self::BRANCH_PREFIX, $project->number, $storageId]);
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
     * The id of this installation.
     */
    private static function installationId(): string
    {
        return Container::getInstance()->make(InstallationId::class)->value();
    }
}
