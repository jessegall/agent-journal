<?php

declare(strict_types=1);

namespace Tests\Docker;

use PHPUnit\Framework\Attributes\Test;

/**
 * Starting and stopping a container: each test runs a small alpine container that sleeps until it is stopped.
 */
final class DockerServiceTest extends DockerTestCase
{
    private const string IMAGE = 'alpine:3.20';

    private const array COMMAND = ['sleep', '300'];

    #[Test]
    public function it_starts_a_container_that_runs_its_command(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);

        $this->assertStringStartsWith('journal-docker-test-', $container->name);
        $this->assertTrue($this->inspect($container)['State']['Running']);
        $this->assertSame(self::COMMAND, $this->inspect($container)['Config']['Cmd']);
    }

    #[Test]
    public function it_stops_a_running_container(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);

        $this->docker()->stopContainer($container->id);

        $this->assertFalse($this->inspect($container)['State']['Running']);
    }

    #[Test]
    public function stopping_a_stopped_container_leaves_it_stopped(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);
        $this->docker()->stopContainer($container->id);

        $this->docker()->stopContainer($container->id);

        $this->assertFalse($this->inspect($container)['State']['Running']);
    }

    #[Test]
    public function a_stopped_container_gives_its_output_and_exit_code_and_a_running_one_gives_none(): void
    {
        $running = $this->start(self::IMAGE, self::COMMAND);
        $ended = $this->start(self::IMAGE, ['sh', '-c', 'printf journal-output; exit 3']);
        $this->exitCodeOf($ended);

        $this->assertNull($this->docker()->exitCodeOf($running->id));
        $this->assertSame(3, $this->docker()->exitCodeOf($ended->id));
        $this->assertStringContainsString('journal-output', $this->docker()->outputOf($ended->id));
    }

    #[Test]
    public function a_removed_container_is_gone_even_while_it_ran(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);

        $this->docker()->removeContainer($container->id);

        $this->assertSame(404, $this->engine()->get("/containers/{$container->id}/json")->status());
    }

    #[Test]
    public function a_container_is_found_by_its_name_and_a_missing_one_is_not(): void
    {
        $container = $this->start(self::IMAGE, self::COMMAND);

        $this->assertSame($container->id, $this->docker()->findNamed($container->name)?->id);
        $this->assertNull($this->docker()->findNamed('journal-docker-test-missing'));
    }
}
