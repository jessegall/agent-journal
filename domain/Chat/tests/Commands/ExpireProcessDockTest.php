<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\ExpireProcessDock\ExpireProcessDockCommand;
use Domain\Chat\Jobs\CloseWellEndedProcessDock;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Facades\Queue;

#[Tests(ExpireProcessDockCommand::class)]
final class ExpireProcessDockTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_command_that_ended_well_has_its_cards_closed_five_seconds_later(): void
    {
        Queue::fake();

        $processId = $this->commandIn($this->dockChat(), 'call-1');

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::from([
            'output' => '',
            'exitCode' => 0,
        ])));

        $this->dispatch(new ExpireProcessDockCommand($processId));

        Queue::assertPushed(CloseWellEndedProcessDock::class, static fn (CloseWellEndedProcessDock $job): bool => $job->delay === 5);
    }

    public function test_a_command_that_failed_keeps_its_cards(): void
    {
        Queue::fake();

        $processId = $this->commandIn($this->dockChat(), 'call-2');

        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::from([
            'output' => '',
            'exitCode' => 2,
        ])));

        $this->dispatch(new ExpireProcessDockCommand($processId));

        Queue::assertNotPushed(CloseWellEndedProcessDock::class);
    }
}
