<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Deprecated\Drivers\AgentImageService;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Docker\Fixtures\TestDriver;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * An agent image is the base agent Dockerfile with the driver's steps at its marker, built on the real agent daemon.
 */
#[TimeLimit(seconds: 600, reason: 'A first build downloads the base image and its packages; later builds reuse the cache.')]
final class AgentImageServiceTest extends DockerTestCase
{
    #[Test]
    public function the_driver_steps_replace_the_marker_in_the_base_dockerfile(): void
    {
        $image = $this->app->make(AgentImageService::class)->prepare($this->app->make(TestDriver::class));

        $dockerfile = file_get_contents($image->dockerfile());

        $this->assertStringContainsString(trim(file_get_contents($this->app->make(TestDriver::class)->dockerfile())), $dockerfile);
        $this->assertDoesNotMatchRegularExpression(AgentImageService::DRIVER_MARKER, $dockerfile);
    }

    #[Test]
    public function it_builds_an_image_that_holds_the_base_and_the_driver_steps(): void
    {
        $image = $this->app->make(AgentImageService::class)->prepare($this->app->make(TestDriver::class));

        $this->docker()->buildImage($image);

        $this->assertSame(0, $this->exitCodeOf($this->start($image->name(), ['test', '-f', TestDriver::FILE])));
        $this->assertSame(0, $this->exitCodeOf($this->start($image->name(), ['sh', '-c', 'test "$(id -un)" = agent'])));
    }
}
