<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Machine\MachineShares;
use App\Engine\Sessions\TurnDispatcher;
use App\Engine\Sessions\TurnLock;
use App\Engine\Sessions\WaitingTurnLine;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Illuminate\Contracts\Queue;
use Illuminate\Process\PendingProcess;
use Illuminate\Queue\RedisQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(TurnDispatcher::class)]
final class TurnDispatcherTest extends EngineTestCase
{
    use WritesMachineFiles;

    /**
     * The rounds a worker runs for in a test that keeps it running.
     */
    private const int LONG_RUN = 100;

    private const string AGENT = '01JACTORAAAAAAAAAAAAAAAAAA';

    private CountedQueue $turns;

    /**
     * What the workers printed.
     */
    private string $printed = '';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->turns = new CountedQueue();

        $this->app->instance(Queue\Factory::class, new readonly class($this->turns) implements Queue\Factory
        {
            public function __construct(private CountedQueue $turns) {}

            #[Override]
            public function connection($name = null): CountedQueue
            {
                return $this->turns;
            }
        });

        config(['journal.turns.most' => 6]);
    }

    public function test_a_worker_starts_for_each_ready_turn(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->turns->pending = 3;

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 3);
    }

    public function test_a_retiring_dispatcher_can_see_when_its_current_worker_finishes(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(1)]);

        $dispatcher = $this->dispatcher();

        $this->assertFalse($dispatcher->hasRunningWorkers());

        $this->turns->pending = 1;
        $dispatcher->dispatch(self::ignoreOutput(...));

        $this->assertTrue($dispatcher->hasRunningWorkers());
        $this->assertFalse($dispatcher->hasRunningWorkers());
        Process::assertRanTimes(self::isTurnWorker(...), 1);
    }

    public function test_no_turn_starts_from_the_moment_an_update_is_asked_for_until_it_ended(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $folder = sys_get_temp_dir().'/journal-updates-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/reports");

        config(['journal.updates.folder' => $folder]);

        $this->turns->pending = 1;

        $dispatcher = $this->dispatcher();

        $this->app->make(UpdateFolder::class)->requestUpdate(CarbonImmutable::now());

        $dispatcher->dispatch(self::ignoreOutput(...));

        File::delete("{$folder}/requests/request");

        File::put("{$folder}/reports/status", "running=yes\nbeat=".time()."\n");

        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertNothingRan();

        File::put("{$folder}/reports/status", "running=no\nresult=updated\n");

        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 1);
    }

    public function test_what_a_worker_prints_reaches_the_output_handler(): void
    {
        Process::fake(['*' => Process::describe()->output('RUNNING Turn')->runsFor(1)]);

        $this->turns->pending = 1;

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch($this->keepOutput(...));
        $dispatcher->dispatch($this->keepOutput(...));

        $this->assertStringContainsString('RUNNING Turn', $this->printed);
    }

    public function test_a_turn_delayed_for_a_retry_starts_no_worker(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->turns->delayed = 2;

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertNothingRan();
    }

    public function test_a_turn_still_shown_while_its_worker_starts_gets_no_second_worker(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->turns->pending = 1;

        $dispatcher = $this->dispatcher();

        foreach (range(1, 12) as $ignored) {
            $dispatcher->dispatch(self::ignoreOutput(...));
        }

        Process::assertRanTimes(self::isTurnWorker(...), 1);
    }

    public function test_the_next_turn_gets_its_worker_as_soon_as_the_first_is_taken(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->turns->pending = 1;

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));

        $this->turns->reserved = 1;

        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 2);
    }

    public function test_a_turn_whose_worker_was_killed_never_hides_a_worker_that_still_starts(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->turns->reserved = 1;

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));

        $this->turns->pending = 1;

        $dispatcher->dispatch(self::ignoreOutput(...));
        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 1);
    }

    public function test_a_claim_that_is_cleared_after_its_worker_was_lost_holds_back_no_later_turn(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->turns->reserved = 1;

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));

        $this->turns->reserved = 0;
        $this->turns->pending = 1;

        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 1);
    }

    public function test_workers_start_again_once_the_ones_before_ended(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(1)]);

        $this->turns->pending = 2;

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));
        $dispatcher->dispatch(self::ignoreOutput(...));
        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 4);
    }

    public function test_no_more_workers_run_at_once_than_allowed(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        config(['journal.turns.most' => 2]);

        $this->turns->pending = 5;

        $dispatcher = $this->dispatcher();

        foreach (range(1, 6) as $ignored) {
            $dispatcher->dispatch(self::ignoreOutput(...));
        }

        Process::assertRanTimes(self::isTurnWorker(...), 2);
    }

    public function test_a_number_of_agents_a_user_chose_counts_from_the_next_turn_on(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        config(['journal.turns.most' => 1]);

        $this->turns->pending = 5;

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));
        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 1);

        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENTS_AT_ONCE, 3));

        foreach (range(1, 4) as $ignored) {
            $dispatcher->dispatch(self::ignoreOutput(...));
        }

        Process::assertRanTimes(self::isTurnWorker(...), 3);
    }

    public function test_without_a_limit_every_ready_turn_starts(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        config(['journal.turns.most' => 1]);

        $this->turns->pending = 5;

        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENTS_AT_ONCE, MachineShares::NO_LIMIT));

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 5);
    }

    public function test_a_large_machine_runs_many_agents_at_once(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        config(['journal.turns.most' => 0, 'journal.on_server' => true]);

        $this->writeMachine(120, 100, cores: 32);

        $this->turns->pending = 40;

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 40);
    }

    public function test_one_turn_runs_on_a_machine_without_free_memory(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->writeMachine(16, 0.3);

        $this->turns->pending = 5;

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 1);
    }

    public function test_a_turn_waits_until_there_is_memory_beside_the_agents_that_just_started(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->writeMachine(16, 0.6);

        $this->turns->pending = 5;

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));
        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 2);

        $this->travel(2)->minutes();

        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 4);
    }

    public function test_a_turn_whose_delay_is_over_starts_a_worker_while_no_other_turn_is_ready(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $queue = $this->redisTurns();

        $queue->later(5, 'turn');

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertNothingRan();

        $this->travel(6)->seconds();

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 1);

        $queue->clear(null);
    }

    public function test_a_turn_that_waits_for_an_agent_at_work_starts_no_worker_until_the_agent_is_free(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $queue = $this->redisTurns();
        $waiting = $this->app->make(WaitingTurnLine::class);
        $lock = $this->lockOfAnotherWorker();

        $lock->hasTaken(self::AGENT);

        $waiting->add(self::AGENT, new ReplyToMessage(self::AGENT, 'inbox', 'first'));
        $waiting->add(self::AGENT, new ReplyToMessage(self::AGENT, 'inbox', 'second'));

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertNothingRan();

        $lock->release(self::AGENT);

        // Nothing told of the end of that turn, as when its worker was killed.
        foreach (range(1, 20) as $round) {
            $dispatcher->dispatch(self::ignoreOutput(...));
        }

        Process::assertRanTimes(self::isTurnWorker(...), 1);
        $this->assertStringContainsString('first', (string) $queue->pop()?->getRawBody());
        $this->assertSame([self::AGENT], $waiting->agents());

        $waiting->moveFirst(self::AGENT);

        $this->assertStringContainsString('second', (string) $queue->pop()?->getRawBody());
        $this->assertSame([], $waiting->agents());

        $queue->clear(null);
    }

    #[TestWith([3, 3], 'turns that end by themselves')]
    #[TestWith([1000, 80], 'turns that would hold up the new ones')]
    public function test_a_dispatcher_that_stops_waits_twenty_seconds_for_its_turns_at_most(int $runs, int $looks): void
    {
        Sleep::fake(syncWithCarbon: true);
        Process::fake(['*' => Process::describe()->runsFor($runs)]);

        $this->turns->pending = 2;

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));
        $dispatcher->endWorkers();

        Sleep::assertSleptTimes($looks);
    }

    public function test_turns_the_workers_of_a_stopped_dispatcher_had_claimed_go_back_in_line(): void
    {
        $queue = $this->redisTurns();

        $queue->pushRaw((string) json_encode([
            'job' => 'turn',
            'data' => [],
            'attempts' => 0,
        ]));

        $queue->pop();

        $this->assertSame(1, $queue->reservedSize());

        $this->dispatcher()->releaseClaimedTurns();

        $this->assertSame([1, 0], [$queue->pendingSize(), $queue->reservedSize()]);

        $queue->clear(null);
    }

    /**
     * The turns queue on Redis, on a line of its own.
     */
    private function redisTurns(): RedisQueue
    {
        $line = 'turns-test-'.Str::lower((string) Str::ulid());

        config([
            'queue.connections.turns' => [
                'driver' => 'redis',
                'connection' => 'default',
                'queue' => $line,
                'retry_after' => 604800,
                'block_for' => null,
            ],
        ]);

        $queues = $this->app->make('queue');

        $this->app->instance(Queue\Factory::class, $queues);

        return $queues->connection('turns');
    }

    /**
     * A dispatcher made with the faked processes and the queue of the test.
     */
    private function dispatcher(): TurnDispatcher
    {
        return $this->app->make(TurnDispatcher::class);
    }

    private function lockOfAnotherWorker(): TurnLock
    {
        config(['database.connections.worker' => config('database.connections.'.config('database.default'))]);

        return new TurnLock(DB::connection('worker'));
    }

    /**
     * Drops what a worker printed.
     */
    private static function ignoreOutput(string $type, string $output): void {}

    /**
     * Keeps what a worker printed.
     */
    private function keepOutput(string $type, string $output): void
    {
        $this->printed .= $output;
    }

    /**
     * Whether the process is a worker that runs one turn.
     */
    private static function isTurnWorker(PendingProcess $process): bool
    {
        $command = (array) $process->command;

        return in_array('queue:work', $command, true) && in_array('--once', $command, true);
    }
}
