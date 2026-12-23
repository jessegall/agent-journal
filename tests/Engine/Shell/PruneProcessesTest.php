<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\PruneProcesses\PruneProcessesCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Events\ProcessesPruned;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(PruneProcessesCommand::class)]
final class PruneProcessesTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_the_ended_processes_go_and_are_named_and_one_that_runs_is_kept(): void
    {
        $chatId = $this->workingChat();
        $endedId = $this->commandIn($chatId, 'call-1');
        $runningId = $this->commandIn($chatId, 'call-2');

        $this->dispatch(new FinishProcessCommand($endedId, FinishProcessData::new(0)));
        $this->recordEvents();

        $this->dispatch(new PruneProcessesCommand([$endedId, $runningId]));

        $this->assertSame([$runningId], Process::query()->pluck('id')->all());
        $this->assertRaised(
            ProcessesPruned::class,
            static fn (ProcessesPruned $event): bool => $event->processIds === [$endedId],
        );
    }

    public function test_nothing_is_told_when_none_of_the_processes_ended(): void
    {
        $runningId = $this->commandIn($this->workingChat(), 'call-1');

        $this->recordEvents();
        $this->dispatch(new PruneProcessesCommand([$runningId]));

        $this->assertNotRaised(ProcessesPruned::class);
    }
}
