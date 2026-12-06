<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerService;
use App\Drivers\Enums\PruneTrigger;
use App\Drivers\OrphanedContainerPruner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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
            $found = $this->app->make(DockerApi::class)->findContainer($name);

            if ($found !== null) {
                $this->app->make(DockerApi::class)->removeContainer($found->id);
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
        $containers = $this->app->make(OrphanedContainerPruner::class);

        $containers->scan(PruneTrigger::Periodic, CarbonImmutable::now());
        $isYoungKept = $this->exists($leftBehind);
        $containers->scan(PruneTrigger::Periodic, CarbonImmutable::now()->addHours(2));

        $this->assertTrue($isYoungKept);
        $this->assertFalse($this->exists($leftBehind));
        $this->assertTrue($this->exists($running));
    }

    private function containerOfSession(string $sessionId): string
    {
        $name = 'journal-docker-test-'.Str::lower(Str::random(8));
        $labels = [AgentContainerService::SESSION_LABEL => $sessionId];
        $docker = $this->app->make(DockerApi::class);
        $start = new ContainerStart(self::IMAGE, $name, ['sleep', '300'], labels: $labels);
        $docker->startContainer($docker->createContainer($start));
        $this->names[] = $name;

        return $name;
    }

    private function exists(string $name): bool
    {
        return $this->app->make(DockerApi::class)->findContainer($name) !== null;
    }
}
