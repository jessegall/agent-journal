<?php

declare(strict_types=1);

namespace Tests\Commands\Hosts;

use App\Hosts\Commands\RunLimited\RunLimitedCommand;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Values\LimitedRun;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A limited run instructs the host itself to close the fence, spare the processes that wait on it and run each program
 * within the budget.
 */
#[TestsCommand(RunLimitedCommand::class)]
final class RunLimitedTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_instructs_the_host_with_the_fence_the_waiting_processes_and_each_run(): void
    {
        $this->journal->enrollHost('Mac', [base_path()]);
        $run = new LimitedRun(['/usr/bin/git', 'status'], '/work', 10000, 4096);

        $instructionId = $this->journal->asSystem(new RunLimitedCommand(
            $this->journal->hostCalled('Mac')->hostId,
            'session-1',
            ['terminal-1'],
            [$run],
            30000,
        ));

        $instruction = $this->journal->hostInstructionsOn('Mac')[0];
        $this->journal->assertResult(
            [
                $instructionId,
                HostInstructionType::RunLimited,
                [
                    'fence' => 'session-1',
                    'waiting' => ['terminal-1'],
                    'budget_ms' => 30000,
                    'runs' => [$run->plan()->toArray()],
                ],
            ],
            [$instruction->id, $instruction->type, $this->journal->payloadOf($instruction)],
        );
    }
}
