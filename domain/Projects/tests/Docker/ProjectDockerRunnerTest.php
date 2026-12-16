<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Docker;

use App\Drivers\AgentContainer;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerProgramLauncher;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Projects\Support\ProjectDockerRunner;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Illuminate\Support\Facades\File;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenDownloads;

#[Tests(ProjectDockerRunner::class)]
final class ProjectDockerRunnerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        config(['journal.projects.docker_root' => storage_path('framework/testing/project-docker')]);
    }

    public function test_an_agent_that_may_write_anywhere_gets_its_folders_docker_and_asking_writes_nothing(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);

        $directory = $this->runner()->directoryFor($this->startOf($agent));

        $root = storage_path('framework/testing/project-docker');

        $this->assertSame("{$root}/{$checkout->storage_id}/{$checkout->generation}/socket", $directory->get());
        $this->assertSame(0, $this->dockerStores()->count());
    }

    public function test_an_agent_held_to_some_folders_gets_none(): void
    {
        $agent = $this->dockerWriter(['access' => ProfileAccessData::from(['folders' => ['src']])]);

        $this->assertTrue($this->runner()->directoryFor($this->startOf($agent))->isEmpty());
    }

    public function test_the_container_that_starts_holds_the_store_until_it_is_removed(): void
    {
        $agent = $this->dockerWriter();

        $this->runner()->register($this->startOf($agent), 'container-1');

        $this->assertSame(1, $this->dockerStores()->heldBy('container-1')->count());

        $this->runner()->beforeRemoval('container-1');

        $this->assertSame(0, $this->dockerStores()->heldBy('container-1')->count());
        $this->assertSame(1, $this->dockerStores()->count());
    }

    public function test_the_writers_agent_container_mounts_its_folders_docker_and_holds_it(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);
        $docker = $this->app->make(DockerService::class);
        $root = storage_path('framework/testing/project-docker');

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $this->app->instance(LockedFileSource::class, new SeenDownloads());

        $stdioRoot = storage_path('framework/testing/driver-stdio');

        config(['journal.accounts.driver_stdio_root' => $stdioRoot]);

        File::ensureDirectoryExists(new AgentContainer($agent->getKey())->sharedFolderIn($stdioRoot));

        $this->app->make(DockerProgramLauncher::class)->start($this->startOf($agent));

        $folder = "{$root}/{$checkout->storage_id}/{$checkout->generation}/socket";
        $socketFolder = Mount::readOnly($folder, '/run/project-docker');
        $agentStart = $this->startedNamed($docker, 'journal-agent-');
        $daemonStart = $this->startedNamed($docker, 'journal-project-docker-');
        $agentId = $docker->inspectNamed($agentStart->name)->id;

        $this->assertContainsEquals($socketFolder, $agentStart->mounts);
        $this->assertSame(['1000'], $agentStart->groups);
        $this->assertDirectoryExists($folder);
        $this->assertTrue($daemonStart->runsDocker);
        $this->assertSame($agentId, $daemonStart->networkOf);
        $this->assertSame(1, $this->dockerStores()->heldBy($agentId)->count());

        $this->app->make(DockerProgramLauncher::class)->start($this->startOf($agent));

        $this->assertCount(1, $this->startsNamed($docker, 'journal-project-docker-'));

        $this->app->make(DockerProgramLauncher::class)->stopAgentContainer($agent->getKey());

        $this->assertNull($docker->inspectNamed($daemonStart->name));
        $this->assertSame(0, $this->dockerStores()->heldBy($agentId)->count());
    }

    private function startedNamed(SeenDocker $docker, string $prefix): ContainerStart
    {
        $starts = $this->startsNamed($docker, $prefix);

        return $starts[array_key_last($starts)];
    }

    /**
     * @return array<int, ContainerStart>
     */
    private function startsNamed(SeenDocker $docker, string $prefix): array
    {
        $isNamed = static fn (ContainerStart $start): bool => str_starts_with($start->name, $prefix);

        return array_filter($docker->startedContainers, $isNamed);
    }

    private function runner(): ProjectDockerRunner
    {
        return $this->app->make(ProjectDockerRunner::class);
    }
}
