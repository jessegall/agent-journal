<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Bus\Exceptions\NestedCommandRefused;
use App\Engine\Domains\IsolationLevel;
use App\Engine\Domains\LimitedConnection;
use App\Engine\Domains\SharedServices;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Enums\RecordedType;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\BoxResource;
use Tests\Engine\Fixtures\BoxRootState;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\Fixtures\FailAfterStockingCommand;
use Tests\Engine\Fixtures\LabelBoxCommand;
use Tests\Engine\Fixtures\LabelBoxData;
use Tests\Engine\Fixtures\LabelOwnBoxCommand;
use Tests\Engine\Fixtures\NestCommand;
use Tests\Engine\Fixtures\SealBoxLabelCommand;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Engine\Fixtures\StockBoxesTogetherCommand;
use Tests\Engine\Fixtures\StockBoxesTogetherHandler;
use Tests\Engine\Fixtures\StockThenFailTogetherCommand;
use Tests\Engine\Fixtures\StockTwoBoxesCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Throwable;

#[TestSubject(CommandBus::class)]
final class CommandBusTest extends TestDomainTestCase
{
    public function test_a_listener_that_fails_keeps_none_of_the_other_collected_messages_from_being_sent(): void
    {
        $this->actor();

        Event::listen(BoxStocked::class, static function (BoxStocked $event): void {
            if ($event->label === 'First') {
                throw new LogicException('The first listener fails.');
            }
        });

        $this->assertThrows(fn () => $this->dispatch(new StockTwoBoxesCommand()), LogicException::class);

        $this->assertSame(['First', 'Second'], Box::query()->orderBy('label')->pluck('label')->all());
    }

    public function test_a_second_listener_that_fails_is_reported_while_the_first_failure_is_thrown(): void
    {
        $this->actor();

        Exceptions::fake();

        $this->failBothListeners(new LogicException('The first listener fails.'));

        $this->assertThrows(fn () => $this->dispatch(new StockTwoBoxesCommand()), LogicException::class);

        Exceptions::assertReported(RuntimeException::class);
        Exceptions::assertReportedCount(1);
    }

    public function test_a_failure_behind_a_refusal_is_reported_while_the_refusal_is_thrown(): void
    {
        $this->actor();

        Exceptions::fake();

        $this->failBothListeners(SettingRefused::undeclared('nothing.here'));

        $this->assertThrows(fn () => $this->dispatch(new StockTwoBoxesCommand()), SettingRefused::class);

        Exceptions::assertReported(RuntimeException::class);
        Exceptions::assertReportedCount(1);
    }

    public function test_a_handler_runs_and_its_model_comes_back_as_its_resource(): void
    {
        $this->recordEvents();

        $collection = $this->dispatch(new StockBoxCommand('Fiction'));

        $this->assertInstanceOf(BoxResource::class, $collection);

        $this->assertDatabaseHas('engine_boxes', [
            'id' => $collection->id,
            'label' => 'Fiction',
        ]);

        $this->assertRaised(BoxStocked::class);
    }

    public function test_a_bus_a_program_keeps_from_round_to_round_still_runs_commands_and_sends_their_events(): void
    {
        $kept = $this->app->make(CommandBus::class);

        $this->app->make(SharedServices::class)->forget();

        $this->recordEvents();

        $kept->dispatch(new StockBoxCommand('Fiction'));
        $kept->dispatchAfterCommit(new StockBoxCommand('History'));

        $this->assertRaisedTimes(BoxStocked::class, 2);
    }

    public function test_a_command_whose_record_others_keep_changing_rests_and_is_done_again_and_locks_nothing_before(): void
    {
        Sleep::fake();

        $queries = [];
        $tries = 0;

        $this->outsideTestTransaction(function () use (&$queries, &$tries): void {
            $box = $this->dispatch(new StockBoxCommand('Fiction'));
            $other = DB::connectUsing('other_request', DB::connection()->getConfig());

            Box::updating(static function (Box $updated) use (&$tries, $other): void {
                $tries++;

                if ($tries < 4) {
                    $other->table('engine_boxes')->where('id', $updated->id)->update(['label' => "Changed {$tries} times"]);
                }
            });

            DB::listen(static function (QueryExecuted $query) use (&$queries): void {
                $queries[] = $query->sql;
            });

            $this->dispatch(new LabelBoxCommand($box->id, LabelBoxData::from(['label' => 'History'])));

            $this->assertSame('History', Box::query()->findOrFail($box->id)->label);

            $other->disconnect();
        });

        $this->assertSame(4, $tries);

        Sleep::assertSleptTimes(3);

        $this->assertSame([], preg_grep('/advisory|for (no key )?update|for share/i', $queries));
    }

    public function test_a_command_the_database_ends_in_a_deadlock_is_done_again(): void
    {
        Sleep::fake();

        $tries = 0;
        $lines = $this->journal->recordChains();

        $this->outsideTestTransaction(function () use (&$tries): void {
            $box = $this->dispatch(new StockBoxCommand('Fiction'));

            Box::updating(static function () use (&$tries): void {
                $tries++;

                if ($tries === 1) {
                    DB::statement('do $$ begin raise exception using errcode = \'40P01\'; end $$');
                }
            });

            $this->dispatch(new LabelBoxCommand($box->id, LabelBoxData::from(['label' => 'History'])));

            $this->assertSame('History', Box::query()->findOrFail($box->id)->label);
        });

        $this->assertSame(2, $tries);

        // A recording says so too, and holds no refusal.
        $types = array_column($lines->added, 'type');
        $again = array_find($lines->added, self::isDoneAgain(...));

        $this->assertSame([LabelBoxCommand::class, 2], [$again->class, $again->values['tries']]);
        $this->assertNotContains(RecordedType::Refusal, $types);
    }

    public function test_a_command_held_against_all_it_read_is_done_again_when_another_adds_a_row_beside_it(): void
    {
        $tries = $this->triesBesideAnother(
            static fn (string $boxId, LabelBoxData $label): Command => new LabelBoxCommand($boxId, $label),
        );

        $this->assertSame(2, $tries);
    }

    public function test_a_command_that_changes_its_own_rows_is_done_once_when_another_adds_a_row_beside_it(): void
    {
        $tries = $this->triesBesideAnother(
            static fn (string $boxId, LabelBoxData $label): Command => new LabelOwnBoxCommand($boxId, $label),
        );

        $this->assertSame(1, $tries);
    }

    public function test_a_command_that_is_done_again_seals_its_key_once_and_keeps_it(): void
    {
        $secrets = $this->fakeSecrets();

        $tries = $this->triesBesideAnother(
            static fn (string $boxId): Command => new SealBoxLabelCommand($boxId),
        );

        $this->assertSame(2, $tries);
        $this->assertSame(1, $secrets->count());
    }

    public function test_a_refused_command_leaves_no_sealed_key(): void
    {
        $secrets = $this->fakeSecrets();
        $box = $this->dispatch(new StockBoxCommand('Fiction'));

        $this->assertThrows(fn () => $this->dispatch(new SealBoxLabelCommand($box->id, true)), RuntimeException::class);

        $this->assertSame(0, $secrets->count());
    }

    public function test_a_failing_handler_rolls_back_and_sends_nothing(): void
    {
        $this->recordEvents();

        $this->assertThrows(fn () => $this->dispatch(new FailAfterStockingCommand()), RuntimeException::class);

        $this->assertDatabaseCount('engine_boxes', 0);
        $this->assertNotRaised(BoxStocked::class);
    }

    public function test_a_yielded_command_runs_after_the_one_that_yielded_it(): void
    {
        $first = $this->dispatch(new StockTwoBoxesCommand());

        $this->assertSame('First', $first->label);
        $this->assertDatabaseHas('engine_boxes', ['label' => 'Second']);
    }

    public function test_a_state_of_the_acting_actor_refuses_a_command_before_it_runs(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new PushRootStatesCommand($actorId));

        $refused = new StockBoxCommand(BoxRootState::REFUSED_LABEL);

        $this->assertThrows(
            fn () => $this->dispatch($refused),
            CommandRefusedByState::class,
            BoxRootState::REFUSED_LABEL,
        );

        $this->assertDatabaseCount('engine_boxes', 0);
    }

    public function test_a_command_dispatched_inside_another_is_refused(): void
    {
        $this->assertThrows(fn () => $this->dispatch(new NestCommand()), NestedCommandRefused::class);

        $this->assertDatabaseCount('engine_boxes', 0);
    }

    public function test_an_atomic_command_runs_what_it_dispatches_at_once_and_gets_each_result_back(): void
    {
        $this->actor();

        $second = $this->dispatch(new StockBoxesTogetherCommand());

        $this->assertSame(StockBoxesTogetherHandler::labelAfter('First'), $second->label);
        $this->assertDatabaseCount('engine_boxes', 2);
    }

    public function test_the_events_of_an_atomic_command_go_out_once_after_its_commit(): void
    {
        $this->actor();

        $this->recordEvents();

        $this->dispatch(new StockBoxesTogetherCommand());

        $this->assertRaisedTimes(BoxStocked::class, 2);
    }

    public function test_a_failing_command_inside_an_atomic_one_rolls_back_every_one_before_it(): void
    {
        $this->recordEvents();

        $this->actor();

        $this->assertThrows(fn () => $this->dispatch(new StockThenFailTogetherCommand()), RuntimeException::class);

        $this->assertDatabaseCount('engine_boxes', 0);
        $this->assertNotRaised(BoxStocked::class);
    }

    /**
     * How often the command that labels a box is done, while another request reads the boxes and stocks one more.
     *
     * @param  Closure(string, LabelBoxData): Command<*>  $commandFor
     */
    private function triesBesideAnother(Closure $commandFor): int
    {
        Sleep::fake();

        $tries = 0;

        $this->outsideTestTransaction(function () use (&$tries, $commandFor): void {
            $box = $this->dispatch(new StockBoxCommand('Fiction'));
            $other = DB::connectUsing('other_request', DB::connection()->getConfig());

            Box::updating(static function () use (&$tries, $other): void {
                $tries++;

                if ($tries === 1) {
                    self::stockMeanwhile($other);
                }
            });

            $this->dispatch($commandFor($box->id, LabelBoxData::from(['label' => 'History'])));

            $other->disconnect();
        });

        return $tries;
    }

    private static function isDoneAgain(RecordedMessageData $line): bool
    {
        return $line->type === RecordedType::DoneAgain;
    }

    /**
     * Reads the boxes and adds one, in a transaction of another request that is held against what it read.
     */
    #[WritesRecords('a box another request adds in the middle of a command, on a connection of its own')]
    private static function stockMeanwhile(LimitedConnection $other): void
    {
        $other->transactionAgainst(IsolationLevel::RowsRead, static function () use ($other): void {
            $other->table('engine_boxes')->limit(10)->get();
            $other->table('engine_boxes')->insert(['id' => (string) Str::ulid(), 'label' => 'Travel']);
        });
    }

    /**
     * Fails the listener of the first box with the given failure, and that of the second box with one of its own.
     */
    private function failBothListeners(Throwable $first): void
    {
        Event::listen(BoxStocked::class, static function (BoxStocked $event) use ($first): void {
            throw $event->label === 'First' ? $first : new RuntimeException('The second listener fails.');
        });
    }
}
