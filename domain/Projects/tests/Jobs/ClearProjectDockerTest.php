<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\BuildCacheCeiling;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\SocketDockers;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Projects\Jobs\ClearProjectDocker;
use Domain\Projects\Support\ProjectDockerFolder;
use Domain\Projects\Tests\Support\RecordingSocketDockers;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ClearProjectDocker::class)]
final class ClearProjectDockerTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsDockerWriters;

    private SeenDocker $agents;

    private RecordingSocketDockers $sockets;

    /**
     * @var list<string>
     */
    private array $lines = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);

        $this->agents = new SeenDocker();
        $this->sockets = new RecordingSocketDockers();
        $this->app->instance(DockerService::class, $this->agents);
        $this->app->instance(SocketDockers::class, $this->sockets);

        Event::listen(function (MessageLogged $logged): void {
            if (str_starts_with($logged->message, 'Docker cleanup of project')) {
                $this->lines[] = $logged->message;
            }
        });
    }

    public function test_one_running_project_is_cleared_a_round_the_longest_waiting_first(): void
    {
        $atlas = $this->daemonOf('/projects/atlas');
        $borealis = $this->daemonOf('/projects/borealis');

        $this->round();
        $this->round();
        $this->round();

        $this->assertSame(['images', 'containers', 'prune', 'images', 'containers', 'prune'], $this->sockets->calls);
        $this->assertSame(1, count($this->sockets->dockerAt($atlas)->buildCacheCeilings));
        $this->assertSame(1, count($this->sockets->dockerAt($borealis)->buildCacheCeilings));

        $this->travel(61)->minutes();
        $this->round();

        $this->assertSame(2, count($this->sockets->dockerAt($atlas)->buildCacheCeilings));
    }

    public function test_a_stopped_docker_is_not_asked_and_is_cleared_once_it_runs_again(): void
    {
        $socket = $this->daemonOf('/projects/atlas');
        $name = $this->startedNamed($this->agents, 'journal-project-docker-')->name;
        $this->agents->endContainer($name);

        $this->round();

        $this->assertSame([], $this->sockets->calls);

        $this->agents->startContainer($this->agents->startedContainers[array_key_last($this->agents->startedContainers)]);
        $this->round();

        $this->assertSame(['images', 'containers', 'prune'], $this->sockets->calls);
        $this->assertSame(1, count($this->sockets->dockerAt($socket)->buildCacheCeilings));
    }

    public function test_a_docker_whose_agent_works_is_left_alone_as_a_build_or_a_pull_may_run(): void
    {
        $agent = $this->dockerWriter();
        $this->daemonFor($agent, 'writer-1');
        $this->runOf($agent->actorId(), 'claude');

        $this->round();

        $this->assertSame([], $this->sockets->calls);
    }

    public function test_a_docker_that_does_not_answer_keeps_the_others_waiting_no_longer_than_a_round(): void
    {
        $atlas = $this->daemonOf('/projects/atlas');
        $borealis = $this->daemonOf('/projects/borealis');
        $this->sockets->dockerAt($atlas)->isUnreachable = true;

        $this->round();
        $this->round();

        $this->assertSame([], $this->sockets->dockerAt($atlas)->buildCacheCeilings);
        $this->assertSame(1, count($this->sockets->dockerAt($borealis)->buildCacheCeilings));
    }

    public function test_the_same_rules_hold_and_what_is_the_projects_own_stays_whatever_its_age(): void
    {
        $socket = $this->daemonOf('/projects/atlas');
        $this->agents->files['/projects/current/compose.yaml'] = <<<'YAML'
            services:
              db:
                image: postgres:16
              cache:
                image: docker.io/library/redis
              search:
                image: getmeili/meilisearch:${MEILI_VERSION}
              pinned:
                image: nginx:1.27@sha256:abc
              app:
                build: .
            YAML;

        // Docker fails on a path below a single file, so what Git keeps is never looked in.
        $this->agents->files['/projects/common/.git/config/compose.yaml'] = 'services: {any: {image: alpine:3.21}}';

        $docker = $this->sockets->dockerAt($socket);
        $docker->startContainer(new ContainerStart('sha256:standing', 'standing', ['sh']));
        $docker->listedImages = [
            $this->listed('sha256:leftover'),
            $this->listed('sha256:standing', ['node:24']),
            $this->listed('sha256:postgres', ['postgres:16']),
            $this->listed('sha256:redis', ['redis:latest']),
            $this->listed('sha256:meili', ['getmeili/meilisearch:v1.9']),
            $this->listed('sha256:nginx', digests: ['nginx@sha256:abc']),
            $this->listed('sha256:forgotten', ['alpine:3.21']),
        ];

        $this->round();

        $this->assertSame(['sha256:leftover'], $docker->removedImages);

        $this->travel(8)->days();
        $this->round();

        $this->assertSame(['sha256:leftover', 'alpine:3.21'], $docker->removedImages);
        $this->assertSame([], $docker->removedVolumes);
        $this->assertSame([], $this->agents->removedImages);
    }

    public function test_each_projects_cache_gets_the_whole_ceiling_and_a_line_says_what_came_back(): void
    {
        $this->dispatch(new UpdateSettingCommand(BuildCacheCeiling::SETTING, 2048));
        $atlas = $this->daemonOf('/projects/atlas');
        $borealis = $this->daemonOf('/projects/borealis');
        $this->sockets->dockerAt($atlas)->buildCacheFreed = 1073741824;

        $this->round();
        $this->round();

        $this->assertSame([2147483648], $this->sockets->dockerAt($atlas)->buildCacheCeilings);
        $this->assertSame([2147483648], $this->sockets->dockerAt($borealis)->buildCacheCeilings);
        $this->assertSame(
            ['Docker cleanup of project Atlas removed 0 images and 1.0 GB of build cache, freeing 1.0 GB.'],
            $this->lines,
        );
    }

    #[WritesRecords('more held stores than a test has time to make')]
    public function test_a_round_with_twenty_projects_lists_the_containers_once_and_asks_one_docker(): void
    {
        $this->daemonOf('/projects/atlas');
        $store = $this->dockerStores()->firstOrFail();

        foreach (range(1, 19) as $number) {
            $generation = sprintf('00%024d', $number);
            $row = (array) DB::table('project_docker_stores')->where('id', $store->id)->first();

            DB::table('project_docker_stores')->insert([
                ...$row,
                'id' => $generation,
                'generation' => $generation,
                'writer_id' => "writer-{$generation}",
            ]);

            $this->startDaemon($store->storage_id, $generation, "writer-{$generation}");
        }

        $started = count($this->agents->startedContainers);
        $listings = $this->agents->containerListings;

        $this->round();

        $this->assertSame($listings + 1, $this->agents->containerListings);
        $this->assertSame(['images', 'containers', 'prune'], $this->sockets->calls);
        $this->assertSame([], $this->agents->readFiles);
        $this->assertSame(0, $this->agents->inspectionCount);
        $this->assertSame([], $this->agents->execs);
        $this->assertCount($started, $this->agents->startedContainers);
    }

    /**
     * The one Docker of agents of the test, whatever is seeded on it, so the daemons that run stay.
     */
    private function agentsDocker(): SeenDocker
    {
        $this->agents->output = "Filesystem 1024-blocks Used Available Capacity Mounted on\n"
            ."/dev/vda1 209715200 165675008 44040192 79% /files\n";

        $this->app->instance(DockerService::class, $this->agents);

        return $this->agents;
    }

    /**
     * One round of the job.
     */
    private function round(): void
    {
        $this->app->call([new ClearProjectDocker(), 'handle']);
    }

    /**
     * Makes a project whose Docker runs, held by an agent that does no work, and gives the socket of that Docker.
     */
    private function daemonOf(string $folder): string
    {
        $agent = $this->dockerWriter($folder);

        return $this->daemonFor($agent, 'writer-'.basename($folder));
    }

    /**
     * Gives the agent's store to a container and runs its folder's Docker; gives the socket of that Docker.
     */
    private function daemonFor(Actor $agent, string $writerId): string
    {
        $checkout = $this->checkoutOf($agent);

        $this->dispatch($this->grantOf($checkout, $writerId, $agent));

        return $this->startDaemon($checkout->storage_id, $checkout->storage->generation, $writerId);
    }

    /**
     * Runs the Docker of a folder generation for a writer, and gives its socket.
     */
    private function startDaemon(string $storageId, string $generation, string $writerId): string
    {
        $folder = new ProjectDockerFolder(config('projects.docker_root'), $storageId, $generation);

        $this->agents->startContainer(new ContainerStart(
            image: 'journal-project-docker',
            name: $folder->daemonName(),
            command: ['dockerd'],
            mounts: [
                Mount::writable($folder->socket(), '/project-api'),
                Mount::writable('/srv/projects/current', '/projects/current'),
                Mount::readOnly('/srv/projects/common/config', '/projects/common/.git/config'),
            ],
            labels: ['journal.project-docker.writer' => $writerId],
        ));

        return "{$folder->socket()}/docker.sock";
    }

    /**
     * One image as Docker lists it, of 100 bytes and made long ago.
     *
     * @param  string  $id
     * @param  list<string>  $tags
     * @param  list<string>  $digests
     * @return ImageListing
     */
    private function listed(string $id, array $tags = [], array $digests = []): ImageListing
    {
        return ImageListing::from([
            'Id' => $id,
            'Created' => 0,
            'Size' => 100,
            'SharedSize' => 0,
            'RepoTags' => $tags,
            'RepoDigests' => $digests,
        ]);
    }
}
