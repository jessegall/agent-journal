<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\AgentProjectCompletion;
use App\Agents\Commands\ApplyAgentProjectChange\ApplyAgentProjectChangeCommand;
use App\Agents\Enums\AgentProjectChangeStage;
use App\Agents\Values\ProjectAccessEdit;
use App\Events\Sessions\AgentSessionEnded;
use App\Models\Agents\AgentProjectChange;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(ApplyAgentProjectChangeCommand::class)]
final class ApplyAgentProjectChangeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_same_ended_session_applies_its_pending_change_once(): void
    {
        $this->journal->owner()->idleAgent('Ava')->startSession('Ava', 'first');
        $agent = $this->journal->agentCalled('Ava');
        $session = $this->journal->sessionCalled('first');
        $change = AgentProjectChange::create(
            $agent,
            TestSelections::requestId(),
            ProjectAccessEdit::remove($this->localWorkspace()->projectId),
            $session,
        );
        $command = new ApplyAgentProjectChangeCommand($agent->id, $change->id);

        $this->journal->asSystem($command);
        $this->assertSame(AgentProjectChangeStage::Pending, $change->fresh()?->stage);
        $this->assertFalse($agent->fresh()?->projectOwner()->isGlobal());

        Event::fakeFor(fn () => $session->endAt(CarbonImmutable::now()), [AgentSessionEnded::class]);
        $this->journal->service(AgentProjectCompletion::class)->recover();
        $this->journal->asSystem($command);

        $this->assertSame(AgentProjectChangeStage::Applied, $change->fresh()?->stage);
        $this->assertSame(1, $agent->fresh()?->project_revision);
        $this->assertTrue($agent->fresh()?->projectOwner()->isGlobal());
    }

    public function test_a_removal_waits_while_the_end_is_only_inferred_and_applies_once_the_exit_is_proven(): void
    {
        $this->journal->owner()->idleAgent('Ava')->startSession('Ava', 'first');
        $agent = $this->journal->agentCalled('Ava');
        $session = $this->journal->sessionCalled('first');
        $change = AgentProjectChange::create(
            $agent,
            TestSelections::requestId(),
            ProjectAccessEdit::remove($this->localWorkspace()->projectId),
            $session,
        );
        $command = new ApplyAgentProjectChangeCommand($agent->id, $change->id);

        $session->endUnconfirmedWithEvidenceAt(CarbonImmutable::now(), 'its host was revoked');
        $this->journal->asSystem($command);
        $whileUnconfirmed = $change->fresh()?->stage;

        $session->confirmExitAt(CarbonImmutable::now());
        $this->journal->asSystem($command);

        $this->assertSame(
            [AgentProjectChangeStage::Pending, AgentProjectChangeStage::Applied, true],
            [$whileUnconfirmed, $change->fresh()?->stage, $agent->fresh()?->projectOwner()->isGlobal()],
        );
    }

    public function test_a_cancelled_change_does_not_apply_when_the_session_ends(): void
    {
        $this->journal->owner()->idleAgent('Ava')->startSession('Ava', 'first');
        $agent = $this->journal->agentCalled('Ava');
        $session = $this->journal->sessionCalled('first');
        $change = AgentProjectChange::create(
            $agent,
            TestSelections::requestId(),
            ProjectAccessEdit::remove($this->localWorkspace()->projectId),
            $session,
        );
        $change->cancel();
        $session->endAt(CarbonImmutable::now());

        $this->journal->asSystem(new ApplyAgentProjectChangeCommand($agent->id, $change->id));

        $this->assertSame(AgentProjectChangeStage::Cancelled, $change->fresh()?->stage);
        $this->assertSame(0, $agent->fresh()?->project_revision);
    }
}
