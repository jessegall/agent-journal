<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerDriverLauncher;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\DriverProcessOptions;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\StartProjectDocker;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\ProjectFolderSource;
use Illuminate\Support\Facades\File;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;

/**
 * Makes agents on a profile with a ready checkout of a project's own folder, the writers a project's Docker is for.
 */
trait SeedsDockerWriters
{
    use EndsStorageWork;
    use SeedsAccounts;
    use SeedsStorage;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [...parent::extraDomains(), DockerPermitsDomain::class];
    }

    /**
     * An agent that may use Docker, holding a ready checkout of the project's own folder.
     */
    private function dockerWriter(string $folder = '/projects/atlas'): Actor
    {
        return $this->writerOf($this->readyProject($folder));
    }

    /**
     * An agent that may use Docker, holding a ready checkout of this project's own folder.
     */
    private function writerOf(Project $project): Actor
    {
        $agent = $this->agentActor();
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);

        $created = $this->asActor(
            $agent,
            fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data)),
        );

        $prepared = PreparedCheckoutData::from([
            'commit' => str_repeat('a', 40),
            'branch' => 'main',
        ]);

        $this->confirmCheckout(Project::query()->findOrFail($project->id)->getCheckout($created->id), $prepared);

        return $agent;
    }

    /**
     * Keeps the agent from the use of Docker.
     */
    private function refuseDockerTo(Actor $agent): void
    {
        $this->app->instance(ChosenDockerAccess::class, new ChosenDockerAccess([$agent->actorId()]));
    }

    /**
     * An agent that may use Docker, holding a ready separate copy of the project's folder.
     */
    private function copyWriter(Project $project): Actor
    {
        $agent = $this->agentActor();
        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $this->asActor($agent, fn (): ProjectStorage => $this->readyCopy($project, $docker));

        return $agent;
    }

    /**
     * Starts a turn of the agent through the launcher, on the Docker mock the project was made on.
     */
    private function startAgent(Actor $agent): SeenDocker
    {
        $docker = $this->app->make(DockerService::class);
        $stdioRoot = storage_path('framework/testing/driver-stdio');

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        config(['journal.accounts.driver_stdio_root' => $stdioRoot]);

        File::ensureDirectoryExists(new AgentContainer($agent->actorId())->sharedFolderIn($stdioRoot));

        $this->app->make(DockerDriverLauncher::class)->start($this->startOf($agent));

        return $docker;
    }

    /**
     * Has the agent use its project's Docker from its container, and gives the id of that container.
     */
    private function useDocker(Actor $agent): string
    {
        $docker = $this->app->make(DockerService::class);

        $containerId = $docker->inspectNamed(new AgentContainer($agent->actorId())->name())->get()->id;

        $this->app->call(new StartProjectDocker($agent->actorId(), $containerId)->handle(...));

        return $containerId;
    }

    /**
     * The start of the agent's driver in its checkout.
     */
    private function startOf(Actor $agent): DriverProcessOptions
    {
        $folder = Mount::writable("/srv/journal/projects/{$agent->actorId()}", ProjectFolderSource::FOLDER);
        $mask = Mount::mask(ProjectFolderSource::FOLDER.'/.journal');

        return new DriverProcessOptions(
            $agent->actorId(),
            'claude',
            ['--print'],
            ProjectFolderSource::FOLDER,
            new EnvironmentVariableBag()->with('JOURNAL_TOKEN', 'run-token'),
            mounts: [$folder, $mask],
        );
    }

    /**
     * The grant of the checkout's folder Docker to a container of the agent.
     */
    private function grantOf(ProjectCheckout $checkout, string $containerId, Actor $agent): GrantProjectDockerCommand
    {
        $actorId = $agent->actorId();

        return new GrantProjectDockerCommand($checkout->project_id, $checkout->storage_id, $containerId, $actorId);
    }

    /**
     * Every project folder's Docker store.
     *
     * @return ModelQuery<FolderDocker>
     */
    private function dockerStores(): ModelQuery
    {
        return FolderDocker::queryUnder(Project::query());
    }

    /**
     * The agent's ready checkout.
     */
    private function checkoutOf(Actor $agent): ProjectCheckout
    {
        return ProjectCheckout::query()->activeOf($agent->actorId())->firstOrFail();
    }

    /**
     * @param  SeenDocker  $docker
     * @param  string  $prefix
     * @return ContainerStart
     */
    private function startedNamed(SeenDocker $docker, string $prefix): ContainerStart
    {
        $starts = $this->startsNamed($docker, $prefix);

        return $starts[array_key_last($starts)];
    }

    /**
     * @param  SeenDocker  $docker
     * @param  string  $prefix
     * @return array<int, ContainerStart>
     */
    private function startsNamed(SeenDocker $docker, string $prefix): array
    {
        $isNamed = static fn (ContainerStart $start): bool => str_starts_with($start->name, $prefix);

        return array_filter($docker->startedContainers, $isNamed);
    }
}
