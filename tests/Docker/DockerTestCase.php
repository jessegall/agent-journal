<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Docker\Contracts\Docker;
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
     * @var list<string>
     */
    private array $containerIds = [];

    protected function tearDown(): void
    {
        foreach ($this->containerIds as $containerId) {
            $this->engine()->delete("/containers/{$containerId}?force=true");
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
        $this->containerIds[] = $container->id;

        return $container;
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
        return $this->engine()->timeout(60)->post("/containers/{$container->id}/wait")->throw()->json('StatusCode');
    }

    protected function docker(): Docker
    {
        return $this->app->make(Docker::class);
    }

    protected function engine(): PendingRequest
    {
        return $this->app->make(Factory::class)
            ->baseUrl('http://docker')
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => config('journal.docker.socket')]]);
    }
}
