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
use PHPUnit\Framework\Attributes\Test;

/**
 * The journal's Docker against the real agent daemon: each test starts its own small container and removes it after.
 */
final class DockerServiceTest extends TestCase
{
    private const string IMAGE = 'alpine:3.20';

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

    #[Test]
    public function it_starts_a_container_that_runs_its_command(): void
    {
        $name = $this->uniqueName();

        $container = $this->start($name);

        $this->assertSame($name, $container->name);
        $this->assertTrue($this->inspect($container)['State']['Running']);
        $this->assertSame(['sleep', '300'], $this->inspect($container)['Config']['Cmd']);
    }

    #[Test]
    public function it_stops_a_running_container(): void
    {
        $container = $this->start($this->uniqueName());

        $this->docker()->stopContainer($container);

        $this->assertFalse($this->inspect($container)['State']['Running']);
    }

    #[Test]
    public function stopping_a_stopped_container_leaves_it_stopped(): void
    {
        $container = $this->start($this->uniqueName());
        $this->docker()->stopContainer($container);

        $this->docker()->stopContainer($container);

        $this->assertFalse($this->inspect($container)['State']['Running']);
    }

    private function start(string $name): Container
    {
        $container = $this->docker()->startContainer(new ContainerStart(self::IMAGE, $name, ['sleep', '300']));
        $this->containerIds[] = $container->id;

        return $container;
    }

    /**
     * @return array{State: array{Running: bool}, Config: array{Cmd: list<string>}}
     */
    private function inspect(Container $container): array
    {
        return $this->engine()->get("/containers/{$container->id}/json")->throw()->json();
    }

    private function docker(): Docker
    {
        return $this->app->make(Docker::class);
    }

    private function engine(): PendingRequest
    {
        return $this->app->make(Factory::class)
            ->baseUrl('http://docker')
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => config('journal.docker.socket')]]);
    }

    private function uniqueName(): string
    {
        return 'journal-docker-test-'.Str::lower(Str::random(8));
    }
}
