<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Drivers\AgentContainer;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerProgramLauncher;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Projects\Enums\FolderMode;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectDockerStore;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\ProjectFolderSource;
use Illuminate\Support\Facades\File;
use PhpOption\None;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenDownloads;

/**
 * Makes agents on a profile with a ready checkout of a project's own folder, the writers a project's Docker is for.
 */
trait SeedsDockerWriters
{
    use EndsStorageWork;
    use SeedsProfiles;
    use SeedsStorage;

    /**
     * An agent on a profile with the given access values, holding a ready checkout of the project's own folder.
     *
     * @param  array<string, mixed>  $profile
     * @param  string  $folder
     * @return Actor
     */
    private function dockerWriter(array $profile = [], string $folder = '/projects/atlas'): Actor
    {
        $agent = $this->dockerAgent($profile);
        $project = $this->readyProject($folder);
        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);
        $created = $this->asActor($agent, fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data, None::create())));
        $prepared = PreparedCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->confirmCheckout(Project::query()->findOrFail($project->id)->getCheckout($created->id), $prepared);

        return $agent;
    }

    /**
     * An agent on a profile with the given values.
     *
     * @param  array<string, mixed>  $profile
     * @return Actor
     */
    private function dockerAgent(array $profile = []): Actor
    {
        $agent = $this->agentActor();

        $this->dispatch(new AddProfileAgentCommand($this->profile($profile)->id, $agent->getKey()));

        return $agent;
    }

    /**
     * An agent on a profile that may write anywhere, holding a ready separate copy of the project's folder.
     */
    private function copyWriter(Project $project): Actor
    {
        $agent = $this->dockerAgent();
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

        $this->app->instance(LockedFileSource::class, new SeenDownloads());

        config(['journal.accounts.driver_stdio_root' => $stdioRoot]);

        File::ensureDirectoryExists(new AgentContainer($agent->getKey())->sharedFolderIn($stdioRoot));

        $this->app->make(DockerProgramLauncher::class)->start($this->startOf($agent));

        return $docker;
    }

    /**
     * The start of the agent's program in its checkout.
     */
    private function startOf(Actor $agent): ProgramStartOptions
    {
        $folder = Mount::writable("/srv/journal/projects/{$agent->getKey()}", ProjectFolderSource::FOLDER);
        $mask = Mount::mask(ProjectFolderSource::FOLDER.'/.journal/server');

        $mounts = [
            $folder,
            $mask,
        ];

        return new ProgramStartOptions(
            $agent->getKey(),
            'claude',
            [
                '--print',
            ],
            ProjectFolderSource::FOLDER,
            None::create(),
            mounts: $mounts,
        );
    }

    /**
     * The grant of the checkout's folder Docker to a container of the agent.
     */
    private function grantOf(ProjectCheckout $checkout, string $containerId, Actor $agent): GrantProjectDockerCommand
    {
        $actorId = $agent->getKey();

        return new GrantProjectDockerCommand($checkout->project_id, $checkout->storage_id, $containerId, $actorId);
    }

    /**
     * Every project folder's Docker store.
     *
     * @return ModelQuery<ProjectDockerStore>
     */
    private function dockerStores(): ModelQuery
    {
        return ProjectDockerStore::queryUnder(Project::query());
    }

    /**
     * The agent's ready checkout.
     */
    private function checkoutOf(Actor $agent): ProjectCheckout
    {
        return ProjectCheckout::query()->activeOf($agent->getKey())->firstOrFail();
    }
}
