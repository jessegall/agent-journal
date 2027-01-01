<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Docker;

use App\Drivers\DockerDriverLauncher;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\ScratchVolumeResolver;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Jobs\InspectStorage;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectDockerFolder;
use Domain\Projects\Support\ProjectDockerRunner;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery;
use Override;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectDockerRunner::class)]
final class ProjectDockerRunnerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RecordsNativeChildren;
    use SeedsDockerWriters;
    use StartsBackgroundProcesses;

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

    public function test_an_agent_that_may_not_use_docker_gets_none_and_nothing_is_noted(): void
    {
        $agent = $this->dockerWriter();

        $this->refuseDockerTo($agent);

        $container = new ContainerStart(image: 'agent', name: 'agent', command: []);
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        $this->assertTrue($this->runner()->folderFor($this->startOf($agent))->isEmpty());
        $this->assertSame([], $this->runner()->extend($container, $this->startOf($agent))->mounts);

        $log->shouldNotHaveReceived('info');
    }

    public function test_an_agent_without_docker_gets_a_door_that_explains_its_profile(): void
    {
        $agent = $this->dockerWriter();
        $this->refuseDockerTo($agent);
        $docker = $this->startAgent($agent);
        $start = $this->startedNamed($docker, 'journal-agent-');
        $refusals = array_filter($docker->execs, static fn (array $exec): bool =>
            $exec['start']->environment->valueOf('JOURNAL_DOCKER_REFUSAL')->isSameAs(new Some('profile'))
        );

        $this->assertNotEmpty($refusals);
        $targets = array_map(static fn (Mount $mount): string => $mount->target, $start->mounts);
        $this->assertNotContains('/run/project-docker', $targets);
        $this->assertSame([], $this->startsNamed($docker, 'journal-project-docker-'));
    }

    public function test_an_agent_that_starts_before_its_copy_is_ready_is_noted_with_the_copys_status(): void
    {
        $agent = $this->agentActor();
        $projectId = $this->readyProject()->id;
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);

        $this->asActor($agent, fn () => $this->dispatch(new CreateProjectCheckoutCommand($projectId, $data)));

        $container = new ContainerStart(image: 'agent', name: 'agent', command: []);
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        $this->runner()->extend($container, $this->startOf($agent));

        $log->shouldHaveReceived('info')
            ->with(Mockery::type('string'), ['actor' => $agent->actorId(), 'checkoutStatus' => 'preparing']);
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

    public function test_the_docker_of_an_agents_own_copy_has_that_agents_scratch_folder(): void
    {
        $agent = $this->copyWriter($this->readyProject());
        $docker = $this->startAgent($agent);

        $this->useDocker($agent);

        $daemonStart = $this->startedNamed($docker, 'journal-project-docker-');

        $this->assertEquals([$this->scratchOf($agent)], $this->scratchMountsIn($daemonStart));
    }

    public function test_the_first_agent_of_the_project_folders_docker_gets_its_scratch_folder_there_again(): void
    {
        $agent = $this->dockerWriter();

        $this->assertEquals([$this->scratchOf($agent)], $this->scratchAfterUse($agent));

        $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($agent->actorId());

        $this->assertEquals([$this->scratchOf($agent)], $this->scratchAfterUse($agent));
    }

    public function test_once_a_second_agent_used_the_docker_no_agent_gets_its_scratch_folder_there(): void
    {
        $first = $this->dockerWriter();
        $second = $this->writerOf(Project::query()->findOrFail($this->checkoutOf($first)->project_id));

        $this->scratchAfterUse($first);
        $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($first->actorId());

        $this->assertSame([], $this->scratchAfterUse($second));

        $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($second->actorId());

        $this->assertSame([], $this->scratchAfterUse($first));
    }

    #[WritesRecords('a store made by a version that did not keep who used it')]
    public function test_a_store_that_was_there_before_counts_as_used(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);

        DB::table('project_docker_stores')->insert([
            'id' => (string) Str::ulid(),
            'project_id' => $checkout->project_id,
            'storage_id' => $checkout->storage_id,
            'generation' => $checkout->generation,
            'status' => ProjectDockerStatus::Stopped->value,
            'used_at' => now(),
            'grant_version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame([], $this->scratchAfterUse($agent));
    }

    public function test_data_that_has_no_store_counts_as_used(): void
    {
        $agent = $this->dockerWriter();

        $this->keepDataOf($agent);

        $this->assertSame([], $this->scratchAfterUse($agent));
    }

    public function test_data_that_comes_after_the_store_leaves_the_first_agent_its_scratch_folder(): void
    {
        $agent = $this->dockerWriter();

        $this->scratchAfterUse($agent);
        $this->keepDataOf($agent);
        $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($agent->actorId());

        $this->assertEquals([$this->scratchOf($agent)], $this->scratchAfterUse($agent));
    }

    public function test_a_container_of_another_agent_that_holds_the_socket_folder_keeps_the_scratch_folder_out(): void
    {
        $agent = $this->dockerWriter();
        $other = $this->writerOf(Project::query()->findOrFail($this->checkoutOf($agent)->project_id));

        $this->startAgent($other);
        $this->refuseDockerTo($other);

        $this->assertSame([], $this->scratchAfterUse($agent));

        $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($other->actorId());
        $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($agent->actorId());

        $this->assertSame([], $this->scratchAfterUse($agent));
    }

    public function test_a_docker_another_agents_terminal_comes_to_reach_while_it_starts_is_stopped(): void
    {
        $agent = $this->dockerWriter();
        $other = $this->writerOf(Project::query()->findOrFail($this->checkoutOf($agent)->project_id));
        $docker = $this->startAgent($agent);
        $isOpened = false;

        $docker->observeStarts(function (ContainerStart $start) use ($other, &$isOpened): void {
            if (str_starts_with($start->name, 'journal-project-docker-') && ! $isOpened) {
                $isOpened = true;

                $this->app->make(DockerDriverLauncher::class)->startTerminal($this->startOf($other));
            }
        });

        $this->useDocker($agent);

        $daemon = $this->startedNamed($docker, 'journal-project-docker-');

        $this->assertTrue($isOpened);
        $this->assertTrue($docker->inspectNamed($daemon->name)->isEmpty());

        $this->useDocker($agent);

        $this->assertSame([], $this->scratchMountsIn($this->startedNamed($docker, 'journal-project-docker-')));
    }

    public function test_a_link_key_in_the_scratch_folder_keeps_the_docker_from_starting(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);

        $docker->observeStarts(static function (ContainerStart $start) use ($docker): void {
            $looksAtScratch = $start->environment->valueOf('FOLDER')->isSameAs(
                new Some(WorkingFolderReader::SCRATCH_FOLDER),
            );

            $docker->exitCode = $looksAtScratch ? 3 : 0;
        });

        $this->useDocker($agent);

        $this->assertTrue($this->dockerStores()->firstOrFail()->status->is(ProjectDockerStatus::Refused));
        $this->assertSame([], $this->startsNamed($docker, 'journal-project-docker-'));
    }

    public function test_a_moved_folder_starts_its_docker_on_data_nobody_used(): void
    {
        $agent = $this->dockerWriter();
        $projectId = $this->checkoutOf($agent)->project_id;
        $other = $this->writerOf(Project::query()->findOrFail($projectId));

        $docker = $this->startAgent($other);

        $this->useDocker($other);

        $used = $this->startedNamed($docker, 'journal-project-docker-')->name;

        $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($other->actorId());

        $this->dispatch(new UpdateProjectCommand($projectId, UpdateProjectData::new(folder: '/projects/borealis')));
        $this->app->make(Dispatcher::class)->dispatchSync(new InspectStorage($projectId));

        $this->startAgent($agent);
        $this->useDocker($agent);

        $daemons = array_values($this->startsNamed($docker, 'journal-project-docker-'));

        $this->assertCount(2, $daemons);
        $this->assertNotSame($used, $daemons[1]->name);
    }

    public function test_an_error_right_after_the_start_stops_the_docker_that_has_a_scratch_folder(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);

        $docker->observeListings(function () use ($docker): void {
            if ($this->startsNamed($docker, 'journal-project-docker-') !== []) {
                throw new RuntimeException('Docker did not answer.');
            }
        });

        try {
            $this->useDocker($agent);

            $this->fail('The start went on.');
        } catch (RuntimeException) {
            $daemon = $this->startedNamed($docker, 'journal-project-docker-');

            $this->assertTrue($docker->inspectNamed($daemon->name)->isEmpty());
        }
    }

    public function test_an_agent_that_came_and_went_while_the_docker_started_stops_it(): void
    {
        $agent = $this->dockerWriter();
        $other = $this->writerOf(Project::query()->findOrFail($this->checkoutOf($agent)->project_id));
        $docker = $this->startAgent($agent);
        $hasCome = false;

        $docker->observeStarts(function (ContainerStart $start) use ($other, &$hasCome): void {
            if (str_starts_with($start->name, 'journal-link-key-check-') && ! $hasCome) {
                $hasCome = true;

                $this->startAgent($other);
                $this->useDocker($other);
                $this->app->make(DockerDriverLauncher::class)->stopAgentContainer($other->actorId());
            }
        });

        $this->useDocker($agent);

        $daemon = $this->startedNamed($docker, 'journal-project-docker-');

        $this->assertTrue($hasCome);
        $this->assertTrue($docker->inspectNamed($daemon->name)->isEmpty());
    }

    public function test_a_turn_of_an_agent_that_just_lost_docker_still_stops_a_docker_it_reaches(): void
    {
        $agent = $this->dockerWriter();
        $other = $this->writerOf(Project::query()->findOrFail($this->checkoutOf($agent)->project_id));
        $docker = $this->startAgent($other);
        $otherContainerId = $this->agentContainerId($docker);

        $this->startAgent($agent);
        $this->useDocker($agent);

        $daemon = $this->startedNamed($docker, 'journal-project-docker-');

        $this->refuseDockerTo($other);
        $this->runner()->prepareTurn($this->startOf($other), $otherContainerId);

        $this->assertTrue($docker->inspectNamed($daemon->name)->isEmpty());
    }

    public function test_a_key_check_that_did_not_end_well_starts_no_docker(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);

        $docker->exitCode = 1;

        $this->useDocker($agent);

        $this->assertSame([], $this->startsNamed($docker, 'journal-project-docker-'));
        $this->assertSame(0, $this->dockerStores()->where('status', ProjectDockerStatus::Refused)->count());
    }

    #[WritesRecords('only a delegation starts a checkout that reads')]
    public function test_an_agent_that_only_reads_gets_no_docker(): void
    {
        $agent = $this->dockerWriter();

        $this->checkoutOf($agent)->forceFill(['role' => CheckoutRole::Reader])->save();

        $this->assertTrue($this->runner()->folderFor($this->startOf($agent))->isEmpty());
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

    #[WritesRecords('more held stores than a test has time to make')]
    public function test_many_busy_stores_are_checked_a_page_at_a_time_and_a_late_idle_one_still_stops(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);

        $this->useDocker($agent);

        $daemon = $this->startedNamed($docker, 'journal-project-docker-');
        $store = $this->dockerStores()->firstOrFail();

        $turning = $this->agentActor();
        $this->runOf($turning->actorId(), 'claude');

        $serving = $this->agentActor();
        $this->backgroundProcessOf($serving, $this->inboxWith($serving)->id, 'shop', 'npm start');
        $this->endRunsOf($serving);

        $this->copiesOfTheStore($store, 120, [$turning->actorId(), $serving->actorId()]);
        $this->travel(16)->minutes();

        $isDaemonGone = [];

        foreach (range(1, 3) as $round) {
            $runs = [];
            $processes = [];

            $runs = $this->queriesOn('driver_runs', function () use (&$processes): void {
                $processes = $this->queriesOn('processes', fn () => $this->runner()->stopIdle());
            });

            $this->assertLessThanOrEqual(2, count($runs), "round {$round}");
            $this->assertCount(1, $processes, "round {$round}");

            $isDaemonGone[] = $docker->inspectNamed($daemon->name)->isEmpty();
        }

        $this->assertSame([false, false, true], $isDaemonGone);
        $this->assertSame([], $docker->removedVolumes);
        $this->assertSame(121, $this->dockerStores()->count());
    }

    /**
     * Writes that many stores like this one, held by the actors in turn, whose ids come before every other.
     *
     * @param  list<string>  $actorIds
     */
    #[WritesRecords('more held stores than a test has time to make')]
    private function copiesOfTheStore(FolderDocker $store, int $count, array $actorIds): void
    {
        $row = (array) DB::table('project_docker_stores')->where('id', $store->id)->first();
        $rows = [];

        foreach (range(1, $count) as $number) {
            $rows[] = [
                ...$row,
                'id' => sprintf('00%024d', $number),
                'generation' => sprintf('00%024d', $number),
                'writer_id' => "busy-{$number}",
                'actor_id' => $actorIds[$number % count($actorIds)],
            ];
        }

        DB::table('project_docker_stores')->insert($rows);
    }

    private function endRunsOf(Actor $agent): void
    {
        foreach (DriverRun::query()->forActors([$agent->actorId()])->textsOf('id') as $runId) {
            $this->dispatch(new EndDriverRunCommand($runId));
        }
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
     * The scratch mounts of the Docker that serves the agent once it used it.
     *
     * @return array<int, Mount>
     */
    private function scratchAfterUse(Actor $agent): array
    {
        $docker = $this->startAgent($agent);

        $this->useDocker($agent);

        return $this->scratchMountsIn($this->startedNamed($docker, 'journal-project-docker-'));
    }

    /**
     * Has Docker hold the data volume of the Docker of the agent's folder.
     */
    private function keepDataOf(Actor $agent): void
    {
        $checkout = $this->checkoutOf($agent);
        $docker = $this->app->make(DockerService::class);
        $name = ProjectDockerFolder::volumeNameOf($checkout->storage_id, $checkout->storage->generation);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $docker->volumes[] = new VolumeInspection($name, now()->toIso8601String());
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
     * @return ProjectDockerRunner
     */
    private function runner(): ProjectDockerRunner
    {
        return $this->app->make(ProjectDockerRunner::class);
    }

    /**
     * The mount of the agent's scratch folder, as its own container has it.
     */
    private function scratchOf(Actor $agent): Mount
    {
        $volume = $this->app->make(ScratchVolumeResolver::class)->volumeOf($agent->actorId());

        return Mount::writable($volume, WorkingFolderReader::SCRATCH_FOLDER);
    }

    /**
     * The mounts of a container that stand at the path of a scratch folder.
     *
     * @param  ContainerStart  $start
     * @return list<Mount>
     */
    private function scratchMountsIn(ContainerStart $start): array
    {
        $isScratch = static fn (Mount $mount): bool => $mount->target === WorkingFolderReader::SCRATCH_FOLDER;

        return array_values(array_filter($start->mounts, $isScratch));
    }
}
