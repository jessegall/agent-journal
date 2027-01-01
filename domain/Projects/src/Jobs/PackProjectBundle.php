<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Dto\PackedPrivateFiles;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\BundleGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Prepares a bundle from the checkout mounted in the run of an agent on the server.
 */
#[Tries(3), Backoff(5)]
#[Queue('copies'), Connection('copies')]
final readonly class PackProjectBundle implements BusMessage, ShouldQueue
{
    public string $connection;

    public function __construct(public string $projectId, public string $bundleId)
    {
        $this->connection = 'long';
    }

    /**
     * Packs the requested branch outside the command transaction.
     */
    public function handle(
        BundleGitRunner $git,
        FolderSourceResolver $sources,
        DriverRunStore $runs,
        CommandBus $commands,
    ): void {
        foreach (Project::findById($this->projectId) as $project) {
            $bundle = ProjectBundle::queryUnder(Project::query()->whereKey($project->id))
                ->whereKey($this->bundleId)->firstOrFail();

            if ($bundle->status->is(BundleStatus::Waiting)) {
                $packed = $this->pack($git, $sources, $runs, $project, $bundle);

                $commands->dispatch(new RecordProjectBundleCommand($project->id, $bundle->id, $packed));
            }
        }
    }

    /**
     * Records a refusal if a stopped job could not finish packing.
     */
    public function failed(Throwable $failure): void
    {
        app(CommandBus::class)->dispatch(new RecordProjectBundleCommand($this->projectId, $this->bundleId));
    }

    /**
     * The bundle of the mounted checkout, or none if the checkout no longer matches the project.
     *
     * @param  BundleGitRunner  $git
     * @param  FolderSourceResolver  $sources
     * @param  DriverRunStore  $runs
     * @param  Project  $project
     * @param  ProjectBundle  $bundle
     * @return Option<PackedBundle|PackedPrivateFiles>
     */
    private function pack(
        BundleGitRunner $git,
        FolderSourceResolver $sources,
        DriverRunStore $runs,
        Project $project,
        ProjectBundle $bundle,
    ): Option {
        if ($bundle->source->isStored()) {
            return $bundle->requested_commit->flatMap($git->repack($bundle->asResource(), ?));
        }

        if ($bundle->source->is(BundleSource::Project)) {
            return $this->packIn($bundle, $git, $sources, $project->checkoutSource());
        }

        $storage = $runs->findById($bundle->source_run_id)
            ->flatMap(ProjectCheckout::findMountedFor(...))
            ->filter(static fn (ProjectCheckout $checkout): bool => $checkout->project_id === $project->id)
            ->map(static fn (ProjectCheckout $checkout): ProjectStorage => $checkout->storage);

        return $storage->flatMap($this->packIn($bundle, $git, $sources, ?));
    }

    /**
     * Packs the branch or its separately selected files from the chosen storage.
     *
     * @param  ProjectBundle  $bundle
     * @param  BundleGitRunner  $git
     * @param  FolderSourceResolver  $sources
     * @param  ProjectStorage  $volume
     * @return Option<PackedBundle|PackedPrivateFiles>
     */
    private function packIn(
        ProjectBundle $bundle,
        BundleGitRunner $git,
        FolderSourceResolver $sources,
        ProjectStorage $volume,
    ): Option {
        $resource = $bundle->asResource();
        $folder = $sources->gitFolderOf($volume->asResource());

        if ($bundle->hasPrivateFiles()) {
            return $git->packPrivate($resource, $folder);
        }

        return $git->pack($resource, $folder);
    }
}
