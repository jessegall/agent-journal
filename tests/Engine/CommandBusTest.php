<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Bus\Exceptions\NestedCommandRefused;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use LogicException;
use RuntimeException;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\BoxResource;
use Tests\Engine\Fixtures\BoxRootState;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\Fixtures\FailAfterStockingCommand;
use Tests\Engine\Fixtures\NestCommand;
use Tests\Engine\Fixtures\StockBoxAloneCommand;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Engine\Fixtures\StockBoxesTogetherCommand;
use Tests\Engine\Fixtures\StockBoxesTogetherHandler;
use Tests\Engine\Fixtures\StockThenFailTogetherCommand;
use Tests\Engine\Fixtures\StockTwoBoxesCommand;
use Tests\Support\Attributes\TestSubject;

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

    public function test_a_command_that_runs_alone_takes_its_lock_before_its_handler_writes(): void
    {
        $queries = [];

        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->dispatch(new StockBoxAloneCommand('Fiction'));

        $lockAt = array_key_first(array_filter($queries, self::takesLock(...)));
        $insertAt = array_key_first(array_filter($queries, self::insertsBox(...)));

        $this->assertNotNull($lockAt);
        $this->assertLessThan($insertAt, $lockAt);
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
     * Whether the query takes a transaction lock.
     */
    private static function takesLock(string $sql): bool
    {
        return str_contains($sql, 'pg_advisory_xact_lock');
    }

    /**
     * Whether the query writes a box.
     */
    private static function insertsBox(string $sql): bool
    {
        return str_starts_with($sql, 'insert into "engine_boxes"');
    }
}
