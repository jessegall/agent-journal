<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Docker\Exceptions\DockerStreamFailed;
use App\Docker\Values\PartControllerTarget;
use App\Drivers\AgentImageService;
use App\Processes\Enums\OutputStream;
use Illuminate\Http\Client\RequestException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestDriver;

/**
 * The part controller's exec against the real agent daemon: made in its exact container, started over its own
 * connection, read as frames and inspected once it ends; an absent container or exec is refused.
 */
final class DockerExecTest extends DockerTestCase
{
    private const string KEY = 'probekey0000000000000000aa';

    #[Test]
    public function a_controller_exec_streams_its_frames_and_ends_with_its_code(): void
    {
        $docker = $this->docker();
        $image = $this->app->make(AgentImageService::class)->prepare(new TestDriver());
        $docker->buildImage($image);
        $container = $this->start($image->name(), ['sleep', '300']);

        $execId = $docker->createController(new PartControllerTarget($container->id, self::KEY));
        $connection = $docker->attachExec($execId);
        $connection->awaitUpgrade();
        $frames = [];

        while (! $connection->hasEnded()) {
            array_push($frames, ...$connection->read());
        }

        $connection->close();
        $stderr = implode('', array_map(
            fn ($frame) => $frame->bytes,
            array_filter($frames, fn ($frame) => $frame->stream === OutputStream::Stderr),
        ));

        $this->assertStringStartsWith('journal-part:', $stderr);
        $this->assertTrue($docker->inspectExec($execId)->hasEnded());
    }

    #[Test]
    public function an_absent_container_and_an_absent_exec_are_refused(): void
    {
        $docker = $this->docker();

        $this->assertThrows(
            fn () => $docker->createController(new PartControllerTarget('journal-no-such-container', self::KEY)),
            RequestException::class,
        );
        $this->assertThrows(fn () => $docker->attachExec('no-such-exec')->awaitUpgrade(), DockerStreamFailed::class);
    }
}
