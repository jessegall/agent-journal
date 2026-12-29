<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\HookWorkerKeeper;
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

        Process::assertRanTimes(self::isHookPool(...), 1);
        Process::assertRan(static fn (PendingProcess $process): bool => in_array(
            (string) $workers,
            (array) $process->command,
            true,
        ));
    }

    public function test_a_worker_that_ended_is_started_again(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(0)]);

        $this->writeMachine(total: 16, available: 8, cores: 4);

        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();
        $keeper->run();

        Process::assertRanTimes(self::isHookPool(...), 2);
    }

    public function test_the_worker_count_used_for_the_service_budget_is_used_at_runtime(): void
    {
        Process::fake();
        $this->writeMachine(total: 16, available: 8, cores: 64);
        config(['journal.hooks.workers' => 6]);
        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();

        Process::assertRan(static fn (PendingProcess $process): bool => in_array('6', (array) $process->command, true));
    }

    public function test_workers_that_were_stopped_are_started_again(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->writeMachine(total: 16, available: 8, cores: 4);

        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();

        $keeper->stop();
        $keeper->run();

        Process::assertRanTimes(self::isHookPool(...), 2);
    }

    /**
     * Whether the process supervises the workers that handle waiting hooks.
     */
    private static function isHookPool(PendingProcess $process): bool
    {
        return in_array('.docker/app/hook-workers.php', (array) $process->command, true);
    }
}
