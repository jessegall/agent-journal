<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FillProcessLine\FillProcessLineCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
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

    public function test_one_whose_work_runs_elsewhere_and_one_that_only_waits_start_at_once_and_hold_no_place(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();

        $external = CreateBackgroundProcessData::new(
            'Tests on the server',
            'ssh box ./test',
            ProcessType::Test,
            isExternal: true,
        );
        $waiting = CreateBackgroundProcessData::new('Wait for the release', 'gh run watch', ProcessType::Wait);

        foreach ([$external, $waiting] as $data) {
            $started = $this->dispatch(new CreateBackgroundProcessCommand($data));

            $this->assertSame(ProcessStatus::Running, $this->statusOf($started));
        }

        $this->assertSame(ProcessStatus::Running, $this->statusOf($this->startProcess()));

        $queued = $this->startProcess();
        $late = $this->dispatch(new CreateBackgroundProcessCommand($external));

        $this->assertSame(ProcessStatus::Queued, $this->statusOf($queued));
        $this->assertSame(ProcessStatus::Running, $this->statusOf($late));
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

    public function test_one_short_process_runs_beside_the_long_ones_and_the_next_waits_for_it_alone(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();

        $long = $this->startProcess();
        $nextLong = $this->startProcess();
        $short = $this->startShortProcess();
        $nextShort = $this->startShortProcess();

        $this->assertSame(ProcessStatus::Running, $this->statusOf($short));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($nextShort));
        $this->assertSame(1, Process::query()->findOrFail($nextShort->id)->queuePosition());

        $this->recordEnd($short, 0);

        $this->assertSame(ProcessStatus::Running, $this->statusOf($nextShort));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($nextLong));

        $this->recordEnd($long, 0);

        $this->assertSame(ProcessStatus::Running, $this->statusOf($nextLong));
    }

    private function startShortProcess(): ProcessResource
    {
        $data = CreateBackgroundProcessData::new('one file', 'npm test', ProcessType::Test, isShort: true);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }

    private function statusOf(ProcessResource $process): ProcessStatus
    {
        return Process::query()->findOrFail($process->id)->status;
    }
}
