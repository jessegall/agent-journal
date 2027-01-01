<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\PublishProjectBundle\PublishProjectBundleCommand;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Support\BundleGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Places the machine's returned branch in the project repository held by the server.
 */
#[Tries(3), Backoff(5)]
#[Queue('copies'), Connection('copies')]
final readonly class PlaceReturnedBundle implements BusMessage, ShouldQueue
{
    public string $connection;

    public function __construct(public string $projectId, public string $bundleId)
    {
        $this->connection = 'long';
    }

    /**
     * Records publication only after the project repository accepts the returned branch.
     */
    public function handle(BundleGitRunner $git, FolderSourceResolver $sources, CommandBus $commands): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            $projects = Project::query()->whereKey($project->id);
            $bundles = ProjectBundle::queryUnder($projects)->whereKey($this->bundleId)->option();

            foreach ($bundles as $bundle) {
                if ($bundle->status->is(BundleStatus::Ready)) {
                    $this->place($git, $sources, $commands, $project, $bundle);
                }
            }
        }
    }

    /**
     * Fetches the one branch into the project's own Git repository and confirms the commit that arrived.
     */
    private function place(
        BundleGitRunner $git,
        FolderSourceResolver $sources,
        CommandBus $commands,
        Project $project,
        ProjectBundle $bundle,
    ): void {
        $target = $sources->gitFolderOf($project->checkoutSource()->asResource());

        if ($git->accept($bundle->asResource(), $target)) {
            $command = new PublishProjectBundleCommand(
                $project->id,
                $bundle->id,
                $bundle->reader_run_id,
                $bundle->commit->get(),
            );

            $commands->dispatch($command);
        }
    }
}
