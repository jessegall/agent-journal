<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Options\None;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Listeners\RestartHeldProcesses;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(RestartHeldProcesses::class)]
final class RestartHeldProcessesTest extends AgentContainerTestCase
{
    public function test_a_replaced_container_waits_for_the_build_alone_and_then_runs_the_server_again(): void
    {
        $actorId = $this->workingAgent();
        $server = $this->startOfType('page', 'npm run dev', ProcessType::Server);
        $build = $this->startOfType('bundle', 'npm run build', ProcessType::Build);

        $this->markStarted($server);
        $this->markStarted($build);

        $this->assertThrows(fn () => $this->startInSite($actorId), CommandsStillRunning::class);

        $this->dispatch(new FinishProcessCommand($build->id, FinishProcessData::new(0)));

        $this->startInSite($actorId);

        $process = Process::query()->findOrFail($server->id);

        $this->assertSame(ProcessStatus::Running, $process->status);
        $this->assertSame($server->number->get(), $process->number->get());
        $this->assertSame(['container-1'], $this->docker->removedContainers);

        $restarted = array_values(array_filter(
            $this->docker->execs,
            static fn (array $exec): bool => in_array($server->id, $exec['start']->command, true),
        ));
        $again = array_last($restarted);

        $this->assertCount(2, $restarted);
        $this->assertSame('container-2', $again['containerId']);
        $this->assertContains('npm run dev', $again['start']->command);
    }

    public function test_an_agent_that_goes_offline_still_has_its_server_stopped(): void
    {
        $actorId = $this->workingAgent();
        $server = $this->startOfType('page', 'npm run dev', ProcessType::Server);

        $this->markStarted($server);

        $this->app->make(DriverLauncher::class)->stopAgentContainer($actorId);

        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($server->id)->status);
    }

    private function startOfType(string $name, string $command, ProcessType $type): ProcessResource
    {
        $data = CreateBackgroundProcessData::new($name, $command, $type);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }

    /**
     * Starts a turn in another folder, which replaces the agent's container.
     */
    private function startInSite(string $actorId): void
    {
        $start = new DriverProcessOptions($actorId, 'claude', ['--print'], '/projects/site', accountId: None::create());

        $this->app->make(DriverLauncher::class)->start($start);
    }
}
