<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Listeners\StopProcessesOfContainer;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\ListenerTest;
use Tests\Drivers\AgentContainerTestCase;

#[ListenerTest(StopProcessesOfContainer::class)]
final class StopProcessesOfContainerTest extends AgentContainerTestCase
{
    public function test_the_processes_of_a_container_that_was_stopped_are_stopped(): void
    {
        $actorId = $this->workingAgent();
        $first = $this->startProcess();
        $second = $this->startProcess('npm run dev');

        $this->app->make(ProgramLauncher::class)->stopAgentContainer($actorId);

        $this->assertSame(
            [
                ProcessStatus::Stopped,
                ProcessStatus::Stopped,
            ],
            [
                Process::query()->findOrFail($first->id)->status,
                Process::query()->findOrFail($second->id)->status,
            ],
        );
    }

    public function test_a_process_the_agent_runs_on_the_users_machine_goes_on_when_its_container_stops(): void
    {
        $actorId = $this->workingAgent();
        $inContainer = $this->startProcess();
        $tokenHash = DriverRun::hashOf('terminal-token');
        $terminalRun = new CreateDriverRunCommand($actorId, 'chat', $tokenHash, TerminalDriver::class, workingFolder: None::create());
        $runId = $this->dispatch($terminalRun)->id;

        $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId));

        $onMachine = $this->startProcess('npm run dev');

        $this->app->make(ProgramLauncher::class)->stopAgentContainer($actorId);

        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($inContainer->id)->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($onMachine->id)->status);
    }
}
