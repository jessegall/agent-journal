<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Exceptions\NestedCommandRefused;
use App\Engine\Testing\Attributes\EngineTest;
use EngineTests\Fixtures\BoxResource;
use EngineTests\Fixtures\BoxStocked;
use EngineTests\Fixtures\FailAfterStockingCommand;
use EngineTests\Fixtures\NestCommand;
use EngineTests\Fixtures\StockBoxCommand;
use EngineTests\Fixtures\StockBoxesTogetherCommand;
use EngineTests\Fixtures\StockThenFailTogetherCommand;
use EngineTests\Fixtures\StockTwoBoxesCommand;
use RuntimeException;

#[EngineTest(CommandBus::class)]
final class CommandBusTest extends TestDomainTestCase
{
    public function test_a_handler_runs_and_its_model_comes_back_as_its_resource(): void
    {
        $this->recordEvents();

        $collection = $this->dispatch(new StockBoxCommand('Fiction'));

        $this->assertInstanceOf(BoxResource::class, $collection);
        $this->assertDatabaseHas('engine_boxes', ['id' => $collection->id, 'label' => 'Fiction']);
        $this->assertRaised(BoxStocked::class);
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

    public function test_a_command_dispatched_inside_another_is_refused(): void
    {
        $this->assertThrows(fn () => $this->dispatch(new NestCommand()), NestedCommandRefused::class);

        $this->assertDatabaseCount('engine_boxes', 0);
    }

    public function test_atomic_steps_run_their_commands_at_once_and_get_each_response_back(): void
    {
        $this->actor();
        $second = $this->dispatch(new StockBoxesTogetherCommand());

        $this->assertSame('After First', $second->label);
        $this->assertDatabaseCount('engine_boxes', 2);
    }

    public function test_a_failing_atomic_step_rolls_back_every_step_before_it(): void
    {
        $this->recordEvents();

        $this->actor();
        $this->assertThrows(fn () => $this->dispatch(new StockThenFailTogetherCommand()), RuntimeException::class);

        $this->assertDatabaseCount('engine_boxes', 0);
        $this->assertNotRaised(BoxStocked::class);
    }
}
