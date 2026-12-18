<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\CommandTest;
use Tests\Drivers\AgentContainerTestCase;

#[CommandTest(CreateBackgroundProcessCommand::class)]
final class CreateBackgroundProcessTest extends AgentContainerTestCase
{
    private const string COMMAND = 'npm test';

    public function test_the_agent_gets_a_running_process_for_its_command(): void
    {
        $actorId = $this->workingAgent();

        $this->recordEvents();

        $started = $this->startProcess(self::COMMAND);

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame([
            $actorId,
            self::COMMAND,
            ProcessStatus::Running,
        ], [
            $process->actor_id,
            $process->command,
            $process->status,
        ]);

        $this->assertRaised(ProcessCreated::class, static fn (ProcessCreated $created): bool => $created->processId === $started->id);
    }

    public function test_a_process_belongs_to_the_run_that_requested_it_and_not_to_a_newer_one(): void
    {
        $actorId = $this->workingAgent();
        $askingRun = DriverRun::query()->issuedToken('run-token')->firstOrFail();

        $this->dispatch(new CreateDriverRunCommand($actorId, 'newer', DriverRun::hashOf('newer-token'), StreamJsonDriver::class, workingFolder: None::create()));

        $started = $this->startProcess();

        $this->assertSame($askingRun->id, Process::query()->findOrFail($started->id)->run_id);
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
