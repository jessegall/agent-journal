<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Deprecated\Drivers\AgentImageService;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Docker\Fixtures\TestDriver;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * The updater's image step builds every driver's agent image on the real agent daemon, so a sign-in finds it built.
 */
#[TimeLimit(seconds: 600, reason: 'A first build downloads the base image and its packages; later builds reuse the cache.')]
final class BuildAgentImagesCommandTest extends DockerTestCase
{
    #[Test]
    public function it_builds_the_image_of_every_driver(): void
    {
        config(['journal.drivers' => [TestDriver::class]]);

        $this->artisan('agents:build-images')->assertSuccessful();

        $image = $this->app->make(AgentImageService::class)->prepare($this->app->make(TestDriver::class));
        $this->assertSame(0, $this->exitCodeOf($this->start($image->name(), ['test', '-f', TestDriver::FILE])));
    }
}
