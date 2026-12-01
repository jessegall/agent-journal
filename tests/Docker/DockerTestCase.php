<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Docker\Contracts\DockerService as Docker;
use App\Docker\Values\Container;
use App\Docker\Values\ContainerStart;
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

    protected function tearDown(): void
    {
        foreach ($this->containerIds as $containerId) {
            $this->engine()->delete("/containers/{$containerId}?force=true");
        }

        foreach ($this->agentIds as $agentId) {
            $this->engine()->delete("/volumes/journal-agent-home-{$agentId}");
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
     * A new agent id for a test, whose home volume is removed after the test.
     */
    protected function testAgent(): string
    {
        $agentId = 'test-'.Str::lower(Str::random(8));
        $this->agentIds[] = $agentId;

        return $agentId;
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
     * @return array{State: array{Running: bool}, Config: array{Cmd: list<string>}}
     */
    protected function inspect(Container $container): array
    {
        return $this->engine()->get("/containers/{$container->id}/json")->throw()->json();
    }

    /**
     * Waits until the container's command ends, and returns its exit code.
     */
    protected function exitCodeOf(Container $container): int
    {
        return $this->engine()->timeout(600)->post("/containers/{$container->id}/wait")->throw()->json('StatusCode');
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
                CURLOPT_UNIX_SOCKET_PATH => config('journal.docker.socket')
            ]]);
    }
}
