<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\FillProcessLine\FillProcessLineCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ProcessMovedUp;
use App\Engine\Shell\Listeners\FillRaisedProcessLine;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\MovesCommandsToBackground;

#[CommandTest(FillProcessLineCommand::class)]
#[ListenerTest(FillRaisedProcessLine::class)]
final class FillProcessLineTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_waiting_processes_start_at_once_when_the_limit_is_raised(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();

        $this->startProcess();
        $second = $this->startProcess();
        $third = $this->startProcess();

        $this->assertSame(ProcessStatus::Queued, $this->statusOf($second));

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 2));

        $this->assertSame(ProcessStatus::Running, $this->statusOf($second));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($third));
    }

    public function test_a_process_reports_that_it_moved_up_when_one_before_it_starts(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();

        $this->startProcess();
        $this->startProcess();

        $last = $this->startProcess();

        $this->recordEvents();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 2));
        $this->dispatch(new FillProcessLineCommand());

        $this->assertRaised(
            ProcessMovedUp::class,
            static fn (ProcessMovedUp $event): bool => $event->processId === $last->id,
        );
    }

    private function statusOf(ProcessResource $process): ProcessStatus
    {
        return Process::query()->findOrFail($process->id)->status;
    }
}
