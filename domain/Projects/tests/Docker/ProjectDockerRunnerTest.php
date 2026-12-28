<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Docker;

use App\Drivers\DockerDriverLauncher;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectDockerRunner;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Mockery;
use Override;
use Psr\Log\LoggerInterface;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectDockerRunner::class)]
final class ProjectDockerRunnerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);
    }

    public function test_an_agent_allowed_to_write_anywhere_gets_its_folders_docker_and_a_request_writes_nothing(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);

        $folder = $this->runner()->folderFor($this->startOf($agent));

        $root = storage_path('framework/testing/project-docker');

        $this->assertSame("{$root}/{$checkout->storage_id}/{$checkout->generation}/socket", $folder->get());
        $this->assertSame(0, $this->dockerStores()->count());
    }

    public function test_an_agent_that_may_not_use_docker_gets_none_and_the_system_log_says_why(): void
    {
        $agent = $this->dockerWriter();

        $this->refuseDockerTo($agent);

        $container = new ContainerStart(image: 'agent', name: 'agent', command: []);
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        $this->assertTrue($this->runner()->folderFor($this->startOf($agent))->isEmpty());
        $this->assertSame([], $this->runner()->extend($container, $this->startOf($agent))->mounts);

        $log->shouldHaveReceived('info')
            ->with(Mockery::type('string'), ['actor' => $agent->actorId(), 'checkoutStatus' => 'ready']);
    }

    public function test_the_container_that_starts_holds_the_store_until_it_is_removed(): void
    {
        $agent = $this->dockerWriter();

        $this->startAgent($agent);

        $container = $this->useDocker($agent);

        $this->assertSame(1, $this->dockerStores()->heldBy($container)->count());

        $this->runner()->beforeRemoval($container);

        $this->assertSame(0, $this->dockerStores()->heldBy($container)->count());
        $this->assertSame(1, $this->dockerStores()->count());
    }

    public function test_a_command_that_ends_the_container_lets_go_of_its_store_as_well(): void
    {
        $agent = $this->dockerWriter();
        $projectId = $this->checkoutOf($agent)->project_id;

        $this->startAgent($agent);

        $container = $this->useDocker($agent);

        Project::updating(fn () => $this->runner()->beforeRemoval($container));

        $this->dispatch(new UpdateProjectCommand($projectId, UpdateProjectData::new('Garden planner')));

        $this->assertSame(0, $this->dockerStores()->heldBy($container)->count());
    }

    public function test_the_writers_agent_container_mounts_its_folders_docker_and_holds_it(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);
        $root = storage_path('framework/testing/project-docker');
        $docker = $this->startAgent($agent);

        $this->useDocker($agent);

        $folder = "{$root}/{$checkout->storage_id}/{$checkout->generation}/socket";
        $socketFolder = Mount::readOnly($folder, '/run/project-docker');
        $agentStart = $this->startedNamed($docker, 'journal-agent-');
        $daemonStart = $this->startedNamed($docker, 'journal-project-docker-');
        $agentId = $docker->inspectNamed($agentStart->name)->get()->id;

        $this->assertContainsEquals($socketFolder, $agentStart->mounts);
        $this->assertSame(['1000'], $agentStart->groups);
        $this->assertDirectoryExists($folder);
        $this->assertTrue($daemonStart->runsDocker);
        $this->assertTrue($daemonStart->limit->isDefined());
        $this->assertEquals($agentStart->limit, $daemonStart->limit);
        $this->assertContainsEquals(Mount::writable('/projects/atlas', '/projects/current'), $daemonStart->mounts);
        $this->assertSame($agentId, $daemonStart->networkOf->get());
        $this->assertSame(1, $this->dockerStores()->heldBy($agentId)->count());

        $this->startAgent($agent);

        $this->assertCount(1, $this->startsNamed($docker, 'journal-project-docker-'));

        $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($agent->actorId());

        $this->assertTrue($docker->inspectNamed($daemonStart->name)->isEmpty());
        $this->assertSame(0, $this->dockerStores()->heldBy($agentId)->count());
    }

    public function test_a_terminal_of_the_writer_gets_its_folders_docker_and_lets_it_go_when_it_closes(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);

        $terminal = $this->app->make(DockerDriverLauncher::class)->startTerminal($this->startOf($agent));

        $terminalStart = $this->startedNamed($docker, 'journal-run-');
        $terminalId = $this->idOf($docker, $terminalStart);

        $this->runner()->startFor($agent, $terminalId);

        $daemonStart = $this->startedNamed($docker, 'journal-project-docker-');

        $this->assertSame(['1000'], $terminalStart->groups);
        $this->assertSame($terminalId, $daemonStart->networkOf->get());
        $this->assertSame(1, $this->dockerStores()->heldBy($terminalId)->count());

        $terminal->close();

        $this->assertSame(0, $this->dockerStores()->heldBy($terminalId)->count());
    }

    public function test_agents_that_use_no_docker_start_none_and_the_first_command_has_the_door_ask_for_it(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);
        $containerId = $this->agentContainerId($docker);

        $this->assertSame([], $this->startsNamed($docker, 'journal-project-docker-'));
        $this->assertSame([], $this->startsNamed($docker, 'journal-link-key-check-'));
        $this->assertSame(0, $this->dockerStores()->count());

        $this->assertSame(['run-token'], $this->doorTokensIn($docker, $containerId));

        $this->useDocker($agent);
        $this->startAgent($agent);

        $this->assertCount(1, $this->startsNamed($docker, 'journal-project-docker-'));
        $this->assertCount(1, $this->doorTokensIn($docker, $containerId));
    }

    public function test_the_container_of_another_agent_gets_no_docker(): void
    {
        $agent = $this->dockerWriter();
        $other = $this->dockerWriter('/projects/borealis');
        $docker = $this->startAgent($agent);

        $this->runner()->startFor($other, $this->agentContainerId($docker));

        $this->assertSame([], $this->startsNamed($docker, 'journal-project-docker-'));
    }

    public function test_a_folder_that_holds_a_link_key_gets_no_docker_and_its_store_says_why(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);

        $docker->exitCode = 3;

        $this->useDocker($agent);

        $store = $this->dockerStores()->firstOrFail();

        $this->assertTrue($store->status->is(ProjectDockerStatus::Refused));
        $this->assertTrue($store->writer_id->isEmpty());
        $this->assertSame([], $this->startsNamed($docker, 'journal-project-docker-'));
    }

    public function test_an_unused_daemon_stops_and_keeps_its_data_and_the_next_turn_starts_it_on_the_same_data(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);

        $this->useDocker($agent);

        $firstDaemon = $this->startedNamed($docker, 'journal-project-docker-');

        $this->travel(10)->minutes();
        $this->runner()->stopIdle();

        $this->assertTrue($docker->inspectNamed($firstDaemon->name)->isDefined());

        $this->travel(6)->minutes();
        $this->runner()->stopIdle();

        $this->assertTrue($docker->inspectNamed($firstDaemon->name)->isEmpty());
        $this->assertSame(1, $this->dockerStores()->count());

        $this->startAgent($agent);
        $this->useDocker($agent);

        $nextDaemon = $this->startedNamed($docker, 'journal-project-docker-');

        $this->assertTrue($docker->inspectNamed($nextDaemon->name)->isDefined());
        $this->assertEquals($firstDaemon->mounts, $nextDaemon->mounts);
    }

    public function test_a_started_docker_clears_nameless_images_and_old_build_cache_but_never_a_volume(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);

        $this->useDocker($agent);

        $daemonId = $this->idOf($docker, $this->startedNamed($docker, 'journal-project-docker-'));

        $inDaemon = array_filter($docker->execs, static fn (array $exec): bool => $exec['containerId'] === $daemonId);
        $script = array_last($inDaemon)['start']->command[2] ?? '';

        $this->assertStringContainsString('docker image prune --force', $script);
        $this->assertStringContainsString('docker builder prune --force --max-used-space', $script);
        $this->assertStringNotContainsString('volume', $script);
    }

    public function test_two_folders_each_run_their_docker_on_a_separate_writers_network_so_one_port_fits_both(): void
    {
        $atlas = $this->dockerWriter();
        $borealis = $this->dockerWriter('/projects/borealis');
        $docker = $this->startAgent($atlas);

        $this->useDocker($atlas);
        $this->startAgent($borealis);
        $this->useDocker($borealis);

        $daemons = array_values($this->startsNamed($docker, 'journal-project-docker-'));
        $writers = array_values($this->startsNamed($docker, 'journal-agent-'));
        $writerIds = array_map($this->idOf($docker, ?), $writers);

        $this->assertCount(2, $daemons);
        $this->assertNotSame($daemons[0]->name, $daemons[1]->name);

        $networks = array_map(static fn (ContainerStart $daemon): string => $daemon->networkOf->get(), $daemons);

        $this->assertSame($writerIds, $networks);
    }

    public function test_a_separate_copy_gets_a_separate_empty_store_beside_the_project_folders(): void
    {
        $writer = $this->dockerWriter();
        $project = Project::query()->findOrFail($this->checkoutOf($writer)->project_id);
        $copyWriter = $this->copyWriter($project);

        $this->startAgent($writer);
        $this->startAgent($copyWriter);

        $first = $this->useDocker($writer);
        $second = $this->useDocker($copyWriter);

        $folder = $this->runner()->folderFor($this->startOf($writer))->get();
        $copyFolder = $this->runner()->folderFor($this->startOf($copyWriter))->get();

        $this->assertNotSame($folder, $copyFolder);
        $this->assertSame(2, $this->dockerStores()->count());
        $this->assertSame(1, $this->dockerStores()->heldBy($first)->count());
        $this->assertSame(1, $this->dockerStores()->heldBy($second)->count());
    }

    /**
     * The id of the container of the agent that was started last.
     */
    private function agentContainerId(SeenDocker $docker): string
    {
        return $this->idOf($docker, $this->startedNamed($docker, 'journal-agent-'));
    }

    /**
     * The token each door was opened with in the container.
     *
     * @param  SeenDocker  $docker
     * @param  string  $containerId
     * @return list<string>
     */
    private function doorTokensIn(SeenDocker $docker, string $containerId): array
    {
        $tokens = [];

        foreach ($docker->execs as ['containerId' => $id, 'start' => $start]) {
            if ($id === $containerId && str_contains(implode(' ', $start->command), 'journal-docker-door open')) {
                $tokens[] = $start->environment->valueOf('JOURNAL_TOKEN')->get();
            }
        }

        return $tokens;
    }

    /**
     * @param  SeenDocker  $docker
     * @param  ContainerStart  $start
     * @return string
     */
    private function idOf(SeenDocker $docker, ContainerStart $start): string
    {
        return $docker->inspectNamed($start->name)->get()->id;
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

    /**
     * @return ProjectDockerRunner
     */
    private function runner(): ProjectDockerRunner
    {
        return $this->app->make(ProjectDockerRunner::class);
    }
}
