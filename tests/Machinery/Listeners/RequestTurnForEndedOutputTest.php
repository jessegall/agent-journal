<?php

declare(strict_types=1);

namespace Tests\Machinery\Listeners;

use App\Agents\Drivers\Enums\DriverOperation;
use App\Listeners\RequestTurnForEndedOutput;
use App\Models\Drivers\DriverRequest;
use App\Processes\Commands\StopProcessRun\StopProcessRunCommand;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * A command that went on past its agent's wait under a number asks that agent for a turn once it ends, so an idle
 * agent is told the output ended; a command that ended within the wait asks for nothing, its reply already told it.
 */
#[TestsMachinery(RequestTurnForEndedOutput::class)]
final class RequestTurnForEndedOutputTest extends TestCase
{
    use CommitsHookRows;
    use OpensLedgerRuntimes;

    private const array TABLES = [
        'command_receipts',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'hosts',
        'agent_runtimes',
        'driver_requests',
        'accounts',
        'active_accounts',
        'session_processes',
        'links',
        'process_runs',
        'part_runs',
        'process_outputs',
        'run_outcomes',
    ];

    public function test_an_ended_numbered_output_asks_its_agent_for_a_turn_and_an_unnumbered_run_does_not(): void
    {
        [, $opened] = $this->openRuntime();
        $this->journal->actAsAgentIds($this->journal->agentCalled('Driven agent 1')->id, $opened->sessionId)
            ->admittedProcessRun('Build', 'cat composer.json')
            ->outputNumbered('Build')
            ->admittedProcessRun('Quick', 'cat composer.lock');
        $before = $this->wakesAsked();
        $this->journal->run(new StopProcessRunCommand($this->journal->processRunCalled('Quick')->id, 'done with it'));
        $afterQuick = $this->wakesAsked();
        $this->journal->run(new StopProcessRunCommand($this->journal->processRunCalled('Build')->id, 'done with it'));

        $this->assertSame([$before, true], [$afterQuick, $this->wakesAsked() > $afterQuick]);
    }

    private function wakesAsked(): int
    {
        return (int) DriverRequest::query()->where('operation', DriverOperation::RequestTurn)->sum('turn_requested');
    }
}
