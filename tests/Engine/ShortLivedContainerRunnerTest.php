<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\ShortLivedContainerRunner;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShortLivedContainerRunner::class)]
final class ShortLivedContainerRunnerTest extends EngineTestCase
{
    private const string DOCKERFILE = 'domain/Projects/resources/folder-copy/Dockerfile';

    #[TestWith(['localhost:5000/box_check:1.2', 'box-check12'])]
    #[TestWith(['agent-journal-6-git-stage', 'agent-journal-6-git-stage'])]
    #[TestWith(['ghcr.io/acme/box-check@sha256:0123456789abcdef', 'box-check'])]
    public function test_a_container_gets_a_name_docker_takes_from_any_image(string $image, string $name): void
    {
        $start = ContainerStart::shortLived($image, new EnvironmentVariableBag(), []);

        $this->assertSame($image, $start->image);
        $this->assertMatchesRegularExpression("/^{$name}-[0-9a-z]{26}$/", $start->name);
    }

    public function test_a_container_that_ended_gives_its_exit_code_and_output(): void
    {
        $docker = $this->seenDocker();

        $docker->exitCode = 3;
        $docker->output = 'compared';

        $result = $this->app->make(ShortLivedContainerRunner::class)->run($this->copyContainer());

        $this->assertTrue($result->exitCode->isDefined());
        $this->assertTrue($result->hasExitedWith(3));
        $this->assertSame('compared', $result->output);
    }

    public function test_a_built_start_gives_its_errors_apart_and_whether_it_ran_out_of_memory(): void
    {
        $docker = $this->seenDocker();

        $docker->exitCode = 137;
        $docker->output = 'answer';
        $docker->errors = 'error';
        $docker->containersOutOfMemory = [0];

        $runner = $this->app->make(ShortLivedContainerRunner::class);
        $result = $runner->run($this->copyContainer());
        $next = $runner->run($this->copyContainer());

        $this->assertSame(['answer', 'error', true], [$result->output, $result->errors->get(), $result->isOutOfMemory]);
        $this->assertSame('answererror', $result->printed());
        $this->assertTrue($result->hasExitedWith(137));
        $this->assertFalse($next->isOutOfMemory);
    }

    public function test_a_container_that_still_runs_when_its_time_is_up_is_not_a_failure(): void
    {
        $docker = $this->seenDocker();

        $docker->isStillRunning = true;

        $result = $this->app->make(ShortLivedContainerRunner::class)->run($this->copyContainer());

        $this->assertTrue($result->exitCode->isEmpty());
        $this->assertFalse($result->hasExitedWith(0));
    }

    public function test_the_image_is_built_only_for_a_container_with_a_dockerfile(): void
    {
        $docker = $this->seenDocker();
        $runner = $this->app->make(ShortLivedContainerRunner::class);

        $runner->run(new ShortLivedContainer($this->probeStart(), 60));

        $this->assertSame([], $docker->builtImages);

        $runner->run($this->copyContainer());

        $this->assertCount(1, $docker->builtImages);
        $this->assertSame(base_path(self::DOCKERFILE), $docker->builtImages[0]->dockerfile());
    }

    public function test_a_followed_container_ends_without_an_exit_code_once_it_may_not_go_on(): void
    {
        $docker = $this->seenDocker();

        $docker->isStillRunning = true;
        $docker->errors = '1 of 3';

        $told = [];

        $container = $this->copyContainer()->followedBy(static function (string $errors) use (&$told): bool {
            $told[] = $errors;

            return count($told) < 2;
        });

        $result = $this->app->make(ShortLivedContainerRunner::class)->run($container);

        $this->assertSame(['1 of 3', '1 of 3'], $told);
        $this->assertTrue($result->exitCode->isEmpty());
    }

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
     * A container that copies a folder and gets a minute for it.
     */
    private function copyContainer(): ShortLivedContainer
    {
        $start = ContainerStart::shortLived('journal-folder-copy', new EnvironmentVariableBag(), []);

        return new ShortLivedContainer($start, 60)->builtFrom(self::DOCKERFILE);
    }

    /**
     * A check of an image Docker holds.
     */
    private function probeStart(): ContainerStart
    {
        return new ContainerStart(image: 'sha256:d9e8', name: 'journal-check-1', command: ['rg', '--version']);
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
