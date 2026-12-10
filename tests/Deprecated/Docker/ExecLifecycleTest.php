<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\ExecStart;
use App\Engine\Docker\Enums\GroupSignal;
use App\Engine\Docker\ExecOutput;
use App\Deprecated\Drivers\AgentImageService;
use App\Deprecated\Processes\Support\Docker\Dtos\ExecFrame;
use App\Deprecated\Processes\Support\Docker\ExecFrameCollector;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Docker\Fixtures\TestDriver;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * A watched command runs in the shipped agent image as one docker exec in its own process group, which it names on
 * its first line, its setsid waiting on it so the run lasts as long as the command; a second,
 * short exec in the same container ends that group alone, and a sibling group in the container keeps running.
 */
#[TimeLimit(seconds: 600, reason: 'A first run builds the test driver image; later runs reuse its cache.')]
final class ExecLifecycleTest extends DockerTestCase
{
    private const int READ_BYTE_LIMIT = 65536;

    #[Test]
    public function a_second_exec_ends_one_group_and_its_sibling_keeps_running(): void
    {
        $image = $this->app->make(AgentImageService::class)->prepare($this->app->make(TestDriver::class));
        $this->docker()->buildImage($image);
        $container = $this->docker()->startContainer(new ContainerStart(
            $image->name(),
            'journal-exec-test-'.Str::lower(Str::random(8)),
            ['/usr/bin/sleep', '300'],
        ));
        $this->started($container);
        [$stoppedRun, $stoppedOutput] = $this->watched($container->id, 'a');
        [$siblingRun, $siblingOutput] = $this->watched($container->id, 'b');
        $siblingFrames = new ExecFrameCollector();
        $stoppedGroup = $this->firstLineOf($stoppedOutput, new ExecFrameCollector());
        $siblingGroup = $this->firstLineOf($siblingOutput, $siblingFrames);

        $signal = $this->docker()->createExec(
            $container->id,
            ExecStart::signalGroup((int) $stoppedGroup, GroupSignal::Terminate),
        );
        $this->docker()->runDetachedExec($signal);
        $this->waitUntilEnded($stoppedRun);

        $this->assertMatchesRegularExpression('/^\d+$/', $stoppedGroup);
        $this->assertNotSame($stoppedGroup, $siblingGroup);
        $this->assertFalse($this->docker()->execState($stoppedRun)->isRunning);
        $this->assertTrue($this->docker()->execState($siblingRun)->isRunning);
        $this->assertStringContainsString('b', $this->nextTextOf($siblingOutput, $siblingFrames));
    }

    /**
     * @return array{string, ExecOutput}
     */
    private function watched(string $containerId, string $word): array
    {
        $run = $this->docker()->createExec(
            $containerId,
            ExecStart::watched(['sh', '-c', "while true; do echo {$word}; sleep 0.2; done"]),
        );

        return [$run, $this->docker()->streamExec($run)];
    }

    private function firstLineOf(ExecOutput $output, ExecFrameCollector $frames): string
    {
        $text = '';

        while (! str_contains($text, "\n")) {
            $text .= $this->nextTextOf($output, $frames);
        }

        return explode("\n", $text, 2)[0];
    }

    /**
     * The bytes of the next whole frames the output brings.
     */
    private function nextTextOf(ExecOutput $output, ExecFrameCollector $frames): string
    {
        $whole = [];

        while ($whole === [] && ! $output->hasEnded()) {
            $whole = $frames->add($output->read(self::READ_BYTE_LIMIT));
        }

        $this->assertNotSame([], $whole);

        return implode('', array_map(fn (ExecFrame $frame) => $frame->bytes, $whole));
    }

    private function waitUntilEnded(string $run): void
    {
        $deadline = microtime(true) + 5;

        while ($this->docker()->execState($run)->isRunning && microtime(true) < $deadline) {
            usleep(100_000);
        }
    }
}
