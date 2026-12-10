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
}
