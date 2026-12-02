<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Docker\Values\ContainerStart;
use App\Docker\Values\ExecFrame;
use App\Docker\Values\ExecStart;
use App\Drivers\AgentImageService;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\StreamInterface;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A watched command runs in the shipped agent image as one docker exec in its own process group, which it names on
 * its first line, its setsid waiting on it so the run lasts as long as the command; a second,
 * short exec in the same container ends that group alone, and a sibling group in the container keeps running.
 */
#[TimeLimit(seconds: 600, reason: 'A first run builds the test driver image; later runs reuse its cache.')]
final class ExecLifecycleTest extends DockerTestCase
{
    /**
     * The handshake the watched command starts with: a new session and process group whose id it prints first.
     */
    private const array HANDSHAKE = ['setsid', '--wait', 'sh', '-c', 'printf "%s\n" "$$"; exec "$@"', 'sh'];

    #[Test]
    public function a_second_exec_ends_one_group_and_its_sibling_keeps_running(): void
    {
        $image = $this->app->make(AgentImageService::class)->prepare(new TestDriver());
        $this->docker()->buildImage($image);
        $container = $this->docker()->startContainer(new ContainerStart(
            $image->name(),
            'journal-exec-test-'.Str::lower(Str::random(8)),
            ['/usr/bin/sleep', '300'],
        ));
        $this->started($container);
        [$stoppedRun, $stoppedOutput] = $this->watched($container->id, 'a');
        [$siblingRun, $siblingOutput] = $this->watched($container->id, 'b');
        $stoppedGroup = $this->firstLineOf($stoppedOutput);
        $siblingGroup = $this->firstLineOf($siblingOutput);

        $signal = $this->docker()->createExec(
            $container->id,
            new ExecStart(['sh', '-c', 'kill -s TERM -- "-$1"', 'sh', $stoppedGroup], '', null),
        );
        $this->docker()->runDetachedExec($signal);
        $this->waitUntilEnded($stoppedRun);

        $this->assertMatchesRegularExpression('/^\d+$/', $stoppedGroup);
        $this->assertNotSame($stoppedGroup, $siblingGroup);
        $this->assertFalse($this->docker()->execState($stoppedRun)->running);
        $this->assertTrue($this->docker()->execState($siblingRun)->running);
        $this->assertStringContainsString('b', $this->nextTextOf($siblingOutput));
    }

    /**
     * @return array{string, StreamInterface}
     */
    private function watched(string $containerId, string $word): array
    {
        $run = $this->docker()->createExec($containerId, new ExecStart(
            [...self::HANDSHAKE, 'sh', '-c', "while true; do echo {$word}; sleep 0.2; done"],
            '',
            null,
        ));

        return [$run, $this->docker()->streamExec($run)];
    }

    private function firstLineOf(StreamInterface $output): string
    {
        $text = '';

        while (! str_contains($text, "\n")) {
            $text .= $this->nextTextOf($output);
        }

        return explode("\n", $text, 2)[0];
    }

    private function nextTextOf(StreamInterface $output): string
    {
        $frame = ExecFrame::readFrom($output);
        $this->assertInstanceOf(ExecFrame::class, $frame);

        return $frame->bytes;
    }

    private function waitUntilEnded(string $run): void
    {
        $deadline = microtime(true) + 5;

        while ($this->docker()->execState($run)->running && microtime(true) < $deadline) {
            usleep(100_000);
        }
    }
}
