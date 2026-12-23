<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Actors\Contracts\Actor;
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
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Listeners\StopProcessesOfEndedRun;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use App\Engine\States\Enums\HookType;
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

    public function test_the_run_of_a_subagent_on_the_users_machine_stays_open_while_its_processes_wait_or_run(): void
    {
        $run = $this->enterTurnOnUserMachine($this->actor());
        $running = $this->startProcess();
        $queued = $this->startProcess();

        $this->dispatch(new RecordHookCallCommand($run->id, HookCall::ofHookType(HookType::SessionEnded), HookResponse::neutral()));

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertNotContains($this->statusOf($running), [ProcessStatus::Stopped, ProcessStatus::Finished]);
        $this->assertNotContains($this->statusOf($queued), [ProcessStatus::Stopped, ProcessStatus::Finished]);
    }

    public function test_the_run_of_a_subagent_on_the_users_machine_ends_with_the_turn_that_leaves_nothing_running(): void
    {
        $run = $this->enterTurnOnUserMachine($this->actor());
        $process = $this->startProcess();
        $this->dispatch(new FinishProcessCommand($process->id, FinishProcessData::new(0, 'passed')));

        $this->dispatch(new RecordHookCallCommand($run->id, HookCall::ofHookType(HookType::SessionEnded), HookResponse::neutral()));

        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_ended);
    }

    public function test_a_run_that_ends_between_two_turns_leaves_no_process(): void
    {
        $run = $this->enterTurnOnUserMachine($this->actor());
        $process = $this->startProcess();
        $this->dispatch(new RecordHookCallCommand($run->id, HookCall::ofHookType(HookType::SessionEnded), HookResponse::neutral()));

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertSame(ProcessStatus::Stopped, $this->statusOf($process));
    }

    public function test_a_process_that_waited_for_its_place_starts_after_the_turn_that_asked_for_it(): void
    {
        $actor = $this->actor();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $run = $this->enterTurnOnUserMachine($actor);
        $first = $this->startProcess();
        $waiting = $this->startProcess();

        $this->dispatch(new RecordHookCallCommand($run->id, HookCall::ofHookType(HookType::SessionEnded), HookResponse::neutral()));

        $queue = $this->domain(TerminalProcessQueue::class);
        $queue->take($actor->actorId(), [], []);

        $this->dispatch(new FinishProcessCommand($first->id, FinishProcessData::new(0, 'passed')));

        $this->assertSame(ProcessStatus::Running, $this->statusOf($waiting));
        $this->assertSame($waiting->id, $queue->take($actor->actorId(), [], [])->starts[0]->process);
    }

    public function test_a_subagent_on_the_users_machine_that_is_stopped_leaves_no_process_of_any_turn(): void
    {
        $actor = $this->actor();
        $first = $this->enterTurnOnUserMachine($actor);
        $earlier = $this->startProcess();

        $this->dispatch(new RecordHookCallCommand($first->id, HookCall::ofHookType(HookType::SessionEnded), HookResponse::neutral()));

        $second = $this->enterTurnOnUserMachine($actor);
        $later = $this->startProcess();

        $this->dispatch(new EndDriverRunCommand($second->id));

        $this->assertSame(ProcessStatus::Stopped, $this->statusOf($earlier));
        $this->assertSame(ProcessStatus::Stopped, $this->statusOf($later));
    }

    /**
     * Starts a turn of the actor as a subagent on the user's own machine, and works in it.
     */
    private function enterTurnOnUserMachine(Actor $actor): DriverRunResource
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $actor->actorId(),
            'chat',
            DriverRun::hashOf(Str::random()),
            StreamJsonDriver::class,
            DriverRunType::Terminal,
        ));

        $this->domain(CurrentRun::class)->enter($run);

        return $run;
    }

    /**
     * How the process is now.
     */
    private function statusOf(ProcessResource $process): ProcessStatus
    {
        return Process::query()->findOrFail($process->id)->status;
    }

    public function test_a_containers_process_can_outlive_its_drivers_turn(): void
    {
        $this->workingAgent();
        $process = $this->startProcess();

        $this->dispatch(new EndDriverRunCommand($process->runId));

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);
    }
}
