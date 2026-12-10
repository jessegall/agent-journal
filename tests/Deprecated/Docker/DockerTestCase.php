<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Dtos\AgentRun;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Dtos\DriverFrame;
use App\Deprecated\Drivers\Enums\DriverFrameType;
use App\Deprecated\Drivers\Support\LineSocket;
use App\Deprecated\Projects\Dtos\ProjectMountConfiguration;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\Depth;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\Permission;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Str;

/**
 * A test of the journal's Docker against the real agent daemon: the containers it starts are removed after it.
 */
abstract class DockerTestCase extends TestCase
{
    /**
     * The user agents' programs run as in their containers.
     */
    protected const int AGENT_USER = 10001;

    /**
     * @var list<string>
     */
    private array $containerIds = [];

    /**
     * @var list<string>
     */
    private array $agentIds = [];

    /**
     * @var list<string>
     */
    private array $sessionIds = [];

    protected function tearDown(): void
    {
        foreach ($this->containerIds as $containerId) {
            $this->engine()->delete("/containers/{$containerId}?force=true");
        }

        foreach ($this->agentIds as $agentId) {
            foreach ($this->homeVolumesOf($agentId) as $volume) {
                $this->engine()->delete("/volumes/{$volume}");
            }
        }

        foreach ($this->sessionIds as $sessionId) {
            $this->engine()->delete("/volumes/journal-scratch-{$sessionId}");
            $this->engine()->delete("/volumes/journal-tmp-{$sessionId}");
            $files = $this->app->make(FileService::class);
            $files->deleteFolder(FilePath::in(RootFolder::SessionSkills, $sessionId), Depth::levels(2));
            $files->deleteFolder(FilePath::in(RootFolder::DriverStdio, $sessionId), Depth::levels(2));
        }

        parent::tearDown();
    }

    /**
     * @param  list<string>  $command
     */
    protected function start(string $image, array $command): Container
    {
        $name = 'journal-docker-test-'.Str::lower(Str::random(8));
        $container = $this->docker()->startContainer(new ContainerStart($image, $name, $command));
        $this->started($container);

        return $container;
    }

    /**
     * A new session id for a test, its skills folder holding the skills given by key, removed after the test.
     *
     * @param  array<string, string>  $skills  SKILL.md text by skill key
     */
    protected function newSessionId(array $skills = []): string
    {
        $sessionId = 'test-'.Str::lower(Str::random(8));
        $this->sessionIds[] = $sessionId;
        $files = $this->app->make(FileService::class);
        $folder = FilePath::in(RootFolder::SessionSkills, $sessionId);
        $files->makeFolder($folder, Permission::Shared);

        foreach ($skills as $key => $markdown) {
            $files->makeFolder($folder->child($key), Permission::Shared);
            $files->write($folder->child("{$key}/SKILL.md"), $markdown);
        }

        return $sessionId;
    }

    /**
     * A new agent id for a test, whose home volume is removed after the test.
     */
    protected function newAgentId(): string
    {
        $agentId = 'test-'.Str::lower(Str::random(8));
        $this->agentIds[] = $agentId;

        return $agentId;
    }

    /**
     * The names of the agent's home volumes, one for each driver it ran under.
     *
     * @return list<string>
     */
    protected function homeVolumesOf(string $agentId): array
    {
        $filters = json_encode(['name' => ["journal-agent-home-{$agentId}-"]], JSON_THROW_ON_ERROR);

        $volumes = $this->engine()->get('/volumes', ['filters' => $filters])->throw()->json('Volumes');

        return array_column($volumes, 'Name');
    }

    /**
     * Marks a container another service started, so it is removed after the test too.
     */
    protected function started(Container $container): void
    {
        $this->containerIds[] = $container->id;
    }

    /**
     * What the container printed on its two streams.
     */
    protected function logsOf(Container $container): string
    {
        return $this->engine()->get("/containers/{$container->id}/logs?stdout=1&stderr=1")->throw()->body();
    }

    /**
     * @return array{
     *     State: array{Running: bool},
     *     Config: array{Cmd: list<string>, WorkingDir: string},
     *     Mounts: list<array<string, mixed>>,
     * }
     */
    protected function inspect(Container $container): array
    {
        return $this->engine()->get("/containers/{$container->id}/json")->throw()->json();
    }

    /**
     * Waits until the container's command ends, and returns its exit code.
     */
    /**
     * Starts the container of a generation of the driver for the run, as the driver owner does: the generation's stdio
     * folder holds the provider's command, and the container serves it on the folder's socket.
     *
     * @param  list<ProjectMountConfiguration>  $projects
     */
    protected function startedGeneration(
        ContainerDriver $driver,
        AgentRun $run,
        DriverContext $context,
        array $projects = [],
    ): Container {
        $files = $this->app->make(FileService::class);
        $folder = FilePath::in(RootFolder::DriverStdio, "{$run->session}/{$context->generation}");
        $argv = json_encode($driver->protocolCommand($context), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $files->makeFolder($folder, Permission::Open);
        $files->write($folder->child('argv.json'), $argv);
        $turnId = 'turn-'.Str::lower(Str::random(8));
        $containers = $this->app->make(AgentContainerService::class);

        $generation = $context->generation;
        $container = $containers->startGeneration($driver, $run, $turnId, $generation, 'no-session', $projects);
        $this->started($container);

        return $container;
    }

    /**
     * Connects to the provider of the started generation and opens its session; gives the connection and the session
     * id its ready frame named.
     *
     * @return array{LineSocket, string}
     */
    protected function opened(ContainerDriver $driver, AgentRun $run, DriverContext $context): array
    {
        $root = config('journal.accounts.driver_stdio_root');
        $stdio = LineSocket::connect("{$root}/{$run->session}/{$context->generation}/stdio.sock", 60);

        foreach ($driver->open($context) as $input) {
            $stdio->writeLine($input->line);
        }

        $ready = $this->frameOf($driver, $stdio, $context, DriverFrameType::Ready);

        return [$stdio, $ready->text];
    }

    /**
     * Hands the opened provider one prompt and gives the text its turn completed with.
     */
    protected function replyOf(
        ContainerDriver $driver,
        LineSocket $stdio,
        DriverContext $context,
        string $prompt,
    ): string {
        $stdio->writeLine($driver->prompt($prompt, $context)->line);

        return $this->frameOf($driver, $stdio, $context, DriverFrameType::Completed)->text;
    }

    /**
     * The next frame of the type the provider writes; a failed frame fails the test.
     */
    private function frameOf(
        ContainerDriver $driver,
        LineSocket $stdio,
        DriverContext $context,
        DriverFrameType $type,
    ): DriverFrame {
        while (true) {
            foreach ($driver->receive($stdio->readLine(300), $context) as $frame) {
                $this->assertNotSame(DriverFrameType::Failed, $frame->type, $frame->text);

                if ($frame->type === $type) {
                    return $frame;
                }
            }
        }
    }

    protected function exitCodeOf(Container $container): int
    {
        return $this->engine()->timeout(600)->post("/containers/{$container->id}/wait")->throw()->json('StatusCode');
    }

    /**
     * Runs a shell line as root on the agent daemon's machine, with its /tmp folder at hand, and waits for it.
     */
    protected function asRoot(string $line): void
    {
        $container = $this->docker()->startContainer(new ContainerStart(
            'alpine:3.20',
            'journal-docker-test-'.Str::lower(Str::random(8)),
            ['sh', '-c', $line],
            mounts: [new Mount('/tmp', '/tmp', false)],
        ));
        $this->started($container);
        $this->exitCodeOf($container);
    }

    protected function docker(): Docker
    {
        return $this->app->make(Docker::class);
    }

    protected function engine(): PendingRequest
    {
        return $this->app->make(Factory::class)
            ->baseUrl('http://docker')
            ->withOptions(['curl' => [
                CURLOPT_UNIX_SOCKET_PATH => config('journal.docker.socket'),
            ]]);
    }
}
