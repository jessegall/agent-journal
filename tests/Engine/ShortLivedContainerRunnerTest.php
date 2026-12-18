<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\ShortLivedContainerRunner;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Tests\Drivers\SeenDocker;

#[EngineTest(ShortLivedContainerRunner::class)]
final class ShortLivedContainerRunnerTest extends EngineTestCase
{
    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Projects/resources/folder-copy/Dockerfile';

    public function test_a_container_that_ended_gives_its_exit_code_and_output(): void
    {
        $docker = $this->seenDocker();

        $docker->exitCode = 3;
        $docker->output = 'compared';

        $result = $this->app->make(ShortLivedContainerRunner::class)->result(
            'journal-folder-copy',
            self::DOCKERFILE,
            new EnvironmentVariableBag(),
            [],
            60,
        );

        $this->assertFalse($result->isTimedOut());
        $this->assertTrue($result->hasExitedWith(3));
        $this->assertSame('compared', $result->output);
    }

    public function test_a_container_that_still_runs_when_its_time_is_up_is_not_a_failure(): void
    {
        $docker = $this->seenDocker();

        $docker->isStillRunning = true;

        $result = $this->app->make(ShortLivedContainerRunner::class)->result(
            'journal-folder-copy',
            self::DOCKERFILE,
            new EnvironmentVariableBag(),
            [],
            60,
        );

        $this->assertTrue($result->isTimedOut());
        $this->assertFalse($result->hasExitedWith(0));
    }

    /**
     * The Docker double the runner uses.
     */
    public function test_a_probe_gives_its_exit_code_and_hands_on_what_it_printed(): void
    {
        $docker = $this->seenDocker();

        $docker->exitCode = 3;
        $docker->output = 'checked';

        $printed = [];

        $exit = $this->app->make(
            ShortLivedContainerRunner::class,
        )->probeImage($this->probeStart(), 15, static function (string $piece) use (&$printed): void {
            $printed[] = $piece;
        });

        $this->assertSame(3, $exit->get());
        $this->assertSame(['checked'], $printed);
        $this->assertTrue($docker->startedContainers[0]->isOffline);
        $this->assertTrue($docker->startedContainers[0]->hasBoundedLogs);
    }

    public function test_a_probe_still_running_at_its_limit_is_stopped_and_its_output_still_read(): void
    {
        $docker = $this->seenDocker();

        $docker->isStillRunning = true;
        $docker->output = 'partial';

        $printed = [];

        $exit = $this->app->make(
            ShortLivedContainerRunner::class,
        )->probeImage($this->probeStart(), 15, static function (string $piece) use (&$printed): void {
            $printed[] = $piece;
        });

        $this->assertTrue($exit->isEmpty());
        $this->assertCount(1, $docker->killedContainers);
        $this->assertSame(['partial'], $printed);
    }

    /**
     * A check of an image Docker holds.
     */
    private function probeStart(): ContainerStart
    {
        return ContainerStart::from([
            'image' => 'sha256:d9e8',
            'name' => 'journal-check-1',
            'command' => [
                'rg',
                '--version',
            ],
        ]);
    }

    /**
     * @return SeenDocker
     */
    private function seenDocker(): SeenDocker
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        return $docker;
    }
}
