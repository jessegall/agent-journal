<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Listeners\StopProcessesOfEndedRun;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Illuminate\Support\Str;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\ListenerTest;

#[ListenerTest(StopProcessesOfEndedRun::class)]
final class StopProcessesOfEndedRunTest extends AgentContainerTestCase
{
    public function test_a_closed_terminal_leaves_no_running_process_or_waiting_start(): void
    {
        $actorId = $this->actor()->actorId();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $run = $this->dispatch(new CreateDriverRunCommand(
            $actorId,
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            workingFolder: None::create(),
        ));

        $this->domain(CurrentRun::class)->enter($run);

        $running = $this->startProcess();
        $queued = $this->startProcess();

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($running->id)->status);
        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($queued->id)->status);
        $this->assertSame([], $this->domain(TerminalProcessQueue::class)->take($actorId, [], [])->starts);
    }

    public function test_a_shell_call_whose_end_a_killed_driver_never_reported_is_finished(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $call = new HookCall(
            'PreToolUse',
            ['tool_use_id' => 'call-1'],
            ToolType::Shell,
            shellCall: new Some(new ShellCall('echo hello')),
        );

        $recorded = $call->withHookId((string) Str::ulid());

        $this->dispatch(new RecordHookCallCommand($runId, $recorded, HookResponse::neutral()));

        $process = Process::query()->where('run_id', $runId)->sole();

        $this->assertSame(ProcessStatus::Running, $process->status);

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertSame(ProcessStatus::Finished, $process->refresh()->status);
        $this->assertSame(__('core.engine.shell.unreported_end'), $process->output->get());
    }

    public function test_a_containers_process_can_outlive_its_drivers_turn(): void
    {
        $this->workingAgent();
        $process = $this->startProcess();

        $this->dispatch(new EndDriverRunCommand($process->runId));

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);
    }
}
