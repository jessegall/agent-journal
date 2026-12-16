<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Docker;

use App\Drivers\AgentContainer;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DockerProgramLauncher;
use App\Engine\Docker\Contracts\DockerService;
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

        config(['journal.projects.docker_root' => '/store/docker']);
    }

    public function test_an_agent_that_may_write_anywhere_gets_its_folders_docker_and_asking_writes_nothing(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);

        $directory = $this->runner()->directoryFor($this->startOf($agent));

        $this->assertSame("/store/docker/{$checkout->storage_id}/{$checkout->generation}", $directory->get());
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

        config([
            'journal.projects.docker_root' => $root,
            'journal.accounts.driver_stdio_root' => storage_path('framework/testing/driver-stdio'),
        ]);

        File::ensureDirectoryExists(new AgentContainer($agent->getKey())->sharedFolderIn(storage_path('framework/testing/driver-stdio')));

        $this->app->make(DockerProgramLauncher::class)->start($this->startOf($agent));

        $folder = "{$root}/{$checkout->storage_id}/{$checkout->generation}";
        $socketFolder = Mount::readOnly($folder, '/run/project-docker');
        $position = array_key_last($docker->startedContainers);
        $container = $docker->startedContainers[$position];

        $this->assertContainsEquals($socketFolder, $container->mounts);
        $this->assertDirectoryExists($folder);
        $containerId = 'container-'.($position + 1);

        $this->assertSame(1, $this->dockerStores()->heldBy($containerId)->count());
    }

    private function runner(): ProjectDockerRunner
    {
        return $this->app->make(ProjectDockerRunner::class);
    }
}
