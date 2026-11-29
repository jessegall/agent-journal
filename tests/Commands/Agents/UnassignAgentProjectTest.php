<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\UnassignAgentProject\UnassignAgentProjectCommand;
use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Projects\Values\NoProject;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(UnassignAgentProjectCommand::class)]
final class UnassignAgentProjectTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_session_with_no_runtime_ends_in_the_unassign_command(): void
    {
        $journal = $this->journal->owner()->idleAgent('Ava')->startSession('Ava', 'first');
        $agent = $journal->agentCalled('Ava');
        $session = $journal->sessionCalled('first');

        $receipt = $journal->run(new UnassignAgentProjectCommand($agent->id, 0, null));

        $this->assertSame(AgentProjectOutcome::Applied, $receipt->outcome);
        $this->assertTrue($receipt->hasEndedSession);
        $this->assertTrue($session->fresh()?->hasEnded());
        $this->assertTrue($agent->fresh()?->projectOwner()->isGlobal());
    }

    public function test_an_unassigned_agent_cannot_be_unassigned_again(): void
    {
        $journal = $this->journal->owner()->idleAgent('Ava', project: new NoProject());
        $agent = $journal->agentCalled('Ava');

        $journal->assertRefused(
            AgentProjectChangeRefused::class,
            fn () => $journal->run(new UnassignAgentProjectCommand($agent->id, 0, null)),
        );
    }
}
