<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Access\Values\OwnerAuthority;
use App\Actors\Contracts\CurrentActorSetter;
use App\Agents\Commands\InterruptAgent\InterruptAgentCommand;
use App\Agents\Drivers\Enums\PauseReason;
use App\Models\Agents\AgentRuntime;
use App\Sessions\Contracts\AgentDirectory;
use App\Sessions\StopHolds;
use App\Support\ActorReference;
use App\Values\StackTarget;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * An interrupt holds the session at once, by the Stop's hold on its stack; its runtime keeps no hold of it.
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

    public function test_an_interrupt_holds_the_session_on_its_stack_at_once(): void
    {
        [, $opened] = $this->openRuntime();
        $target = new StackTarget($this->agentIdOf($opened), $opened->sessionId);

        $this->asOwner(new InterruptAgentCommand($target->agentId, $target->sessionId, 'interrupt-1'));

        $this->app->make(CurrentActorSetter::class)->set(ActorReference::forUser('owner'), new OwnerAuthority('test'));

        $this->assertTrue($this->app->make(StopHolds::class)->holds($target));
        $this->assertSame(PauseReason::None, AgentRuntime::query()->findOrFail($opened->runtimeId)->pause_reason);
        $this->assertSame(
            PauseReason::Interrupted,
            $this->app->make(AgentDirectory::class)->visibleAgent($target->agentId)->hold,
        );
    }
}
