<?php

declare(strict_types=1);

namespace Tests\Engine\Docker;

use App\Drivers\AgentContainerSweeper;
use App\Drivers\TemporaryVolumeCleaner;
use App\Drivers\UnusedAgentContainerCleaner;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\EndedContainerCleaner;
use App\Engine\Docker\ReachableDocker;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReachableDocker::class)]
final class ReachableDockerTest extends EngineTestCase
{
    private bool $isUp = false;

    private int $looks = 0;

    /**
     * @var list<string>
     */
    private array $warnings = [];

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(function () {
            $this->looks++;

            $container = [
                'Id' => 'a',
                'Names' => ['/a'],
                'State' => 'exited',
                'Created' => 1,
                'ImageID' => 'sha256:a',
                'Image' => 'alpine',
                'Status' => 'Exited (0)',
                'Labels' => [],
            ];

            return $this->isUp ? Http::response([$container]) : Http::failedConnection();
        });

        Event::listen(MessageLogged::class, function (MessageLogged $logged): void {
            if ($logged->level === 'warning') {
                $this->warnings[] = $logged->message;
            }
        });
    }

    public function test_a_journal_without_a_docker_for_agents_fails_nothing_and_writes_nothing(): void
    {
        config(['journal.docker.socket' => '/nowhere/docker.sock']);

        $this->app->call($this->app->make(AgentContainerSweeper::class));

        $this->assertSame(1, $this->looks);

        $this->app->call($this->app->make(UnusedAgentContainerCleaner::class));
        $this->app->call($this->app->make(EndedContainerCleaner::class));
        $this->app->call($this->app->make(TemporaryVolumeCleaner::class));

        $this->assertSame(4, $this->looks);
        $this->assertSame([], $this->warnings);
    }

    public function test_one_that_should_be_there_gets_one_line_once_it_stays_lost_and_is_used_once_back(): void
    {
        $socket = storage_path('framework/testing/docker.sock');
        File::ensureDirectoryExists(dirname($socket));
        File::put($socket, '');
        config(['journal.docker.socket' => $socket]);

        $reachable = $this->app->make(ReachableDocker::class);
        $list = $this->app->make(DockerService::class)->containers(...);

        $this->assertSame([], $reachable->listed($list));
        $this->assertSame([], $this->warnings);

        $this->travel(1)->minutes();
        $this->assertSame([], $reachable->listed($list));
        $reachable->listed($list);
        $this->assertCount(1, $this->warnings);

        $this->isUp = true;
        $this->assertCount(1, $reachable->listed($list));

        $this->isUp = false;
        $reachable->listed($list);
        $this->travel(1)->minutes();
        $reachable->listed($list);
        $this->assertCount(2, $this->warnings);

        File::delete($socket);
    }
}
