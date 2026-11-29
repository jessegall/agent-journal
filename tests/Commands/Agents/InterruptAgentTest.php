<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\InterruptAgent\InterruptAgentCommand;
use App\Agents\Drivers\Enums\PauseReason;
use App\Models\Agents\AgentRuntime;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * An interrupt holds the runtime at once.
 */
#[TestsCommand(InterruptAgentCommand::class)]
final class InterruptAgentTest extends TestCase
{
    use CommitsHookRows;
    use OpensLedgerRuntimes;

    private const array TABLES = [
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'hosts',
        'agent_runtimes',
        'driver_requests',
        'driver_turns',
        'accounts',
        'active_accounts',
        'session_processes',
        'links',
    ];

    public function test_an_interrupt_holds_the_runtime_at_once(): void
    {
        [, $opened] = $this->openRuntime();

        $this->asOwner(new InterruptAgentCommand($this->agentIdOf($opened), $opened->sessionId, 'interrupt-1'));

        $this->assertSame(PauseReason::Interrupted, AgentRuntime::query()->findOrFail($opened->runtimeId)->pause_reason);
    }
}
