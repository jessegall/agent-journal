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
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishStartAtFirstTool::class)]
final class FinishStartAtFirstToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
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

    public function test_a_tool_after_another_tool_asks_for_no_start(): void
    {
        $agent = $this->agentStartingAt(StartStep::ReadPrompt, $this->actor());
        $listener = $this->app->make(FinishStartAtFirstTool::class);
        $next = self::callOf(HookType::ToolRequested, $agent->actorId(), followsTool: true);

        $this->assertSame([], $this->queriesOn('agent_starts', static fn () => $listener->handle($next)));
    }

    /**
     * A call of the hook by the agent.
     */
    private static function callOf(HookType $hook, string $actorId, bool $followsTool = false): HookCalled
    {
        return new HookCalled(
            runId: 'run',
            actorId: $actorId,
            subject: 'inbox:x',
            event: $hook->value,
            hookId: 'hook',
            decision: HookDecision::Allow,
            wasStopped: false,
            changesContext: false,
            followsTool: $followsTool,
        );
    }
}
