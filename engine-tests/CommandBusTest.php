<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Exceptions\NestedCommandRefused;
use App\Engine\Testing\Attributes\EngineTest;
use EngineTests\Fixtures\FailAfterStockingCommand;
use EngineTests\Fixtures\NestCommand;
use EngineTests\Fixtures\ShelfResource;
use EngineTests\Fixtures\ShelfStocked;
use EngineTests\Fixtures\StockShelfCommand;
use EngineTests\Fixtures\StockShelvesTogetherCommand;
use EngineTests\Fixtures\StockThenFailTogetherCommand;
use EngineTests\Fixtures\StockTwoShelvesCommand;
use RuntimeException;

#[EngineTest(CommandBus::class)]
final class CommandBusTest extends TestDomainTestCase
{
    public function test_a_handler_runs_and_its_model_comes_back_as_its_resource(): void
    {
        $this->recordEvents();

        $shelf = $this->dispatch(new StockShelfCommand($this->actor()->getKey(), 'Fiction'));

        $this->assertInstanceOf(ShelfResource::class, $shelf);
        $this->assertDatabaseHas('engine_shelves', ['id' => $shelf->id, 'label' => 'Fiction']);
        $this->assertRaised(ShelfStocked::class);
    }

    public function test_a_failing_handler_rolls_back_and_sends_nothing(): void
    {
        $this->recordEvents();

        $this->assertThrows(fn () => $this->dispatch(new FailAfterStockingCommand($this->actor()->getKey())), RuntimeException::class);

        $this->assertDatabaseCount('engine_shelves', 0);
        $this->assertNotRaised(ShelfStocked::class);
    }

    public function test_a_yielded_command_runs_after_the_one_that_yielded_it(): void
    {
        $first = $this->dispatch(new StockTwoShelvesCommand($this->actor()->getKey()));

        $this->assertSame('First', $first->label);
        $this->assertDatabaseHas('engine_shelves', ['label' => 'Second']);
    }

    public function test_a_command_dispatched_inside_another_is_refused(): void
    {
        $this->assertThrows(fn () => $this->dispatch(new NestCommand($this->actor()->getKey())), NestedCommandRefused::class);

        $this->assertDatabaseCount('engine_shelves', 0);
    }

    public function test_atomic_steps_run_their_commands_at_once_and_get_each_answer_back(): void
    {
        $second = $this->dispatch(new StockShelvesTogetherCommand($this->actor()->getKey()));

        $this->assertSame('After First', $second->label);
        $this->assertDatabaseCount('engine_shelves', 2);
    }

    public function test_a_failing_atomic_step_rolls_back_every_step_before_it(): void
    {
        $this->recordEvents();

        $this->assertThrows(fn () => $this->dispatch(new StockThenFailTogetherCommand($this->actor()->getKey())), RuntimeException::class);

        $this->assertDatabaseCount('engine_shelves', 0);
        $this->assertNotRaised(ShelfStocked::class);
    }
}
