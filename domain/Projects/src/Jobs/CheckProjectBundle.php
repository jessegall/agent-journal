<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Contracts\ProjectBundleContract;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Resources\ProjectBundleResource;
use Domain\Projects\Support\BundleFiles;
use Domain\Projects\Support\BundleGitRunner;
use Domain\Projects\Support\PrivateBundleFiles;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Assembles a received bundle and checks the selected branch before any run can read it.
 */
#[Tries(3), Backoff(5)]
#[Queue('copies'), Connection('copies')]
final readonly class CheckProjectBundle implements BusMessage, ShouldQueue
{
    public string $connection;

    /**
     * @param  string  $projectId
     * @param  string  $bundleId
     * @param  Option<string>  $reuse
     */
    public function __construct(public string $projectId, public string $bundleId, public Option $reuse = new None())
    {
        $this->connection = 'long';
    }

    /**
     * Publishes the branch's availability after the uploaded file passes verification.
     */
    public function handle(
        BundleGitRunner $git,
        BundleFiles $files,
        PrivateBundleFiles $privateFiles,
        CommandBus $commands,
    ): void {
        $projects = Project::query()->whereKey($this->projectId);
        $bundles = ProjectBundle::queryUnder($projects)->whereKey($this->bundleId)->option();

        foreach ($bundles as $bundle) {
            if ($bundle->status->isNot(BundleStatus::Checking)) {
                continue;
            }

            $resource = $bundle->asResource();

            $packed = $this->packedBundle($bundle, $privateFiles, $resource, $git);

            $commands->dispatch(new RecordProjectBundleCommand($this->projectId, $bundle->id, $packed));

            $files->forgetReceived($this->projectId, $bundle->id);
        }
    }

    /**
     * A checked delivery from a part upload or a commit already in the store.
     *
     * @param  BundleGitRunner  $git
     * @param  ProjectBundleContract  $bundle
     * @return Option<PackedBundle>
     */
    private function checked(BundleGitRunner $git, ProjectBundleContract $bundle): Option
    {
        foreach ($this->reuse as $commit) {
            return $git->repack($bundle, $commit);
        }

        return $git->inspect($bundle);
    }

    /**
     * Records a refusal if a stopped job cannot verify the upload.
     */
    public function failed(Throwable $failure): void
    {
        app(CommandBus::class)->dispatch(new RecordProjectBundleCommand($this->projectId, $this->bundleId));
    }

    /**
     * The bundle as it was packed.
     *
     * @param  ProjectBundle  $bundle
     * @param  PrivateBundleFiles  $privateFiles
     * @param  ProjectBundleResource  $resource
     * @param  BundleGitRunner  $git
     * @return Option<mixed>
     */
    private function packedBundle(
        ProjectBundle $bundle,
        PrivateBundleFiles $privateFiles,
        ProjectBundleResource $resource,
        BundleGitRunner $git,
    ): Option {
        if ($bundle->hasPrivateFiles()) {
            return $privateFiles->inspect($resource);
        }

        return $this->checked($git, $resource);
    }
}
