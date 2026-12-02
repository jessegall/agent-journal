<?php

declare(strict_types=1);

namespace Tests\Unit\Processes;

use App\Processes\Enums\OutputStream;
use App\Processes\Execution\SpawnedProcess;
use App\Processes\Execution\StopSignal;
use App\Processes\Models\ProcessRun;
use App\Processes\Support\Execution\PipelinePump;
use Tests\Fixtures\Processes\CollectedOutput;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * Pipeline stages run at the same time with their own output and ends, background parts outlive the foreground step,
 * and a stop reaches the whole process group.
 */
final class PipelineAndStopTest extends TestCase
{
    private CollectedOutput $output;

    private ProcessRun $processRun;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->output = new CollectedOutput();
        $this->folder = sys_get_temp_dir().'/pipeline-'.bin2hex(random_bytes(4));
        mkdir($this->folder);
    }

    #[TimeLimit(10, 'The child ignores SIGTERM, so the stop waits its five-second grace before forcing it.')]
    public function test_a_child_that_ignores_sigterm_is_forced_after_the_grace_period(): void
    {
        $process = SpawnedProcess::start(
            ['sh', '-c', 'trap "" TERM; sleep 30'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $this->folder,
            ['PATH' => (string) getenv('PATH')],
        );
        $this->assertInstanceOf(SpawnedProcess::class, $process);
        usleep(200_000);

        $this->assertTrue($process->stopGroup(5.0));
    }

    #[TimeLimit(5, 'It waits for the first process to exit while its child sleeps on.')]
    public function test_a_group_is_not_gone_while_a_child_outlives_its_first_process(): void
    {
        $process = SpawnedProcess::start(
            ['sh', '-c', 'sleep 3 & exit 0'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $this->folder,
            ['PATH' => (string) getenv('PATH')],
        );
        $this->assertInstanceOf(SpawnedProcess::class, $process);

        while (! $process->hasEnded()) {
            usleep(20_000);
        }

        $this->assertSame([true, false, true], [$process->hasEnded(), $process->isGroupGone(), $process->stopGroup(1.0)]);
    }

    #[TimeLimit(10, 'The consumer sleeps a second before it reads, so the pump must hold the producer back meanwhile.')]
    public function test_a_slow_consumer_gets_every_byte_its_producer_wrote(): void
    {
        $environment = ['PATH' => (string) getenv('PATH')];
        $producer = SpawnedProcess::start(
            ['sh', '-c', 'head -c 4194304 /dev/zero'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $this->folder,
            $environment,
        );
        $consumer = SpawnedProcess::start(
            ['sh', '-c', 'sleep 1; wc -c'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $this->folder,
            $environment,
        );
        $this->assertInstanceOf(SpawnedProcess::class, $producer);
        $this->assertInstanceOf(SpawnedProcess::class, $consumer);
        $counted = '';

        new PipelinePump()->run(
            [$producer, $consumer],
            function (int $index, OutputStream $stream, string $bytes) use (&$counted): void {
                $counted .= $index === 1 && $stream === OutputStream::Stdout ? $bytes : '';
            },
            new StopSignal(),
        );

        $this->assertSame('4194304', trim($counted));
    }
}
