<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Machine\MachineShares;
use App\Engine\Sessions\Events\TurnsHeldBack;
use App\Engine\Sessions\HeldTurns;
use App\Engine\Sessions\TurnDispatcher;
use App\Engine\Sessions\TurnLock;
use App\Engine\Sessions\TurnQueue;
use App\Engine\Sessions\WaitingTurnLine;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Illuminate\Contracts\Queue;
use Illuminate\Process\PendingProcess;
use Illuminate\Queue\RedisQueue;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LinesUpTurns;
use Tests\Support\WritesMachineFiles;

#[TestSubject(TurnDispatcher::class)]
final class TurnDispatcherTest extends EngineTestCase
{
    use LinesUpTurns;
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

    #[TestWith(["running=yes\n", 1], 'an update the old release serves through')]
    #[TestWith(["running=yes\nholds=yes\n", 0], 'an update that waits for the agents to end')]
    #[TestWith(["running=no\nholds=yes\n", 1], 'an update that ended')]
    public function test_turns_wait_only_for_an_update_that_waits_for_the_agents(string $status, int $workers): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $folder = sys_get_temp_dir().'/journal-updates-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/reports");
        File::put("{$folder}/reports/status", $status.'beat='.time()."\n");

        config(['journal.updates.folder' => $folder]);

        $this->turns->pending = 1;

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), $workers);
    }

    public function test_no_turn_starts_while_requests_are_held(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->turns->pending = 1;
        $dispatcher = $this->dispatcher();

        $this->app->maintenanceMode()->activate([]);

        $dispatcher->dispatch(self::ignoreOutput(...));

        $this->app->maintenanceMode()->deactivate();

        Process::assertNothingRan();
    }

    public function test_a_turn_another_dispatcher_runs_is_never_taken_twice(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $queue = $this->redisTurns();
        $lock = $this->lockOfAnotherWorker();

        // A worker of the dispatcher before claimed the turn and runs it.
        $queue->push(self::turnOn('running'));
        $queue->pop();
        $lock->hasTaken(self::AGENT);

        $this->travel(1)->minutes();

        $this->dispatcher()->releaseClaimedTurns();

        $this->assertSame([0, 1], [$queue->pendingSize(), $queue->reservedSize()]);

        // That worker is gone.
        $lock->release(self::AGENT);

        $this->dispatcher()->releaseClaimedTurns();

        $this->assertSame([1, 0], [$queue->pendingSize(), $queue->reservedSize()]);

        $queue->clear(null);
    }

    public function test_a_turn_on_a_notice_whose_worker_was_lost_runs_when_it_comes_back(): void
    {
        $queue = $this->redisTurns();

        $queue->push(new ReplyToNotice(self::AGENT, 'inbox', 'The tests ended.'));
        $queue->pop();

        $this->travel(1)->minutes();

        $this->dispatcher()->releaseClaimedTurns();

        $turn = $queue->pop();

        $this->app->make('queue.worker')->process(TurnQueue::CONNECTION, $turn, new WorkerOptions(maxTries: 1));

        $this->assertSame([2, false], [$turn->attempts(), $turn->hasFailed()]);

        $queue->clear(null);
    }

    public function test_a_turn_claimed_a_moment_ago_is_left_to_its_worker(): void
    {
        $queue = $this->redisTurns();

        $queue->push(self::turnOn('just-claimed'));
        $queue->pop();

        $this->dispatcher()->releaseClaimedTurns();

        $this->assertSame([0, 1], [$queue->pendingSize(), $queue->reservedSize()]);

        $queue->clear(null);
    }

    public function test_a_claim_of_another_dispatcher_that_ends_keeps_no_turn_waiting(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->turns->reserved = 1;
        $this->turns->pending = 1;

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));

        $this->travel(1)->minutes();

        // The other dispatcher's turn ended, and this one's worker holds the claim it made.
        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 2);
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

    public function test_a_turn_that_only_waits_for_its_provider_leaves_its_place_to_the_next(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        config(['journal.turns.most' => 1]);

        $queue = $this->redisTurns();
        $held = $this->app->make(HeldTurns::class);
        $lock = $this->lockOfAnotherWorker();

        $this->recordEvents();

        $dispatcher = $this->dispatcher();

        $queue->push(new ReplyToMessage(self::AGENT, 'inbox', 'first'));
        $dispatcher->dispatch(self::ignoreOutput(...));

        // Its worker took the turn, and the second one stands in line.
        $queue->pop();
        $lock->hasTaken(self::AGENT);
        $queue->push(new ReplyToMessage('01JACTORBBBBBBBBBBBBBBBBBB', 'inbox', 'second'));

        $dispatcher->dispatch(self::ignoreOutput(...));
        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 1);
        $this->assertRaised(TurnsHeldBack::class);

        $held->add(self::AGENT);
        $dispatcher->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 2);

        // A turn whose worker is gone holds no place any more, and gives none away either.
        $lock->release(self::AGENT);

        $this->assertSame(0, $held->count());
        $held->remove(self::AGENT);
    }

    public function test_one_turn_runs_on_a_machine_without_free_memory(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $this->writeMachine(16, 0.3);

        $this->turns->pending = 5;

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 1);
    }

    public function test_three_small_turns_run_at_once_on_a_server_of_four_gigabytes_with_memory_free(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        config(['journal.turns.most' => 0, 'journal.on_server' => true]);

        // Three agents need 768 megabytes in their first minute; with less free the third one waits.
        $this->assertSame(3, $this->workersOnServerWith(0.8));
        $this->assertSame(2, $this->workersOnServerWith(0.7));
    }

    public function test_three_agents_work_at_once_on_a_full_server_with_swap_and_one_on_a_server_without(): void
    {
        config(['journal.turns.most' => 0, 'journal.on_server' => true]);

        $this->assertSame(3, $this->workersOnServerWith(0.125, freeSwapGigabytes: 2.8));
        $this->assertSame(1, $this->workersOnServerWith(0.125));
    }

    public function test_a_fourth_agent_needs_free_memory_and_no_swap(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        config(['journal.turns.most' => 5]);

        $this->writeMachine(4, 0.125, freeSwap: 2.8);

        $this->turns->pending = 5;

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        Process::assertRanTimes(self::isTurnWorker(...), 3);
    }

    /**
     * How many workers start for five turns on a server of four gigabytes with this much memory and swap free.
     */
    private function workersOnServerWith(float $freeGigabytes, float $freeSwapGigabytes = 0): int
    {
        $this->writeMachine(4, $freeGigabytes, freeSwap: $freeSwapGigabytes);
        $this->app->forgetScopedInstances();

        $this->turns->pending = 5;

        $started = 0;

        Process::fake(function () use (&$started): mixed {
            $started++;

            return Process::describe()->runsFor(self::LONG_RUN);
        });

        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        return $started;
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

    public function test_the_turns_a_person_waits_for_start_before_those_of_agents_in_the_order_they_came(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $queue = $this->redisTurns();

        foreach (['agent-1', 'agent-2', 'agent-3'] as $name) {
            $queue->push(self::turnOn($name));
        }

        $queue->push(self::turnOn('person-1')->startingFirstWhen(true));
        $queue->later(5, self::turnOn('person-2')->startingFirstWhen(true));

        $this->travel(6)->seconds();
        $this->dispatcher()->dispatch(self::ignoreOutput(...));

        $order = ['person-1', 'person-2', 'agent-1', 'agent-2', 'agent-3'];

        $this->assertSame($order, self::messagesOn($queue));
    }

    public function test_an_agent_a_person_waits_for_gets_its_earlier_turn_first_too(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $queue = $this->redisTurns();
        $waiting = $this->app->make(WaitingTurnLine::class);

        $waiting->add(self::AGENT, self::turnOn('own-turn'));
        $waiting->add(self::AGENT, self::turnOn('person')->startingFirstWhen(true));
        $waiting->add(self::AGENT, self::turnOn('later-turn'));

        $queue->push(self::turnOn('other-agent'));

        $dispatcher = $this->dispatcher();

        $dispatcher->dispatch(self::ignoreOutput(...));

        $this->assertSame(['own-turn', 'other-agent'], self::messagesOn($queue));

        $queue->push(self::turnOn('other-agent'));
        $waiting->moveFirst(self::AGENT);
        $waiting->moveFirst(self::AGENT);
        $dispatcher->dispatch(self::ignoreOutput(...));

        $this->assertSame(['person', 'other-agent', 'later-turn'], self::messagesOn($queue));
    }

    public function test_a_turn_a_person_waits_for_whose_worker_was_lost_goes_back_in_front(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        $queue = $this->redisTurns();
        $dispatcher = $this->dispatcher();

        $queue->push(self::turnOn('person')->startingFirstWhen(true));
        $queue->pop();
        $queue->push(self::turnOn('agent'));

        $this->travel(1)->minutes();

        $dispatcher->releaseClaimedTurns();
        $dispatcher->dispatch(self::ignoreOutput(...));

        $this->assertSame(['person', 'agent'], self::messagesOn($queue));
    }

    public function test_turns_held_back_are_reported_again_every_five_seconds_while_they_wait(): void
    {
        Process::fake(['*' => Process::describe()->runsFor(self::LONG_RUN)]);

        config(['journal.turns.most' => 1]);

        $this->recordEvents();
        $this->turns->pending = 2;

        $dispatcher = $this->dispatcher();

        foreach (range(1, 21) as $ignored) {
            $dispatcher->dispatch(self::ignoreOutput(...));
        }

        $this->assertRaisedTimes(TurnsHeldBack::class, 2);
    }

    /**
     * A turn on the message, of an agent that does nothing.
     */
    private static function turnOn(string $messageId): ReplyToMessage
    {
        return new ReplyToMessage(self::AGENT, 'inbox', $messageId);
    }

    /**
     * The messages of the turns in the order workers take them, after which the queue is empty.
     *
     * @param  RedisQueue  $queue
     * @return list<string>
     */
    private static function messagesOn(RedisQueue $queue): array
    {
        $messageIds = [];

        while (($job = $queue->pop()) !== null) {
            $turn = unserialize($job->payload()['data']['command']);
            $messageIds[] = $turn->messageId;

            $job->delete();
        }

        return $messageIds;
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

        $this->travel(1)->minutes();

        $this->dispatcher()->releaseClaimedTurns();

        $this->assertSame([1, 0], [$queue->pendingSize(), $queue->reservedSize()]);

        $queue->clear(null);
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
