<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Middleware;

use App\Bus\CommandCall;
use App\Bus\CommandNesting;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommittedListenerFailureReporter;
use App\Bus\Dtos\TransactionSetup;
use App\Bus\Effects\EffectStack;
use App\Bus\Enums\TransactionIsolation;
use App\Bus\EventUnit;
use App\Bus\EventUnitLifecycle;
use App\Bus\Exceptions\CausalDepthExceeded;
use App\Bus\Exceptions\CommandTransactionMismatch;
use App\Bus\Exceptions\EventUnitRefused;
use App\Bus\Exceptions\ExplicitTransactionInCommand;
use App\Bus\Exceptions\RaisedOutsideUnit;
use App\Bus\ListenerRegistry;
use App\Bus\Middleware\RunInTransaction;
use App\Bus\OutsideCommandAllowance;
use App\Bus\Publication;
use App\Bus\TransactionListenerRunner;
use App\States\StackTransaction;
use App\Support\ActiveEventUnitRegistry;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Closure;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\TasksDomain;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Fixtures\Contracts\NotesFirstRename;
use Tests\Fixtures\Contracts\QueuedRenameListener;
use Tests\Fixtures\Contracts\RaisingRecord;
use Tests\Fixtures\Contracts\RecordNoted;
use Tests\Fixtures\Contracts\RecordRenamed;
use Tests\Fixtures\Contracts\RefusesRename;
use Tests\Fixtures\Contracts\RenamesAgain;
use Tests\Fixtures\ModelWrites\Models\SelfRecordWriter;
use Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\CopyNote\CopyNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote\IgnoreFailedNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\OpenTransactionNote\OpenTransactionNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\PinNote\PinNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Fixtures\Modules\Notes\Events\NoteAudited;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteQuotaReached;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Support\Bus\KeptListenerFailureSink;
use Tests\Support\Bus\RunsModuleCommands;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMiddleware;
use Tests\Support\TestId;
use Tests\TestCase;
use WeakReference;

/**
 * One transaction per command, in the command's isolation, with its event unit: a nested command joins it, a refusal or
 * an ignored inner failure rolls all of it back, a handler may not open its own; the facts it raises are held until it
 * commits and go out once, in order, and never after a rollback.
 */
#[TestsMiddleware(RunInTransaction::class)]
final class RunInTransactionTest extends TestCase
{
    use RunsModuleCommands;

    /**
     * The tables these tests commit to, emptied around each test.
     */
    private const array TABLES = [];

    private const string ISOLATION = 'repeatable read';

    private const string FAILURE = 'the operation failed';

    private const string INNER_FAILURE = 'inner command failed';

    /**
     * The transaction level the audit was received at, each time.
     *
     * @var list<int>
     */
    private array $receivedAt = [];

    /**
     * Each fact received, as its class and the name a rename carries.
     *
     * @var list<list<string>>
     */
    private array $received = [];

    /**
     * The domains these tests use beside core.
     */
    protected static function bootedDomains(): array
    {
        return [
            ...DomainBoot::withRequirements(TasksDomain::class),
            ...DomainBoot::requiredBy(NotesDomain::class),
        ];
    }

    public function test_a_command_commits_in_its_isolation_and_a_repeatable_read_command_gets_alone(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));
        $bus = $this->app->make(CommandBus::class);

        $id = $bus->run(new WriteNoteCommand('kept'))->get();

        $this->assertSame('kept', $this->recordText($id));
        $this->assertSame(self::ISOLATION, $bus->run(new PinNoteCommand($id))->get());
        $this->assertSame(0, $this->app->make(ConnectionInterface::class)->transactionLevel());
    }

    public function test_a_command_dispatched_by_a_handler_joins_the_open_transaction(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));

        $id = $this->app->make(CommandBus::class)->run(new CopyNoteCommand('copied'))->get();

        $this->assertSame('copied', $this->recordText($id));
    }

    public function test_a_refusal_rolls_back_everything_the_command_wrote(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));

        try {
            $this->app->make(CommandBus::class)->run(new RefuseNoteCommand('gone'));
            $this->fail('The refusal did not reach the caller.');
        } catch (NoteRefused) {
            $this->assertSame(0, $this->recordCount());
        }
    }

    public function test_a_handler_that_ignores_a_failed_inner_command_fails_the_whole_command(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));

        try {
            $this->app->make(CommandBus::class)->run(new IgnoreFailedNoteCommand('half'));
            $this->fail('The ignored failure was let through.');
        } catch (EventUnitRefused) {
            $this->assertSame(0, $this->recordCount());
        }
    }

    public function test_a_transaction_a_handler_opens_itself_is_refused_and_nothing_is_left_open(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));

        try {
            $this->app->make(CommandBus::class)->run(new OpenTransactionNoteCommand('own'));
            $this->fail('The explicit transaction was let through.');
        } catch (ExplicitTransactionInCommand) {
            $this->assertSame(0, $this->app->make(ConnectionInterface::class)->transactionLevel());
            $this->assertSame(0, $this->recordCount());
        }
    }

    public function test_a_command_joins_a_stack_transaction_of_its_isolation_and_refuses_another(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));
        $bus = $this->app->make(CommandBus::class);

        $id = $this->app->make(StackTransaction::class)->run(fn () => $bus->run(new WriteNoteCommand('joined')))->get();
        $this->assertSame('joined', $this->recordText($id));

        $this->expectException(CommandTransactionMismatch::class);
        $this->app->make(StackTransaction::class)->run(fn () => $bus->run(new PinNoteCommand($id)));
    }

    public function test_a_plain_dispatch_inside_a_committed_command_is_received_after_the_commit(): void
    {
        $this->prepareCommandEventsAfterCommit();
        $levelOutside = $this->app->make(ConnectionInterface::class)->transactionLevel();

        $this->app->make(CommandBus::class)->run(new AuditNoteCommand('received'));

        $this->assertSame([$levelOutside], $this->receivedAt);
        $this->assertSame(1, $this->recordCount());
    }

    public function test_a_plain_dispatch_inside_a_rolled_back_command_is_never_received(): void
    {
        $this->prepareCommandEventsAfterCommit();

        $this->assertThrows(
            fn () => $this->app->make(CommandBus::class)->run(new AuditNoteCommand('dropped', fails: true)),
            NoteWorkFailed::class,
        );

        $this->assertSame([], $this->receivedAt);
        $this->assertSame(0, $this->recordCount());
    }

    public function test_a_dispatch_outside_any_command_is_received_at_once(): void
    {
        $this->prepareCommandEventsAfterCommit();
        $this->app->make(Dispatcher::class)->dispatch(new NoteAudited());

        $this->assertCount(1, $this->receivedAt);
    }

    public function test_a_listener_receives_the_fact_only_once_another_connection_reads_the_committed_record(): void
    {
        $this->preparePublication();
        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();
        $database = $this->app->make(DatabaseManager::class);
        $this->app->make('config')->set('database.connections.second', $database->connection()->getConfig());
        $read = [];

        $this->app->make(Dispatcher::class)->listen(RecordRenamed::class, function () use ($record, &$read): void {
            $read[] = RaisingRecord::on('second')->whereKey($record->id)->value('name');
        });

        $this->commit(fn () => $record->rename('committed'));
        $database->purge('second');

        $this->assertSame(['committed'], $read);
    }

    public function test_a_queued_listener_is_pushed_only_after_the_commit_and_a_rollback_sends_nothing(): void
    {
        $this->preparePublication();
        Queue::fake();
        $this->app->make(Dispatcher::class)->listen(RecordRenamed::class, QueuedRenameListener::class);
        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();
        $pushedBeforeCommit = 0;

        $this->commit(function () use ($record, &$pushedBeforeCommit): void {
            $record->rename('queued');
            $pushedBeforeCommit = count(Queue::pushed(CallQueuedListener::class));
        });

        $this->assertThrows(fn () => $this->commit(function () use ($record): void {
            $record->rename('rolled back');

            throw new RuntimeException('the command failed');
        }), RuntimeException::class);

        $this->assertSame(0, $pushedBeforeCommit);
        Queue::assertPushed(CallQueuedListener::class, 1);
    }

    // A failure is never swallowed: every fact still goes out, and the closure's failure is reported by its place.
    public function test_a_failing_listener_is_reported_once_the_next_fact_went_out_too(): void
    {
        $this->preparePublication();
        $first = new RaisingRecord();
        $first->name = 'a';
        $first->save();
        $second = new RaisingRecord();
        $second->name = 'b';
        $second->save();
        $received = [];

        $listener = function (RecordRenamed $renamed) use (&$received): void {
            $received[] = $renamed->name;

            if ($renamed->name === 'failing') {
                throw new RuntimeException('the broadcaster failed');
            }
        };

        $this->app->make(Dispatcher::class)->listen(RecordRenamed::class, $listener);

        $this->journal->expectListenerFailure($listener);

        $this->commit(function () use ($first, $second): void {
            $first->rename('failing');
            $second->rename('next');
        });

        $this->assertSame(['failing', 'next'], $received);
        $this->assertSame('failing', $first->refresh()->name);
    }

    public function test_the_listener_after_a_failing_one_still_receives_each_fact(): void
    {
        $this->preparePublication();
        $first = new RaisingRecord();
        $first->name = 'a';
        $first->save();
        $second = new RaisingRecord();
        $second->name = 'b';
        $second->save();
        $received = [];
        $dispatcher = $this->app->make(Dispatcher::class);

        $failing = function (RecordRenamed $renamed): void {
            if ($renamed->name === 'failing') {
                throw new RuntimeException('the broadcaster failed');
            }
        };

        $dispatcher->listen(RecordRenamed::class, $failing);

        $dispatcher->listen(RecordRenamed::class, function (RecordRenamed $renamed) use (&$received): void {
            $received[] = $renamed->name;
        });

        $this->journal->expectListenerFailure($failing);

        $this->commit(function () use ($first, $second): void {
            $first->rename('failing');
            $second->rename('next');
        });

        $this->assertSame(['failing', 'next'], $received);
    }

    public function test_a_commands_failure_survives_a_recorder_failing_on_a_listener_before_it(): void
    {
        $this->preparePublication();
        $recorder = $this->keptFailures(failingReports: 1);

        [$first, $second] = [
            $this->raisingRecord(),
            $this->raisingRecord(),
        ];

        $this->app->make(Dispatcher::class)->listen(RecordRenamed::class, function (): void {
            throw new RuntimeException('the broadcaster failed');
        });

        $this->app->make(CommandNesting::class)->within(StartTaskCommand::class, function () use ($first, $second): void {
            $this->commit(function () use ($first, $second): void {
                $first->rename('first');
                $second->rename('second');
            });

            $this->assertThrows(
                fn () => $this->command(fn () => throw new RuntimeException(self::FAILURE)),
                RuntimeException::class,
                self::FAILURE,
            );
        });

        $this->assertCount(2, $recorder->taken);
    }

    public function test_a_listeners_command_sends_its_facts_after_the_siblings_and_fails_once(): void
    {
        $this->preparePublication();
        $recorder = $this->keptFailures();

        [$outer, $sibling, $nested] = [
            $this->raisingRecord(),
            $this->raisingRecord(),
            $this->raisingRecord(),
        ];

        $received = [];
        $dispatcher = $this->app->make(Dispatcher::class);

        $dispatcher->listen(RecordRenamed::class, function (RecordRenamed $renamed) use (&$received): void {
            $received[] = $renamed->name;
        });

        $dispatcher->listen(RecordRenamed::class, function (RecordRenamed $renamed) use ($nested): void {
            if ($renamed->name === 'outer') {
                $this->command(fn () => $nested->rename('nested'));
            }
        });

        $dispatcher->listen(RecordRenamed::class, function (RecordRenamed $renamed): void {
            if ($renamed->name === 'sibling') {
                throw new RuntimeException('the broadcaster failed');
            }
        });

        $this->commit(function () use ($outer, $sibling): void {
            $outer->rename('outer');
            $sibling->rename('sibling');
        });

        $this->assertSame(['outer', 'sibling', 'nested'], $received);
        $this->assertCount(1, $recorder->taken);
    }

    public function test_a_listener_failure_outside_a_release_never_throws_when_its_report_fails(): void
    {
        $this->preparePublication();
        $recorder = $this->keptFailures(failingReports: 1);
        $record = $this->raisingRecord();

        $this->app->make(Dispatcher::class)->listen(RecordRenamed::class, function (): void {
            throw new RuntimeException('the broadcaster failed');
        });

        $this->app->make(Dispatcher::class)->dispatch(new RecordRenamed($record->id, 'outside'));

        $this->assertCount(1, $recorder->taken);
    }

    public function test_a_fake_of_the_event_sees_it_after_the_commit(): void
    {
        $this->preparePublication();
        Event::fake([RecordRenamed::class]);
        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();

        $this->commit(fn () => $record->rename('faked'));

        Event::assertDispatched(RecordRenamed::class, fn (RecordRenamed $renamed) => $renamed->name === 'faked');
    }

    private function commit(callable $work): void
    {
        $database = $this->app->make(ConnectionInterface::class);

        $this->app->make(EventUnitLifecycle::class)->run(
            $database,
            'the test',
            $work(...),
            TransactionSetup::isolated(TransactionIsolation::ReadCommitted),
        );
    }

    public function test_a_held_fact_is_drained_at_exit_after_the_work_done_inside(): void
    {
        $this->prepareEventHold();

        [$held, $inner] = [
            $this->raisingRecord(),
            $this->raisingRecord(),
        ];

        $unit = $this->owned(fn () => $this->lifecycle()->holdUntilReturn(function () use ($held, $inner): void {
            $held->rename('held');
            $this->lifecycle()->within($this->database(), fn () => $inner->rename('first'));
        }));

        $this->assertEquals(
            [new RecordRenamed($inner->id, 'first'), new RecordNoted($inner->id), new RecordRenamed($held->id, 'held')],
            $unit->batch(),
        );
    }

    public function test_a_throw_drops_the_held_fact(): void
    {
        $this->prepareEventHold();
        $held = $this->raisingRecord();
        $caught = '';

        $unit = $this->owned(function () use ($held, &$caught): void {
            try {
                $this->lifecycle()->holdUntilReturn(function () use ($held): void {
                    $held->rename('held');

                    throw new RuntimeException(self::FAILURE);
                });
            } catch (RuntimeException $failure) {
                $caught = $failure->getMessage();
            }
        });

        $this->assertSame(self::FAILURE, $caught);
        $this->assertSame([], $unit->batch());
    }

    public function test_a_nested_scope_or_a_barrier_does_not_release_the_held_fact(): void
    {
        $this->prepareEventHold();
        $held = $this->raisingRecord();
        $seen = [];

        $unit = $this->owned(fn () => $this->lifecycle()->holdUntilReturn(function () use ($held, &$seen): void {
            $held->rename('held');
            $this->lifecycle()->holdUntilReturn(fn () => null);
            $this->app->make(TransactionListenerRunner::class)->runTransactionListeners($this->activeUnit());
            $seen = $this->activeUnit()->batch();
        }));

        $this->assertSame([], $seen);
        $this->assertEquals([new RecordRenamed($held->id, 'held')], $unit->batch());
    }

    public function test_a_retry_raises_the_held_fact_once(): void
    {
        $this->prepareEventHold();
        $held = $this->raisingRecord();

        $attempt = fn (bool $fails) => $this->owned(function () use ($held, $fails): void {
            $this->lifecycle()->holdUntilReturn(fn () => $held->rename('held'));

            if ($fails) {
                throw new RuntimeException('serialization failure');
            }
        });

        $this->assertThrows(fn () => $attempt(true), RuntimeException::class);
        $held->refresh();
        $unit = $attempt(false);

        $this->assertEquals([new RecordRenamed($held->id, 'held')], $unit->batch());
    }

    public function test_a_siblings_facts_are_left_as_they_are(): void
    {
        $this->prepareEventHold();

        [$sibling, $held] = [
            $this->raisingRecord(),
            $this->raisingRecord(),
        ];

        $unit = $this->owned(function () use ($sibling, $held): void {
            $this->lifecycle()->within($this->database(), fn () => $sibling->rename('sibling'));
            $this->lifecycle()->holdUntilReturn(fn () => $held->rename('held'));
        });

        $this->assertEquals(
            [new RecordRenamed($sibling->id, 'sibling'), new RecordRenamed($held->id, 'held')],
            $unit->batch(),
        );
    }

    private function raisingRecord(): RaisingRecord
    {
        $raisingRecord = new RaisingRecord();
        $raisingRecord->name = 'start';
        $raisingRecord->save();

        return $raisingRecord;
    }

    /**
     * @param  callable(): mixed  $work
     */
    private function owned(callable $work): EventUnit
    {
        $unit = null;

        $this->lifecycle()->run(
            $this->database(),
            'the test',
            function () use ($work, &$unit): void {
                $unit = $this->activeUnit();
                $work();
            },
            TransactionSetup::isolated(TransactionIsolation::ReadCommitted),
        );

        return $unit ?? throw new RuntimeException('No unit was open.');
    }

    private function lifecycle(): EventUnitLifecycle
    {
        return $this->app->make(EventUnitLifecycle::class);
    }

    private function database(): ConnectionInterface
    {
        return $this->app->make(ConnectionInterface::class);
    }

    private function activeUnit(): EventUnit
    {
        return $this->app->make(ActiveEventUnitRegistry::class)->activeFor($this->database())
            ->getOrThrow(new RuntimeException('No unit is active.'));
    }

    public function test_saves_of_a_b_a_yield_their_facts_in_save_order(): void
    {
        $this->prepareEventUnit();

        $this->withinUnit(function (EventUnit $unit): void {
            [$first, $second] = [
                new RaisingRecord(),
                new RaisingRecord(),
            ];

            $first->rename('x');
            $second->rename('y');
            $first->rename('z');
            $this->runListeners($unit, []);

            $this->assertEquals(
                [new RecordRenamed($first->id, 'x'), new RecordRenamed($second->id, 'y'), new RecordRenamed($first->id, 'z')],
                $unit->batch(),
            );
        });
    }

    public function test_a_selectively_faked_business_event_leaves_the_capture_on(): void
    {
        $this->prepareEventUnit();
        Event::fake([RecordRenamed::class]);

        $this->withinUnit(function (EventUnit $unit): void {
            $record = new RaisingRecord();

            $record->rename('x');
            $this->runListeners($unit, []);

            $this->assertEquals([new RecordRenamed($record->id, 'x')], $unit->batch());
        });
    }

    public function test_many_saves_without_facts_hold_only_the_record_saved_last(): void
    {
        $this->prepareEventUnit();
        $unit = new EventUnit();
        $firstRecord = new RaisingRecord();
        $watched = WeakReference::create($firstRecord);
        $unit->openSlot($firstRecord);

        for ($save = 0; $save < 10_000; $save++) {
            $unit->openSlot(new RaisingRecord());
        }

        unset($firstRecord);
        $unit->closeSlot();

        $this->assertNull($watched->get());
        $this->assertFalse($unit->hasPending());
    }

    public function test_a_transaction_listener_runs_on_drain_and_its_fact_follows_its_siblings(): void
    {
        $this->prepareEventUnit();

        $this->withinUnit(function (EventUnit $unit): void {
            [$first, $second] = [
                new RaisingRecord(),
                new RaisingRecord(),
            ];

            $first->rename('first');
            $second->rename('second');
            $this->runListeners($unit, [RecordRenamed::class => [NotesFirstRename::class.'@handle']]);

            $this->assertEquals(
                [new RecordRenamed($first->id, 'first'), new RecordRenamed($second->id, 'second'), new RecordNoted($first->id)],
                $unit->batch(),
            );
        });
    }

    public function test_a_loop_of_transaction_listeners_stops_at_the_limit_naming_the_chain(): void
    {
        $this->prepareEventUnit();

        $this->withinUnit(function (EventUnit $unit): void {
            new RaisingRecord()->rename('again');
            $chain = array_fill(0, TransactionListenerRunner::CAUSAL_DEPTH_LIMIT + 1, RecordRenamed::class);

            $this->expectExceptionObject(CausalDepthExceeded::along($chain, TransactionListenerRunner::CAUSAL_DEPTH_LIMIT));

            try {
                $this->runListeners($unit, [RecordRenamed::class => [RenamesAgain::class.'@handle']]);
            } finally {
                $this->assertTrue($unit->hasFailed());
            }
        });
    }

    public function test_only_a_model_that_raises_events_registers_the_capture(): void
    {
        $this->prepareEventUnit();
        new RaisingRecord();
        new SelfRecordWriter();
        $dispatcher = Model::getEventDispatcher();

        $this->assertTrue($dispatcher?->hasListeners('eloquent.saved: '.RaisingRecord::class));
        $this->assertFalse($dispatcher?->hasListeners('eloquent.saved: '.SelfRecordWriter::class));
    }

    /**
     * @param  Closure(EventUnit): void  $work
     */
    private function withinUnit(Closure $work): void
    {
        $connection = new RaisingRecord()->getConnection();
        $this->app->make(ActiveEventUnitRegistry::class)->within($connection, $work, new EffectStack());
    }

    /**
     * @param  array<string, list<string>>  $required
     */
    private function runListeners(EventUnit $unit, array $required): void
    {
        $runner = new TransactionListenerRunner(
            new ListenerRegistry($required),
            $this->app,
            $this->app->make(ActiveEventUnitRegistry::class),
            $this->app->make(ReflectorFactory::class),
        );

        $runner->runTransactionListeners($unit);
    }

    public function test_an_inner_commands_required_work_is_done_when_it_returns(): void
    {
        $this->prepareEventUnitLifecycle();
        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();
        $seen = [];

        $unit = $this->ownedEventUnitLifecycle(function () use ($record, &$seen): void {
            $this->within(fn () => $record->rename('first'));
            $seen = $this->activeUnitEventUnitLifecycle()->batch();
        });

        $this->assertEquals([new RecordRenamed($record->id, 'first'), new RecordNoted($record->id)], $seen);
        $this->assertTrue($unit->isReady());
    }

    public function test_a_caught_failure_of_an_inner_command_refuses_the_commit_with_no_facts(): void
    {
        $this->prepareEventUnitLifecycle();
        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();
        $unit = null;
        $caught = '';

        $commit = function () use ($record, &$unit, &$caught): void {
            $this->ownedEventUnitLifecycle(function () use ($record, &$unit, &$caught): void {
                $unit = $this->activeUnitEventUnitLifecycle();
                $record->rename('second');

                try {
                    $this->within(fn () => throw new RuntimeException(self::INNER_FAILURE));
                } catch (RuntimeException $failure) {
                    $caught = $failure->getMessage();
                }
            });
        };

        $this->assertThrows($commit, EventUnitRefused::class);
        $this->assertSame(self::INNER_FAILURE, $caught);
        $this->assertSame([], $unit?->batch());
        $this->assertSame('start', $record->refresh()->name);
    }

    public function test_a_stack_that_throws_after_a_command_rolls_both_back_and_the_next_stack_starts_empty(): void
    {
        $this->prepareEventUnitLifecycle();
        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();
        $stack = $this->app->make(StackTransaction::class);

        $this->assertThrows(fn () => $stack->run(function () use ($record): void {
            $this->within(fn () => $record->rename('second'));

            throw new RuntimeException('the stack failed');
        }), RuntimeException::class);

        $next = $stack->run(fn () => $this->activeUnitEventUnitLifecycle()->batch());

        $this->assertSame('start', $record->refresh()->name);
        $this->assertSame([], $record->takeRaisedEvents());
        $this->assertSame([], $next);
    }

    public function test_a_retried_attempt_keeps_only_the_facts_of_the_attempt_that_commits(): void
    {
        $this->prepareEventUnitLifecycle();
        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();

        $this->assertThrows(fn () => $this->ownedEventUnitLifecycle(function () use ($record): void {
            $record->rename('second');

            throw new RuntimeException('serialization failure');
        }), RuntimeException::class);

        $record->refresh();
        $kept = [];

        $this->ownedEventUnitLifecycle(function () use ($record, &$kept): void {
            $record->rename('third');
            $kept = $this->activeUnitEventUnitLifecycle();
        });

        $this->assertEquals([new RecordRenamed($record->id, 'third')], $kept instanceof EventUnit ? $kept->batch() : []);
    }

    /**
     * Runs the work as the transaction owner would, and answers the unit it ran in.
     *
     * @param  callable(): void  $work
     */
    private function ownedEventUnitLifecycle(callable $work): EventUnit
    {
        $database = $this->app->make(ConnectionInterface::class);
        $unit = null;

        $this->app->make(EventUnitLifecycle::class)->run(
            $database,
            'the test',
            function () use ($work, &$unit): void {
                $unit = $this->activeUnitEventUnitLifecycle();
                $work();
            },
            TransactionSetup::isolated(TransactionIsolation::ReadCommitted),
        );

        return $unit ?? throw new RuntimeException('No unit was open.');
    }

    private function within(callable $work): void
    {
        $this->app->make(EventUnitLifecycle::class)->within($this->app->make(ConnectionInterface::class), $work(...));
    }

    private function activeUnitEventUnitLifecycle(): EventUnit
    {
        return $this->app->make(ActiveEventUnitRegistry::class)->activeFor($this->app->make(ConnectionInterface::class))
            ->getOrThrow(new RuntimeException('No unit is active.'));
    }

    public function test_a_bare_save_fails_naming_the_model_when_writes_outside_commands_are_not_allowed(): void
    {
        $this->prepareRaisedOutsideUnit();
        $this->app->make(OutsideCommandAllowance::class)->forbid();

        $this->expectExceptionObject(RaisedOutsideUnit::for(RaisingRecord::class));

        new RaisingRecord()->rename('bare');
    }

    public function test_a_save_inside_a_unit_passes(): void
    {
        $this->prepareRaisedOutsideUnit();
        $this->app->make(OutsideCommandAllowance::class)->forbid();
        $record = new RaisingRecord();

        $this->withinUnit(function () use ($record): void {

            $record->rename('inside');

            $this->assertTrue($record->exists);
        }, new EffectStack());
    }

    public function test_in_the_tests_a_bare_save_keeps_its_fact_on_the_instance(): void
    {
        $this->prepareRaisedOutsideUnit();
        $record = new RaisingRecord();

        $record->rename('seeded');

        $this->assertEquals([new RecordRenamed($record->id, 'seeded')], $record->takeRaisedEvents());
    }

    public function test_the_transaction_listener_runs_inside_and_the_public_facts_go_out_when_it_returns(): void
    {
        $this->prepareWrapperOwnedUnit();
        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();
        $receivedInside = null;

        $this->command(function () use ($record, &$receivedInside): void {
            $record->rename('first');
            $receivedInside = $this->received;
        });

        $this->assertSame([], $receivedInside);
        $this->assertSame([[RecordRenamed::class, 'first'], [RecordNoted::class]], $this->received);
    }

    public function test_a_refusing_transaction_listener_rolls_back_and_its_refusal_reaches_the_caller(): void
    {
        $this->prepareWrapperOwnedUnit();

        $this->app->instance(
            ListenerRegistry::class,
            new ListenerRegistry([RecordRenamed::class => [RefusesRename::class.'@handle']]),
        );

        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();

        $this->assertThrows(
            fn () => $this->command(fn () => $record->rename('refused')),
            NoteQuotaReached::class,
        );

        $this->assertSame('start', $record->refresh()->name);
        $this->assertSame([], $this->received);
    }

    public function test_a_command_that_throws_sends_no_facts(): void
    {
        $this->prepareWrapperOwnedUnit();
        $record = new RaisingRecord();
        $record->name = 'start';
        $record->save();

        $this->assertThrows(fn () => $this->command(function () use ($record): void {
            $record->rename('first');

            throw new RuntimeException('the command failed');
        }), RuntimeException::class);

        $this->assertSame([], $this->received);
    }

    /**
     * Runs the work as a command's handler would, through the transaction step, the nesting and the release.
     *
     * @param  callable(): void  $work
     */
    private function command(callable $work): void
    {
        $call = CommandCall::of(new StartTaskCommand('task'), 'Tasks', false, null);

        try {
            $this->app->make(CommandNesting::class)->within(
                StartTaskCommand::class,
                fn () => $this->app->make(RunInTransaction::class)->handle($call, function () use ($work): null {
                    $work();

                    return null;
                }),
            );
        } finally {
            $this->app->make(Publication::class)->release();
        }
    }

    public function test_an_insert_if_absent_opens_one_slot_when_it_inserts_and_none_when_the_record_exists(): void
    {
        $this->prepareCaptureSafeWrites();

        $this->withinUnit(function (EventUnit $unit): void {

            $inserted = RaisingRecord::claimOnce(7, 'first');
            $repeated = RaisingRecord::claimOnce(7, 'second');
            $this->drainCaptureSafeWrites($unit);

            $this->assertTrue($inserted->exists);
            $this->assertSame([], $repeated->takeRaisedEvents());
            $this->assertEquals([new RecordRenamed(7, 'first')], $unit->batch());
            $this->assertSame('first', RaisingRecord::query()->findOrFail(7)->name);
        });
    }

    public function test_a_counter_changed_and_saved_is_captured(): void
    {
        $this->prepareCaptureSafeWrites();
        $record = new RaisingRecord();
        $record->name = 'counted';
        $record->save();

        $this->withinUnit(function (EventUnit $unit) use ($record): void {
            $record->countVisit();
            $this->drainCaptureSafeWrites($unit);

            $this->assertSame(1, $record->refresh()->times);
            $this->assertEquals([new RecordRenamed($record->id, 'counted')], $unit->batch());
        });
    }

    private function drainCaptureSafeWrites(EventUnit $unit): void
    {
        new TransactionListenerRunner(
            new ListenerRegistry(),
            $this->app,
            $this->app->make(ActiveEventUnitRegistry::class),
            $this->app->make(ReflectorFactory::class),
        )->runTransactionListeners($unit);
    }

    /**
     * The setup the CommandEventsAfterCommit cases share.
     */
    private function prepareCommandEventsAfterCommit(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));
        $database = $this->app->make(ConnectionInterface::class);

        $this->app->make(Dispatcher::class)->listen(
            NoteAudited::class,
            function () use ($database): void {
                $this->receivedAt[] = $database->transactionLevel();
            },
        );
    }

    /**
     * The setup the Publication cases share.
     */
    private function preparePublication(): void
    {
        $this->createRaisingRecords();
        $this->app->instance(ListenerRegistry::class, new ListenerRegistry());
    }

    /**
     * Puts a sink that keeps the failures in place of the recorder, its first reports failing, for a publication
     * built from now on.
     */
    private function keptFailures(int $failingReports = 0): KeptListenerFailureSink
    {
        $recorder = new KeptListenerFailureSink($failingReports);
        $this->app->instance(CommittedListenerFailureReporter::class, $recorder);
        $this->app->forgetInstance(Publication::class);

        return $recorder;
    }

    /**
     * The setup the EventHold cases share.
     */
    private function prepareEventHold(): void
    {
        $this->createRaisingRecords();
        $required = [RecordRenamed::class => [NotesFirstRename::class.'@handle']];
        $this->app->instance(ListenerRegistry::class, new ListenerRegistry($required));
    }

    /**
     * The setup the EventUnit cases share.
     */
    private function prepareEventUnit(): void
    {
        $this->createRaisingRecords();
    }

    /**
     * The setup the EventUnitLifecycle cases share.
     */
    private function prepareEventUnitLifecycle(): void
    {
        $this->createRaisingRecords();
        $required = [RecordRenamed::class => [NotesFirstRename::class.'@handle']];
        $this->app->instance(ListenerRegistry::class, new ListenerRegistry($required));
    }

    /**
     * The setup the RaisedOutsideUnit cases share.
     */
    private function prepareRaisedOutsideUnit(): void
    {
        $this->createRaisingRecords();
    }

    /**
     * The setup the WrapperOwnedUnit cases share.
     */
    private function prepareWrapperOwnedUnit(): void
    {
        $this->createRaisingRecords();
        $required = [RecordRenamed::class => [NotesFirstRename::class.'@handle']];
        $this->app->instance(ListenerRegistry::class, new ListenerRegistry($required));
        $dispatcher = $this->app->make(Dispatcher::class);
        $dispatcher->listen(RecordRenamed::class, fn (RecordRenamed $renamed) => $this->received[] = [RecordRenamed::class, $renamed->name]);
        $dispatcher->listen(RecordNoted::class, fn () => $this->received[] = [RecordNoted::class]);
    }

    /**
     * The setup the CaptureSafeWrites cases share.
     */
    private function prepareCaptureSafeWrites(): void
    {
        $this->createRaisingRecords();
    }

    /**
     * The table the raising fixture models write, with the counter one of them keeps, made fresh for the test and
     * dropped when it ends, since these tests commit.
     */
    private function createRaisingRecords(): void
    {
        Schema::dropIfExists('raising_rows');

        Schema::create('raising_rows', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->integer('times')->default(0);
            $table->timestamps();
        });

        $this->beforeApplicationDestroyed(fn () => Schema::dropIfExists('raising_rows'));
    }
}
