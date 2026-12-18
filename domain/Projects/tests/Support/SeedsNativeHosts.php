<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Options\Some;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use Tests\Drivers\SeenDocker;

/**
 * Seeds a host agent with a ready checkout of a project's own folder and a run of its program mounted there, for the
 * native children its program starts.
 */
trait SeedsNativeHosts
{
    use EndsStorageWork;
    use RecordsNativeChildren;
    use SeedsProfiles;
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
        $hostActor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);
        $project = $this->readyProject();
        $commit = str_repeat('a', 40);
        $data = CreateProjectCheckoutData::from(FolderMode::ProjectFolder);
        $command = new CreateProjectCheckoutCommand($project->id, $data);
        $created = $this->asActor($hostActor, fn () => $this->dispatch($command));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);
        $prepared = PreparedCheckoutData::from(['commit' => $commit, 'branch' => 'main']);

        $this->confirmCheckout($checkout, $prepared);

        $this->printCommit($this->app->make(DockerService::class), $commit);

        return [
            $host,
            $checkout->fresh(),
        ];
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
        $hostActor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);

        $this->asActor($hostActor, fn () => $this->readyCopy($project, $docker, $mode));

        return [
            $host,
            ProjectCheckout::query()->activeOf($host->actorId)->firstOrFail(),
        ];
    }

    /**
     * The id of a run of the host's program mounted in the project folder.
     */
    private function mountedRunOf(AgentResource $host, string $program): string
    {
        $checkout = ProjectCheckout::query()->activeOf($host->actorId)->firstOrFail();

        return $this->runOf($host->actorId, $program, new Some(ProjectFolderSource::FOLDER), new Some($checkout->mountKey()));
    }

    /**
     * The actor of a journal subagent the host started from its run with a profile whose agents only read.
     */
    private function readerOf(AgentResource $host, string $runId): Actor
    {
        $profile = $this->profile([
            'program' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => [
                'tools' => [
                    'read',
                ],
            ],
        ]);

        $data = DispatchAgentData::from(['name' => 'Ada', 'work' => 'Read the routes.']);
        $hostActor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);

        $receipt = $this->asActor($hostActor, function () use ($runId, $profile, $data): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId));

            return $this->dispatch(new DispatchAgentCommand($profile->id, $data));
        });

        $child = $this->newestSubagentIn('7');

        $this->assertSame($receipt->agent, $child->number);

        return $this->domain(ActorsApi::class)->findOrFail($child->actorId);
    }
}
