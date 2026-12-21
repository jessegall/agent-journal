<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Listeners\FinishStartAtFirstTool;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(FinishStartAtFirstTool::class)]
final class FinishStartAtFirstToolTest extends EngineTestCase
{
    use SeedsStarts;

    public function test_the_start_ends_when_the_agent_uses_a_tool_and_at_no_other_call(): void
    {
        $agent = $this->agentStartingAt(StartStep::ReadPrompt, $this->actor());
        $listener = $this->app->make(FinishStartAtFirstTool::class);

        $listener->handle(self::callOf(HookType::SessionStarted, $agent->actorId()));

        $this->assertSame(AgentStartStatus::Running, $this->startOf($agent)->status);

        $listener->handle(self::callOf(HookType::ToolRequested, $agent->actorId()));

        $this->assertSame(AgentStartStatus::Finished, $this->startOf($agent)->status);
    }

    /**
     * A call of the hook by the agent.
     */
    private static function callOf(HookType $hook, string $actorId): HookCalled
    {
        return new HookCalled(
            runId: 'run',
            actorId: $actorId,
            subject: 'inbox:x',
            event: $hook->value,
            hookId: 'hook',
            decision: HookDecision::Allow,
            wasStopped: false,
            isAfterCompaction: false,
        );
    }
}
