<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\ShortLivedContainerRunner;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Tests\Drivers\SeenDocker;

#[EngineTest(ShortLivedContainerRunner::class)]
final class ShortLivedContainerRunnerTest extends EngineTestCase
{
    private const string DOCKERFILE = 'domain/Projects/resources/folder-copy/Dockerfile';

    public function test_a_container_that_ended_gives_its_exit_code_and_output(): void
    {
        $docker = $this->seenDocker();

        $docker->exitCode = 3;
        $docker->output = 'compared';

        $result = $this->app->make(ShortLivedContainerRunner::class)->result('journal-folder-copy', self::DOCKERFILE, [], [], 60);

        $this->assertFalse($result->isTimedOut());
        $this->assertTrue($result->hasExitedWith(3));
        $this->assertSame('compared', $result->output);
    }

    public function test_a_container_that_still_runs_when_its_time_is_up_is_told_apart_from_a_failure(): void
    {
        $docker = $this->seenDocker();

        $docker->isStillRunning = true;

        $result = $this->app->make(ShortLivedContainerRunner::class)->result('journal-folder-copy', self::DOCKERFILE, [], [], 60);

        $this->assertTrue($result->isTimedOut());
        $this->assertFalse($result->hasExitedWith(0));
    }

    /**
     * The Docker double the runner uses.
     */
    private function seenDocker(): SeenDocker
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        return $docker;
    }
}
