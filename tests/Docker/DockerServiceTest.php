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
}
