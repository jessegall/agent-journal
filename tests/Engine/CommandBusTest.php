<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Bus\Exceptions\NestedCommandRefused;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Sleep;
use LogicException;
use RuntimeException;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\BoxResource;
use Tests\Engine\Fixtures\BoxRootState;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\Fixtures\FailAfterStockingCommand;
use Tests\Engine\Fixtures\LabelBoxCommand;
use Tests\Engine\Fixtures\LabelBoxData;
use Tests\Engine\Fixtures\NestCommand;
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
     * Fails the listener of the first box with the given failure, and that of the second box with one of its own.
     */
    private function failBothListeners(Throwable $first): void
    {
        Event::listen(BoxStocked::class, static function (BoxStocked $event) use ($first): void {
            throw $event->label === 'First' ? $first : new RuntimeException('The second listener fails.');
        });
    }

    /**
     * Does the work in transactions of its own, as a request does, and leaves nothing behind.
     *
     * @param  Closure(): void  $work
     */
    #[WritesRecords('the tables of the trial domain, which exist outside the transaction of a test for a moment')]
    private function outsideTestTransaction(Closure $work): void
    {
        DB::commit();

        try {
            $work();
        } finally {
            Box::flushEventListeners();

            Schema::drop('engine_books');
            Schema::drop('engine_boxes');

            DB::table('bus_outbox')->delete();

            DB::beginTransaction();
        }
    }
}
