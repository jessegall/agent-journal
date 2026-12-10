<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\NotifyAgent\NotifyAgentCommand;
use App\Sessions\Events\TurnWorkArrived;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A journal notice goes to the agent's live session as work it reads at once; an agent with no live session gets none.
 */
#[TestsCommand(NotifyAgentCommand::class)]
final class NotifyAgentTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_agent_with_a_live_session_gets_the_notice(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $writerId = $this->journal->agentCalled('Writer')->id;
        $this->journal->observeEvents(TurnWorkArrived::class);

        $isNotified = $this->journal->asSystem(new NotifyAgentCommand($writerId, 'restart:1', 'Woken.'))->get();

        $this->assertTrue($isNotified);
        $this->journal->assertEvent(TurnWorkArrived::class, fn (TurnWorkArrived $work) => $work->sessionId === $session->id);
    }

    public function test_an_agent_with_no_live_session_gets_nothing(): void
    {
        $this->journal->owner()->idleAgent('Writer');
        $writerId = $this->journal->agentCalled('Writer')->id;
        $this->journal->observeEvents(TurnWorkArrived::class);

        $isNotified = $this->journal->asSystem(new NotifyAgentCommand($writerId, 'restart:1', 'Woken.'))->get();

        $this->assertFalse($isNotified);
        $this->journal->assertEventCount(TurnWorkArrived::class, 0);
    }
}
