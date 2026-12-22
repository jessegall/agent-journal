<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\StreamJsonDriver;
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
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\MoveProcessToBackground\MoveProcessToBackgroundCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(CreateBackgroundProcessCommand::class)]
final class CreateBackgroundProcessTest extends AgentContainerTestCase
{
    use SeedsAccounts;

    /**
     * The command.
     */
    private const string COMMAND = 'npm test';

    public function test_the_agent_gets_a_running_process_for_its_command(): void
    {
        $actorId = $this->workingAgent();

        $this->recordEvents();

        $started = $this->startProcess(self::COMMAND);

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame([$actorId, self::COMMAND, ProcessStatus::Running], [
            $process->actor_id,
            $process->command,
            $process->status,
        ]);

        $this->assertRaised(
            ProcessCreated::class,
            static fn (ProcessCreated $created): bool => $created->processId === $started->id,
        );
    }

    public function test_a_process_belongs_to_the_run_that_requested_it_and_not_to_a_newer_one(): void
    {
        $actorId = $this->workingAgent();
        $askingRun = DriverRun::query()->issuedToken('run-token')->firstOrFail();

        $this->dispatch(new CreateDriverRunCommand($actorId, 'newer', DriverRun::hashOf('newer-token'), StreamJsonDriver::class, workingFolder: None::create()));

        $started = $this->startProcess();

        $this->assertSame($askingRun->id, Process::query()->findOrFail($started->id)->run_id);
    }

    public function test_one_shared_slot_runs_three_actors_processes_in_order(): void
    {
        Queue::fake([ReplyToNotice::class]);

        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $first = $this->startProcess();
        $second = $this->startTerminalProcess('second');
        $third = $this->startTerminalProcess('third');

        $read = $this->domain(ProcessReader::class);
        $terminalWork = $this->domain(TerminalProcessQueue::class);

        $this->assertSame(ProcessStatus::Running, $first->status);
        $this->assertSame(ProcessStatus::Queued, $second->status);
        $this->assertSame(ProcessStatus::Queued, $third->status);
        $this->assertSame(1, $read->read($second->id, 10)->queuePosition);
        $this->assertSame(2, $read->read($third->id, 10)->queuePosition);
        $this->assertTrue($terminalWork->take($second->actorId, [], [])->isEmpty());
        $this->assertTrue($terminalWork->take($third->actorId, [], [])->isEmpty());

        $this->travelTo(now()->addMinutes(5)->startOfSecond());
        $this->dispatch(new FinishProcessCommand($first->id, FinishProcessData::new(0, 'passed')));

        $running = $read->read($second->id, 10);

        $this->assertSame(ProcessStatus::Running, $running->process->status);
        $this->assertTrue($running->process->startedAt->isEmpty());
        $this->assertSame($second->id, $terminalWork->take($second->actorId, [], [])->starts[0]->process);
        $this->assertSame(1, $read->read($third->id, 10)->queuePosition);
        $this->assertTrue($terminalWork->take($third->actorId, [], [])->isEmpty());

        $this->travel(10)->seconds();
        $signal = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp());
        $this->dispatch(new RecordShellSegmentSignalCommand($second->id, $signal));
        $this->travel(1)->minute();
        $this->dispatch(new RecordShellSegmentSignalCommand($second->id, $signal));

        $this->assertSame(60_000, $read->read($second->id, 10)->elapsedMs(now()));

        $this->dispatch(new StopProcessCommand($second->id));

        $this->assertSame(ProcessStatus::Running, $read->read($third->id, 10)->process->status);
        $this->assertSame($third->id, $terminalWork->take($third->actorId, [], [])->starts[0]->process);
    }

    public function test_a_command_its_driver_moved_to_the_background_holds_no_place(): void
    {
        $this->workingAgent();
        $runId = DriverRun::query()->sole()->id;
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $call = new HookCall(
            'PreToolUse',
            ['tool_use_id' => 'call-1'],
            ToolType::Shell,
            shellCall: new Some(new ShellCall('git log')),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call->withHookId((string) Str::ulid()), HookResponse::neutral()));

        $moved = Process::query()->where('run_id', $runId)->sole();
        $this->dispatch(new MoveProcessToBackgroundCommand($moved->id));

        $this->assertTrue($moved->refresh()->name->isDefined());
        $this->assertSame(ProcessStatus::Running, $this->startProcess()->status);
        $this->assertSame(ProcessStatus::Queued, $this->startProcess()->status);
    }

    /**
     * Starts a process from a separate agent's terminal run.
     */
    private function startTerminalProcess(string $token): ProcessResource
    {
        $agent = $this->agentActor();
        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            'chat',
            DriverRun::hashOf($token),
            TerminalDriver::class,
            workingFolder: None::create(),
        ));

        $this->domain(CurrentRun::class)->enter($run);

        return $this->asActor($agent, $this->startProcess(...));
    }

    public function test_an_agent_whose_run_is_stopping_gets_no_process(): void
    {
        $this->workingAgent();
        $this->dispatch(new StopDriverRunCommand(DriverRun::query()->firstOrFail()->id));

        $this->expectException(ProcessRefused::class);

        $this->startProcess();
    }

    public function test_an_agent_with_no_running_turn_gets_no_process(): void
    {
        $this->workingAgent();
        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->firstOrFail()->id));

        $this->expectException(ProcessRefused::class);

        $this->startProcess();
    }
}
