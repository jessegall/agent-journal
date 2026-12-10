<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Drivers\Commands\RemoveLeftBehindContainers\RemoveLeftBehindContainersCommand;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Docker\Fixtures\TestDriver;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent container whose session does not run here, such as one a test journal's session left on the shared engine,
 * is removed once it is an hour old, while a younger one and one of a running session stay.
 */
final class LeftBehindContainersTest extends TestCase
{
    use RefreshHookDatabase;

    private const string IMAGE = 'alpine:3.20';

    /**
     * @var list<string>
     */
    private array $names = [];

    protected function setUp(): void
    {
        parent::setUp();

        // The containers run on the real agent daemon, which is reached over its socket.
        Http::allowStrayRequests(['http://docker/*']);
        config(['journal.drivers' => [TestDriver::class, ...config('journal.drivers')]]);
    }

    protected function tearDown(): void
    {
        foreach ($this->names as $name) {
            $found = $this->app->make(Docker::class)->inspectNamed($name);

            if ($found !== null) {
                $this->app->make(Docker::class)->removeContainer($found->id);
            }
        }

        parent::tearDown();
    }

    #[Test]
    public function an_agent_container_an_hour_old_whose_session_does_not_run_here_is_removed(): void
    {
        $this->journal->owner()->idleAgent('Builder')->startSession('Builder', 'Builder', TestDriver::KEY);
        $running = $this->containerOfSession($this->journal->sessionOf('Builder')->id);
        $leftBehind = $this->containerOfSession((string) Str::ulid());

        $this->removeLeftBehind();
        $isYoungKept = $this->exists($leftBehind);
        $this->travel(2)->hours();
        $this->removeLeftBehind();

        $this->assertTrue($isYoungKept);
        $this->assertFalse($this->exists($leftBehind));
        $this->assertTrue($this->exists($running));
    }

    private function removeLeftBehind(): void
    {
        $sweep = new RemoveLeftBehindContainersCommand();

        $this->journal->asSystem($sweep, 'left behind containers');
    }

    private function containerOfSession(string $sessionId): string
    {
        $name = 'journal-docker-test-'.Str::lower(Str::random(8));
        $labels = [AgentContainerService::SESSION_LABEL => $sessionId];
        $this->app->make(Docker::class)->startContainer(
            new ContainerStart(self::IMAGE, $name, ['sleep', '300'], labels: $labels),
        );
        $this->names[] = $name;

        return $name;
    }

    private function exists(string $name): bool
    {
        return $this->app->make(Docker::class)->inspectNamed($name) !== null;
    }
}
