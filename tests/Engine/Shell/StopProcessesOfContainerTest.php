<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\FixProcessFiles\FixProcessFilesCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Listeners\StopProcessesOfContainer;
use App\Engine\Shell\Models\Process;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\StartsPlacedProcesses;

#[TestSubject(StopProcessesOfContainer::class)]
final class StopProcessesOfContainerTest extends AgentContainerTestCase
{
    use StartsPlacedProcesses;

    public function test_the_processes_of_a_container_that_was_stopped_are_stopped(): void
    {
        $actorId = $this->workingAgent();
        $first = $this->startProcess();
        $second = $this->startProcess('npm run dev');

        $this->markStarted($first);
        $this->markStarted($second);

        $this->app->make(DriverLauncher::class)->stopAgentContainer($actorId);

        $this->assertSame(
            [ProcessStatus::Stopped, ProcessStatus::Stopped],
            [Process::query()->findOrFail($first->id)->status, Process::query()->findOrFail($second->id)->status],
        );
        $this->assertSame(StopReason::ContainerGone, Process::query()->findOrFail($first->id)->stop_reason->get());
    }

    public function test_a_command_that_did_not_begin_yet_starts_in_the_next_container(): void
    {
        Queue::fake([StartProcess::class]);

        $actorId = $this->workingAgent();
        $this->docker->detachedRunner = static fn (): never => throw new ConnectionException('cURL error 7');
        $process = $this->startProcess();
        $this->docker->detachedRunner = null;

        $this->app->make(DriverLauncher::class)->stopAgentContainer($actorId);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);

        $this->startContainerOf($actorId);
        $this->app->call(new StartProcess($process->id, attempt: 2)->handle(...));

        $this->assertContains($process->id, $this->lastExec()->command);
    }

    public function test_a_process_the_agent_runs_on_the_users_machine_goes_on_when_its_container_stops(): void
    {
        $actorId = $this->workingAgent();
        $inContainer = $this->startProcess();
        $this->markStarted($inContainer);

        $terminalRun = new CreateDriverRunCommand(
            $actorId,
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            workingFolder: None::create(),
        );

        $runId = $this->dispatch($terminalRun)->id;

        $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

        $onMachine = $this->startProcess('npm run dev');

        $this->app->make(DriverLauncher::class)->stopAgentContainer($actorId);

        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($inContainer->id)->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($onMachine->id)->status);
    }

    public function test_a_process_on_the_machine_of_a_place_goes_on_when_its_agents_container_stops(): void
    {
        $actorId = $this->workingAgent();
        $this->withMadeUpPlace();
        $placed = $this->startOn('Atlas');
        $this->dispatch(new FixProcessFilesCommand($placed->id));
        $this->markStarted(Process::query()->findOrFail($placed->id)->asResource());

        $this->app->make(DriverLauncher::class)->stopAgentContainer($actorId);

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($placed->id)->status);
    }
}
