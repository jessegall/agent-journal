<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\HookWorkerKeeper;
use Illuminate\Process\FakeProcessDescription;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(HookWorkerKeeper::class)]
final class HookWorkerKeeperTest extends EngineTestCase
{
    use WritesMachineFiles;

    /**
     * The rounds a worker runs for in a test that keeps it running.
     */
    private const int LONG_RUN = 100;

    #[TestWith([1, 2])]
    #[TestWith([8, 6])]
    #[TestWith([64, 16])]
    public function test_the_workers_follow_the_processors_of_the_machine(int $cores, int $workers): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->writeMachine(total: 16, available: 8, cores: $cores);

        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();
        $keeper->run();

        Process::assertRanTimes(self::isHookWorker(...), $workers);
    }

    public function test_a_worker_that_ended_is_started_again(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(0)]);

        $this->writeMachine(total: 16, available: 8, cores: 4);

        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();
        $keeper->run();

        Process::assertRanTimes(self::isHookWorker(...), 6);
    }

    public function test_workers_that_were_stopped_are_started_again(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->writeMachine(total: 16, available: 8, cores: 4);

        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();

        $keeper->stop();
        $keeper->run();

        Process::assertRanTimes(self::isHookWorker(...), 6);
    }

    public function test_each_worker_has_a_share_of_its_own_and_one_that_ended_comes_back_for_the_same(): void
    {
        $commands = [];

        Process::fake(function (PendingProcess $process) use (&$commands): FakeProcessDescription {
            $commands[] = implode(' ', array_slice((array) $process->command, -2));

            return Process::describe()->runsFor(count($commands) === 2 ? 0 : self::LONG_RUN);
        });

        $this->writeMachine(total: 16, available: 8, cores: 4);

        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();
        $keeper->run();

        $this->assertSame([
            '--place=0 --workers=3',
            '--place=1 --workers=3',
            '--place=2 --workers=3',
            '--place=1 --workers=3',
        ], $commands);
    }

    /**
     * Whether the process is a worker of waiting hooks.
     */
    private static function isHookWorker(PendingProcess $process): bool
    {
        return in_array('journal:handle-hook-events', (array) $process->command, true);
    }
}
