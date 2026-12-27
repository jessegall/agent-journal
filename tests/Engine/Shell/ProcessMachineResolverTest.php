<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Contracts\TerminalProcessReports;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessMachine;
use App\Engine\Shell\ProcessMachineResolver;
use App\Engine\Shell\Resources\ProcessResource;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ProcessMachineResolver::class)]
final class ProcessMachineResolverTest extends AgentContainerTestCase
{
    public function test_a_process_in_a_container_and_one_at_a_terminal_each_reach_their_own_machine(): void
    {
        $this->workingAgent();

        $inContainer = $this->startProcess();

        $this->writeOutput($inContainer, 'built');

        $run = $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        ));

        $this->domain(CurrentRun::class)->enter($run);

        $atTerminal = $this->startProcess();

        $this->assertSame('built', $this->machineOf($inContainer)->output()->get());
        $this->assertTrue($this->machineOf($atTerminal)->output()->isEmpty());
        $this->assertTrue($this->machineOf($atTerminal)->isHandedOver());

        $this->domain(TerminalProcessReports::class)->noteRunning([$atTerminal->id]);

        $this->assertTrue($this->machineOf($atTerminal)->isSeenRunning([]));
    }

    /**
     * The machine of the process as it is stored now.
     */
    private function machineOf(ProcessResource $process): ProcessMachine
    {
        $location = Process::query()->findOrFail($process->id)->location();

        return $this->domain(ProcessMachineResolver::class)->at($location);
    }
}
