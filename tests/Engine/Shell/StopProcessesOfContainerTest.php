<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Drivers\Contracts\ProgramLauncher;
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
}
