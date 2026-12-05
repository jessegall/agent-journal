<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\HoldAgentStack\HoldAgentStackCommand;
use App\Agents\Exceptions\StackMissing;
use App\Agents\Models\AgentStackRecord;
use App\Bus\Exceptions\CommandAdmissionRefused;
use App\States\Data\StackTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner keeps a session's stack past its retention to investigate it; an agent may not, and a session with no
 * stack is refused.
 */
#[TestsCommand(HoldAgentStackCommand::class)]
final class HoldAgentStackTest extends TestCase
{
    use RefreshHookDatabase;

    private StackTarget $target;

    protected function setUp(): void
    {
        parent::setUp();

        $session = $this->journal->owner()
            ->idleAgent('Test agent')
            ->startSession('Test agent', 'Test agent')
            ->sessionCalled('Test agent');
        $this->target = new StackTarget($session->agent_id, $session->id);
    }

    public function test_the_stack_is_held_from_now(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 10:00:00'));

        $this->journal->asOwner(new HoldAgentStackCommand($this->target));

        $stack = AgentStackRecord::query()->authorizedFor($this->target)->sole();
        $this->assertEquals(CarbonImmutable::now(), $stack->held_at);
    }

    public function test_an_agent_is_refused_and_a_session_with_no_stack_is_missing(): void
    {
        $byAgent = fn () => $this->journal->runAs('Test agent', new HoldAgentStackCommand($this->target));
        $unknownSession = new StackTarget($this->target->agentId, Str::lower((string) Str::ulid()));
        $ofUnknown = fn () => $this->journal->asOwner(new HoldAgentStackCommand($unknownSession));

        $this->assertThrows($byAgent, CommandAdmissionRefused::class);
        $this->assertThrows($ofUnknown, StackMissing::class);
        $this->assertNull(AgentStackRecord::query()->authorizedFor($this->target)->sole()->held_at);
    }
}
