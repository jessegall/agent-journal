<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Listeners\FillRaisedProcessLine;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\MovesCommandsToBackground;

#[ListenerTest(FillRaisedProcessLine::class)]
final class FillRaisedProcessLineTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_waiting_processes_start_at_once_when_the_limit_is_raised(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();

        $this->startProcess();
        $second = $this->startProcess();
        $third = $this->startProcess();

        $this->assertSame(ProcessStatus::Queued, Process::query()->findOrFail($second->id)->status);

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 2));

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($second->id)->status);
        $this->assertSame(ProcessStatus::Queued, Process::query()->findOrFail($third->id)->status);
    }
}
