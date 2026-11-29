<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\AssignAgentProject\AssignAgentProjectCommand;
use App\Agents\Enums\AgentProjectChangeStage;
use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentSession;
use App\Projects\Values\CurrentPlacement;
use App\Projects\Values\NoProject;
use App\Sessions\Contracts\AgentDirectory;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(AssignAgentProjectCommand::class)]
final class AssignAgentProjectTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_idle_agent_changes_at_once_and_a_replay_preserves_its_revision(): void
    {
        $journal = $this->journal->owner()->idleAgent('Ava', project: new NoProject());
        $agent = $journal->agentCalled('Ava');
        $command = new AssignAgentProjectCommand($agent->id, $this->localWorkspace(), 0, null);

        $first = $journal->run($command, 'assign-ava');
        $repeat = $journal->run($command, 'assign-ava');

        $this->assertSame(AgentProjectOutcome::Applied, $first->outcome);
        $this->assertEquals($first, $repeat);
        $this->assertSame(1, $agent->fresh()?->project_revision);
        $this->assertFalse(AgentSession::query()->runningFor($agent->id)->exists());
    }

    public function test_only_a_tab_that_saw_the_waiting_change_can_withdraw_it(): void
    {
        $journal = $this->journal->owner()->idleAgent('Ava');
        $agent = $journal->agentCalled('Ava');
        $waiting = AgentProjectChange::create($agent, TestSelections::requestId(), new NoProject(), null);

        $directory = $this->app->make(AgentDirectory::class);
        $option = $directory->visibleAgent($agent->id);
        $this->assertSame($waiting->id, $option->waitingChangeId);
        $this->assertStringEndsWith('then has no project', $option->waitingProjectLine);
        $this->assertSame(0, $option->projectRevision);

        $journal->assertRefused(
            AgentProjectChangeRefused::class,
            fn () => $journal->run(new AssignAgentProjectCommand($agent->id, new CurrentPlacement(), 0, null)),
        );

        $receipt = $journal->run(new AssignAgentProjectCommand($agent->id, new CurrentPlacement(), 0, $waiting->id));

        $this->assertSame(AgentProjectOutcome::Withdrawn, $receipt->outcome);
        $this->assertTrue($receipt->withdrawnTarget->isGlobal());
        $this->assertSame(AgentProjectChangeStage::Withdrawn, $waiting->fresh()?->stage);
        $this->assertNull($directory->visibleAgent($agent->id)->waitingProjectLine);
        $this->assertSame(0, $agent->fresh()?->project_revision);
    }
}
