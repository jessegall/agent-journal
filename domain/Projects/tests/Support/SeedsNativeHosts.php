<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Options\Some;
use App\Engine\Sessions\Enums\DriverRunType;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\StartAgentCheckout\StartAgentCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Data\StartAgentCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use Tests\Drivers\SeenDocker;

/**
 * Seeds a host agent with a ready checkout of a project's own folder and a run of its driver mounted there, for the
 * native children its driver starts.
 */
trait SeedsNativeHosts
{
    use EndsStorageWork;
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsStorage;

    /**
     * A host agent with a ready checkout of the project's own folder.
     *
     * @return array{AgentResource, ProjectCheckout}
     */
    private function hostWithCheckout(): array
    {
        $this->actor();

        $host = $this->host();
        $project = $this->readyProject();
        $commit = str_repeat('a', 40);
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);
        $command = new CreateProjectCheckoutCommand($project->id, $data);
        $created = $this->asActor($host, fn () => $this->dispatch($command));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);

        $prepared = PreparedCheckoutData::from([
            'commit' => $commit,
            'branch' => 'main',
        ]);

        $this->confirmCheckout($checkout, $prepared);

        $this->printCommit($this->app->make(DockerService::class), $commit);

        return [$host, $checkout->fresh()];
    }

    /**
     * Has every container of the Docker also print that the folder stands on the commit.
     */
    private function printCommit(SeenDocker $docker, string $commit): void
    {
        $docker->output .= "commit {$commit}\nbranch main\n";
    }

    /**
     * A host agent with a ready checkout of the project made as its own copy, or as a worktree.
     *
     * @param  Project  $project
     * @param  SeenDocker  $docker
     * @param  FolderMode  $mode
     * @return array{AgentResource, ProjectCheckout}
     */
    private function hostWithCopy(Project $project, SeenDocker $docker, FolderMode $mode): array
    {
        $host = $this->host();

        $this->asActor($host, fn () => $this->readyCopy($project, $docker, $mode));

        return [$host, ProjectCheckout::query()->activeOf($host->actorId)->firstOrFail()];
    }

    /**
     * The id of a run of the host's driver in its container, mounted in the project folder.
     */
    private function mountedRunOf(AgentResource $host, string $driver): string
    {
        $checkout = ProjectCheckout::query()->activeOf($host->actorId)->firstOrFail();

        return $this->runOf(
            $host->actorId,
            $driver,
            new Some(ProjectFolderSource::FOLDER),
            new Some($checkout->mountKey()),
            DriverRunType::Turn,
        );
    }

    /**
     * An agent that shares the checkout mounted in the host's run and can only read it.
     */
    private function readerOf(AgentResource $host, string $runId): Actor
    {
        $reader = $this->agentOn($host->accountId);
        $inbox = $this->inboxWith($reader);
        $data = StartAgentCheckoutData::new(WorkspaceMode::Direct);

        $this->dispatch(new StartAgentCheckoutCommand($runId, $reader->actorId(), $inbox->id, $data));

        return $reader;
    }
}
