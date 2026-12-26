<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\HookWorkerKeeper;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\States\ToolCardReader;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[EngineTest(HookWorkerKeeper::class)]
final class HookWorkerKeeperTest extends EngineTestCase
{
    use WritesMachineFiles;

    /**
     * The rounds a worker runs for in a test that keeps it running.
     */
    private const int LONG_RUN = 100;

    public function test_no_worker_runs_while_nothing_is_prepared(): void
    {
        Process::fake();

        $this->app->make(HookWorkerKeeper::class)->run();

        Process::assertNothingRan();
    }

    #[TestWith([1, 2])]
    #[TestWith([8, 6])]
    #[TestWith([64, 16])]
    public function test_the_workers_follow_the_processors_of_the_machine(int $cores, int $workers): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->writeMachine(total: 16, available: 8, cores: $cores);

        $this->switchPreparing(true);

        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();
        $keeper->run();

        Process::assertRanTimes(self::isHookWorker(...), $workers);
    }

    public function test_a_worker_that_ended_is_started_again(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(0)]);

        $this->writeMachine(total: 16, available: 8, cores: 4);

        $this->switchPreparing(true);

        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();
        $keeper->run();

        Process::assertRanTimes(self::isHookWorker(...), 6);
    }

    public function test_the_workers_stop_once_nothing_is_prepared_any_more(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->writeMachine(total: 16, available: 8, cores: 4);

        $this->switchPreparing(true);

        $keeper = $this->app->make(HookWorkerKeeper::class);

        $keeper->run();

        $this->switchPreparing(false);

        $keeper->run();

        $this->switchPreparing(true);

        $keeper->run();

        Process::assertRanTimes(self::isHookWorker(...), 6);
    }

    /**
     * Chooses whether the journal prepares what agents may use next.
     */
    private function switchPreparing(bool $isOn): void
    {
        $this->dispatch(new UpdateSettingCommand(ToolCardReader::SETTING, $isOn));
    }

    /**
     * Whether the process is a worker of waiting hooks.
     */
    private static function isHookWorker(PendingProcess $process): bool
    {
        return in_array('journal:handle-hook-events', (array) $process->command, true);
    }
}
